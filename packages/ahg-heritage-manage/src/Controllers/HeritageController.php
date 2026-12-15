<?php

/**
 * HeritageController - public heritage discovery pages: landing, search, timeline, creators, explore, knowledge graph, trending, collections, entities and leaderboard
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

namespace AhgHeritageManage\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgHeritageManage\Support\TimelinePeriodLabel;
use AhgCore\Support\I18nFallback;
use AhgHeritageManage\Services\HeritageDiscoveryPageService;

/**
 * public heritage discovery pages: landing, search, timeline, creators, explore, knowledge graph, trending, collections, entities and leaderboard
 *
 * Split out of HeritageController (shared code in HeritageControllerBase).
 */
class HeritageController extends HeritageControllerBase
{
    /**
     * Heritage Landing Page.
     *
     * Queries hero images, config, curated collections, creators,
     * timeline periods, recently added items, and contributors.
     */
    public function landing()
    {
        $culture = app()->getLocale();

        // --- Hero Images (from heritage_hero_slide table) ---
        $heroImages = [];
        try {
            if (Schema::hasTable('heritage_hero_slide')) {
                $heroImages = \AhgHeritageManage\Services\HeritagePortalAdminService::currentSlides()
                    ->map(fn ($row) => (array) $row)
                    ->toArray();
            }
        } catch (\Exception $e) {
            $heroImages = [];
        }

        // --- Config (heritage_landing_config is a single-row table with named columns) ---
        $config = null;
        try {
            if (Schema::hasTable('heritage_landing_config')) {
                $config = DB::table('heritage_landing_config')->first();
            }
        } catch (\Exception $e) {
            $config = null;
        }
        // The visitor's language wins where a translation of the hero text exists.
        $config = $this->withLandingTranslation($config, app()->getLocale());

        $tagline = $config->hero_tagline ?? 'Discover Our Heritage';
        $subtext = $config->hero_subtext ?? 'Explore collections spanning centuries of history, culture, and human achievement';
        $searchPlaceholder = $config->hero_search_placeholder ?? 'Try: Egyptian artifacts, Victorian letters, landscape photographs...';
        $suggestedSearches = $config->suggested_searches ?? '[]';
        if (is_string($suggestedSearches)) {
            $suggestedSearches = json_decode($suggestedSearches, true) ?: [];
        }
        // The "Statistics" switch: counts of what a visitor can open.
        // Counting takes seconds on a large catalogue: fresh for 10 minutes, then the
        // old figures are served for up to an hour while they refresh after the response.
        $stats = ($config->show_stats ?? 0) ? \Illuminate\Support\Facades\Cache::flexible('heritage.landing.stats', [600, 3600], fn () => app(HeritageDiscoveryPageService::class)->publicCounts()) : [];

        // --- Curated Collections ---
        $curatedCollections = $this->getCuratedCollections($culture, 12);

        // --- Creators ---
        $creators = collect();
        try {
            $creators = app(HeritageDiscoveryPageService::class)->actorItems()->orderByDesc('item_count')->orderBy('name')->limit(10)->get();
        } catch (\Exception $e) {
            $creators = collect();
        }

        // --- Timeline Periods ---
        $timelinePeriods = collect();
        try {
            if (Schema::hasTable('heritage_timeline_period')) {
                $timelinePeriods = DB::table('heritage_timeline_period')
                    ->where('is_enabled', 1)
                    ->where('show_on_landing', 1)
                    ->orderBy('start_year')
                    ->get()
                    // De-duplicate by (short_name, start_year): the seed ran more
                    // than once with no unique key, so the same period could sit
                    // in the table 5x and squash the "Explore by Time" bar.
                    ->unique(fn ($p) => ($p->short_name ?? $p->name) . '|' . $p->start_year)
                    ->values();
                TimelinePeriodLabel::decorate($timelinePeriods);
            }
        } catch (\Exception $e) {
            $timelinePeriods = collect();
        }

        // --- Recently Added Items with Digital Objects ---
        $recentItems = collect();
        try {
            $recentItems = DB::table('information_object')
                ->join('object', 'information_object.id', '=', 'object.id')
                ->join('status as pub_status', function ($join) {
                    $join->on('information_object.id', '=', 'pub_status.object_id')
                        ->where('pub_status.type_id', '=', 158);
                })
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
                ->leftJoin('slug', 'information_object.id', '=', 'slug.object_id')
                ->leftJoin('digital_object', function ($join) {
                    $join->on('information_object.id', '=', 'digital_object.object_id')
                        ->where('digital_object.usage_id', '=', 140);
                })
                ->leftJoin('digital_object as do_thumb', function ($join) {
                    $join->on('do_thumb.parent_id', '=', 'digital_object.id')
                        ->where('do_thumb.usage_id', '=', 142);
                })
                ->select(
                    'information_object.id',
                    'slug.slug',
                    I18nFallback::col('information_object_i18n', 'title', 'title'),
                    'digital_object.path as image_path',
                    'digital_object.name as image_name',
                    'digital_object.mime_type',
                    'do_thumb.path as thumb_child_path',
                    'do_thumb.name as thumb_child_name'
                )
                ->where('pub_status.status_id', 160) // Published only
                ->whereNotNull('digital_object.id')
                ->where('information_object.id', '!=', 1)
                ->tap(fn ($q) => app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($q, 'information_object.id'))
                // Newest first by id: ids grow in creation order and use the primary key, where
                // object.created_at has no index and made MySQL sort every published record (20 s on 450k).
                ->orderByDesc('information_object.id')
                ->limit(12)
                ->get();
        } catch (\Exception $e) {
            $recentItems = collect();
        }

        // --- Top Contributors ---
        $topContributors = collect();
        try {
            if (Schema::hasTable('heritage_contributor')) {
                $topContributors = DB::table('heritage_contributor')
                    ->where('is_active', 1)
                    ->orderByDesc('points')
                    ->limit(5)
                    ->get();
            }
        } catch (\Exception $e) {
            $topContributors = collect();
        }

        // --- Explore Categories (from heritage_explore_category table) ---
        $exploreCategories = collect();
        try {
            if (Schema::hasTable('heritage_explore_category')) {
                $exploreCategories = DB::table('heritage_explore_category')
                    ->where('is_enabled', 1)
                    ->orderBy('display_order')
                    ->get();
            }
        } catch (\Exception $e) {
            $exploreCategories = collect();
        }

        return view('ahg-heritage-manage::landing', compact(
            'heroImages',
            'tagline',
            'subtext',
            'searchPlaceholder',
            'suggestedSearches',
            'stats',
            'curatedCollections',
            'creators',
            'timelinePeriods',
            'recentItems',
            'topContributors',
            'exploreCategories',
            'config'   // the Sections switches (show_recent_additions, ...) the view honours
        ));
    }

