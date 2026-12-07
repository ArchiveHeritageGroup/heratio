<?php

/**
 * HeritageDashboardController - heritage administration and analytics: admin and analytics dashboards, access requests, landing configuration, admin stubs, analytics alerts, content and search analytics, custodian dashboard, batch, history and items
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
use AhgCore\Support\I18nFallback;

/**
 * heritage administration and analytics: admin and analytics dashboards, access requests, landing configuration, admin stubs, analytics alerts, content and search analytics, custodian dashboard, batch, history and items
 *
 * Split out of HeritageController (shared code in HeritageControllerBase).
 */
class HeritageDashboardController extends HeritageControllerBase
{
    /**
     * Heritage Admin Dashboard.
     */
    public function adminDashboard()
    {
        // User stats
        $totalUsers = 0;
        $activeUsers = 0;
        $newThisMonth = 0;

        if (Schema::hasTable('user')) {
            $totalUsers = DB::table('user')->count();
        }

        // Active users: users who have audit log entries in the last 30 days
        if (Schema::hasTable('ahg_audit_log')) {
            $activeUsers = DB::table('ahg_audit_log')
                ->where('created_at', '>=', now()->subDays(30))
                ->whereNotNull('user_id')
                ->distinct('user_id')
                ->count('user_id');
        }

        // New users this month: users created this month via audit log (action = 'create', entity_type like user)
        if (Schema::hasTable('ahg_audit_log')) {
            $newThisMonth = DB::table('ahg_audit_log')
                ->where('created_at', '>=', now()->startOfMonth())
                ->where('action', 'create')
                ->where('entity_type', 'LIKE', '%user%')
                ->count();
        }

        // Alert counts
        $activeAlerts = 0;
        if (Schema::hasTable('ahg_audit_log')) {
            $activeAlerts = DB::table('ahg_audit_log')
                ->where('status', '!=', 'success')
                ->where('created_at', '>=', now()->subDays(7))
                ->count();
        }

        // Heritage asset stats
        $totalAssets = 0;
        $totalAssetValue = 0;
        $pendingAssets = 0;
        $recognisedAssets = 0;
        if (Schema::hasTable('heritage_asset')) {
            $totalAssets = DB::table('heritage_asset')->count();
            $totalAssetValue = (float) DB::table('heritage_asset')->sum('current_carrying_amount');
            $pendingAssets = DB::table('heritage_asset')->where('recognition_status', 'pending')->count();
            $recognisedAssets = DB::table('heritage_asset')->where('recognition_status', 'recognised')->count();
        }

        // Heritage tenant info
        $tenants = collect();
        if (Schema::hasTable('heritage_tenant')) {
            $tenants = DB::table('heritage_tenant')->orderBy('name')->get();
        }

        return view('ahg-heritage-manage::admin-dashboard', compact(
            'totalUsers',
            'activeUsers',
            'newThisMonth',
            'activeAlerts',
            'totalAssets',
            'totalAssetValue',
            'pendingAssets',
            'recognisedAssets',
            'tenants'
        ));
    }

