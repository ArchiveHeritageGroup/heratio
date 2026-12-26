<?php

/**
 * heratio#1852 - cross-language search for the GLAM browse.
 *
 * Opt-in per search (?crossLanguage=1): the query is translated through the
 * AHG AI gateway from the searcher's language (?queryLang=, else the interface
 * language) into the languages the catalogue's descriptions are written in,
 * and the browse searches the original and every translation together (the
 * same OR-match the Semantic switch uses, so Elasticsearch and the database
 * path both take it). Names in the query are not translated. A pair the
 * gateway cannot serve is reported, never quietly replaced by English.
 *
 * The browse calls expandTerms() once; the results page reads state() and
 * viaTranslation() to say which matches came through translation.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTranslation\Services\CrossLanguage;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CrossLanguageSearchService
{
    /** How many description languages a query is translated into. */
    private const MAX_TARGETS = 3;

    /** @var array{query:string,lang:string,translations:array<string,string>,problems:array<string,string>,names:list<string>}|null */
    private ?array $state = null;

    public function __construct(private ShieldedTranslator $translator)
    {
    }

    /**
     * The browse hook. Returns the terms to OR-match: the existing terms (or
     * the query) plus its translations; unchanged when the switch is off.
     *
     * @param  list<string>|null  $terms
     * @return list<string>|null
     */
    public function expandTerms(Request $request, ?string $query, ?array $terms): ?array
    {
        $this->state = null;
        if ($query === null || trim($query) === '' || ! $request->boolean('crossLanguage')) {
            return $terms;
        }
        $lang = (string) ($request->input('queryLang') ?: app()->getLocale());
        $this->state = $this->expand($query, preg_match('/^[A-Za-z]{2,3}([_-][A-Za-z]{2})?$/', $lang) ? $lang : app()->getLocale());
        if (! $this->state['translations']) {
            return $terms;
        }

        $bag = [];
        foreach (array_merge($terms ?: [$query], array_values($this->state['translations'])) as $t) {
            $bag[mb_strtolower(trim($t))] ??= $t;
        }

        return array_values($bag);
    }

    /**
     * Translate a query into the catalogue's description languages.
     *
     * @return array{query:string,lang:string,translations:array<string,string>,problems:array<string,string>,names:list<string>}
     */
    public function expand(string $query, string $queryLang): array
    {
        $lang = LanguageLabel::base($queryLang);
        $names = $this->translator->shield()->namesInQuery($query);
        $translations = [];
        $problems = [];
        foreach ($this->targetCultures($lang) as $target) {
            $r = $this->translator->translate($query, $lang, $target, $names);
            if (! $r['ok']) {
                $problems[$target] = (string) $r['reason'];
            } elseif (mb_strtolower(trim((string) $r['text'])) !== mb_strtolower(trim($query))) {
                $translations[$target] = trim((string) $r['text']);
            }
        }

        return ['query' => $query, 'lang' => $lang, 'translations' => $translations, 'problems' => $problems, 'names' => $names];
    }

    /** @return array{query:string,lang:string,translations:array<string,string>,problems:array<string,string>,names:list<string>}|null */
    public function state(): ?array
    {
        return $this->state;
    }

    /**
     * The languages descriptions are written in, most used first, without
     * the searcher's own.
     *
     * @return list<string>
     */
    public function targetCultures(string $exclude): array
    {
        $counts = Cache::remember('ahg_translation:description_cultures', 3600, function () {
            $out = [];
            foreach (DB::table('information_object_i18n')->select('culture', DB::raw('COUNT(*) AS n'))->groupBy('culture')->get() as $row) {
                $base = LanguageLabel::base((string) $row->culture);
                $out[$base] = ($out[$base] ?? 0) + (int) $row->n;
            }
            arsort($out);

            return $out;
        });
        unset($counts[LanguageLabel::base($exclude)]);

        return array_slice(array_keys($counts), 0, self::MAX_TARGETS);
    }

    /**
     * Which of these results matched only through a translated form of the
     * query (every word of a translation in the title, description or
     * identifier, and not every word of the original).
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function viaTranslation(array $ids): array
    {
        if (! $this->state || ! $this->state['translations'] || ! $ids) {
            return [];
        }
        $original = $this->matching($ids, [$this->state['query']]);
        $translated = $this->matching($ids, array_values($this->state['translations']));

        return array_values(array_diff($translated, $original));
    }

    /**
     * @param  list<int>  $ids
     * @param  list<string>  $terms
     * @return list<int>
     */
    private function matching(array $ids, array $terms): array
    {
        $found = [];
        foreach ($terms as $term) {
            $words = array_filter(preg_split('/\s+/u', trim(str_replace(['"', '*'], ' ', $term))) ?: [], fn ($w) => $w !== '');
            if (! $words) {
                continue;
            }
            $q = DB::table('information_object_i18n as i')->join('information_object as io', 'io.id', '=', 'i.id')
                ->whereIn('i.id', $ids)->select('i.id');
            foreach ($words as $w) {
                $like = '%'.\AhgCore\Support\EscapeQueriesHelper::escapeForLike($w).'%';
                $q->where(fn ($x) => $x->where('i.title', 'like', $like)->orWhere('i.scope_and_content', 'like', $like)->orWhere('io.identifier', 'like', $like));
            }
            $found = array_merge($found, $q->pluck('i.id')->map(fn ($v) => (int) $v)->all());
        }

        return array_values(array_unique($found));
    }
}
