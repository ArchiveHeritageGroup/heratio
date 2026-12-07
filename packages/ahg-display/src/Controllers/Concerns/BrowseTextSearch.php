<?php

/**
 * BrowseTextSearch - GLAM browse text search: alphabetic sort and paging, cached counts, text-match id resolution (Elasticsearch, full-text, scan), search correction and sector search clauses
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgDisplay\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use AhgDisplay\Services\TitleSortService;

/**
 * GLAM browse text search: alphabetic sort and paging, cached counts, text-match id resolution (Elasticsearch, full-text, scan), search correction and sector search clauses
 *
 * Split out of DisplayController with no change in behaviour; the properties and constants these
 * methods use stay on the class.
 */
trait BrowseTextSearch
{
    /**
     * Check if FULLTEXT indexes are available on information_object_i18n.
     * Cached per request (static property).
     */
    protected function isFulltextAvailable(): bool
    {
        if (self::$fulltextAvailable !== null) {
            return self::$fulltextAvailable;
        }

        try {
            $result = DB::select("SHOW INDEX FROM information_object_i18n WHERE Key_name = 'ft_ioi_title'");
            self::$fulltextAvailable = !empty($result);
        } catch (\Exception $e) {
            self::$fulltextAvailable = false;
        }

        return self::$fulltextAvailable;
    }

    /**
     * Order a browse query alphabetically by title.
     *
     * information_object_i18n.title is varchar(1024) and its only covering
     * index stores a 191-char PREFIX; MySQL cannot use a prefix index to
     * satisfy an ORDER BY, so sorting off the base column filesorts the whole
     * 454,393-row table on every page - about 5-10s, essentially the entire
     * cost of browse. The sidecar holds the same value already resolved for
     * culture and truncated to a width that IS fully indexable, so ordering by
     * it is an index scan.
     *
     * Falls back to the base column whenever the sidecar is missing or not yet
     * populated, so behaviour is always correct - only the speed differs.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    protected function applyAlphabeticSort($query, string $safeSortDir, string $culture): void
    {
        // io.id breaks ties so paging stays stable. Duplicate titles are common
        // in real catalogues - atom.theahg.co.za has long runs of identically
        // named scans such as "1006_49.pdf" - and without a tiebreaker their
        // relative order is whatever the plan happens to emit, so a LIMIT/OFFSET
        // boundary landing inside a tied run can show a record on two
        // consecutive pages or skip it entirely.
        $query->orderBy('i18n.title', $safeSortDir)->orderBy('io.id', $safeSortDir);
    }

    /**
     * Run a browse count, memoised for a short window.
     *
     * The two counts on a browse page were the entire remaining cost once the
     * sorts were fixed: 3,951ms for the result total and 2,089ms for the
     * digital-object total, against ~3ms for everything else on the page. Both
     * scan the full 454,393-row table, and neither can stop early the way a
     * LIMITed result query can.
     *
     * The key is derived from the query's own SQL and bindings rather than from
     * a hand-listed set of filter properties. There are 30-odd filter fields and
     * applyFilters() also branches on authentication, so an enumerated key would
     * be one forgotten field away from serving a guest a count computed for an
     * editor. SQL + bindings cannot drift out of step with the query they came
     * from, and a new filter is covered the day it is added.
     *
     * TTL is deliberately short and operator-tunable. A count that lags a newly
     * published record by a few minutes is a cosmetic total on a page whose
     * result list is always live; set ahg_display_count_cache_ttl to 0 to
     * compute every time.
     *
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    protected function cachedCount($query): int
    {
        $ttl = \AhgCore\Services\AhgSettingsService::getInt('ahg_display_count_cache_ttl', 300);
        // A crawler's total is counted but not saved (see getLiveFacet).
        if ($ttl <= 0 || \AhgCore\Services\DeliveryLog::isCrawler()) {
            return (int) $query->count();
        }

        $key = 'ahg_display:count:'.md5($query->toSql().'|'.serialize($query->getBindings()));

        try {
            return (int) Cache::remember($key, $ttl, fn () => (int) $query->count());
        } catch (\Throwable $e) {
            // Cache store unavailable / unwritable - correctness before speed.
            return (int) $query->count();
        }
    }

    /**
     * Which sidecar column, if any, can serve this sort token?
     *
     * Only the two text sorts need it - both order by a varchar(1024) that
     * cannot be ordered by index (title has a prefix-only index, identifier has
     * none at all). date/lastUpdated/relevance already sort on io.id, and
     * startdate/enddate aggregate over `event`, so all of those stay on the
     * ordinary path. Anything unrecognised falls through the switch's
     * `default:` to the title sort, so it maps to title_sort here too.
     */
    protected function sidecarSortColumn(string $sort): ?string
    {
        return match ($sort) {
            'identifier', 'refcode' => 'identifier_sort',
            // date/lastUpdated order by io.id, which is indexed - but the
            // JOINed query still cannot use it, because the published EXISTS
            // becomes a semi-join that drives from `status` and forces a sort
            // anyway (~8.5s on atom.theahg.co.za). Routing it through the same
            // single-table id-first query answers it off the sidecar's primary
            // key instead: 2ms. ts.object_id IS io.id, so the order is the same.
            'date', 'lastUpdated' => 'object_id',
            // The date sorts order by MIN(event.start_date) / MAX(event.end_date).
            // The sidecar stores those aggregates precomputed, so the join to
            // `event` and the GROUP BY over every selected column both go away.
            'startdate' => 'start_date_sort',
            'enddate' => 'end_date_sort',
            // relevance layers a CASE expression over the matched text, which
            // does not reduce to a sidecar column - but that CASE only exists
            // when there IS a query. With no query relevance is nothing more
            // than io.id desc, identical to lastUpdated, so it can take the
            // fast path (17.5s -> ~7s) whenever no text filter is set.
            'relevance' => $this->queryFilter ? null : 'object_id',
            default => 'title_sort',
        };
    }

