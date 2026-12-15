<?php

/**
 * HeritageSearchService - Service for Heratio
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



namespace AhgHeritageManage\Services;

use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

/**
 * Heritage Search Service.
 *
 * Provides full-text search across information objects with faceted filtering,
 * pagination, thumbnail resolution, and term match tracking.
 */
class HeritageSearchService
{
    private string $culture = 'en';
    private int $limit = 10;

    public function __construct(?string $culture = null)
    {
        $this->culture = $culture ?? (string) app()->getLocale();
    }

    /**
     * Execute a search query with optional filters and pagination.
     *
     * @param string      $query   The search query string
     * @param array       $filters Associative array of filter_code => [values]
     * @param int         $page    Page number (1-based)
     * @param int         $limit   Results per page
     * @return array      Search results with total, page, pages, results, facets, term_matches, search_id
     */
    public function search(string $query, array $filters = [], int $page = 1, int $limit = 10): array
    {
        $this->limit = max(1, min(100, $limit));
        $page = max(1, $page);

        // Parse query into individual terms
        $terms = $this->parseQueryTerms($query);

        // Build the base query
        $baseQuery = $this->buildBaseQuery();

        // Apply keyword search if query is not empty. The search index finds and
        // ranks the matches; the text match in MySQL is only the fallback for a
        // site without one, since on a large catalogue it runs for minutes.
        $hits = !empty($terms) ? $this->indexHits($query) : null;
        if ($hits !== null) {
            $baseQuery->whereIn('io.id', $hits['ids'] ?: [0]);
        } elseif (!empty($terms)) {
            $baseQuery = $this->applyKeywordSearch($baseQuery, $terms);
        }

        // Apply filters
        $baseQuery = $this->applyFilters($baseQuery, $filters);

        // Get total count via a count query
        $countQuery = clone $baseQuery;
        $total = $countQuery->count();

        // Calculate pagination
        $totalPages = $total > 0 ? (int) ceil($total / $this->limit) : 0;
        $page = min($page, max(1, $totalPages));
        $offset = ($page - 1) * $this->limit;

        // Order and paginate
        if ($hits !== null && $hits['ids'] !== []) {
            // Best match first, in the order the search index ranked them.
            $baseQuery->orderByRaw('FIELD(io.id, ' . implode(',', $hits['ids']) . ')');
        } elseif (!empty($terms)) {
            // Relevance ordering: title matches first, then by updated_at
            $baseQuery->orderByRaw("CASE WHEN ioi.title LIKE ? THEN 0 ELSE 1 END", ['%' . $terms[0] . '%']);
        }
        $baseQuery->orderByDesc('o.updated_at');

        $rows = $baseQuery->offset($offset)->limit($this->limit)->get();

        // Format results
        $results = $this->formatResults($rows);

        // Analyze term matches
        $termMatches = $hits !== null ? $this->indexTermMatches($terms) : $this->analyzeTermMatches($terms, $query);

        // With the search index, facets come from the matching records (at most
        // 2000), which is quick at any catalogue size. Without it they cover every
        // published record, as before.
        $facets = $hits !== null
            ? $this->buildFacets($query, $filters, $hits['ids'])
            : $this->buildFacets($query, $filters);

        return [
            'total'        => $total,
            'page'         => $page,
            'pages'        => $totalPages,
            'results'      => $results,
            'facets'       => $facets,
            'term_matches' => $termMatches,
            'search_id'    => 0,
            'suggestions'  => [],
        ];
    }

