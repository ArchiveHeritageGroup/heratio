<?php

/**
 * PassageIndexService - heratio#1792
 *
 * Splits the text inside a record's files (OCR, audio/video transcripts,
 * reviewed transcripts, extracted document text) into passages that keep their
 * record, file and page, stores them in ahg_chatbot_passage, and embeds them
 * into a Qdrant collection of their own through the AHG AI gateway (the same
 * embed call the chatbot uses for questions, so both sides use one model).
 *
 * Only records the public may see get passages: published and unrestricted
 * (DisclosureGate), not withheld by file screening or redaction
 * (RecordTextService::fileTextAllowed), not opted out of AI and not
 * community-restricted. Retrieval checks again, per asker.
 *
 * Copyright (C) 2026 Johan Pieterse
 * AGPL-3.0-or-later
 */

namespace AhgAiChatbot\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PassageIndexService
{
    public const TABLE = 'ahg_chatbot_passage';

    public function __construct(private ?QdrantRetriever $retriever = null)
    {
        $this->retriever ??= new QdrantRetriever();
    }

    public static function collection(): string
    {
        return (string) (AhgSettingsService::get('chatbot_passage_collection') ?: 'heratio_passages');
    }

    /** Every record that has file text in one of the passage sources. @return array<int,int> */
    public function candidateRecordIds(): array
    {
        $doIds = [];
        foreach ($this->textTables() as [$table]) {
            if (Schema::hasTable($table)) {
                $doIds = array_merge($doIds, DB::table($table)->distinct()->pluck('digital_object_id')->all());
            }
        }
        if (Schema::hasTable('property')) {
            $doIds = array_merge($doIds, DB::table('property')->whereIn('name', ['transcript', 'extracted_text'])->distinct()->pluck('object_id')->all());
        }

        return array_values(array_unique($this->recordOfFiles($doIds)));
    }