    /**
     * Heritage Analytics Dashboard.
     */
    public function analyticsDashboard(Request $request)
    {
        $days = (int) $request->input('days', 30);
        if (!in_array($days, [7, 30, 90])) {
            $days = 30;
        }

        $since = now()->subDays($days);

        $pageViews = 0;
        $searches = 0;
        $downloads = 0;
        $uniqueVisitors = 0;
        $avgResults = 0;
        $zeroResultRate = 0;
        $clickThroughRate = 0;
        $pendingRequests = 0;
        $approvalRate = 0;
        $popiaFlags = 0;

        if (Schema::hasTable('ahg_audit_log')) {
            // Page views: all entries with action 'view' or 'browse'
            $pageViews = DB::table('ahg_audit_log')
                ->where('created_at', '>=', $since)
                ->whereIn('action', ['view', 'browse', 'index'])
                ->count();

            // Searches
            $searches = DB::table('ahg_audit_log')
                ->where('created_at', '>=', $since)
                ->where('action', 'search')
                ->count();

            // Downloads
            $downloads = DB::table('ahg_audit_log')
                ->where('created_at', '>=', $since)
                ->where('action', 'download')
                ->count();

            // Unique visitors by distinct user_id or ip_address
            $uniqueByUser = DB::table('ahg_audit_log')
                ->where('created_at', '>=', $since)
                ->whereNotNull('user_id')
                ->distinct('user_id')
                ->count('user_id');

            $uniqueByIp = DB::table('ahg_audit_log')
                ->where('created_at', '>=', $since)
                ->whereNull('user_id')
                ->whereNotNull('ip_address')
                ->distinct('ip_address')
                ->count('ip_address');

            $uniqueVisitors = $uniqueByUser + $uniqueByIp;

            // Search performance from metadata JSON
            if ($searches > 0) {
                $searchLogs = DB::table('ahg_audit_log')
                    ->where('created_at', '>=', $since)
                    ->where('action', 'search')
                    ->whereNotNull('metadata')
                    ->select('metadata')
                    ->limit(1000)
                    ->get();

                $totalResults = 0;
                $zeroResults = 0;
                $clickedResults = 0;

                foreach ($searchLogs as $log) {
                    $meta = json_decode($log->metadata, true);
                    if (is_array($meta)) {
                        $resultCount = $meta['result_count'] ?? $meta['results'] ?? null;
                        if ($resultCount !== null) {
                            $totalResults += (int) $resultCount;
                            if ((int) $resultCount === 0) {
                                $zeroResults++;
                            }
                        }
                        if (!empty($meta['clicked'])) {
                            $clickedResults++;
                        }
                    }
                }

                $searchCount = $searchLogs->count();
                if ($searchCount > 0) {
                    $avgResults = round($totalResults / $searchCount, 1);
                    $zeroResultRate = round(($zeroResults / $searchCount) * 100, 1);
                    $clickThroughRate = round(($clickedResults / $searchCount) * 100, 1);
                }
            }

            // Access control stats
            $pendingRequests = DB::table('ahg_audit_log')
                ->where('action', 'access_request')
                ->where('status', 'pending')
                ->count();

            $totalAccessRequests = DB::table('ahg_audit_log')
                ->where('action', 'access_request')
                ->where('created_at', '>=', $since)
                ->count();

            $approvedRequests = DB::table('ahg_audit_log')
                ->where('action', 'access_request')
                ->where('status', 'success')
                ->where('created_at', '>=', $since)
                ->count();

            $approvalRate = $totalAccessRequests > 0
                ? round(($approvedRequests / $totalAccessRequests) * 100, 1)
                : 0;

            $popiaFlags = DB::table('ahg_audit_log')
                ->where('created_at', '>=', $since)
                ->where('security_classification', 'popia')
                ->count();
        }

        // Trends: daily search and click counts from audit log
        $trendSearches = [];
        $trendClicks = [];
        if (Schema::hasTable('ahg_audit_log')) {
            $searchTrends = DB::table('ahg_audit_log')
                ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as cnt'))
                ->where('created_at', '>=', $since)
                ->where('action', 'search')
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('day')
                ->pluck('cnt', 'day')
                ->toArray();

            $clickTrends = DB::table('ahg_audit_log')
                ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as cnt'))
                ->where('created_at', '>=', $since)
                ->where('action', 'view')
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('day')
                ->pluck('cnt', 'day')
                ->toArray();

            // Fill all dates in range so chart has continuous x-axis
            $current = $since->copy();
            $end = now();
            while ($current->lte($end)) {
                $dateStr = $current->toDateString();
                $trendSearches[$dateStr] = $searchTrends[$dateStr] ?? 0;
                $trendClicks[$dateStr] = $clickTrends[$dateStr] ?? 0;
                $current->addDay();
            }
        }

        // Heritage analytics daily metrics (supplement audit-log-based stats)
        $dailyMetrics = collect();
        $metricTotals = [];
        if (Schema::hasTable('heritage_analytics_daily')) {
            $dailyMetrics = DB::table('heritage_analytics_daily')
                ->where('date', '>=', $since->toDateString())
                ->orderBy('date')
                ->get();

            // Aggregate by metric_type
            $metricTotals = DB::table('heritage_analytics_daily')
                ->select('metric_type', DB::raw('SUM(metric_value) as total'), DB::raw('AVG(change_percent) as avg_change'))
                ->where('date', '>=', $since->toDateString())
                ->groupBy('metric_type')
                ->pluck('total', 'metric_type')
                ->toArray();
        }

        return view('ahg-heritage-manage::analytics-dashboard', compact(
            'days',
            'pageViews',
            'searches',
            'downloads',
            'uniqueVisitors',
            'avgResults',
            'zeroResultRate',
            'clickThroughRate',
            'pendingRequests',
            'approvalRate',
            'popiaFlags',
            'dailyMetrics',
            'metricTotals'
        ));
    }