    /**
     * Ranked ids for the query from the search index (best 2000), or null when
     * the index cannot answer.
     *
     * @return array{ids: array<int,int>, total: int}|null
     */
    private function indexHits(string $query): ?array
    {
        if (!class_exists(\AhgSearch\Services\ElasticsearchService::class)) {
            return null;
        }
        try {
            return app(\AhgSearch\Services\ElasticsearchService::class)->rankedIoIds($query, $this->culture, 2000);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Which search words match anything, counted by the search index.
     */
    private function indexTermMatches(array $terms): array
    {
        $matches = [];
        foreach ($terms as $term) {
            $count = $this->indexHits($term)['total'] ?? 0;
            $matches[] = ['term' => $term, 'count' => $count, 'matched' => $count > 0];
        }

        return $matches;
    }

    /**
     * Parse a query string into individual search terms.
     */
    private function parseQueryTerms(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        // Extract quoted phrases and individual words
        $terms = [];
        if (preg_match_all('/"([^"]+)"/', $query, $matches)) {
            $terms = array_merge($terms, $matches[1]);
            $query = preg_replace('/"[^"]*"/', '', $query);
        }

        $words = preg_split('/\s+/', trim($query), -1, PREG_SPLIT_NO_EMPTY);
        $terms = array_merge($terms, $words);

        return array_filter($terms, fn ($t) => strlen($t) > 0);
    }

    /**
     * Build the base query with all standard joins.
     */
    private function buildBaseQuery(): \Illuminate\Database\Query\Builder
    {
        return DB::table('information_object as io')
            ->join('object as o', 'io.id', '=', 'o.id')
            ->join('slug as sl', 'io.id', '=', 'sl.object_id')
            ->join('status as pub_status', function ($join) {
                $join->on('io.id', '=', 'pub_status.object_id')
                    ->where('pub_status.type_id', '=', 158);
            })
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->leftJoin('digital_object as do_master', function ($join) {
                $join->on('io.id', '=', 'do_master.object_id')
                    ->where('do_master.usage_id', '=', 140);
            })
            ->leftJoin('digital_object as do_thumb', function ($join) {
                $join->on('do_thumb.parent_id', '=', 'do_master.id')
                    ->where('do_thumb.usage_id', '=', 142);
            })
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as repo_ai', 'io.repository_id', $this->culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as lod_ti', 'io.level_of_description_id', $this->culture))
            ->where('pub_status.status_id', 160) // Published only
            ->where('io.id', '!=', 1)             // Exclude root
            ->tap(fn ($q) => app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($q, 'io.id'))
            ->select(
                'io.id',
                'sl.slug',
                'io.identifier',
                'io.level_of_description_id',
                'io.repository_id',
                I18nFallback::col('ioi', 'title', 'title'),
                I18nFallback::col('ioi', 'scope_and_content', 'scope_and_content'),
                I18nFallback::col('ioi', 'alternate_title', 'alternate_title'),
                I18nFallback::col('ioi', 'archival_history', 'archival_history'),
                I18nFallback::col('ioi', 'arrangement', 'arrangement'),
                DB::raw("(SELECT YEAR(ev.start_date) FROM event ev WHERE ev.object_id = io.id LIMIT 1) as io_start_year"),
                DB::raw("(SELECT YEAR(ev.end_date) FROM event ev WHERE ev.object_id = io.id LIMIT 1) as io_end_year"),
                'do_master.path as image_path',
                'do_master.name as image_name',
                'do_master.mime_type',
                'do_thumb.path as thumb_child_path',
                'do_thumb.name as thumb_child_name',
                I18nFallback::col('repo_ai', 'authorized_form_of_name', 'repository_name'),
                I18nFallback::col('lod_ti', 'name', 'level_of_description'),
                'o.created_at',
                'o.updated_at'
            );
    }

    /**
     * Apply keyword search conditions across multiple i18n columns.
     */
    private function applyKeywordSearch(\Illuminate\Database\Query\Builder $query, array $terms): \Illuminate\Database\Query\Builder
    {
        // OR logic: match ANY term across text columns, taxonomy terms, creator names, and identifier
        $query->where(function ($q) use ($terms) {
            foreach ($terms as $term) {
                $pattern = '%' . addcslashes($term, '%_') . '%';
                $q->orWhere(function ($inner) use ($pattern, $term) {
                    // Text column search
                    $inner->where('ioi.title', 'LIKE', $pattern)
                        ->orWhere('ioi.scope_and_content', 'LIKE', $pattern)
                        ->orWhere('ioi.alternate_title', 'LIKE', $pattern)
                        ->orWhere('ioi.archival_history', 'LIKE', $pattern)
                        ->orWhere('ioi.arrangement', 'LIKE', $pattern)
                        ->orWhere('io.identifier', 'LIKE', $pattern)
                        // Taxonomy term search (subjects, places, genres, etc.)
                        ->orWhereExists(function ($sub) use ($pattern) {
                            $sub->select(DB::raw(1))
                                ->from('object_term_relation as otr_kw')
                                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti_kw', 'otr_kw.term_id', $this->culture, required: true))
                                ->whereColumn('otr_kw.object_id', 'io.id')
                                ->where(I18nFallback::col('ti_kw', 'name'), 'LIKE', $pattern);
                        })
                        // Creator/actor name search
                        ->orWhereExists(function ($sub) use ($pattern) {
                            $sub->select(DB::raw(1))
                                ->from('relation as rel_kw')
                                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai_kw', 'rel_kw.object_id', $this->culture, required: true))
                                ->whereColumn('rel_kw.subject_id', 'io.id')
                                ->where(I18nFallback::col('ai_kw', 'authorized_form_of_name'), 'LIKE', $pattern);
                        });
                });
            }
        });

        return $query;
    }