    /**
     * Rebuild the passages of these records: old rows (and their vectors) go,
     * new rows are written un-embedded. Records that may no longer be quoted
     * just lose their passages.
     *
     * @param  array<int,int>  $ioIds
     * @return array{records:int, passages:int, withheld:int}
     */
    public function rebuild(array $ioIds): array
    {
        $ioIds = array_values(array_unique(array_map('intval', $ioIds)));
        $this->forget($ioIds);
        $allowed = $this->quotable($ioIds);
        $words = max(50, AhgSettingsService::getInt('chatbot_passage_words', 300));
        $overlap = min($words - 10, max(0, AhgSettingsService::getInt('chatbot_passage_overlap', 50)));

        $rows = [];
        foreach ($this->texts($allowed) as $t) {
            foreach (self::split($t['text'], $words, $overlap) as $n => $chunk) {
                $rows[] = [
                    'object_id' => $t['object_id'], 'digital_object_id' => $t['digital_object_id'],
                    'page_number' => $t['page'], 'passage_no' => $n + 1, 'source' => $t['source'],
                    'text' => $chunk, 'embedded_at' => null, 'created_at' => now(),
                ];
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table(self::TABLE)->insert($chunk);
        }

        return ['records' => count($allowed), 'passages' => count($rows), 'withheld' => count($ioIds) - count($allowed)];
    }

    /**
     * Embed up to $limit passages after id $afterId that are not yet in Qdrant.
     * `last` is the highest id looked at (0 when none were waiting).
     *
     * @return array{embedded:int, failed:int, last:int}
     */
    public function embedPending(int $limit = 500, int $afterId = 0): array
    {
        $rows = DB::table(self::TABLE)->whereNull('embedded_at')->where('id', '>', $afterId)->orderBy('id')->limit(max(1, $limit))->get();
        $last = (int) ($rows->max('id') ?? 0);
        $points = [];
        $failed = 0;
        foreach ($rows as $row) {
            $vector = $this->embed((string) $row->text);
            if ($vector === null) {
                $failed++;
                Log::warning('[chatbot] passage embedding failed for passage id=' . (int) $row->id);
                continue;
            }
            $points[] = ['id' => (int) $row->id, 'vector' => $vector, 'payload' => [
                'database' => DB::connection()->getDatabaseName(), 'object_id' => (int) $row->object_id,
                'digital_object_id' => $row->digital_object_id !== null ? (int) $row->digital_object_id : null,
                'page' => $row->page_number !== null ? (int) $row->page_number : null,
            ]];
        }
        if ($points === []) {
            return ['embedded' => 0, 'failed' => $failed, 'last' => $last];
        }
        if (! $this->ensureCollection(count($points[0]['vector'])) || ! $this->qdrant('put', '/points?wait=true', ['points' => $points])) {
            return ['embedded' => 0, 'failed' => $failed + count($points), 'last' => $last];
        }
        DB::table(self::TABLE)->whereIn('id', array_column($points, 'id'))->update(['embedded_at' => now()]);

        return ['embedded' => count($points), 'failed' => $failed, 'last' => $last];
    }

    /** Remove the passages (rows and vectors) of these records. */
    public function forget(array $ioIds): void
    {
        $ids = DB::table(self::TABLE)->whereIn('object_id', $ioIds)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($ids === []) {
            return;
        }
        $embedded = DB::table(self::TABLE)->whereIn('id', $ids)->whereNotNull('embedded_at')->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($embedded !== []) {
            $this->qdrant('post', '/points/delete?wait=true', ['points' => $embedded]);
        }
        DB::table(self::TABLE)->whereIn('id', $ids)->delete();
    }

    /**
     * Split text into passages of about $words words, each repeating the last
     * $overlap words of the one before. Whitespace is collapsed.
     *
     * @return array<int,string>
     */
    public static function split(string $text, int $words = 300, int $overlap = 50): array
    {
        $tokens = preg_split('/\s+/u', trim(strip_tags($text)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $step = max(1, $words - $overlap);
        $out = [];
        for ($i = 0; $i < count($tokens); $i += $step) {
            $out[] = implode(' ', array_slice($tokens, $i, $words));
            if ($i + $words >= count($tokens)) {
                break;
            }
        }

        return $out;
    }

    /** Records whose file text may be quoted at all (public check, not per asker). */
    private function quotable(array $ioIds): array
    {
        $restricted = array_flip(\AhgCore\Services\TermProtocolService::restrictedRecordIds());
        $ids = \AhgSearch\Services\RecordTextService::fileTextAllowed(
            app(\AhgCore\Services\DisclosureGate::class)->filterIds($ioIds)
        );

        return array_values(array_filter($ids, fn ($id) => ! isset($restricted[$id]) && ! \AhgCore\Services\AiOptOutService::isExcluded($id)));
    }

    /** [table, text column, source label] read per digital object. */
    private function textTables(): array
    {
        return [
            ['iiif_ocr_text', 'full_text', 'ocr'],
            ['media_transcription', 'full_text', 'transcript'],
            ['ahg_media_transcription', 'text', 'transcript'],
        ];
    }

    /**
     * Page texts of these records' files, masters and derivatives.
     *
     * @return list<array{object_id:int, digital_object_id:int, page:?int, source:string, text:string}>
     */
    private function texts(array $ioIds): array
    {
        if ($ioIds === []) {
            return [];
        }
        $dos = DB::table('digital_object')->whereIn('object_id', $ioIds)->pluck('object_id', 'id')->all();
        foreach (DB::table('digital_object')->whereIn('parent_id', array_keys($dos) ?: [0])->pluck('parent_id', 'id') as $d => $p) {
            $dos[$d] = $dos[$p];
        }
        $out = [];
        foreach ($this->textTables() as [$table, $col, $source]) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            // One text per file: the newest row (OCR can be re-run).
            $latest = DB::table($table)->whereIn('digital_object_id', array_keys($dos) ?: [0])->groupBy('digital_object_id')->selectRaw('MAX(id) as id')->pluck('id');
            foreach (DB::table($table)->whereIn('id', $latest)->get() as $r) {
                $pages = $source === 'ocr' ? $this->ocrPages($r) : [null => (string) $r->{$col}];
                $this->addPages($out, (int) $dos[$r->digital_object_id], (int) $r->digital_object_id, $source, $pages);
            }
        }
        if (Schema::hasTable('property')) {
            $rows = DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
                ->whereIn('p.object_id', array_keys($dos) ?: [0])->whereIn('p.name', ['transcript', 'extracted_text'])->get(['p.object_id', 'p.name', 'pi.value']);
            foreach ($rows as $r) {
                $source = $r->name === 'transcript' ? 'reviewed_transcript' : 'extracted_text';
                $this->addPages($out, (int) $dos[$r->object_id], (int) $r->object_id, $source, self::formFeedPages((string) $r->value));
            }
        }

        return $out;
    }

    private function addPages(array &$out, int $io, int $do, string $source, array $pages): void
    {
        foreach ($pages as $page => $text) {
            if (trim((string) $text) !== '') {
                $out[] = ['object_id' => $io, 'digital_object_id' => $do, 'page' => $page === '' ? null : $page, 'source' => $source, 'text' => (string) $text];
            }
        }
    }

    /**
     * Pages of one OCR result: form feeds in the text (multi-page OCR and PDF
     * text use them), else the page numbers on the word blocks, else page 1.
     *
     * @return array<int,string>
     */
    private function ocrPages(object $row): array
    {
        $pages = self::formFeedPages((string) $row->full_text);
        if (count($pages) > 1 || ! Schema::hasTable('iiif_ocr_block')) {
            return $pages;
        }
        $blocks = DB::table('iiif_ocr_block')->where('ocr_id', $row->id)->orderBy('page_number')->orderBy('block_order')->get(['page_number', 'text']);
        if ($blocks->pluck('page_number')->unique()->count() < 2) {
            return $pages;
        }
        $byPage = [];
        foreach ($blocks as $b) {
            $byPage[(int) ($b->page_number ?: 1)][] = (string) $b->text;
        }

        return array_map(fn ($words) => implode(' ', $words), $byPage);
    }

    /** @return array<int,string> page number (from 1) => text */
    public static function formFeedPages(string $text): array
    {
        $pages = [];
        foreach (explode("\f", $text) as $i => $page) {
            $pages[$i + 1] = $page;
        }

        return $pages;
    }

    /** @return array<int,int> digital object id => record id (derivatives map to their master's record) */
    private function recordOfFiles(array $doIds): array
    {
        $doIds = array_values(array_unique(array_map('intval', $doIds)));
        if ($doIds === []) {
            return [];
        }
        $rows = DB::table('digital_object as d')->leftJoin('digital_object as m', 'm.id', '=', 'd.parent_id')
            ->whereIn('d.id', $doIds)->selectRaw('d.id, COALESCE(d.object_id, m.object_id) as io')->get();
        $out = [];
        foreach ($rows as $r) {
            if ($r->io) {
                $out[(int) $r->id] = (int) $r->io;
            }
        }

        return $out;
    }

    /** Embed one passage, retrying on shorter openings for short-context models. */
    private function embed(string $text): ?array
    {
        foreach (\AhgAiServices\Commands\QdrantIndexCommand::embeddingAttempts($text) as $attempt) {
            $vector = $this->retriever->embed($attempt);
            if ($vector !== null) {
                return array_map('floatval', $vector);
            }
        }

        return null;
    }

    private function ensureCollection(int $size): bool
    {
        $url = $this->retriever->qdrantUrl() . '/collections/' . rawurlencode(self::collection());
        try {
            if (Http::timeout(15)->get($url)->successful()) {
                return true;
            }

            return Http::timeout(15)->put($url, ['vectors' => ['size' => $size, 'distance' => 'Cosine']])->successful();
        } catch (\Throwable $e) {
            Log::warning('[chatbot] passage collection check failed: ' . $e->getMessage());

            return false;
        }
    }

    private function qdrant(string $method, string $path, array $body): bool
    {
        try {
            return Http::timeout(30)->{$method}($this->retriever->qdrantUrl() . '/collections/' . rawurlencode(self::collection()) . $path, $body)->successful();
        } catch (\Throwable $e) {
            Log::warning('[chatbot] Qdrant passage write failed: ' . $e->getMessage());

            return false;
        }
    }
}