    /**
     * Heritage search page with full-text search, faceted filtering, and pagination.
     */
    public function search(Request $request)
    {
        $query = trim($request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));

        // Collect filters from request (place[], subject[], creator[], collection[])
        $filters = [];
        foreach (['place', 'subject', 'creator', 'collection'] as $filterCode) {
            $values = $request->input($filterCode, []);
            if (!empty($values)) {
                $filters[$filterCode] = (array) $values;
            }
        }

        $searchService = new \AhgHeritageManage\Services\HeritageSearchService('en');
        $results = $searchService->search($query, $filters, $page, 10);

        // Extract variables for the view
        $totalResults = $results['total'];
        $currentPage = $results['page'];
        $totalPages = $results['pages'];
        $searchResults = $results['results'];
        $facets = $results['facets'];
        $termMatches = $results['term_matches'];
        $searchId = $results['search_id'];
        $suggestions = $results['suggestions'];

        // Identify unmatched search terms
        $unmatchedTerms = [];
        $matchedTerms = [];
        foreach ($termMatches as $tm) {
            if (!($tm['matched'] ?? true)) {
                $unmatchedTerms[] = $tm['term'];
            } else {
                $matchedTerms[] = $tm['term'];
            }
        }

        // Build filterOptions array for the view (matching AtoM template structure)
        $filterOptions = [];
        $filterLabelMap = []; // Map filter_code => id => label for active filter display
        foreach ($facets as $code => $facet) {
            $filterOptions[] = [
                'code'           => $facet['code'],
                'label'          => $facet['label'],
                'icon'           => $facet['icon'],
                'show_in_search' => $facet['show_in_search'],
                'values'         => $facet['values'],
            ];
            foreach ($facet['values'] as $v) {
                $filterLabelMap[$facet['code']][$v['value']] = $v['label'];
            }
        }