    /**
     * Apply user-selected filters to the query.
     */
    private function applyFilters(\Illuminate\Database\Query\Builder $query, array $filters): \Illuminate\Database\Query\Builder
    {
        $aliasCounter = 0;

        foreach ($filters as $filterCode => $values) {
            $values = array_filter((array) $values, fn ($v) => $v !== '' && $v !== null);
            if (empty($values)) {
                continue;
            }

            // Filter values are IDs (matching AtoM URL pattern)
            $intValues = array_map('intval', $values);

            switch ($filterCode) {
                case 'place':
                    $alias = 'otr_place_' . $aliasCounter++;

                    $query->join("object_term_relation as {$alias}", 'io.id', '=', "{$alias}.object_id")
                        ->whereIn("{$alias}.term_id", $intValues);
                    break;

                case 'subject':
                    $alias = 'otr_subj_' . $aliasCounter++;

                    $query->join("object_term_relation as {$alias}", 'io.id', '=', "{$alias}.object_id")
                        ->whereIn("{$alias}.term_id", $intValues);
                    break;

                case 'creator':
                    $relAlias = 'rel_creator_' . $aliasCounter++;

                    $query->join("relation as {$relAlias}", 'io.id', '=', "{$relAlias}.subject_id")
                        ->whereIn("{$relAlias}.object_id", $intValues);
                    break;

                case 'collection':
                    $query->whereIn('io.repository_id', $intValues);
                    break;
            }
        }

        return $query;
    }

    /**
     * Format raw database rows into result arrays.
     */
    private function formatResults($rows): array
    {
        $results = [];
        $uploadsPath = config('heratio.uploads_path');

        foreach ($rows as $row) {
            // Resolve thumbnail
            $thumbnail = null;
            if ($row->thumb_child_path && $row->thumb_child_name) {
                $thumbnail = rtrim($row->thumb_child_path, '/') . '/' . $row->thumb_child_name;
            } elseif ($row->image_path && $row->image_name) {
                $candidate = rtrim($row->image_path, '/') . '/' . pathinfo($row->image_name, PATHINFO_FILENAME) . '_142.jpg';
                if (file_exists($uploadsPath . $candidate)) {
                    $thumbnail = $candidate;
                }
            }

            // Build snippet from scope_and_content
            $snippet = '';
            if (!empty($row->scope_and_content)) {
                $plain = strip_tags($row->scope_and_content);
                $snippet = mb_strlen($plain) > 250 ? mb_substr($plain, 0, 250) . '...' : $plain;
            }

            // Determine media type from mime_type
            $mediaType = null;
            if ($row->mime_type) {
                if (str_starts_with($row->mime_type, 'image/')) {
                    $mediaType = 'image';
                } elseif (str_starts_with($row->mime_type, 'video/')) {
                    $mediaType = 'video';
                } elseif (str_starts_with($row->mime_type, 'audio/')) {
                    $mediaType = 'audio';
                } elseif (str_contains($row->mime_type, 'pdf')) {
                    $mediaType = 'document';
                } elseif (str_starts_with($row->mime_type, 'text/')) {
                    $mediaType = 'text';
                } elseif (str_contains($row->mime_type, 'model')) {
                    $mediaType = 'model';
                }
            }

            $results[] = [
                'id'         => $row->id,
                'title'      => $row->title ?? '[Untitled]',
                'slug'       => $row->slug,
                'url'        => url('/' . $row->slug),
                'thumbnail'  => $thumbnail,
                'snippet'    => $snippet,
                'type'       => $row->level_of_description ?? '',
                'date'       => $this->formatDateRange($row->io_start_year ?? null, $row->io_end_year ?? null),
                'collection' => $row->repository_name ?? '',
                'media_type' => $mediaType,
            ];
        }

        return $results;
    }

    /**
     * Format a date range from start/end years like AtoM does.
     */
    private function formatDateRange(?int $startYear, ?int $endYear): string
    {
        if (!$startYear && !$endYear) {
            return '';
        }
        $start = $startYear ?: 0;
        $end = $endYear ?: 0;

        // Format: "2001" or "0001-0030"
        $startStr = str_pad(abs($start), 4, '0', STR_PAD_LEFT);
        $endStr = str_pad(abs($end), 4, '0', STR_PAD_LEFT);

        if ($start === $end || !$end) {
            return $startStr;
        }
        return $startStr . '-' . $endStr;
    }

