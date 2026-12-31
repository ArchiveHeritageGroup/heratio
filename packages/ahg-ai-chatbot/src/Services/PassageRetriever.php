<?php

/**
 * PassageRetriever - heratio#1792
 *
 * Finds the passages (see PassageIndexService) that best answer a question:
 * a vector search over the passage collection plus a keyword match on the
 * names and places in the question, merged by reciprocal rank fusion. Every
 * passage is checked against the asker before it is returned: a passage from
 * a record they may not see is never handed on, so it can be neither quoted
 * nor cited.
 *
 * Copyright (C) 2026 Johan Pieterse
 * AGPL-3.0-or-later
 */

namespace AhgAiChatbot\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PassageRetriever
{
    /** Reciprocal rank fusion constant (the usual 60). */
    private const RRF_K = 60;

    private const STOPWORDS = ['the', 'and', 'what', 'who', 'when', 'where', 'which', 'why', 'how', 'was', 'were',
        'are', 'did', 'does', 'about', 'with', 'from', 'that', 'this', 'there', 'their', 'have', 'has', 'for',
        'tell', 'into', 'any', 'all', 'can', 'you', 'collection', 'records', 'record'];

    public function __construct(private ?QdrantRetriever $retriever = null)
    {
        $this->retriever ??= new QdrantRetriever();
    }

    /**
     * @return list<array{id:int, object_id:int, digital_object_id:?int, page:?int, text:string, title:string, identifier:string, url:?string}>
     */
    public function search(string $question, int $limit): array
    {
        $limit = max(1, $limit);
        $fetch = $limit * 4;
        $fused = self::fuse([$this->vectorIds($question, $fetch), $this->keywordIds($question, $fetch)]);
        if ($fused === []) {
            return [];
        }
        $rows = DB::table(PassageIndexService::TABLE)->whereIn('id', array_keys($fused))->get()->keyBy('id');

        try {
            $allowed = array_flip(\AhgSearch\Services\RecordTextService::fileTextAllowed(
                $this->retriever->allowedIds($rows->pluck('object_id')->all())
            ));
        } catch (\Throwable $e) {
            Log::warning('[chatbot] passage access check failed, returning no passages: ' . $e->getMessage());

            return [];
        }

        // The same text often sits on several records (one transcript on five
        // video formats, a title slide twice): only the best-ranked copy is
        // kept, so repeats do not fill the slots the model sees (heratio#1869).
        $out = [];
        $seen = [];
        foreach (array_keys($fused) as $id) {
            $row = $rows[$id] ?? null;
            if ($row === null || ! isset($allowed[(int) $row->object_id])) {
                continue;
            }
            $key = md5(mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $row->text))));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $row;
        }

        return $this->withRecords(array_slice($out, 0, $limit));
    }

    /**
     * Reciprocal rank fusion of ranked id lists: score = sum of 1 / (k + rank).
     *
     * @param  array<int,array<int,int>>  $lists
     * @return array<int,float> id => score, best first
     */
    public static function fuse(array $lists): array
    {
        $scores = [];
        foreach ($lists as $list) {
            foreach (array_values($list) as $rank => $id) {
                $scores[(int) $id] = ($scores[(int) $id] ?? 0) + 1 / (self::RRF_K + $rank + 1);
            }
        }
        arsort($scores);

        return $scores;
    }

    /**
     * Search terms: the capitalised words (names, places) when there are any,
     * otherwise every word of four letters or more; stopwords dropped.
     *
     * @return array<int,string>
     */
    public static function terms(string $question): array
    {
        preg_match_all('/\p{L}[\p{L}\p{M}\'-]{2,}/u', $question, $m);
        $words = array_values(array_filter($m[0], fn ($w) => ! in_array(mb_strtolower($w), self::STOPWORDS, true)));
        $names = array_values(array_filter($words, fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)) === mb_substr($w, 0, 1)));
        $terms = $names !== [] ? $names : array_filter($words, fn ($w) => mb_strlen($w) >= 4);

        return array_slice(array_values(array_unique($terms)), 0, 8);
    }

    /** @return array<int,int> passage ids, best first */
    private function vectorIds(string $question, int $limit): array
    {
        $vector = $this->retriever->embed($question);
        if ($vector === null) {
            return [];
        }
        try {
            $resp = Http::timeout(15)->post($this->retriever->qdrantUrl() . '/collections/' . rawurlencode(PassageIndexService::collection()) . '/points/search', [
                'vector' => $vector, 'limit' => $limit, 'with_payload' => false,
                'filter' => ['must' => [['key' => 'database', 'match' => ['value' => DB::connection()->getDatabaseName()]]]],
            ]);

            return $resp->successful() ? array_map(fn ($h) => (int) $h['id'], (array) $resp->json('result')) : [];
        } catch (\Throwable $e) {
            Log::warning('[chatbot] passage vector search failed: ' . $e->getMessage());

            return [];
        }
    }

    /**
     * Passages containing the question's names and places, most terms first.
     * ponytail: LIKE scan, capped at 200 candidates; fine to a few hundred
     * thousand passages. Upgrade path: a FULLTEXT index on the text column.
     *
     * @return array<int,int>
     */
    private function keywordIds(string $question, int $limit): array
    {
        $terms = self::terms($question);
        if ($terms === []) {
            return [];
        }
        $rows = DB::table(PassageIndexService::TABLE)
            ->where(function ($q) use ($terms) {
                foreach ($terms as $t) {
                    $q->orWhere('text', 'like', '%' . addcslashes($t, '%_\\') . '%');
                }
            })
            ->limit(200)->get(['id', 'text']);
        $scored = [];
        foreach ($rows as $r) {
            $scored[(int) $r->id] = count(array_filter($terms, fn ($t) => mb_stripos((string) $r->text, $t) !== false));
        }
        arsort($scored);

        return array_slice(array_keys($scored), 0, $limit);
    }

    /** Add each passage's record title, reference code and link. */
    private function withRecords(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $records = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', app()->getLocale()))
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->whereIn('io.id', array_map(fn ($r) => (int) $r->object_id, $rows))
            ->select('io.id', 'io.identifier', I18nFallback::col('ioi', 'title', 'title'), 'slug.slug')
            ->get()->keyBy('id');

        return array_map(function ($r) use ($records) {
            $rec = $records[$r->object_id] ?? null;

            return [
                'id' => (int) $r->id,
                'object_id' => (int) $r->object_id,
                'digital_object_id' => $r->digital_object_id !== null ? (int) $r->digital_object_id : null,
                'page' => $r->page_number !== null ? (int) $r->page_number : null,
                'text' => (string) $r->text,
                'title' => (string) ($rec->title ?? 'Untitled'),
                'identifier' => (string) ($rec->identifier ?? ''),
                'url' => ! empty($rec->slug) ? url('/informationobject/' . $rec->slug) : null,
            ];
        }, $rows);
    }
}