    // ──────────────────────────────────────────────────────────────────────
    // Admin heritage pages
    // ──────────────────────────────────────────────────────────────────────

    public function adminAccessRequests() { return view('ahg-heritage-manage::admin-access-requests', ['items' => collect()]); }

    // adminBranding() removed: theme/branding lives only in Settings → Themes.
    // The route now redirects to `settings.themes`.
    /**
     * Heritage Landing Config admin form. GET renders the form pre-filled
     * from the single-row heritage_landing_config table + heritage_hero_slide
     * rows; POST validates + upserts the config row. Closes #78.
     *
     * The hero-slide CRUD lives at /heritage/admin/hero-slides - this form
     * surfaces the existing rows for context only.
     */
    public function adminConfig(Request $request)
    {
        if ($request->isMethod('post')) {
            return $this->adminConfigStore($request);
        }
        $config     = Schema::hasTable('heritage_landing_config')
            ? DB::table('heritage_landing_config')->first()
            : null;
        $heroImages = Schema::hasTable('heritage_hero_slide')
            ? DB::table('heritage_hero_slide')->orderBy('display_order')->get()->map(fn ($r) => (array) $r)->toArray()
            : [];
        // ?lang=xx edits that language's hero text; no lang edits the main row,
        // which every language falls back to.
        $languages   = $this->landingLanguages();
        $lang        = in_array($request->query('lang'), $languages, true) ? $request->query('lang') : '';
        $translation = ($lang && $config && Schema::hasTable('heritage_landing_config_i18n'))
            ? DB::table('heritage_landing_config_i18n')->where('config_id', $config->id)->where('culture', $lang)->first()
            : null;
        return view('ahg-heritage-manage::admin-config', compact('config', 'heroImages', 'languages', 'lang', 'translation'));
    }

    private function landingLanguages(): array
    {
        return DB::table('setting')->where('scope', 'i18n_languages')->where('editable', 1)->pluck('name')->all();
    }