    /**
     * Analyze which search terms actually matched results in the database.
     */
    private function analyzeTermMatches(array $terms, string $query): array
    {
        if (empty($terms)) {
            return [];
        }

        $matches = [];

        foreach ($terms as $term) {
            $pattern = '%' . addcslashes($term, '%_') . '%';

            // Count how many published IOs match this term
            $count = DB::table('information_object as io')
                ->join('status as pub_status', function ($join) {
                    $join->on('io.id', '=', 'pub_status.object_id')
                        ->where('pub_status.type_id', '=', 158);
                })
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
                ->where('pub_status.status_id', 160)
                ->where('io.id', '!=', 1)
                ->where(function ($q) use ($pattern) {
                    $q->where(I18nFallback::col('ioi', 'title'), 'LIKE', $pattern)
                        ->orWhere(I18nFallback::col('ioi', 'scope_and_content'), 'LIKE', $pattern)
                        ->orWhere(I18nFallback::col('ioi', 'alternate_title'), 'LIKE', $pattern)
                        ->orWhere(I18nFallback::col('ioi', 'archival_history'), 'LIKE', $pattern)
                        ->orWhere(I18nFallback::col('ioi', 'arrangement'), 'LIKE', $pattern)
                        ->orWhere('io.identifier', 'LIKE', $pattern)
                        ->orWhereExists(function ($sub) use ($pattern) {
                            $sub->select(DB::raw(1))
                                ->from('object_term_relation as otr_tm')
                                ->join('term_i18n as ti_tm', 'otr_tm.term_id', '=', 'ti_tm.id')
                                ->whereColumn('otr_tm.object_id', 'io.id')
                                ->where('ti_tm.culture', 'en')
                                ->where('ti_tm.name', 'LIKE', $pattern);
                        })
                        ->orWhereExists(function ($sub) use ($pattern) {
                            $sub->select(DB::raw(1))
                                ->from('relation as rel_tm')
                                ->join('actor_i18n as ai_tm', 'rel_tm.object_id', '=', 'ai_tm.id')
                                ->whereColumn('rel_tm.subject_id', 'io.id')
                                ->where('ai_tm.culture', 'en')
                                ->where('ai_tm.authorized_form_of_name', 'LIKE', $pattern);
                        });
                })
                ->count();

            $matches[] = [
                'term'    => $term,
                'count'   => $count,
                'matched' => $count > 0,
            ];
        }

        return $matches;
    }

    /**
     * Build facets from ALL published items (matches AtoM FilterService behaviour).
     *
     * AtoM computes facets across the entire published corpus, not just search results.
     * This ensures the sidebar always shows all available filter options.
     */
    private function buildFacets(string $query, array $currentFilters, ?array $ids = null): array
    {
        // Get ALL published IO ids for facet computation (matching AtoM), or
        // the published ones among the search matches when they are given.
        $allIds = DB::table('information_object as io')
            ->when($ids !== null, fn ($q) => $q->whereIn('io.id', $ids ?: [0]))
            ->join('status as pub_status', function ($join) {
                $join->on('io.id', '=', 'pub_status.object_id')
                    ->where('pub_status.type_id', '=', 158);
            })
            ->where('pub_status.status_id', 160)
            ->where('io.id', '!=', 1)
            ->pluck('io.id')
            ->toArray();

        if (empty($allIds)) {
            return [
                'place'      => ['label' => 'Place',      'icon' => 'bi-geo-alt',    'code' => 'place',      'show_in_search' => true, 'values' => []],
                'subject'    => ['label' => 'Subject',    'icon' => 'bi-tag',        'code' => 'subject',    'show_in_search' => true, 'values' => []],
                'creator'    => ['label' => 'Creator',    'icon' => 'bi-person',     'code' => 'creator',    'show_in_search' => true, 'values' => []],
                'collection' => ['label' => 'Collection', 'icon' => 'bi-collection', 'code' => 'collection', 'show_in_search' => true, 'values' => []],
            ];
        }

        // Chunk IDs for large result sets
        $idChunks = array_chunk($allIds, 5000);

        // Place facet (taxonomy_id=42)
        $placeFacet = $this->buildTaxonomyFacet($idChunks, 42);

        // Subject facet (taxonomy_id=35)
        $subjectFacet = $this->buildTaxonomyFacet($idChunks, 35);

        // Creator facet (from relation table)
        $creatorFacet = $this->buildCreatorFacet($idChunks);

        // Collection facet (from repository_id)
        $collectionFacet = $this->buildCollectionFacet($idChunks);

        return [
            'place'      => ['label' => 'Place',      'icon' => 'bi-geo-alt',    'code' => 'place',      'show_in_search' => true, 'values' => $placeFacet],
            'subject'    => ['label' => 'Subject',    'icon' => 'bi-tag',        'code' => 'subject',    'show_in_search' => true, 'values' => $subjectFacet],
            'creator'    => ['label' => 'Creator',    'icon' => 'bi-person',     'code' => 'creator',    'show_in_search' => true, 'values' => $creatorFacet],
            'collection' => ['label' => 'Collection', 'icon' => 'bi-collection', 'code' => 'collection', 'show_in_search' => true, 'values' => $collectionFacet],
        ];
    }

