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
        $culture = 'en';

        // --- Hero Images (from heritage_hero_slide table) ---
        $heroImages = [];
        try {
            if (Schema::hasTable('heritage_hero_slide')) {
                $heroImages = DB::table('heritage_hero_slide')
                    ->where('is_enabled', 1)
                    ->orderBy('display_order')
                    ->get()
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
        $primaryColor = $config->primary_color ?? '#0d6efd';

        // --- Curated Collections ---
        $curatedCollections = $this->getCuratedCollections($culture, 12);

        // --- Creators ---
        $creators = collect();
        try {
            $creators = DB::table('actor')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $culture))
                ->leftJoin('slug', function ($join) {
                    $join->on('actor.id', '=', 'slug.object_id');
                })
                ->leftJoin('relation', 'actor.id', '=', 'relation.object_id')
                ->select('actor.id', 'slug.slug', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'))
                ->selectRaw('COUNT(relation.id) as item_count')
                ->whereNotNull(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
                ->where(I18nFallback::col('actor_i18n', 'authorized_form_of_name'), '!=', '')
                // Only creators with a resolvable slug; the landing view builds
                // route('actor.show', ['slug' => ...]) which throws a
                // UrlGenerationException when the slug is null/empty (#1290).
                ->whereNotNull('slug.slug')
                ->where('slug.slug', '!=', '')
                ->groupBy('actor.id', 'slug.slug', I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
                ->orderByDesc('item_count')
                ->limit(10)
                ->get();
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
                ->orderByDesc('object.created_at')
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
            'primaryColor',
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
        $culture = 'en';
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
        $culture = 'en';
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
                        ->where('io.id', '!=', 1);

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
        $culture = 'en';
        $results = [];

        if (strlen($query) >= 2) {
            try {
                $creators = DB::table('actor as a')
                    ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'a.id', $culture, required: true))
                    ->join('slug as s', 'a.id', '=', 's.object_id')
                    ->leftJoin('relation as r', function ($join) {
                        $join->on('a.id', '=', 'r.object_id');
                    })
                    ->where(I18nFallback::col('ai', 'authorized_form_of_name'), 'LIKE', "%{$query}%")
                    ->where('a.id', '!=', 3) // Exclude root actor
                    ->select(
                        'a.id',
                        I18nFallback::col('ai', 'authorized_form_of_name', 'name'),
                        's.slug',
                        DB::raw('COUNT(DISTINCT r.id) as item_count')
                    )
                    ->groupBy('a.id', I18nFallback::col('ai', 'authorized_form_of_name'), 's.slug')
                    ->orderByRaw('COUNT(DISTINCT r.id) DESC')
                    ->limit(15)
                    ->get();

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
        return redirect()->route('informationobject.browse', $request->query());
    }

    /**
     * Explore a specific category.
     */
    public function exploreCategory(Request $request, string $category)
    {
        $culture = 'en';
        $page = max(1, (int) $request->input('page', 1));
        $limit = 24;
        $offset = ($page - 1) * $limit;

        $categories = collect();
        $currentCategory = null;
        $items = collect();
        $totalItems = 0;

        try {
            if (Schema::hasTable('heritage_explore_category')) {
                $categories = DB::table('heritage_explore_category')
                    ->where('is_enabled', 1)
                    ->orderBy('display_order')
                    ->get();

                $currentCategory = DB::table('heritage_explore_category')
                    ->where('code', $category)
                    ->where('is_enabled', 1)
                    ->first();

                if ($currentCategory && $currentCategory->query_type === 'taxonomy') {
                    $baseQuery = DB::table('information_object as io')
                        ->join('object_term_relation as otr', 'io.id', '=', 'otr.object_id')
                        ->join('term_i18n as ti', function ($join) use ($culture) {
                            $join->on('otr.term_id', '=', 'ti.id')
                                ->where('ti.culture', '=', $culture);
                        })
                        ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
                        ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
                        ->join('status as pub', function ($join) {
                            $join->on('io.id', '=', 'pub.object_id')
                                ->where('pub.type_id', '=', 158);
                        })
                        ->where('pub.status_id', 160)
                        ->where('io.id', '!=', 1);

                    if ($currentCategory->query_value) {
                        $baseQuery->where('ti.name', $currentCategory->query_value);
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

        return view('ahg-heritage-manage::explore', [
            'categories' => $categories,
            'currentCategory' => $currentCategory,
            'items' => $items,
            'totalItems' => $totalItems,
            'page' => $page,
            'totalPages' => $totalPages,
            'category' => $category,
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
                $stats['total_nodes'] = DB::table('heritage_entity_graph_node')->count();
                $stats['total_edges'] = Schema::hasTable('heritage_entity_graph_edge')
                    ? DB::table('heritage_entity_graph_edge')->count() : 0;
                $stats['by_type'] = DB::table('heritage_entity_graph_node')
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
                $nodeQuery = DB::table('heritage_entity_graph_node')
                    ->where('occurrence_count', '>=', $filters['min_occurrences']);

                if ($filters['entity_type']) {
                    $nodeQuery->where('entity_type', $filters['entity_type']);
                }
                if ($filters['search']) {
                    $nodeQuery->where('canonical_value', 'LIKE', '%' . $filters['search'] . '%');
                }

                $nodes = $nodeQuery
                    ->select('id', 'entity_type', 'canonical_value as value', 'display_label as label', 'occurrence_count')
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
                    'total_nodes' => DB::table('heritage_entity_graph_node')->count(),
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

    public function collections() { return view('ahg-heritage-manage::collections', ['items' => collect()]); }

    /**
     * Single collection detail page.
     */
    public function collectionDetail(int $id)
    {
        $culture = 'en';
        $collection = null;

        try {
            if (Schema::hasTable('heritage_featured_collection')) {
                $fc = DB::table('heritage_featured_collection')
                    ->where('id', $id)
                    ->where('is_enabled', 1)
                    ->first();

                if ($fc) {
                    if ($fc->source_type === 'iiif' && Schema::hasTable('iiif_collection')) {
                        $source = DB::table('iiif_collection as c')
                            ->leftJoin('iiif_collection_i18n as ci', function ($join) use ($culture) {
                                $join->on('c.id', '=', 'ci.collection_id')
                                    ->where('ci.culture', '=', $culture);
                            })
                            ->where('c.id', $fc->source_id)
                            ->select('c.*', DB::raw('COALESCE(ci.name, c.name) as display_name'), DB::raw('COALESCE(ci.description, c.description) as display_description'))
                            ->first();

                        $items = $source ? DB::table('iiif_collection_item')
                            ->where('collection_id', $source->id)
                            ->orderBy('sort_order')
                            ->get() : collect();

                        $collection = (object) [
                            'featured' => $fc,
                            'source' => $source,
                            'type' => 'iiif',
                            'items' => $items,
                        ];
                    } else {
                        $source = DB::table('information_object as io')
                            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
                            ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
                            ->where('io.id', $fc->source_id)
                            ->select('io.*', I18nFallback::col('ioi', 'title', 'title'), I18nFallback::col('ioi', 'scope_and_content', 'description'), 's.slug')
                            ->first();

                        $collection = (object) [
                            'featured' => $fc,
                            'source' => $source,
                            'type' => 'archival',
                            'items' => collect(),
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            // Fallback
        }

        if (!$collection) {
            abort(404);
        }

        return view('ahg-heritage-manage::collection-detail', ['collection' => $collection]);
    }

    /**
     * Entity page by type and value (knowledge graph).
     */
    public function entityByTypeValue(string $type, string $value)
    {
        $value = urldecode($value);
        $entity = null;
        $relatedEntities = collect();
        $objects = collect();

        try {
            if (Schema::hasTable('heritage_entity_graph_node')) {
                $entity = DB::table('heritage_entity_graph_node')
                    ->where('entity_type', $type)
                    ->where('canonical_value', $value)
                    ->first();

                if ($entity && Schema::hasTable('heritage_entity_graph_edge')) {
                    $relatedEntities = DB::table('heritage_entity_graph_edge as e')
                        ->join('heritage_entity_graph_node as n', function ($join) use ($entity) {
                            $join->on(DB::raw("CASE WHEN e.source_node_id = {$entity->id} THEN e.target_node_id ELSE e.source_node_id END"), '=', 'n.id');
                        })
                        ->where(function ($q) use ($entity) {
                            $q->where('e.source_node_id', $entity->id)
                              ->orWhere('e.target_node_id', $entity->id);
                        })
                        ->select('n.*', 'e.relationship_type as relation_type', 'e.weight')
                        ->orderByDesc('e.weight')
                        ->limit(20)
                        ->get();
                }

                if ($entity && Schema::hasTable('heritage_entity_graph_mention')) {
                    $objects = DB::table('heritage_entity_graph_mention as m')
                        ->join('information_object_i18n as ioi', function ($join) {
                            $join->on('m.object_id', '=', 'ioi.id')
                                ->where('ioi.culture', '=', 'en');
                        })
                        ->leftJoin('slug as s', 'm.object_id', '=', 's.object_id')
                        ->where('m.node_id', $entity->id)
                        ->select('m.object_id', 'ioi.title', 's.slug', 'm.context_snippet', 'm.confidence')
                        ->orderByDesc('m.confidence')
                        ->limit(20)
                        ->get();
                }
            }
        } catch (\Exception $e) {
            // Fallback
        }

        if (!$entity) {
            abort(404);
        }

        return view('ahg-heritage-manage::entity', [
            'entity' => $entity,
            'relatedEntities' => $relatedEntities,
            'objects' => $objects,
        ]);
    }

    public function entity(int $id) { return view('ahg-heritage-manage::entity', ['items' => collect()]); }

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

    public function leaderboard() { return view('ahg-heritage-manage::leaderboard', ['items' => collect()]); }
}