        return view('ahg-heritage-manage::search', compact(
            'query',
            'totalResults',
            'currentPage',
            'totalPages',
            'searchResults',
            'filters',
            'filterOptions',
            'filterLabelMap',
            'unmatchedTerms',
            'matchedTerms',
            'searchId',
            'suggestions'
        ));
    }

    /**
     * Heritage timeline - shows all periods or redirects to browse with date filter.
     */
    public function timeline(Request $request)
    {
        $culture = app()->getLocale();
        $periods = collect();

        try {
            if (Schema::hasTable('heritage_timeline_period')) {
                $periods = DB::table('heritage_timeline_period')
                    ->where('is_enabled', 1)
                    ->orderBy('start_year')
                    ->get()
                    ->unique(fn ($p) => ($p->short_name ?? $p->name) . '|' . $p->start_year)
                    ->values();
                TimelinePeriodLabel::decorate($periods);
            }
        } catch (\Exception $e) {
            $periods = collect();
        }

        return view('ahg-heritage-manage::timeline', [
            'periods' => $periods,
            'currentPeriod' => null,
            'items' => collect(),
            'totalItems' => 0,
            'page' => 1,
            'totalPages' => 1,
        ]);
    }

    /**
     * Heritage timeline for a specific period.
     */
    public function timelinePeriod(Request $request, int $period_id)
    {
        $culture = app()->getLocale();
        $page = max(1, (int) $request->input('page', 1));
        $limit = 24;
        $offset = ($page - 1) * $limit;

        $periods = collect();
        $currentPeriod = null;
        $items = collect();
        $totalItems = 0;

        try {
            if (Schema::hasTable('heritage_timeline_period')) {
                $periods = DB::table('heritage_timeline_period')
                    ->where('is_enabled', 1)
                    ->orderBy('start_year')
                    ->get()
                    ->unique(fn ($p) => ($p->short_name ?? $p->name) . '|' . $p->start_year)
                    ->values();
                TimelinePeriodLabel::decorate($periods);

                $currentPeriod = DB::table('heritage_timeline_period')
                    ->where('id', $period_id)
                    ->first();
                TimelinePeriodLabel::decorateOne($currentPeriod);

                if ($currentPeriod) {
                    $baseQuery = DB::table('information_object as io')
                        ->join('object', 'io.id', '=', 'object.id')
                        ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
                        ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
                        ->join('status as pub', function ($join) {
                            $join->on('io.id', '=', 'pub.object_id')
                                ->where('pub.type_id', '=', 158);
                        })
                        ->where('pub.status_id', 160)
                        ->where('io.id', '!=', 1)
                        ->tap(fn ($q) => app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($q, 'io.id'));

                    // Filter by event dates within period range
                    if (Schema::hasTable('event')) {
                        $baseQuery->join('event as ev', 'io.id', '=', 'ev.object_id');
                        if ($currentPeriod->start_year) {
                            $baseQuery->where('ev.start_date', '>=', $currentPeriod->start_year . '-01-01');
                        }
                        if ($currentPeriod->end_year) {
                            $baseQuery->where('ev.start_date', '<=', $currentPeriod->end_year . '-12-31');
                        }
                    }

                    $totalItems = (clone $baseQuery)->distinct('io.id')->count('io.id');

                    $items = $baseQuery
                        ->select('io.id', I18nFallback::col('ioi', 'title', 'title'), 's.slug')
                        ->distinct()
                        ->offset($offset)
                        ->limit($limit)
                        ->get();
                }
            }
        } catch (\Exception $e) {
            // Fallback
        }

        $totalPages = $totalItems > 0 ? (int) ceil($totalItems / $limit) : 1;

        return view('ahg-heritage-manage::timeline', [
            'periods' => $periods,
            'currentPeriod' => $currentPeriod,
            'items' => $items,
            'totalItems' => $totalItems,
            'page' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    /**
     * Heritage creators - redirects to actor browse.
     */
    public function creators()
    {
        return redirect()->route('actor.browse');
    }

    /**
     * Creators autocomplete for search (JSON).
     */
    public function creatorsAutocomplete(Request $request)
    {
        $query = trim($request->input('q', ''));
        $results = [];

        if (strlen($query) >= 2) {
            try {
                $creators = app(HeritageDiscoveryPageService::class)->actorItems()
                    ->where(I18nFallback::col('ai', 'authorized_form_of_name'), 'LIKE', '%'.addcslashes($query, '%_\\').'%')
                    ->orderByDesc('item_count')->limit(15)->get();

                foreach ($creators as $creator) {
                    $results[] = [
                        'id' => $creator->id,
                        'name' => $creator->name,
                        'slug' => $creator->slug,
                        'count' => (int) $creator->item_count,
                    ];
                }
            } catch (\Exception $e) {
                // Fallback
            }
        }

        return response()->json(['results' => $results]);
    }

    /**
     * Heritage explore - redirects to GLAM browse with category filter.
     */
    public function explore(Request $request)
    {
        if ($category = $request->query('category')) {
            return redirect()->route('heritage.explore-category', ['category' => $category] + $request->only('page'));
        }

        return redirect()->route('informationobject.browse', $request->query());
    }

    /**
     * Explore one category: names (terms or people) with record counts, each
     * linking to the heritage search. Ported from the PSIS DiscoveryService;
     * the old code read query_type/query_value, columns the table does not
     * have, and handed the view objects where it reads arrays (HTTP 500).
     */
    public function exploreCategory(Request $request, string $category)
    {
        $svc = app(HeritageDiscoveryPageService::class);
        $current = $svc->category($category);
        abort_unless($current, 404);
        // Time is browsed on the timeline, trending on the GLAM browse.
        $elsewhere = ['field' => 'heritage.timeline', 'custom' => 'heritage.trending'][$current['source_type'] ?? ''] ?? null;
        if ($elsewhere) {
            return redirect()->route($elsewhere);
        }
        $page = max(1, (int) $request->input('page', 1));
        $result = $svc->categoryItems($current, $page);

        return view('ahg-heritage-manage::explore', [
            'categories' => $svc->categories(),
            'currentCategory' => $current,
            'items' => $result['items'],
            'totalItems' => $result['total'],
            'page' => $page,
            'totalPages' => max(1, (int) ceil($result['total'] / 24)),
        ]);
    }

    /**
     * Heritage knowledge graph visualization page.
     */
    public function graph()
    {
        $entityTypes = ['person', 'organization', 'place', 'date', 'event', 'work'];
        $stats = [];

        try {
            if (Schema::hasTable('heritage_entity_graph_node')) {
                $stats['total_nodes'] = HeritageDiscoveryPageService::nodes()->count();
                $stats['total_edges'] = Schema::hasTable('heritage_entity_graph_edge')
                    ? DB::table('heritage_entity_graph_edge')->count() : 0;
                $stats['by_type'] = HeritageDiscoveryPageService::nodes()
                    ->select('entity_type', DB::raw('COUNT(*) as count'))
                    ->groupBy('entity_type')
                    ->pluck('count', 'entity_type')
                    ->toArray();
            }
        } catch (\Exception $e) {
            $stats = ['total_nodes' => 0, 'total_edges' => 0, 'by_type' => []];
        }

        return view('ahg-heritage-manage::graph', [
            'entityTypes' => $entityTypes,
            'stats' => $stats,
        ]);
    }

    /**
     * Knowledge graph data endpoint (JSON for D3.js).
     */
    public function graphData(Request $request)
    {
        $filters = [
            'entity_type' => $request->input('entity_type'),
            'search' => $request->input('search'),
            'min_occurrences' => (int) $request->input('min_occurrences', 1),
        ];
        $limit = min(200, max(10, (int) $request->input('limit', 100)));

        $nodes = [];
        $links = [];
        $stats = [];

        try {
            if (Schema::hasTable('heritage_entity_graph_node')) {
                $nodeQuery = HeritageDiscoveryPageService::nodes()
                    ->where('occurrence_count', '>=', $filters['min_occurrences']);

                if ($filters['entity_type']) {
                    $nodeQuery->where('entity_type', $filters['entity_type']);
                }
                if ($focus = (int) $request->input('focus')) {
                    $nodeQuery->whereIn('n.id', HeritageDiscoveryPageService::related($focus, 60)->pluck('n.id')->push($focus)->all());
                }
                if ($filters['search']) {
                    $nodeQuery->where('canonical_value', 'LIKE', '%' . $filters['search'] . '%');
                }

                $nodes = $nodeQuery
                    ->select('n.id', 'entity_type', 'canonical_value as value', 'display_label as label', 'occurrence_count')
                    ->orderByDesc('occurrence_count')
                    ->limit($limit)
                    ->get()
                    ->toArray();

                $nodeIds = array_column($nodes, 'id');

                if (!empty($nodeIds) && Schema::hasTable('heritage_entity_graph_edge')) {
                    $links = DB::table('heritage_entity_graph_edge')
                        ->whereIn('source_node_id', $nodeIds)
                        ->whereIn('target_node_id', $nodeIds)
                        ->select('source_node_id as source', 'target_node_id as target', 'relationship_type as relation_type', 'weight')
                        ->get()
                        ->toArray();
                }

                $stats = [
                    'total_nodes' => HeritageDiscoveryPageService::nodes()->count(),
                    'total_edges' => Schema::hasTable('heritage_entity_graph_edge')
                        ? DB::table('heritage_entity_graph_edge')->count() : 0,
                    'displayed_nodes' => count($nodes),
                    'displayed_edges' => count($links),
                ];
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('heritage graph data failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'error' => __('The graph could not be loaded.'),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'nodes' => $nodes,
            'links' => $links,
            'stats' => $stats,
        ]);
    }

    /**
     * Heritage trending - redirects to GLAM browse sorted by popularity.
     */
    public function trending()
    {
        return redirect()->route('informationobject.browse', ['sort' => 'popular']);
    }

    /**
     * Heritage login - redirects to the login page.
     */
    public function login()
    {
        return redirect()->route('login');
    }

    // ──────────────────────────────────────────────────────────────────────
    // Public heritage pages
    // ──────────────────────────────────────────────────────────────────────

    /** Featured collections; each card links to the collection itself. */
    public function collections()
    {
        $svc = app(HeritageDiscoveryPageService::class);

        return view('ahg-heritage-manage::collections', [
            'collections' => $svc->collectionCards($this->getCuratedCollections(app()->getLocale(), 20)),
        ]);
    }

    /**
     * /heritage/collection/{id}: there is no single-collection page (none in
     * PSIS either; the view this rendered never existed, HTTP 500). Send the
     * visitor to the featured collection itself.
     */
    public function collectionDetail(int $id)
    {
        $url = app(HeritageDiscoveryPageService::class)->featuredTarget($id);
        abort_unless($url, 404);

        return redirect()->to($url);
    }

    /** Entity page by type and value (knowledge graph). */
    public function entityByTypeValue(string $type, string $value)
    {
        $svc = app(HeritageDiscoveryPageService::class);
        $node = $svc->nodeByTypeValue($type, urldecode($value));
        abort_unless($node, 404);

        return view('ahg-heritage-manage::entity', $svc->entityPage($node));
    }

    /** Entity page by knowledge-graph node id. */
    public function entity(int $id)
    {
        $svc = app(HeritageDiscoveryPageService::class);
        $node = $svc->nodeById($id);
        abort_unless($node, 404);

        return view('ahg-heritage-manage::entity', $svc->entityPage($node));
    }

    public function landingError() { return view('ahg-heritage-manage::landing-error'); }

    public function searchError() { return view('ahg-heritage-manage::search-error'); }

    /** Overlay a language's hero text on the main config row; blank fields keep the main text. */
    private function withLandingTranslation(?object $config, string $culture): ?object
    {
        if (! $config || ! isset($config->id)) {
            return $config;
        }
        try {
            $t = Schema::hasTable('heritage_landing_config_i18n')
                ? DB::table('heritage_landing_config_i18n')->where('config_id', $config->id)->where('culture', $culture)->first()
                : null;
        } catch (\Throwable $e) {
            $t = null;
        }
        if ($t) {
            $config = clone $config;
            foreach (['hero_tagline', 'hero_subtext', 'hero_search_placeholder'] as $f) {
                if (trim((string) $t->$f) !== '') {
                    $config->$f = $t->$f;
                }
            }
            if (! empty(json_decode((string) $t->suggested_searches, true))) {
                $config->suggested_searches = $t->suggested_searches;
            }
        }

        return $config;
    }

    /** Contributor leaderboard, all time or for the last week or month. */
    public function leaderboard(Request $request)
    {
        $svc = app(\AhgHeritageManage\Services\HeritageContributionService::class);
        $period = in_array($request->query('period'), ['week', 'month'], true) ? $request->query('period') : '';

        return view('ahg-heritage-manage::leaderboard', [
            'leaderboard' => $svc->leaderboard($period),
            'stats' => $svc->stats(),
            'period' => $period,
        ]);
    }
}