    /**
     * Build a taxonomy-based facet (Place or Subject).
     */
    private function buildTaxonomyFacet(array $idChunks, int $taxonomyId): array
    {
        $counts = collect();

        foreach ($idChunks as $chunk) {
            $partial = DB::table('object_term_relation as otr')
                ->join('term as t', 'otr.term_id', '=', 't.id')
                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', $this->culture, required: true))
                ->where('t.taxonomy_id', $taxonomyId)
                ->whereIn('otr.object_id', $chunk)
                ->select('t.id', I18nFallback::col('ti', 'name', 'name'), DB::raw('COUNT(DISTINCT otr.object_id) as cnt'))
                ->groupBy('t.id', I18nFallback::col('ti', 'name'))
                ->get();

            foreach ($partial as $row) {
                $key = $row->id;
                $existing = $counts->get($key, ['id' => $row->id, 'name' => $row->name, 'cnt' => 0]);
                $existing['cnt'] += $row->cnt;
                $counts->put($key, $existing);
            }
        }

        return $counts->sortByDesc(fn ($v) => $v['cnt'])
            ->take(6)
            ->map(fn ($item) => ['value' => (string) $item['id'], 'label' => $item['name'], 'count' => $item['cnt']])
            ->values()
            ->toArray();
    }

    /**
     * Build the Creator facet from the relation table.
     */
    private function buildCreatorFacet(array $idChunks): array
    {
        $counts = collect();

        foreach ($idChunks as $chunk) {
            $partial = DB::table('relation as r')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'r.object_id', $this->culture, required: true))
                ->whereNotNull(I18nFallback::col('ai', 'authorized_form_of_name'))
                ->where(I18nFallback::col('ai', 'authorized_form_of_name'), '!=', '')
                ->whereIn('r.subject_id', $chunk)
                ->select(I18nFallback::col('ai', 'id', 'id'), I18nFallback::col('ai', 'authorized_form_of_name', 'name'), DB::raw('COUNT(DISTINCT r.subject_id) as cnt'))
                ->groupBy(I18nFallback::col('ai', 'id'), I18nFallback::col('ai', 'authorized_form_of_name'))
                ->get();

            foreach ($partial as $row) {
                $key = $row->id;
                $existing = $counts->get($key, ['id' => $row->id, 'name' => $row->name, 'cnt' => 0]);
                $existing['cnt'] += $row->cnt;
                $counts->put($key, $existing);
            }
        }

        return $counts->sortByDesc(fn ($v) => $v['cnt'])
            ->take(6)
            ->map(fn ($item) => ['value' => (string) $item['id'], 'label' => $item['name'], 'count' => $item['cnt']])
            ->values()
            ->toArray();
    }

    /**
     * Build the Collection (repository) facet.
     */
    private function buildCollectionFacet(array $idChunks): array
    {
        $counts = collect();

        foreach ($idChunks as $chunk) {
            $partial = DB::table('information_object as io')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'io.repository_id', $this->culture, required: true))
                ->whereNotNull('io.repository_id')
                ->whereNotNull(I18nFallback::col('ai', 'authorized_form_of_name'))
                ->where(I18nFallback::col('ai', 'authorized_form_of_name'), '!=', '')
                ->whereIn('io.id', $chunk)
                ->select('io.repository_id', I18nFallback::col('ai', 'authorized_form_of_name', 'name'), DB::raw('COUNT(DISTINCT io.id) as cnt'))
                ->groupBy('io.repository_id', I18nFallback::col('ai', 'authorized_form_of_name'))
                ->get();

            foreach ($partial as $row) {
                $key = $row->repository_id;
                $existing = $counts->get($key, ['id' => $row->repository_id, 'name' => $row->name, 'cnt' => 0]);
                $existing['cnt'] += $row->cnt;
                $counts->put($key, $existing);
            }
        }

        return $counts->sortByDesc(fn ($v) => $v['cnt'])
            ->take(6)
            ->map(fn ($item) => ['value' => (string) $item['id'], 'label' => $item['name'], 'count' => $item['cnt']])
            ->values()
            ->toArray();
    }
}
