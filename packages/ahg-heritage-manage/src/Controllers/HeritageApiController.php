<?php

/**
 * HeritageApiController - heritage JSON API: landing, discover, autocomplete, click and dwell tracking, analytics, hero slides, featured collections, explore categories, timeline periods, contributions, tag suggestions, entities and graph stats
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
 * heritage JSON API: landing, discover, autocomplete, click and dwell tracking, analytics, hero slides, featured collections, explore categories, timeline periods, contributions, tag suggestions, entities and graph stats
 *
 * Split out of HeritageController (shared code in HeritageControllerBase).
 */
class HeritageApiController extends HeritageControllerBase
{
    // ────��────────────────────────────────────��────────────────────────────
    // API Endpoints (JSON responses)
    // ───────────��──────────────────────────────────────────────────────────

    /**
     * API: Landing page data (JSON).
     */
    public function apiLanding(Request $request)
    {
        $culture = 'en';
        $data = [];

        try {
            // Config
            $config = null;
            if (Schema::hasTable('heritage_landing_config')) {
                $config = DB::table('heritage_landing_config')->first();
            }
            $data['config'] = $config ? (array) $config : [];

            // Hero images
            if (Schema::hasTable('heritage_hero_slide')) {
                $data['hero_images'] = \AhgHeritageManage\Services\HeritagePortalAdminService::currentSlides()
                    ->toArray();
            } else {
                $data['hero_images'] = [];
            }

            // Stats
            $data['stats'] = app(\AhgHeritageManage\Services\HeritageDiscoveryPageService::class)->publicCounts();

            // Curated collections
            $data['curated_collections'] = $this->getCuratedCollections($culture, 12);

        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * API: Search/discover (JSON).
     */
    public function apiDiscover(Request $request)
    {
        $culture = 'en';
        $query = trim($request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));
        $limit = min(100, max(1, (int) $request->input('limit', 20)));
        $filters = $request->input('filters', []);
        if (is_string($filters)) {
            $filters = json_decode($filters, true) ?: [];
        }

        try {
            $searchService = new \AhgHeritageManage\Services\HeritageSearchService($culture);
            $results = $searchService->search($query, $filters, $page, $limit);

            return response()->json(['success' => true, 'data' => $results]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Autocomplete suggestions (JSON).
     */
    public function apiAutocomplete(Request $request)
    {
        $query = trim($request->input('q', ''));
        $limit = min(20, max(1, (int) $request->input('limit', 10)));
        $culture = 'en';

        if (strlen($query) < 2) {
            return response()->json(['success' => true, 'data' => []]);
        }

        try {
            // SECURITY: this endpoint is public, so it suggests only records a
            // visitor may see - published and not restricted (ICIP, ODRL,
            // embargo, classification). It used to search every title,
            // drafts included, and return their ids and slugs.
            $gate = app(\AhgCore\Services\DisclosureGate::class);
            $q = DB::table('information_object_i18n')
                ->where('culture', $culture)
                ->where('title', 'LIKE', '%' . $query . '%')
                ->whereNotNull('title')
                ->where('title', '!=', '');
            $gate->wherePublished($q, 'information_object_i18n');
            $gate->excludeRestricted($q, 'information_object_i18n.id');
            $results = $q
                ->select('id', 'title')
                ->limit($limit)
                ->get()
                ->map(function ($row) {
                    $slug = DB::table('slug')->where('object_id', $row->id)->value('slug');
                    return [
                        'id' => $row->id,
                        'title' => $row->title,
                        'slug' => $slug,
                    ];
                })
                ->toArray();

            return response()->json(['success' => true, 'data' => $results]);
        } catch (\Exception $e) {
            report($e);

            return response()->json(['success' => false, 'error' => 'Suggestions are unavailable']);
        }
    }

    /**
     * API: Log a click on a search result (POST, JSON).
     */
    public function apiClick(Request $request)
    {
        $data = $request->json()->all();

        try {
            if (Schema::hasTable('heritage_search_click')) {
                DB::table('heritage_search_click')->insert([
                    'search_id' => $data['search_id'] ?? null,
                    'object_id' => $data['object_id'] ?? null,
                    'position' => $data['position'] ?? null,
                    'ip_address' => $request->ip(),
                    'created_at' => now(),
                ]);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Update dwell time for a click (POST, JSON).
     */
    public function apiDwell(Request $request)
    {
        $data = $request->json()->all();

        try {
            if (Schema::hasTable('heritage_search_click') && !empty($data['click_id'])) {
                DB::table('heritage_search_click')
                    ->where('id', $data['click_id'])
                    ->update([
                        'dwell_time_ms' => $data['dwell_time_ms'] ?? 0,
                    ]);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Get search analytics (admin only, JSON).
     */
    public function apiAnalytics(Request $request)
    {
        $days = min(90, max(1, (int) $request->input('days', 30)));
        $since = now()->subDays($days);

        $data = [];

        try {
            if (Schema::hasTable('ahg_audit_log')) {
                $data['searches'] = DB::table('ahg_audit_log')
                    ->where('action', 'search')
                    ->where('created_at', '>=', $since)
                    ->count();

                $data['page_views'] = DB::table('ahg_audit_log')
                    ->whereIn('action', ['view', 'browse', 'index'])
                    ->where('created_at', '>=', $since)
                    ->count();

                $data['unique_visitors'] = DB::table('ahg_audit_log')
                    ->where('created_at', '>=', $since)
                    ->whereNotNull('user_id')
                    ->distinct('user_id')
                    ->count('user_id');
            }

            if (Schema::hasTable('heritage_analytics_daily')) {
                $data['daily_metrics'] = DB::table('heritage_analytics_daily')
                    ->where('date', '>=', $since->toDateString())
                    ->orderBy('date')
                    ->get()
                    ->toArray();
            }
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * API: Hero slides (JSON).
     */
    public function apiHeroSlides(Request $request)
    {
        $slides = [];

        try {
            if (Schema::hasTable('heritage_hero_slide')) {
                $slides = \AhgHeritageManage\Services\HeritagePortalAdminService::currentSlides()
                    ->toArray();
            }
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }

        return response()->json(['success' => true, 'data' => $slides]);
    }

    /**
     * API: Featured collections (JSON).
     */
    public function apiFeaturedCollections(Request $request)
    {
        $culture = 'en';
        $limit = min(20, max(1, (int) $request->input('limit', 6)));

        try {
            $collections = $this->getCuratedCollections($culture, $limit);
            return response()->json(['success' => true, 'data' => $collections]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Explore categories (JSON).
     */
    public function apiExploreCategories(Request $request)
    {
        $categories = [];

        try {
            if (Schema::hasTable('heritage_explore_category')) {
                $categories = DB::table('heritage_explore_category')
                    ->where('is_enabled', 1)
                    ->orderBy('display_order')
                    ->get()
                    ->toArray();
            }
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }

        return response()->json(['success' => true, 'data' => $categories]);
    }

    /**
     * API: Explore category items (JSON).
     */
    public function apiExploreCategoryItems(Request $request, string $category)
    {
        $page = max(1, (int) $request->input('page', 1));
        $limit = min(100, max(1, (int) $request->input('limit', 24)));

        try {
            // Same items as the explore page (names with record counts); the old
            // query read query_type/query_value, which the table does not have.
            $svc = app(\AhgHeritageManage\Services\HeritageDiscoveryPageService::class);
            $cat = $svc->category($category);
            $result = $cat ? $svc->categoryItems($cat, $page, $limit) : ['items' => [], 'total' => 0];

            return response()->json([
                'success' => true,
                'data' => $result['items'],
                'meta' => ['total' => $result['total'], 'page' => $page, 'limit' => $limit,
                    'total_pages' => max(1, (int) ceil($result['total'] / $limit))],
            ]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Timeline periods (JSON).
     */
    public function apiTimelinePeriods(Request $request)
    {
        $periods = [];

        try {
            if (Schema::hasTable('heritage_timeline_period')) {
                $periods = DB::table('heritage_timeline_period')
                    ->where('is_enabled', 1)
                    ->orderBy('start_year')
                    ->get()
                    ->toArray();
                TimelinePeriodLabel::decorate($periods);
            }
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }

        return response()->json(['success' => true, 'data' => $periods]);
    }

    /**
     * API: Timeline period items (JSON).
     */
    public function apiTimelinePeriodItems(Request $request, int $period_id)
    {
        $culture = 'en';
        $page = max(1, (int) $request->input('page', 1));
        $limit = min(100, max(1, (int) $request->input('limit', 24)));
        $offset = ($page - 1) * $limit;

        try {
            $period = null;
            $items = [];
            $total = 0;

            if (Schema::hasTable('heritage_timeline_period')) {
                $period = DB::table('heritage_timeline_period')
                    ->where('id', $period_id)
                    ->first();
                TimelinePeriodLabel::decorateOne($period);

                if ($period) {
                    $baseQuery = DB::table('information_object as io')
                        ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
                        ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
                        ->join('status as pub', function ($join) {
                            $join->on('io.id', '=', 'pub.object_id')
                                ->where('pub.type_id', '=', 158);
                        })
                        ->where('pub.status_id', 160)
                        ->where('io.id', '!=', 1)
                        ->tap(fn ($q) => app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($q, 'io.id'));

                    if (Schema::hasTable('event')) {
                        $baseQuery->join('event as ev', 'io.id', '=', 'ev.object_id');
                        if ($period->start_year) {
                            $baseQuery->where('ev.start_date', '>=', $period->start_year . '-01-01');
                        }
                        if ($period->end_year) {
                            $baseQuery->where('ev.start_date', '<=', $period->end_year . '-12-31');
                        }
                    }

                    $total = (clone $baseQuery)->distinct('io.id')->count('io.id');
                    $items = $baseQuery
                        ->select('io.id', I18nFallback::col('ioi', 'title', 'title'), 's.slug')
                        ->distinct()
                        ->offset($offset)
                        ->limit($limit)
                        ->get()
                        ->toArray();
                }
            }

            return response()->json([
                'success' => true,
                'data' => $items,
                'period' => $period,
                'meta' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'total_pages' => $total > 0 ? (int) ceil($total / $limit) : 1,
                ],
            ]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Submit contribution (POST, JSON).
     */
    public function apiSubmitContribution(Request $request)
    {
        $data = $request->json()->all();

        if (empty($data['item_id']) || empty($data['type_code']) || empty($data['content'])) {
            return response()->json(['success' => false, 'error' => 'Missing required fields: item_id, type_code, content']);
        }

        try {
            // Through the service: the old insert wrote the user id into the
            // contributor foreign key and left out the record and type, so it
            // always failed.
            $id = app(\AhgHeritageManage\Services\HeritageContributionService::class)->submit(
                (int) auth()->id(), (int) $data['item_id'], (string) $data['type_code'], (array) $data['content']);

            return response()->json(['success' => true, 'data' => ['id' => $id, 'status' => 'pending']]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'error' => __('Choose a contribution type and fill in the contribution.')], 422);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Get contribution status (JSON).
     */
    public function apiContributionStatus(Request $request, int $id)
    {
        try {
            $contribution = null;
            if (Schema::hasTable('heritage_contribution')) {
                $contribution = DB::table('heritage_contribution')
                    ->where('id', $id)
                    ->first();
            }

            // The reviewer's notes are for the contributor and the reviewers.
            $mine = $contribution && (int) $contribution->contributor_id === (int) (app(\AhgHeritageManage\Services\HeritageContributionService::class)->contributorForUser((int) auth()->id())->id ?? 0);
            if (! $contribution || (! $mine && ! \AhgCore\Services\AclService::canAdmin(auth()->id()))) {
                return response()->json(['success' => false, 'error' => 'Contribution not found'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $contribution->id,
                    'status' => $contribution->status,
                    'created_at' => $contribution->created_at ?? null,
                    'reviewed_at' => $contribution->reviewed_at ?? null,
                    'review_notes' => $contribution->review_notes ?? null,
                ],
            ]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Suggest tags (JSON).
     */
    public function apiSuggestTags(Request $request)
    {
        $query = trim($request->input('q', ''));
        $limit = min(20, max(1, (int) $request->input('limit', 10)));
        $culture = 'en';

        if (strlen($query) < 2) {
            return response()->json(['success' => true, 'data' => []]);
        }

        try {
            $terms = DB::table('term_i18n as ti')
                ->join('term as t', 'ti.id', '=', 't.id')
                ->where('t.taxonomy_id', 35) // Subjects taxonomy
                ->where('ti.culture', $culture)
                ->where('ti.name', 'LIKE', '%' . $query . '%')
                ->orderBy('ti.name')
                ->limit($limit)
                ->pluck('ti.name')
                ->toArray();

            return response()->json(['success' => true, 'data' => $terms]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Entity detail by type and value (JSON).
     */
    public function apiEntity(Request $request, string $type, string $value)
    {
        $value = urldecode($value);

        try {
            $svc = app(\AhgHeritageManage\Services\HeritageDiscoveryPageService::class);
            $entity = $svc->nodeByTypeValue($type, $value);
            if (! $entity) {
                return response()->json(['success' => false, 'error' => 'Entity not found']);
            }

            return response()->json([
                'success' => true,
                'entity' => $entity,
                'related_entities' => $svc::related((int) $entity->id)->get(['n.*', 'e.relationship_type as relation_type', 'e.weight']),
                'objects' => $svc->entityPage($entity)['objects'],
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('heritage entity lookup failed', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'error' => __('The request could not be completed.')], 500);
        }
    }

    /**
     * API: Related entities for a node (JSON).
     */
    public function apiEntityRelated(Request $request, int $id)
    {
        $limit = min(50, max(5, (int) $request->input('limit', 20)));

        try {
            $related = \AhgHeritageManage\Services\HeritageDiscoveryPageService::related($id, $limit)
                ->get(['n.*', 'e.relationship_type as relation_type', 'e.weight']);

            return response()->json(['success' => true, 'related_entities' => $related]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('heritage related entities failed', ['error' => $e->getMessage()]);

            return response()->json(['success' => false, 'error' => __('The request could not be completed.')], 500);
        }
    }

    /**
     * API: Entity search/autocomplete (JSON).
     */
    public function apiEntitySearch(Request $request)
    {
        $query = trim($request->input('q', ''));
        $type = $request->input('type');
        $limit = min(20, max(5, (int) $request->input('limit', 10)));

        if (strlen($query) < 2) {
            return response()->json(['success' => true, 'results' => []]);
        }

        try {
            $queryBuilder = \AhgHeritageManage\Services\HeritageDiscoveryPageService::nodes()
                ->where('canonical_value', 'LIKE', '%' . $query . '%')
                ->orderByDesc('occurrence_count')
                ->limit($limit);

            if ($type) {
                $queryBuilder->where('entity_type', $type);
            }

            $results = $queryBuilder->select(
                'n.id',
                'entity_type',
                'canonical_value as value',
                'display_label as label',
                'occurrence_count'
            )->get()->toArray();

            return response()->json(['success' => true, 'results' => $results]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }

    /**
     * API: Graph statistics (JSON).
     */
    public function apiGraphStats(Request $request)
    {
        try {
            $stats = [];
            $topEntities = [];

            if (Schema::hasTable('heritage_entity_graph_node')) {
                $stats['total_nodes'] = \AhgHeritageManage\Services\HeritageDiscoveryPageService::nodes()->count();
                $stats['total_edges'] = Schema::hasTable('heritage_entity_graph_edge')
                    ? DB::table('heritage_entity_graph_edge')->count() : 0;
                $stats['by_type'] = \AhgHeritageManage\Services\HeritageDiscoveryPageService::nodes()
                    ->select('entity_type', DB::raw('COUNT(*) as count'))
                    ->groupBy('entity_type')
                    ->pluck('count', 'entity_type')
                    ->toArray();

                $topEntities = \AhgHeritageManage\Services\HeritageDiscoveryPageService::nodes()
                    ->orderByDesc('occurrence_count')
                    ->limit(10)
                    ->select('n.id', 'entity_type', 'canonical_value as value', 'display_label as label', 'occurrence_count')
                    ->get()
                    ->toArray();
            }

            return response()->json([
                'success' => true,
                'stats' => $stats,
                'top_entities' => $topEntities,
            ]);
        } catch (\Exception $e) {
            return $this->failJson($e, __METHOD__);
        }
    }
}