    /**
     * POST handler for the heritage landing config form. Upserts the single
     * heritage_landing_config row (insert if missing, update if present).
     * Validates each field; suggested_searches is split on newlines and
     * stored as JSON; checkboxes use $request->has() (present-when-ticked).
     */
    private function adminConfigStore(Request $request)
    {
        if (!Schema::hasTable('heritage_landing_config')) {
            return redirect()->route('heritage.admin-config')
                ->with('error', __('heritage_landing_config table not installed; run migrations first.'));
        }
        $lang = (string) $request->input('lang', '');
        if ($lang !== '') {
            return $this->adminConfigStoreTranslation($request, $lang);
        }
        $validated = $request->validate([
            'hero_tagline'             => 'nullable|string|max:500',
            'hero_subtext'             => 'nullable|string|max:500',
            'hero_search_placeholder'  => 'nullable|string|max:255',
            'suggested_searches'       => 'nullable|string',
            'hero_effect'              => 'nullable|in:kenburns,fade,none',
            'hero_rotation_seconds'    => 'nullable|integer|min:1|max:60',
            'primary_color'            => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/',
            'secondary_color'          => 'nullable|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);
        $rawSuggestions = (string) ($validated['suggested_searches'] ?? '');
        $suggestions = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $rawSuggestions)), fn ($s) => $s !== ''));
        $payload = [
            'hero_tagline'             => $validated['hero_tagline']            ?? null,
            'hero_subtext'             => $validated['hero_subtext']            ?? null,
            'hero_search_placeholder'  => $validated['hero_search_placeholder'] ?? null,
            'suggested_searches'       => json_encode($suggestions, JSON_UNESCAPED_SLASHES),
            'hero_effect'              => $validated['hero_effect']             ?? 'kenburns',
            'hero_rotation_seconds'    => (int) ($validated['hero_rotation_seconds'] ?? 8),
            'show_curated_stories'     => $request->has('show_curated_stories')    ? 1 : 0,
            'show_community_activity'  => $request->has('show_community_activity') ? 1 : 0,
            'show_filters'             => $request->has('show_filters')            ? 1 : 0,
            'show_stats'               => $request->has('show_stats')              ? 1 : 0,
            'show_recent_additions'    => $request->has('show_recent_additions')   ? 1 : 0,
            'primary_color'            => ($validated['primary_color']   ?? '') ?: '#0d6efd',
            'secondary_color'          => ($validated['secondary_color'] ?? '') ?: null,
            'updated_at'               => now(),
        ];
        $existing = DB::table('heritage_landing_config')->first();
        if ($existing) {
            DB::table('heritage_landing_config')->where('id', $existing->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            DB::table('heritage_landing_config')->insert($payload);
        }
        return redirect()->route('heritage.admin-config')
            ->with('success', __('Heritage landing configuration saved.'));
    }

    /**
     * Save one language's hero text. Only the four text fields are per language;
     * a blank field falls back to the main text on the landing page.
     */
    private function adminConfigStoreTranslation(Request $request, string $lang)
    {
        if (! in_array($lang, $this->landingLanguages(), true)) {
            return redirect()->route('heritage.admin-config')->with('error', __('That language is not enabled.'));
        }
        if (! Schema::hasTable('heritage_landing_config_i18n')) {
            return redirect()->route('heritage.admin-config')
                ->with('error', __('heritage_landing_config_i18n table not installed; run migrations first.'));
        }
        $v = $request->validate([
            'hero_tagline'            => 'nullable|string|max:500',
            'hero_subtext'            => 'nullable|string|max:500',
            'hero_search_placeholder' => 'nullable|string|max:255',
            'suggested_searches'      => 'nullable|string',
        ]);
        $configId = DB::table('heritage_landing_config')->value('id')
            ?? DB::table('heritage_landing_config')->insertGetId(['created_at' => now(), 'updated_at' => now()]);
        $suggestions = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) ($v['suggested_searches'] ?? ''))), fn ($s) => $s !== ''));
        DB::table('heritage_landing_config_i18n')->updateOrInsert(
            ['config_id' => $configId, 'culture' => $lang],
            [
                'hero_tagline'            => $v['hero_tagline'] ?? null,
                'hero_subtext'            => $v['hero_subtext'] ?? null,
                'hero_search_placeholder' => $v['hero_search_placeholder'] ?? null,
                'suggested_searches'      => json_encode($suggestions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_at'              => now(),
                'created_at'              => now(),
            ]
        );

        return redirect()->route('heritage.admin-config', ['lang' => $lang])
            ->with('success', __('Heritage landing text saved for :language.', ['language' => $lang]));
    }

    public function adminEmbargoes() { return view('ahg-heritage-manage::admin-embargoes', ['items' => collect()]); }

    public function adminFeaturedCollections() { return view('ahg-heritage-manage::admin-featured-collections', ['items' => collect()]); }

    public function adminFeatures() { return view('ahg-heritage-manage::admin-features', ['items' => collect()]); }

    public function adminHeroSlides() { return view('ahg-heritage-manage::admin-hero-slides', ['items' => collect()]); }

    public function adminPopia() { return view('ahg-heritage-manage::admin-popia', ['items' => collect()]); }

    public function adminUsers() { return view('ahg-heritage-manage::admin-users', ['items' => collect()]); }

    public function analyticsAlerts() { return view('ahg-heritage-manage::analytics-alerts', ['stats' => [], 'records' => []]); }

    /**
     * Content insights - #1478. Was a one-line stub returning ['stats','records']
     * while the view reads $contentData and $qualityIssues, so the page showed
     * nothing on every request.
     *
     * WHAT THIS PAGE CAN AND CANNOT KNOW. The quality checks below are computed
     * from the records themselves and are real. Views, downloads and
     * click-through are NOT: this instance has no view- or download-tracking
     * table of any kind, so there is nothing to report. They are returned as
     * null rather than 0, and the view renders "not tracked" - 0 views would
     * read as a measurement meaning nobody looked, which is a different and
     * false statement. That distinction is the whole subject of #1478.
     */
    public function analyticsContent()
    {
        $contentData = [
            'summary' => ['total_items' => 0, 'total_views' => null, 'total_downloads' => null, 'avg_ctr' => null],
            'top_content' => [],
            'low_performing' => [],
        ];
        $qualityIssues = [];

        try {
            $culture = app()->getLocale();

            $published = fn () => DB::table('information_object as io')
                ->where('io.id', '!=', 1)
                ->whereExists(function ($sub) {
                    $sub->select(DB::raw(1))->from('status as pub')
                        ->whereRaw('pub.object_id = io.id')
                        ->where('pub.type_id', '=', 158)
                        ->where('pub.status_id', '=', 160);
                });

            $contentData['summary']['total_items'] = (clone $published())->count();

            $withI18n = fn () => (clone $published())
                ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                    $j->on('io.id', '=', 'i18n.id')->where('i18n.culture', '=', $culture);
                })
                ->leftJoin('slug as s', 's.object_id', '=', 'io.id');

            // No scope and content - the element that says what a record IS.
            $missing = (clone $withI18n())
                ->where(function ($w) {
                    $w->whereNull('i18n.scope_and_content')->orWhere('i18n.scope_and_content', '');
                })
                ->limit(25)
                ->select('i18n.title', 's.slug', DB::raw("'missing_description' as issue_type"),
                    DB::raw("'No scope and content recorded' as details"))
                ->get();

            // Published, described, but nothing digitised against it.
            $noDigital = (clone $withI18n())
                ->whereNotExists(function ($sub) {
                    $sub->select(DB::raw(1))->from('digital_object as d')
                        ->whereRaw('d.object_id = io.id')->whereNull('d.parent_id');
                })
                ->limit(25)
                ->select('i18n.title', 's.slug', DB::raw("'no_digital_object' as issue_type"),
                    DB::raw("'No digital object attached' as details"))
                ->get();

            // Described but thin: no extent and no access conditions.
            $poor = (clone $withI18n())
                ->whereNotNull('i18n.scope_and_content')->where('i18n.scope_and_content', '!=', '')
                ->where(function ($w) {
                    $w->whereNull('i18n.extent_and_medium')->orWhere('i18n.extent_and_medium', '');
                })
                ->where(function ($w) {
                    $w->whereNull('i18n.access_conditions')->orWhere('i18n.access_conditions', '');
                })
                ->limit(25)
                ->select('i18n.title', 's.slug', DB::raw("'poor_metadata' as issue_type"),
                    DB::raw("'No extent and no access conditions' as details"))
                ->get();

            // broken_links is a type the view colours but nothing here produces:
            // detecting a dead link means fetching every URL in the corpus, which
            // is a scheduled job and not something a page load may do. Absent
            // rather than faked.
            $qualityIssues = $missing->concat($noDigital)->concat($poor)->all();

            // "Needs attention" is driven by the quality checks, not by view
            // counts - those do not exist. Each row carries its issue label; the
            // view's view_count column falls back to 0 and is why the template
            // now labels that column honestly.
            $contentData['low_performing'] = collect($qualityIssues)
                ->take(10)
                ->map(function ($r) {
                    $r->issue = match ($r->issue_type) {
                        'missing_description' => 'No description',
                        'no_digital_object' => 'Not digitised',
                        default => 'Thin metadata',
                    };

                    return $r;
                })
                ->all();
        } catch (\Throwable $e) {
            // Leave the honest empty state rather than half a page.
        }

        // The view rebinds $qualityIssues from $contentData['quality_issues'] in
        // its own @php block, so a separately-passed $qualityIssues is silently
        // overwritten with []. Passing it BOTH ways would be superstition; it
        // goes where the view actually reads it. Caught by checking the rendered
        // HTML rather than the controller's return value - the exact mistake
        // this whole issue is about, nearly shipped inside the fix for it.
        $contentData['quality_issues'] = $qualityIssues;

        return view('ahg-heritage-manage::analytics-content', compact('contentData'));
    }

    /**
     * Search analytics from ahg_search_query_log - #1478.
     *
     * This was a one-line stub returning ['stats' => [], 'records' => []] while
     * the view loops $popularQueries, $zeroResultQueries, $trendingQueries,
     * $conversion and $patterns. None of those names was ever passed, so the
     * page rendered its empty state on every request whatever had been searched.
     *
     * Everything here comes from ahg_search_query_log, which records the query,
     * how many results it returned, whether a result was clicked and when. No
     * figure on this page is estimated.
     */
    public function analyticsSearch()
    {
        $empty = [
            'popularQueries' => [], 'zeroResultQueries' => [], 'trendingQueries' => [],
            'conversion' => ['total_searches' => 0, 'result_rate' => 0, 'conversion_rate' => 0],
            'patterns' => [],
        ];

        if (! Schema::hasTable('ahg_search_query_log')) {
            return view('ahg-heritage-manage::analytics-search', $empty);
        }

        try {
            $since = now()->subDays(30);

            $agg = fn () => DB::table('ahg_search_query_log')
                ->where('executed_at', '>=', $since)
                ->groupBy('query')
                ->select(
                    DB::raw('query as query_text'),
                    DB::raw('COUNT(*) as search_count'),
                    // click_position is null when nothing was clicked, so a
                    // count of non-null rows IS the click count.
                    DB::raw('SUM(CASE WHEN click_position IS NOT NULL THEN 1 ELSE 0 END) as total_clicks'),
                    DB::raw('MAX(executed_at) as last_searched')
                );

            $popularQueries = (clone $agg())->orderByDesc('search_count')->limit(10)->get()->all();

            $zeroResultQueries = (clone $agg())->having(DB::raw('MAX(result_count)'), '=', 0)
                ->orderByDesc('search_count')->limit(10)->get()->all();

            $total = DB::table('ahg_search_query_log')->where('executed_at', '>=', $since)->count();
            $withResults = DB::table('ahg_search_query_log')->where('executed_at', '>=', $since)->where('result_count', '>', 0)->count();
            $withClicks = DB::table('ahg_search_query_log')->where('executed_at', '>=', $since)->whereNotNull('click_position')->count();

            $conversion = [
                'total_searches' => $total,
                'result_rate' => $total ? round($withResults / $total * 100, 1) : 0,
                'conversion_rate' => $total ? round($withClicks / $total * 100, 1) : 0,
            ];

            $patterns = ['by_day_of_week' => DB::table('ahg_search_query_log')
                ->where('executed_at', '>=', $since)
                ->groupBy(DB::raw('DAYNAME(executed_at)'))
                ->pluck(DB::raw('COUNT(*)'), DB::raw('DAYNAME(executed_at)'))
                ->all()];

            // Trending: this week against the one before. A query with no prior
            // searches is NOT reported as infinite growth - it has no trend yet,
            // only a first appearance, and "+100%" for a single search would be
            // the most misleading number on the page.
            $thisWeek = $this->searchCountsBetween(now()->subDays(7), now());
            $lastWeek = $this->searchCountsBetween(now()->subDays(14), now()->subDays(7));

            $trendingQueries = [];
            foreach ($thisWeek as $q => $now) {
                $before = $lastWeek[$q] ?? 0;
                if ($before > 0 && $now > $before) {
                    $trendingQueries[] = [
                        'query' => $q,
                        'growth_percent' => (int) round(($now - $before) / $before * 100),
                    ];
                }
            }
            usort($trendingQueries, fn ($a, $b) => $b['growth_percent'] <=> $a['growth_percent']);
            $trendingQueries = array_slice($trendingQueries, 0, 9);

            return view('ahg-heritage-manage::analytics-search', compact(
                'popularQueries', 'zeroResultQueries', 'trendingQueries', 'conversion', 'patterns'
            ));
        } catch (\Throwable $e) {
            return view('ahg-heritage-manage::analytics-search', $empty);
        }
    }

    /** Query => search count within a window, for the trend comparison. */
    private function searchCountsBetween($from, $to): array
    {
        return DB::table('ahg_search_query_log')
            ->whereBetween('executed_at', [$from, $to])
            ->groupBy('query')
            ->pluck(DB::raw('COUNT(*)'), 'query')
            ->all();
    }

    public function custodianBatch() { return view('ahg-heritage-manage::custodian-batch', ['items' => collect()]); }

    public function custodianHistory() { return view('ahg-heritage-manage::custodian-history', ['items' => collect()]); }

    public function custodianItem(int $id) { return view('ahg-heritage-manage::custodian-item', ['items' => collect()]); }

    /**
     * Custodian item by slug.
     */
    public function custodianItemBySlug(string $slug)
    {
        $culture = 'en';

        $item = DB::table('information_object as io')
            ->join('slug as s', 'io.id', '=', 's.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $culture))
            ->where('s.slug', $slug)
            ->select('io.*', I18nFallback::col('ioi', 'title', 'title'), 's.slug')
            ->first();

        if (!$item) {
            abort(404);
        }

        return view('ahg-heritage-manage::custodian-item', [
            'item' => $item,
            'items' => collect(),
        ]);
    }

    /**
     * Heritage Custodian Dashboard.
     */
    public function custodianDashboard()
    {
        $runningJobs = 0;
        $completedToday = 0;
        $itemsThisMonth = 0;

        if (Schema::hasTable('job')) {
            // Running jobs: status_id for running (typically status_id that is not completed)
            // AtoM job status: 1=running, 2=error, 3=completed
            $runningJobs = DB::table('job')
                ->where('status_id', 1)
                ->count();

            $completedToday = DB::table('job')
                ->whereNotNull('completed_at')
                ->whereDate('completed_at', today())
                ->count();

            $itemsThisMonth = DB::table('job')
                ->whereNotNull('completed_at')
                ->where('completed_at', '>=', now()->startOfMonth())
                ->count();
        }

        // Recent activity from ahg_audit_log
        $recentActivity = collect();
        $topContributors = collect();
        $activityByCategory = collect();

        if (Schema::hasTable('ahg_audit_log')) {
            $recentActivity = DB::table('ahg_audit_log')
                ->orderByDesc('created_at')
                ->limit(20)
                ->get();

            $topContributors = DB::table('ahg_audit_log')
                ->select('username', DB::raw('COUNT(*) as action_count'))
                ->where('created_at', '>=', now()->subDays(30))
                ->whereNotNull('username')
                ->where('username', '!=', '')
                ->groupBy('username')
                ->orderByDesc('action_count')
                ->limit(10)
                ->get();

            $activityByCategory = DB::table('ahg_audit_log')
                ->select('action', DB::raw('COUNT(*) as total'))
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy('action')
                ->orderByDesc('total')
                ->get();
        }

        return view('ahg-heritage-manage::custodian-dashboard', compact(
            'runningJobs',
            'completedToday',
            'itemsThisMonth',
            'recentActivity',
            'topContributors',
            'activityByCategory'
        ));
    }
}