    /**
     * Fetch one page of ids in title order, driving off the sort sidecar.
     *
     * WHY IT IS SHAPED LIKE THIS. The sidecar's index is only usable for
     * ordering when the sidecar is the ONLY table in the FROM clause. Join
     * information_object to it - even INNER, even with JOIN_PREFIX /
     * NO_SEMIJOIN hints or semijoin=off - and MySQL converts the published
     * EXISTS into a semi-join, drives from `status`, and falls back to
     * "Using temporary; Using filesort", which is exactly the ~9.2s cost the
     * sidecar was meant to remove. Measured on atom.theahg.co.za: joined
     * 9,751ms vs base column 9,234ms, i.e. no gain at all.
     *
     * Keeping information_object inside a correlated EXISTS instead leaves the
     * outer query single-table, so the plan becomes "Backward index scan; Using
     * index" and stops as soon as it has $limit matches: 2ms for page 1 and
     * 60ms at offset 5000. applyFilters() only ever adds where-clauses against
     * io.*, never joins, so the whole filter set travels into the subquery
     * unchanged and the page is identical to the one the old ORDER BY produced.
     *
     * Returns null to mean "fall back to the ordinary path" - never an empty
     * array, which is a legitimate no-results answer.
     *
     * @return array<int,int>|null
     */
    protected function alphabeticIdPage(string $culture, string $safeSortDir, int $page, int $limit, string $column = 'title_sort'): ?array
    {
        if (! TitleSortService::available($column)) {
            return null;
        }

        try {
            return DB::table('information_object_title_sort as ts')
                ->where('ts.culture', $culture)
                ->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('information_object as io')
                        // applyFilters() filters on doc.object_type for the
                        // sector/type filter, so with a type filter the subquery
                        // has to carry the same join the main and count queries
                        // do. Without it the filter throws, the catch below
                        // swallows it, and the page silently reverts to the slow
                        // path. Any future alias applyFilters() reaches for must
                        // be added here too. With no type filter the join is left
                        // out, as in the count: it makes MySQL materialise the
                        // whole subquery - 3,140ms versus 10ms for the first page
                        // of an unfiltered visitor browse at ANC (454,392 records).
                        ->when($this->typeFilter, fn ($q) => $q->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id'))
                        ->whereColumn('io.id', 'ts.object_id')
                        ->where('io.id', '>', 1);
                    // Same filters as the main query - including the published
                    // gate and the #1388 cultural-protocol exclusions.
                    $this->applyFilters($sub);
                })
                // Both keys in the same direction: a mixed DESC/ASC pair cannot
                // be served by a single-direction index and reintroduces the sort.
                // When object_id IS the sort key there is nothing left to tie
                // on, so it is not repeated.
                ->orderBy('ts.'.$column, $safeSortDir)
                ->when($column !== 'object_id', fn ($q) => $q->orderBy('ts.object_id', $safeSortDir))
                ->offset(($page - 1) * $limit)
                ->limit($limit)
                ->pluck('ts.object_id')
                ->map(fn ($v) => (int) $v)
                ->all();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Resolve a text search to a concrete set of information_object ids.
     *
     * WHY THIS EXISTS. The LIKE branch of applyTextSearchFilter() attaches ~9
     * correlated EXISTS subqueries to the browse query. Correlated means they
     * are re-evaluated per candidate row of a 454,393-row information_object,
     * and the browse page runs that same predicate EIGHT times over - once for
     * the result page, once for the count, and once per sidebar facet. On
     * atom.theahg.co.za `?query=apartheid` cost ~13-15s per execution, ~100s
     * total, and 502'd at nginx's proxy timeout.
     *
     * Run uncorrelated instead and the same work is trivial: each branch is one
     * flat scan of its own (much smaller) table, and the union is the answer.
     * Measured on that query: 1,126ms to resolve, yielding 155 ids - after
     * which all eight downstream queries filter on an indexed primary key.
     *
     * Returns null when the caller should keep the old correlated path: the
     * match set is too wide to inline safely (MySQL caps a prepared statement
     * at 65,535 placeholders, and past a certain width the id list stops being
     * cheaper than the scan), or a scan failed. With FULLTEXT, the MATCH
     * clauses are scans of their own. Null means "fall back", NOT "no matches" - an empty array
     * is the real no-matches answer and must still filter everything out.
     *
     * @param  array|string  $searchTerms
     * @return array<int,int>|null
     */
    protected function resolveTextMatchIds($searchTerms): ?array
    {
        $terms = array_filter(array_map('strval', (array) $searchTerms), fn ($t) => trim($t) !== '');
        if (empty($terms)) {
            return null;
        }

        $cacheKey = implode("\x00", $terms);
        if (array_key_exists($cacheKey, self::$textMatchIdCache)) {
            return self::$textMatchIdCache[$cacheKey];
        }

        // Visitors share the resolved ids across requests - paging, facet clicks
        // and repeat searches - for the count cache's TTL: the scans cost about
        // 1 s at ANC (454,392 records). Staff always resolve fresh, so a record
        // they have just edited is found. The ids are taken before the
        // publication, tenant and protocol filters, which still apply
        // downstream, so sharing them shows a visitor nothing extra.
        $ttl = $this->isAuthenticated || \AhgCore\Services\DeliveryLog::isCrawler() ? 0 : \AhgCore\Services\AhgSettingsService::getInt('ahg_display_count_cache_ttl', 300);
        if ($ttl > 0) {
            try {
                return self::$textMatchIdCache[$cacheKey] = Cache::remember('ahg_display:textids:'.md5($cacheKey.'|es'.(int) $this->searchUsesEs()), $ttl, fn () => $this->scanTextMatchIds($terms));
            } catch (\Throwable $e) {
                // Cache store unavailable - fall through to a fresh scan.
            }
        }

        return self::$textMatchIdCache[$cacheKey] = $this->scanTextMatchIds($terms);
    }

    /**
     * heratio#1583: what to do when the search box finds nothing.
     *
     * Index path: the phrase suggester gives the did-you-mean, and the search
     * is re-run with every word fuzzy (fuzziness AUTO); its results are shown
     * under "Showing close matches for ...". Database path, or the index
     * cannot answer: the cached vocabulary of published, disclosable words
     * corrects each misspelt word; the corrected query is run through the same
     * filters and, when it finds records, shown under "Showing results for X -
     * search instead for Y" (ahg_display_search_autocorrect, default on);
     * otherwise it is offered as a link.
     *
     * Skipped for ?noCorrect=1, semantic searches, and when
     * ahg_display_search_correction is off.
     *
     * @return array{didYouMean: ?string, correctedQuery: ?string, closeMatchesFor: ?string}
     */
    protected function searchCorrection(Request $request, string $culture): array
    {
        $out = ['didYouMean' => null, 'correctedQuery' => null, 'closeMatchesFor' => null];
        $this->fuzzyMatchIds = null;
        if (! $this->queryFilter || $this->queryFilterTerms || $this->semanticIds || $request->boolean('noCorrect')
            || ! \AhgCore\Services\AhgSettingsService::getBool('ahg_display_search_correction', true)
            || $this->searchTotal() > 0) {
            return $out;
        }
        $original = $this->queryFilter;

        if ($this->searchUsesEs()) {
            $es = app(\AhgSearch\Services\ElasticsearchService::class);
            $ids = $es->fuzzyMatchingIoIds($original, $culture, self::ES_MATCH_LIMIT);
            if ($ids !== null) {
                $restricted = $this->viewerIsStaff() ? [] : app(\AhgCore\Services\DisclosureGate::class)->restrictedIds(); // tenant: browseSuggestion() adds it
                $out['didYouMean'] = $es->browseSuggestion($original, $restricted);
                if ($ids) {
                    $this->fuzzyMatchIds = $ids;
                    if ($this->searchTotal() > 0) {
                        $out['closeMatchesFor'] = $original;

                        return $out;
                    }
                    $this->fuzzyMatchIds = null;
                }

                return $out;
            }
            // The index cannot answer: the search itself fell back to the
            // database scans, so the correction does too.
        }

        $suggestion = app(\AhgDisplay\Services\SearchVocabularyService::class)->correct($original, $culture);
        if ($suggestion === null || mb_strtolower($suggestion) === mb_strtolower($original)) {
            return $out;
        }
        if (\AhgCore\Services\AhgSettingsService::getBool('ahg_display_search_autocorrect', true)) {
            $this->queryFilter = $suggestion;
            if ($this->searchTotal() > 0) {
                $out['correctedQuery'] = $suggestion;

                return $out;
            }
            $this->queryFilter = $original;
        }
        $out['didYouMean'] = $suggestion;

        return $out;
    }

    /**
     * The result count for the current filters, through the count cache, so
     * the browse count that follows with the same filters is a cache hit.
     */
    protected function searchTotal(): int
    {
        $q = DB::table('information_object as io')->where('io.id', '>', 1);
        if ($this->typeFilter) {
            $q->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id');
        }
        $this->applyFilters($q);

        return $this->cachedCount($q);
    }

    /**
     * Does the search box go to Elasticsearch (#1575)? Off by default: the
     * index must be complete and current first, or the box under-matches.
     */
    protected function searchUsesEs(): bool
    {
        return self::$searchEs ??= \AhgCore\Services\AhgSettingsService::getBool('ahg_display_search_es', false);
    }

    /**
     * A search term made safe for MATCH ... IN NATURAL LANGUAGE MODE: boolean
     * operators and wildcards the parser rejects (e.g. a bare '*') removed.
     */
    protected static function fulltextTerm(string $s): string
    {
        return trim(preg_replace('/[\+\-><\(\)~\*"@]+/', ' ', $s));
    }

    /**
     * The scans behind resolveTextMatchIds(): int[] of matching ids, or null
     * to use the correlated path.
     *
     * @param  array<int,string>  $terms
     * @return array<int,int>|null
     */
    protected function scanTextMatchIds(array $terms): ?array
    {
        $sectorTables = $this->getSectorSearchTables();
        $ids = [];

        try {
            foreach ($terms as $term) {
                $like = '%'.\AhgCore\Support\EscapeQueriesHelper::escapeForLike($term).'%';

                $collect = function ($rows) use (&$ids) {
                    foreach ($rows as $r) {
                        if ($r->id !== null) {
                            $ids[(int) $r->id] = true;
                        }
                    }
                    return count($ids) > self::TEXT_MATCH_ID_CAP;
                };

                // #1575: with ahg_display_search_es on, Elasticsearch answers the
                // title / description / creator part - whole words, quoted
                // phrases, proximity, AND/OR/NOT - best match first, so its ids
                // lead the set. The identifier, sector and authority scans below
                // still run. ES down, or more than ES_MATCH_LIMIT hits: the
                // substring scans, as before.
                $esIds = $this->searchUsesEs()
                    ? app(\AhgSearch\Services\ElasticsearchService::class)->matchingIoIds((string) $term, app()->getLocale(), self::ES_MATCH_LIMIT)
                    : null;
                if ($esIds !== null) {
                    foreach ($esIds as $esId) {
                        $ids[$esId] = true;
                    }
                } else {
                    // Mirrors applyTextSearchFilter()'s own title/scope pair.
                    if ($collect(DB::table('information_object_i18n')->select('id')
                        ->where(fn ($w) => $w->where('title', 'like', $like)
                            ->orWhere('scope_and_content', 'like', $like))->get())) {
                        return null;
                    }
                    // Mirrors the FULLTEXT branch: MATCH on either column also counts.
                    // One query per column, so each can use its own FULLTEXT index.
                    $ft = self::fulltextTerm($term);
                    if ($ft !== '' && $this->isFulltextAvailable()) {
                        foreach (['title', 'scope_and_content'] as $col) {
                            if ($collect(DB::table('information_object_i18n')->select('id')
                                ->whereRaw("MATCH($col) AGAINST(? IN NATURAL LANGUAGE MODE)", [$ft])->get())) {
                                return null;
                            }
                        }
                    }
                }
                // heratio#1763: the text inside the records' files (OCR,
                // transcripts, captions) lives only in the search index. With
                // the index answering above it is already included; otherwise
                // ask the index for the file text alone. Index down: skipped.
                if ($esIds === null) {
                    foreach (app(\AhgSearch\Services\ElasticsearchService::class)->transcriptMatchIds((string) $term, self::ES_MATCH_LIMIT) ?? [] as $tid) {
                        $ids[$tid] = true;
                    }
                }

                if ($collect(DB::table('information_object')->select('id')
                    ->where('identifier', 'like', $like)->get())) {
                    return null;
                }

                // Mirrors applySectorSearchClauses(), table-for-table and
                // column-for-column, gated on the same existence check.
                if (in_array('dam_iptc_metadata', $sectorTables)) {
                    if ($collect(DB::table('dam_iptc_metadata')->select('object_id as id')
                        ->where(fn ($w) => $w->where('creator', 'like', $like)
                            ->orWhere('headline', 'like', $like)
                            ->orWhere('caption', 'like', $like)
                            ->orWhere('keywords', 'like', $like))->get())) {
                        return null;
                    }
                }
                if (in_array('museum_metadata', $sectorTables)) {
                    if ($collect(DB::table('museum_metadata')->select('object_id as id')
                        ->where(fn ($w) => $w->where('creator_identity', 'like', $like)
                            ->orWhere('materials', 'like', $like)
                            ->orWhere('techniques', 'like', $like)
                            ->orWhere('classification', 'like', $like)
                            ->orWhere('inscription', 'like', $like))->get())) {
                        return null;
                    }
                }
                if (in_array('gallery_artist', $sectorTables)) {
                    if ($collect(DB::table('event')
                        ->join('gallery_artist', 'gallery_artist.actor_id', '=', 'event.actor_id')
                        ->select('event.object_id as id')
                        ->where(fn ($w) => $w->where('gallery_artist.display_name', 'like', $like)
                            ->orWhere('gallery_artist.medium_specialty', 'like', $like)
                            ->orWhere('gallery_artist.movement_style', 'like', $like))->get())) {
                        return null;
                    }
                }
                if (in_array('library_item', $sectorTables)) {
                    if ($collect(DB::table('library_item')->select('information_object_id as id')
                        ->where(fn ($w) => $w->where('isbn', 'like', $like)
                            ->orWhere('call_number', 'like', $like)
                            ->orWhere('series_title', 'like', $like)
                            ->orWhere('summary', 'like', $like)
                            ->orWhere('contents_note', 'like', $like))->get())) {
                        return null;
                    }
                }
                if (in_array('library_item_creator', $sectorTables)) {
                    if ($collect(DB::table('library_item_creator')
                        ->join('library_item', 'library_item.id', '=', 'library_item_creator.library_item_id')
                        ->select('library_item.information_object_id as id')
                        ->where('library_item_creator.name', 'like', $like)->get())) {
                        return null;
                    }
                }
                // Authority records - unconditional, matching the clause builder.
                if ($collect(DB::table('event')
                    ->join('actor_i18n', 'actor_i18n.id', '=', 'event.actor_id')
                    ->select('event.object_id as id')
                    ->where('actor_i18n.authorized_form_of_name', 'like', $like)->get())) {
                    return null;
                }
            }
        } catch (\Exception $e) {
            // Any hiccup (missing column on an older schema, transient re-prepare)
            // falls back to the correlated path rather than silently under-matching.
            return null;
        }

        return array_map('intval', array_keys($ids));
    }

    /**
     * Apply text search filter with FULLTEXT (if available) or LIKE fallback.
     * Supports both single-term and semantic (multi-term OR) search.
     *
     * @param \Illuminate\Database\Query\Builder $query
     * @param array|string $searchTerms Search terms (array for semantic, string for normal)
     */
    protected function applyTextSearchFilter($query, $searchTerms): void
    {
        $useFulltext = $this->isFulltextAvailable();
        $sectorTables = $this->getSectorSearchTables();

        // Pre-resolved id set: same matches, but the ~9 correlated subqueries
        // run once as flat scans instead of once per row per facet. With
        // FULLTEXT the MATCH clauses join the scans (the clauses below only
        // filter, they never rank), so FULLTEXT installs get the same speed-up:
        // a dev search went from about 10 s to about 1 s.
        $matchIds = $this->resolveTextMatchIds($searchTerms);
        if ($matchIds !== null) {
            // An empty set is a real answer - it must exclude everything.
            $query->whereIn('io.id', $matchIds);

            return;
        }

        // Sanitize FULLTEXT-bound terms: strip boolean-mode operators and wildcards
        // that MySQL's NATURAL LANGUAGE parser rejects (e.g. bare '*').
        $ftSanitize = static fn (string $s): string => self::fulltextTerm($s);

        // #111: escape LIKE wildcards (% _) when escape_queries is on so a
        // pasted value like "100% complete" matches literally instead of
        // collapsing into a match-all-after-100 wildcard. When the operator
        // turns escape_queries off, the helper passes the raw term through
        // and power users can wildcard-search via LIKE.
        $likeEscape = static fn (string $s): string => \AhgCore\Support\EscapeQueriesHelper::escapeForLike($s);

        if (is_array($searchTerms)) {
            // Semantic search: OR between all terms
            $query->where(function ($qb) use ($searchTerms, $useFulltext, $sectorTables, $ftSanitize, $likeEscape) {
                foreach ($searchTerms as $term) {
                    $q = '%' . $likeEscape((string) $term) . '%';
                    $ftTerm = $ftSanitize((string) $term);
                    $qb->orWhere(function ($inner) use ($q, $term, $ftTerm, $useFulltext, $sectorTables) {
                        if ($useFulltext && $ftTerm !== '') {
                            $inner->whereExists(function ($sub) use ($ftTerm, $q) {
                                $sub->select(DB::raw(1))
                                    ->from('information_object_i18n as ioi')
                                    ->whereRaw('ioi.id = io.id')
                                    ->where(function ($w) use ($ftTerm, $q) {
                                        $w->whereRaw('MATCH(ioi.title) AGAINST(? IN NATURAL LANGUAGE MODE)', [$ftTerm])
                                            ->orWhereRaw('MATCH(ioi.scope_and_content) AGAINST(? IN NATURAL LANGUAGE MODE)', [$ftTerm])
                                            ->orWhere('ioi.title', 'like', $q)
                                            ->orWhere('ioi.scope_and_content', 'like', $q);
                                    });
                            })->orWhere('io.identifier', 'like', $q);
                        } else {
                            $inner->whereExists(function ($sub) use ($q) {
                                $sub->select(DB::raw(1))
                                    ->from('information_object_i18n as ioi')
                                    ->whereRaw('ioi.id = io.id')
                                    ->where(function ($w) use ($q) {
                                        $w->where('ioi.title', 'like', $q)
                                            ->orWhere('ioi.scope_and_content', 'like', $q);
                                    });
                            })->orWhere('io.identifier', 'like', $q);
                        }
                        $this->applySectorSearchClauses($inner, $q, $sectorTables);
                    });
                }
            });
        } else {
            // Normal search: single term
            $q = '%' . $likeEscape((string) $searchTerms) . '%';
            $ftTerm = $ftSanitize((string) $searchTerms);
            if ($useFulltext && $ftTerm !== '') {
                $query->where(function ($qb) use ($q, $ftTerm, $sectorTables) {
                    $qb->whereExists(function ($sub) use ($ftTerm, $q) {
                        $sub->select(DB::raw(1))
                            ->from('information_object_i18n as ioi')
                            ->whereRaw('ioi.id = io.id')
                            ->where(function ($w) use ($ftTerm, $q) {
                                $w->whereRaw('MATCH(ioi.title) AGAINST(? IN NATURAL LANGUAGE MODE)', [$ftTerm])
                                    ->orWhereRaw('MATCH(ioi.scope_and_content) AGAINST(? IN NATURAL LANGUAGE MODE)', [$ftTerm])
                                    ->orWhere('ioi.title', 'like', $q)
                                    ->orWhere('ioi.scope_and_content', 'like', $q);
                            });
                    })->orWhere('io.identifier', 'like', $q);
                    $this->applySectorSearchClauses($qb, $q, $sectorTables);
                });
            } else {
                $query->where(function ($qb) use ($q, $sectorTables) {
                    $qb->whereExists(function ($sub) use ($q) {
                        $sub->select(DB::raw(1))
                            ->from('information_object_i18n as ioi')
                            ->whereRaw('ioi.id = io.id')
                            ->where(function ($w) use ($q) {
                                $w->where('ioi.title', 'like', $q)
                                    ->orWhere('ioi.scope_and_content', 'like', $q);
                            });
                    })->orWhere('io.identifier', 'like', $q);
                    $this->applySectorSearchClauses($qb, $q, $sectorTables);
                });
            }
        }
    }

    /**
     * Get list of sector-specific tables that exist in the database.
     * Cached per request.
     */
    protected function getSectorSearchTables(): array
    {
        if (self::$sectorSearchTables !== null) {
            return self::$sectorSearchTables;
        }

        self::$sectorSearchTables = [];
        $candidates = ['dam_iptc_metadata', 'museum_metadata', 'gallery_artist', 'library_item', 'library_item_creator'];

        foreach ($candidates as $table) {
            try {
                DB::select("SELECT 1 FROM `{$table}` LIMIT 1");
                self::$sectorSearchTables[] = $table;
            } catch (\Exception $e) {
                // Table doesn't exist - skip
            }
        }

        return self::$sectorSearchTables;
    }

    /**
     * Add sector-specific search clauses (DAM, Museum, Gallery).
     * Only adds clauses for sector tables that exist in the database.
     */
    protected function applySectorSearchClauses($qb, string $likePattern, array $sectorTables): void
    {
        // DAM: search creator, headline, caption, keywords
        if (in_array('dam_iptc_metadata', $sectorTables)) {
            $qb->orWhereExists(function ($sub) use ($likePattern) {
                $sub->select(DB::raw(1))
                    ->from('dam_iptc_metadata as dim')
                    ->whereRaw('dim.object_id = io.id')
                    ->where(function ($w) use ($likePattern) {
                        $w->where('dim.creator', 'like', $likePattern)
                            ->orWhere('dim.headline', 'like', $likePattern)
                            ->orWhere('dim.caption', 'like', $likePattern)
                            ->orWhere('dim.keywords', 'like', $likePattern);
                    });
            });
        }

        // Museum: search creator_identity, materials, techniques, classification, inscription
        if (in_array('museum_metadata', $sectorTables)) {
            $qb->orWhereExists(function ($sub) use ($likePattern) {
                $sub->select(DB::raw(1))
                    ->from('museum_metadata as mm')
                    ->whereRaw('mm.object_id = io.id')
                    ->where(function ($w) use ($likePattern) {
                        $w->where('mm.creator_identity', 'like', $likePattern)
                            ->orWhere('mm.materials', 'like', $likePattern)
                            ->orWhere('mm.techniques', 'like', $likePattern)
                            ->orWhere('mm.classification', 'like', $likePattern)
                            ->orWhere('mm.inscription', 'like', $likePattern);
                    });
            });
        }

        // Gallery: search artist display_name, medium_specialty, movement_style via event->actor
        if (in_array('gallery_artist', $sectorTables)) {
            $qb->orWhereExists(function ($sub) use ($likePattern) {
                $sub->select(DB::raw(1))
                    ->from('event as ev_ga')
                    ->join('gallery_artist as ga', 'ga.actor_id', '=', 'ev_ga.actor_id')
                    ->whereRaw('ev_ga.object_id = io.id')
                    ->where(function ($w) use ($likePattern) {
                        $w->where('ga.display_name', 'like', $likePattern)
                            ->orWhere('ga.medium_specialty', 'like', $likePattern)
                            ->orWhere('ga.movement_style', 'like', $likePattern);
                    });
            });
        }

        // Library: search ISBN, call_number, series_title, summary, contents_note
        // on the per-IO library_item row.
        if (in_array('library_item', $sectorTables)) {
            $qb->orWhereExists(function ($sub) use ($likePattern) {
                $sub->select(DB::raw(1))
                    ->from('library_item as li')
                    ->whereRaw('li.information_object_id = io.id')
                    ->where(function ($w) use ($likePattern) {
                        $w->where('li.isbn', 'like', $likePattern)
                            ->orWhere('li.call_number', 'like', $likePattern)
                            ->orWhere('li.series_title', 'like', $likePattern)
                            ->orWhere('li.summary', 'like', $likePattern)
                            ->orWhere('li.contents_note', 'like', $likePattern);
                    });
            });
        }

        // Library creators: search the raw author name (covers rows where
        // resolveOrCreateActor has not run yet so actor_id is still NULL).
        if (in_array('library_item_creator', $sectorTables)) {
            $qb->orWhereExists(function ($sub) use ($likePattern) {
                $sub->select(DB::raw(1))
                    ->from('library_item_creator as lic')
                    ->join('library_item as li2', 'li2.id', '=', 'lic.library_item_id')
                    ->whereRaw('li2.information_object_id = io.id')
                    ->where('lic.name', 'like', $likePattern);
            });
        }

        // Authority records: search actor_i18n.authorized_form_of_name for any
        // IO whose `event` row links to a matching actor. Catches author/creator
        // searches across all sectors (not just library), so "Nelson Mandela"
        // finds the autobiography even though no library_item.title contains it.
        $qb->orWhereExists(function ($sub) use ($likePattern) {
            $sub->select(DB::raw(1))
                ->from('event as ev_act')
                ->join('actor_i18n as ai_act', 'ai_act.id', '=', 'ev_act.actor_id')
                ->whereRaw('ev_act.object_id = io.id')
                ->where('ai_act.authorized_form_of_name', 'like', $likePattern);
        });
    }
}
