<?php

/**
 * DisplayController - GLAM browse: browse, AJAX browse, print view, CSV export, embedded browse, collection explore pages and the filter, facet and text-search engine behind them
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

namespace AhgDisplay\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use AhgCore\Services\SettingHelper;
use AhgCore\Support\TenantScope;
use AhgDisplay\Services\DisplayTypeDetector;
use AhgDisplay\Services\TitleSortService;
use AhgCore\Support\I18nFallback;
use AhgDisplay\Controllers\Concerns\BrowseTextSearch;
use AhgDisplay\Controllers\Concerns\BrowseFacets;

/**
 * GLAM browse: browse, AJAX browse, print view, CSV export, embedded browse, collection explore pages and the filter, facet and text-search engine behind them
 *
 * Split out of DisplayController (shared code in DisplayControllerBase).
 */
class DisplayController extends DisplayControllerBase
{
    use BrowseFacets;
    use BrowseTextSearch;

    // Browse state properties (shared between browse/applyFilters/helper methods)
    protected ?string $typeFilter = null;
    protected ?string $parentId = null;
    protected string $topLevelOnly = '0';
    protected ?string $hasDigital = null;
    protected ?string $creatorFilter = null;
    protected ?string $subjectFilter = null;
    protected ?string $placeFilter = null;
    protected ?string $genreFilter = null;
    protected ?string $levelFilter = null;
    protected ?string $mediaFilter = null;
    protected ?string $repoFilter = null;
    // Library-only facets (only meaningful when result set includes library_item rows)
    protected ?string $materialTypeFilter = null;
    protected ?string $conditionGradeFilter = null;
    protected ?string $acquisitionMethodFilter = null;
    protected ?string $circulationStatusFilter = null;
    protected ?string $queryFilter = null;
    protected ?array $queryFilterTerms = null;
    /** heratio#1583: close-match ids from the index when the search found nothing; replaces the text match. */
    protected ?array $fuzzyMatchIds = null;
    /** Vector-search matches for ?semantic=1, best first; already filtered to what the viewer may see. */
    protected array $semanticIds = [];
    protected ?string $titleFilter = null;
    protected ?string $identifierFilter = null;
    protected ?string $referenceCodeFilter = null;
    protected ?string $scopeAndContentFilter = null;
    protected ?string $extentAndMediumFilter = null;
    protected ?string $archivalHistoryFilter = null;
    protected ?string $acquisitionFilter = null;
    protected ?string $creatorSearchFilter = null;
    protected ?string $subjectSearchFilter = null;
    protected ?string $placeSearchFilter = null;
    protected ?string $genreSearchFilter = null;
    protected ?string $startDateFilter = null;
    protected ?string $endDateFilter = null;
    protected string $rangeTypeFilter = 'inclusive';
    protected bool $isAuthenticated = false;

    // Fulltext / sector search caches (per-request)
    protected static ?bool $fulltextAvailable = null;
    protected static ?array $sectorSearchTables = null;

    /**
     * Per-request memo for resolveTextMatchIds(), keyed by search terms. The
     * browse page applies the same text filter eight times (page, count, and
     * six facets); without this the resolve itself would simply repeat.
     * Values are int[] on success, or null meaning "use the correlated path".
     *
     * @var array<string, array<int,int>|null>
     */
    protected static array $textMatchIdCache = [];

    /**
     * Widest match set still worth inlining as an id list. Beyond this the
     * placeholder count gets unreasonable (MySQL caps a prepared statement at
     * 65,535) and a scan is the better plan, so the query falls back.
     */
    protected const TEXT_MATCH_ID_CAP = 20000;

    /** Most hits taken from Elasticsearch: its default max_result_window. */
    protected const ES_MATCH_LIMIT = 10000;

    /** Per-request memo of the ahg_display_search_es setting. */
    protected static ?bool $searchEs = null;

    /**
     * Default for the topLevel browse filter when the request omits it.
     * Operator setting `browse_default_top_level`; '0' (show all descriptions)
     * preserves the historical behaviour when the setting is unset.
     *
     * AtoM defaults browse to top-level (informationobject/browseAction sets
     * topLod = true) and offers a removable filter to show everything.
     */
    protected static function defaultTopLevel(): string
    {
        $v = trim((string) \AhgCore\Services\AhgSettingsService::get('browse_default_top_level', '0'));

        return filter_var($v, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
    }

    // =========================================================================
    // 2. BROWSE - Main GLAM browse with all filters, facets, pagination, sorting
    // =========================================================================

    public function browse(Request $request)
    {
        // Master kill-switch (issue #93). Disabled by /admin/ahgSettings/themes
        // -> "Enable GLAM browse" toggle. When off, the route 404s so the
        // sector show pages and other entry points become the only browse
        // surfaces. Default is on.
        if (!\AhgCore\Services\AhgSettingsService::getBool('enable_glam_browse', true)) {
            abort(404);
        }

        $culture = app()->getLocale();
        $this->isAuthenticated = auth()->check();

        $page = max(1, (int) $request->input('page', 1));

        // Read limit: display browse has its own 10-100 range control
        $limit = (int) $request->input('limit', SettingHelper::hitsPerPage());
        if ($limit < 10) $limit = 10;
        if ($limit > 100) $limit = 100;

        // settings.sort_browser_anonymous / sort_browser_user (#80): defaults
        // for browse sort when ?sort= isn't in the request. Anonymous + auth'd
        // users get separate defaults. Unrecognised tokens fall through the
        // switch below to the default title sort, so an operator-typed value
        // can never break the page.
        $defaultSort = auth()->check()
            ? \AhgCore\Support\GlobalSettings::sortBrowserUser()
            : \AhgCore\Support\GlobalSettings::sortBrowserAnonymous();
        // A search ranks by relevance unless a sort was chosen: the title/date default put
        // the 100 meaning-based matches of a semantic search in alphabetical order.
        $sort = $request->input('sort', trim((string) $request->input('query', '')) !== ''
            ? 'relevance' : ($defaultSort !== '' ? $defaultSort : 'date'));
        $defaultSortDir = auth()->check()
            ? \AhgCore\Support\GlobalSettings::sortBrowserDirectionUser()
            : \AhgCore\Support\GlobalSettings::sortBrowserDirectionAnonymous();
        $sortDir = $request->input('sortDir', $request->input('dir', $defaultSortDir));
        // The view asked for, else the signed-in user's saved default, else the
        // administrator's default for descriptions (or for digital objects when
        // browsing with the digital-object filter), else cards. These settings
        // existed in the settings screens but nothing read them.
        $viewMode = $request->input('view') ?: $this->defaultViewMode($request);

        $semanticEnabled = $this->loadFilters($request);

        $originalQuery = $this->queryFilter;
        $esAssistedSearch = false;
        $searchSyntaxHelp = $this->searchUsesEs();

        if ($viewMode === 'graph' && class_exists(\AhgApi\Services\ExplorerDataService::class)) {
            return $this->graphView($request);
        }

        // heratio#1583: a search that finds nothing gets a did-you-mean and,
        // where one finds anything, close matches or the corrected query -
        // always labelled, never applied silently. Runs before the facets so
        // they count what is shown.
        ['didYouMean' => $didYouMean, 'correctedQuery' => $correctedQuery, 'closeMatchesFor' => $closeMatchesFor]
            = $this->searchCorrection($request, $culture);

        // Load facets: live counts scoped to current filters when filters active,
        // otherwise use cached counts for performance
        $hasFilters = $this->typeFilter || $this->parentId || $this->creatorFilter
            || $this->subjectFilter || $this->placeFilter || $this->genreFilter
            || $this->levelFilter || $this->mediaFilter || $this->repoFilter
            || $this->queryFilter || $this->hasDigital
            || $this->materialTypeFilter || $this->conditionGradeFilter
            || $this->acquisitionMethodFilter || $this->circulationStatusFilter
            // heratio#1589: the advanced-search fields and criteria rows narrow the
            // results too, so the facets must be counted live for them as well.
            || $this->titleFilter || $this->identifierFilter || $this->referenceCodeFilter
            || $this->scopeAndContentFilter || $this->extentAndMediumFilter || $this->archivalHistoryFilter
            || $this->acquisitionFilter || $this->creatorSearchFilter || $this->subjectSearchFilter
            || $this->placeSearchFilter || $this->genreSearchFilter || $this->startDateFilter || $this->endDateFilter
            || array_filter(array_map(fn ($v) => is_string($v) ? trim($v) : '', (array) request()->input('sq', [])))
            || request()->filled('sq0');

        // #114 multi_repository: when off, the repository facet is meaningless
        // (browse is locked to a single repo). Skip the facet build entirely
        // and pass an empty collection to the view so the sidebar card
        // hides itself - the facet partial only renders when the collection
        // is non-empty.
        $singleRepoMode = !\AhgCore\Support\GlobalSettings::multiRepository();

        // The unfiltered page reads display_facet_cache, which a scheduled job fills.
        // On a new install (or before that job first runs) the table is empty and every
        // facet vanished as soon as the last filter was cleared; count live instead.
        $facetCacheBuilt = ! $hasFilters && \Illuminate\Support\Facades\Schema::hasTable('display_facet_cache')
            && DB::table('display_facet_cache')->exists();

        if ($hasFilters || ! $facetCacheBuilt) {
            $types = $this->getLiveFacet('type');
            $levels = $this->getLiveFacet('level');
            $repositories = $singleRepoMode ? collect() : $this->getLiveFacet('repository');
            $creators = $this->getLiveFacet('creator');
            $subjects = $this->getLiveFacet('subject');
            $places = $this->getLiveFacet('place');
            $genres = $this->getLiveFacet('genre');
            $mediaTypes = $this->getLiveFacet('media_type');
        } else {
            $sfx = $this->viewerIsStaff() ? '_all' : '';
            $types = $this->getCachedFacet('glam_type' . $sfx, 'object_type');
            $levels = $this->getCachedFacet('level' . $sfx);
            $repositories = $singleRepoMode ? collect() : $this->getCachedFacet('repository' . $sfx);
            $creators = $this->getCachedFacet('creator' . $sfx);
            $subjects = $this->getCachedFacet('subject' . $sfx);
            $places = $this->getCachedFacet('place' . $sfx);
            $genres = $this->getCachedFacet('genre' . $sfx);
            $mediaTypes = $this->getCachedFacet('media_type' . $sfx, 'media_type');
        }

        // Library-only facets: always live (no display_facet_cache row), cheap
        // queries because they hit a small table. The view skips empty results,
        // so on archive-only browses these blocks don't render.
        $materialTypes      = $this->getLiveFacet('material_type');
        $conditionGrades    = $this->getLiveFacet('condition_grade');
        $acquisitionMethods = $this->getLiveFacet('acquisition_method');
        $circulationStatuses = $this->getLiveFacet('circulation_status');

        // Discovery integration - skipped (ahgDiscoveryPlugin not yet migrated)
        $discoveryMode = false;
        $discoveryExpanded = null;
        $discoveryMeta = [];
        $esIds = null;

        // Classic path: SQL count.
        //
        // display_object_config is joined ONLY when something actually filters
        // on it. applyFilters() touches doc.object_type for the sector/type
        // filter and nothing else, so with no type filter the join contributes
        // no rows and no predicate - it just makes the count walk a second
        // table: 3,063ms with it versus 1,894ms without on atom.theahg.co.za,
        // for the identical answer (454,392).
        $countQuery = DB::table('information_object as io')->where('io.id', '>', 1);
        if ($this->typeFilter) {
            $countQuery->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id');
        }

        $this->applyFilters($countQuery);
        $total = $this->cachedCount($countQuery);

        $totalPages = (int) ceil($total / $limit);

        // Build main query - culture-fallback to lang/{fallback_locale} so a
        // record that only has English doesn't render as "[Untitled]" when
        // browsed in af/zu/etc. Pattern mirrors AhgCore\Traits\WithCultureFallback.
        $fallback = config('app.fallback_locale', 'en');
        $query = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                $j->on('io.id', '=', 'i18n.id')->where('i18n.culture', '=', $culture);
            })
            ->leftJoin('information_object_i18n as i18n_fb', function ($j) use ($fallback) {
                $j->on('io.id', '=', 'i18n_fb.id')->where('i18n_fb.culture', '=', $fallback);
            })
            ->leftJoin('term_i18n as level', function ($j) use ($culture) {
                $j->on('io.level_of_description_id', '=', 'level.id')->where('level.culture', '=', $culture);
            })
            ->leftJoin('term_i18n as level_fb', function ($j) use ($fallback) {
                $j->on('io.level_of_description_id', '=', 'level_fb.id')->where('level_fb.culture', '=', $fallback);
            })
            ->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id')
            ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
            // #763 FRBR work-set clustering: pull library_item.work_key into the
            // hit-list so the renderer can collapse manifestations of the same
            // Work into a single row with a 'View all editions' expander.
            ->leftJoin('library_item as li_wk', 'io.id', '=', 'li_wk.information_object_id')
            ->where('io.id', '>', 1)
            ->select(
                'io.id', 'io.identifier', 'io.parent_id',
                DB::raw("COALESCE(NULLIF(i18n.title, ''), i18n_fb.title) AS title"),
                DB::raw("COALESCE(NULLIF(i18n.scope_and_content, ''), i18n_fb.scope_and_content) AS scope_and_content"),
                DB::raw("COALESCE(NULLIF(level.name, ''), level_fb.name) AS level_name"),
                'doc.object_type', 'slug.slug', 'li_wk.work_key'
            );

        // Apply all filters to main query
        $this->applyFilters($query);

        // Handle parent/breadcrumb
        if ($this->parentId) {
            $parent = DB::table('information_object as io')
                ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                    $j->on('io.id', '=', 'i18n.id')->where('i18n.culture', '=', $culture);
                })
                ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
                ->where('io.id', $this->parentId)
                ->select('io.id', 'io.parent_id', 'i18n.title', 'slug.slug')
                ->first();
            $breadcrumb = $this->buildBreadcrumb((int) $this->parentId);
        } else {
            $parent = null;
            $breadcrumb = [];
        }

        // How many of THESE results have a digital object (heratio#1589: it was
        // the site-wide figure, so a collection of 11 said "378"). Same filters
        // as the result count and the same count cache; with no filter it is
        // the query it always was.
        $doQuery = DB::table('information_object as io')
            ->join('digital_object as dobj', function ($j) {
                $j->on('io.id', '=', 'dobj.object_id')->whereNull('dobj.parent_id');
            })
            ->where('io.id', '>', 1);
        if ($this->typeFilter) {
            $doQuery->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id');
        }
        $this->applyFilters($doQuery);
        $digitalObjectCount = $this->cachedCount($doQuery);

        // Sort
        $safeSortDir = $sortDir === 'desc' ? 'desc' : 'asc';

        // Resolved before the switch: when the sidecar answers, the page order
        // is already decided and applying an ORDER BY to $query as well would
        // leave FIELD() as a secondary key and silently reorder the page.
        $sortColumn = $this->sidecarSortColumn($sort);
        // relevance pins io.id to DESC whatever ?dir= says - mirror that here,
        // or the fast path would silently reverse a page the old path did not.
        $sidecarDir = $sort === 'relevance' ? 'desc' : $safeSortDir;
        $orderedIds = $sortColumn
            ? $this->alphabeticIdPage($culture, $sidecarDir, $page, $limit, $sortColumn)
            : null;

        switch ($sort) {
            case 'identifier':
            case 'refcode':
                if ($orderedIds === null) {
                    // identifier is varchar(1024) and entirely unindexed, so this
                    // filesorts the table; the sidecar path above avoids it.
                    $query->orderBy('io.identifier', $safeSortDir)->orderBy('io.id', $safeSortDir);
                }
                break;
            case 'date':
            case 'lastUpdated':          // settings vocabulary: "Most recent"
                if ($orderedIds === null) {
                    $query->orderBy('io.id', $safeSortDir);
                }
                break;
            case 'relevance':
                if ($orderedIds === null) {
                    // With Elasticsearch on, its 200 best matches lead in its own
                    // order (#1575); otherwise title matches lead.
                    $esRanked = $this->queryFilter && $this->searchUsesEs()
                        ? array_slice($this->fuzzyMatchIds ?? $this->resolveTextMatchIds($this->queryFilterTerms ?: $this->queryFilter) ?? [], 0, 200)
                        : [];
                    if ($esRanked) {
                        $marks = implode(',', array_fill(0, count($esRanked), '?'));
                        $query->orderByRaw("FIELD(io.id, $marks) = 0, FIELD(io.id, $marks)", array_merge($esRanked, $esRanked));
                    } elseif ($this->queryFilter) {
                        $query->orderByRaw("CASE WHEN i18n.title LIKE ? THEN 0 WHEN i18n.title LIKE ? THEN 1 ELSE 2 END ASC", [
                            $this->queryFilter,
                            '%' . $this->queryFilter . '%',
                        ]);
                    }
                    if ($this->semanticIds) {
                        $marks = implode(',', array_fill(0, count($this->semanticIds), '?'));
                        $query->orderByRaw("FIELD(io.id, $marks) = 0, FIELD(io.id, $marks)", array_merge($this->semanticIds, $this->semanticIds));
                    }
                    $query->orderBy('io.id', 'desc');
                }
                break;
            case 'startdate':
                // The join and GROUP BY exist ONLY to compute the aggregate to
                // order by. When the sidecar supplies the order they are pure
                // cost - and the GROUP BY would also collapse the FIELD()
                // ordering the id-first page depends on - so both are skipped.
                if ($orderedIds === null) {
                    $query->leftJoin('event as evt_sort', 'io.id', '=', 'evt_sort.object_id');
                    $query->orderByRaw("MIN(evt_sort.start_date) $safeSortDir");
                    $query->groupBy('io.id', 'io.identifier', 'io.parent_id', 'i18n.title', 'i18n.scope_and_content', 'i18n_fb.title', 'i18n_fb.scope_and_content', 'level.name', 'level_fb.name', 'doc.object_type', 'slug.slug', 'li_wk.work_key');
                }
                break;
            case 'enddate':
                if ($orderedIds === null) {
                    $query->leftJoin('event as evt_sort', 'io.id', '=', 'evt_sort.object_id');
                    $query->orderByRaw("MAX(evt_sort.end_date) $safeSortDir");
                    $query->groupBy('io.id', 'io.identifier', 'io.parent_id', 'i18n.title', 'i18n.scope_and_content', 'i18n_fb.title', 'i18n_fb.scope_and_content', 'level.name', 'level_fb.name', 'doc.object_type', 'slug.slug', 'li_wk.work_key');
                }
                break;
            case 'alphabetic':           // settings vocabulary: "Alphabetic"
            default:
                if ($orderedIds === null) {
                    $this->applyAlphabeticSort($query, $safeSortDir, $culture);
                }
        }

        // Paginate.
        //
        // Alphabetical browse picks its page of ids off the sort sidecar first
        // (an index-ordered scan) and then fetches only those rows, because
        // ORDER BY on the joined query cannot use the sidecar index at all -
        // see alphabeticIdPage(). Every other sort paginates normally.
        if ($orderedIds !== null) {
            if (empty($orderedIds)) {
                $objects = [];
            } else {
                // Re-impose the sidecar's order: whereIn does not preserve it.
                $ordered = implode(',', $orderedIds);
                $objects = $query
                    ->whereIn('io.id', $orderedIds)
                    ->orderByRaw("FIELD(io.id, $ordered)")
                    ->get()
                    ->toArray();
            }
        } else {
            $objects = $query
                ->offset(($page - 1) * $limit)
                ->limit($limit)
                ->get()
                ->toArray();
        }

        // #763 FRBR cluster collapse: when two rows on this page share a work_key,
        // keep the first as the representative + record the sibling count. The
        // expander link (/library/work-cluster/{workKey}) lists every edition
        // including ones on other pages.
        $seenWorkKeys = [];
        $clusteredObjects = [];
        $workKeysOnPage = [];
        foreach ($objects as $obj) {
            $key = $obj->work_key ?? null;
            if (!$key) {
                $obj->cluster_count = 1;
                $clusteredObjects[] = $obj;
                continue;
            }
            if (isset($seenWorkKeys[$key])) {
                // non-representative - suppress this row, increment the rep's local count
                $seenWorkKeys[$key]->__local_dupes = ($seenWorkKeys[$key]->__local_dupes ?? 0) + 1;
                continue;
            }
            $seenWorkKeys[$key] = $obj;
            $workKeysOnPage[] = $key;
            $clusteredObjects[] = $obj;
        }
        // Cross-page sibling count - one query for all keys on this page.
        if (!empty($workKeysOnPage)) {
            $totalsByKey = DB::table('library_item')
                ->whereIn('work_key', $workKeysOnPage)
                ->select('work_key', DB::raw('COUNT(*) as total'))
                ->groupBy('work_key')
                ->pluck('total', 'work_key');
            foreach ($clusteredObjects as $obj) {
                if (!empty($obj->work_key) && $totalsByKey->has($obj->work_key)) {
                    $obj->cluster_count = (int) $totalsByKey[$obj->work_key];
                } else {
                    $obj->cluster_count = 1;
                }
            }
        }
        $objects = $clusteredObjects;

        // Enrich results - batched per page (one query each for child counts,
        // masters, derivatives and library covers) instead of four per row.
        $this->enrichBrowseRows($objects);


        // Separate broken records (no slug) - admin-only diagnostics
        $brokenItems = [];
        if (auth()->check() && \AhgCore\Services\AclService::isAdministrator()) {
            $validObjects = [];
            foreach ($objects as $obj) {
                if (empty($obj->slug)) {
                    $brokenItems[] = $obj;
                } else {
                    $validObjects[] = $obj;
                }
            }
            $objects = $validObjects;
        }

        // Build filter params for template
        $filterParams = [
            'type' => $this->typeFilter,
            'parent' => $this->parentId,
            'topLevel' => $this->topLevelOnly,
            'creator' => $this->creatorFilter,
            'subject' => $this->subjectFilter,
            'place' => $this->placeFilter,
            'genre' => $this->genreFilter,
            'level' => $this->levelFilter,
            'media' => $this->mediaFilter,
            'repo' => $this->repoFilter,
            'materialType' => $this->materialTypeFilter,
            'conditionGrade' => $this->conditionGradeFilter,
            'acquisitionMethod' => $this->acquisitionMethodFilter,
            'circulationStatus' => $this->circulationStatusFilter,
            'hasDigital' => $this->hasDigital,
            'view' => $viewMode,
            'limit' => $limit,
            'sort' => $sort,
            'dir' => $sortDir,
        ];

        // Alias local variables for view
        $typeFilter = $this->typeFilter;
        $parentId = $this->parentId;
        $topLevelOnly = $this->topLevelOnly;
        $hasDigital = $this->hasDigital;
        $creatorFilter = $this->creatorFilter;
        $subjectFilter = $this->subjectFilter;
        $placeFilter = $this->placeFilter;
        $genreFilter = $this->genreFilter;
        $levelFilter = $this->levelFilter;
        $mediaFilter = $this->mediaFilter;
        $repoFilter = $this->repoFilter;
        $materialTypeFilter = $this->materialTypeFilter;
        $conditionGradeFilter = $this->conditionGradeFilter;
        $acquisitionMethodFilter = $this->acquisitionMethodFilter;
        $circulationStatusFilter = $this->circulationStatusFilter;
        $queryFilter = $this->queryFilter;

        return view('ahg-display::display.browse', compact(
            'objects', 'total', 'totalPages', 'page', 'limit', 'sort', 'sortDir',
            'viewMode', 'typeFilter', 'parentId', 'topLevelOnly', 'parent', 'breadcrumb',
            'digitalObjectCount', 'types', 'creators', 'subjects', 'places', 'genres',
            'levels', 'mediaTypes', 'repositories', 'hasDigital', 'creatorFilter',
            'subjectFilter', 'placeFilter', 'genreFilter', 'levelFilter', 'mediaFilter',
            'repoFilter', 'queryFilter', 'filterParams', 'discoveryMode',
            'discoveryExpanded', 'discoveryMeta', 'correctedQuery', 'didYouMean',
            'originalQuery', 'esAssistedSearch', 'searchSyntaxHelp', 'closeMatchesFor', 'brokenItems',
            'materialTypes', 'conditionGrades', 'acquisitionMethods', 'circulationStatuses',
            'materialTypeFilter', 'conditionGradeFilter', 'acquisitionMethodFilter', 'circulationStatusFilter'
        ));
    }

    // =========================================================================
    // 3. BROWSE AJAX - AJAX version for embedded use
    // =========================================================================

    public function browseAjax(Request $request)
    {
        // Reuse browse logic to populate all variables
        $browseResponse = $this->browse($request);

        // Extract data from the browse view response
        $viewData = $browseResponse->getData();
        $viewData['showSidebar'] = $request->input('showSidebar', '1') === '1';
        $viewData['embedded'] = true;

        return view('ahg-display::display.browse', $viewData);
    }

    // =========================================================================
    // 4. PRINT VIEW - Print preview of browse results
    // =========================================================================

    public function printView(Request $request)
    {
        $culture = app()->getLocale();
        $fallback = config('app.fallback_locale', 'en');

        // settings.sort_browser_anonymous / sort_browser_user (#80): defaults
        // for browse sort when ?sort= isn't in the request. Anonymous + auth'd
        // users get separate defaults. Unrecognised tokens fall through the
        // switch below to the default title sort, so an operator-typed value
        // can never break the page.
        $defaultSort = auth()->check()
            ? \AhgCore\Support\GlobalSettings::sortBrowserUser()
            : \AhgCore\Support\GlobalSettings::sortBrowserAnonymous();
        // A search ranks by relevance unless a sort was chosen: the title/date default put
        // the 100 meaning-based matches of a semantic search in alphabetical order.
        $sort = $request->input('sort', trim((string) $request->input('query', '')) !== ''
            ? 'relevance' : ($defaultSort !== '' ? $defaultSort : 'date'));
        $defaultSortDir = auth()->check()
            ? \AhgCore\Support\GlobalSettings::sortBrowserDirectionUser()
            : \AhgCore\Support\GlobalSettings::sortBrowserDirectionAnonymous();
        $sortDir = $request->input('sortDir', $request->input('dir', $defaultSortDir));

        $query = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                $j->on('io.id', '=', 'i18n.id')->where('i18n.culture', '=', $culture);
            })
            ->leftJoin('information_object_i18n as i18n_fb', function ($j) use ($fallback) {
                $j->on('io.id', '=', 'i18n_fb.id')->where('i18n_fb.culture', '=', $fallback);
            })
            ->leftJoin('term_i18n as level', function ($j) use ($culture) {
                $j->on('io.level_of_description_id', '=', 'level.id')->where('level.culture', '=', $culture);
            })
            ->leftJoin('term_i18n as level_fb', function ($j) use ($fallback) {
                $j->on('io.level_of_description_id', '=', 'level_fb.id')->where('level_fb.culture', '=', $fallback);
            })
            ->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id')
            ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
            ->where('io.id', '>', 1)
            ->select(
                'io.id', 'io.identifier',
                DB::raw("COALESCE(NULLIF(i18n.title, ''), i18n_fb.title) AS title"),
                DB::raw("COALESCE(NULLIF(i18n.scope_and_content, ''), i18n_fb.scope_and_content) AS scope_and_content"),
                DB::raw("COALESCE(NULLIF(level.name, ''), level_fb.name) AS level_name"),
                'doc.object_type', 'slug.slug'
            );

        // The same filters as the list being printed (they were ignored here, so
        // printing a filtered search printed the whole catalogue - and timed
        // out on ANC), with the page of ids taken off the sort sidecar.
        $this->loadFilters($request);
        $typeFilter = $this->typeFilter;
        $parentId = $this->parentId;
        $topLevelOnly = $this->topLevelOnly;
        $parent = $parentId ? DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                $j->on('io.id', '=', 'i18n.id')->where('i18n.culture', '=', $culture);
            })
            ->where('io.id', $parentId)
            ->select('io.id', 'i18n.title')
            ->first() : null;

        $printCap = 500;
        [$ids, $total] = $this->filteredIdPage($sort, (string) $sortDir, $printCap);
        $objects  = $ids ? $query->whereIn('io.id', $ids)->orderByRaw('FIELD(io.id, '.implode(',', $ids).')')->get()->toArray() : [];
        $shown    = count($objects);

        return view('ahg-display::display.print', compact(
            'objects', 'total', 'shown', 'printCap', 'typeFilter', 'parentId', 'topLevelOnly', 'parent', 'sort', 'sortDir'
        ));
    }

    // =========================================================================
    // 5. EXPORT CSV - CSV export of browse results
    // =========================================================================

    public function exportCsv(Request $request)
    {
        $culture = app()->getLocale();

        // settings.sort_browser_anonymous / sort_browser_user (#80): defaults
        // for browse sort when ?sort= isn't in the request. Anonymous + auth'd
        // users get separate defaults. Unrecognised tokens fall through the
        // switch below to the default title sort, so an operator-typed value
        // can never break the page.
        $defaultSort = auth()->check()
            ? \AhgCore\Support\GlobalSettings::sortBrowserUser()
            : \AhgCore\Support\GlobalSettings::sortBrowserAnonymous();
        // A search ranks by relevance unless a sort was chosen: the title/date default put
        // the 100 meaning-based matches of a semantic search in alphabetical order.
        $sort = $request->input('sort', trim((string) $request->input('query', '')) !== ''
            ? 'relevance' : ($defaultSort !== '' ? $defaultSort : 'date'));
        $defaultSortDir = auth()->check()
            ? \AhgCore\Support\GlobalSettings::sortBrowserDirectionUser()
            : \AhgCore\Support\GlobalSettings::sortBrowserDirectionAnonymous();
        $sortDir = $request->input('sortDir', $request->input('dir', $defaultSortDir));

        $query = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                $j->on('io.id', '=', 'i18n.id')->where('i18n.culture', '=', $culture);
            })
            ->leftJoin('term_i18n as level', function ($j) use ($culture) {
                $j->on('io.level_of_description_id', '=', 'level.id')->where('level.culture', '=', $culture);
            })
            ->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id')
            ->leftJoin('repository as r', 'io.repository_id', '=', 'r.id')
            ->leftJoin('actor_i18n as repo_name', function ($j) use ($culture) {
                $j->on('r.id', '=', 'repo_name.id')->where('repo_name.culture', '=', $culture);
            })
            ->where('io.id', '>', 1)
            ->select(
                'io.id',
                'io.identifier',
                'i18n.title',
                'i18n.scope_and_content',
                'i18n.extent_and_medium',
                'level.name as level_name',
                'doc.object_type',
                'repo_name.authorized_form_of_name as repository'
            );

        // The same filters and order as the list being exported (they were
        // ignored, so a filtered export sorted the whole catalogue and timed
        // out on ANC), with the ids taken off the sort sidecar.
        $this->loadFilters($request);
        [$ids] = $this->filteredIdPage($sort, (string) $sortDir, 5000);
        $objects = $ids ? $query->whereIn('io.id', $ids)->orderByRaw('FIELD(io.id, '.implode(',', $ids).')')->get()->toArray() : [];
        $filename = 'glam_export_' . date('Y-m-d_His') . '.csv';

        $callback = function () use ($objects) {
            $output = fopen('php://output', 'w');
            // BOM for UTF-8
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($output, ['ID', 'Identifier', 'Title', 'Level', 'GLAM Type', 'Repository', 'Scope and Content', 'Extent']);

            foreach ($objects as $obj) {
                fputcsv($output, [
                    $obj->id,
                    $obj->identifier,
                    $obj->title,
                    $obj->level_name,
                    $obj->object_type,
                    $obj->repository,
                    $obj->scope_and_content,
                    $obj->extent_and_medium,
                ]);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    // =========================================================================
    // PROTECTED METHODS
    // =========================================================================

    /**
     * Apply all active filters to a query builder instance.
     * Used by both browse count query and main result query.
     */
    /**
     * The "Visual graph" of the current search: the first records of the
     * results (100, raised by "Load more" up to 1000) on the relationship
     * explorer, linked by their subjects, places and names. The page's own
     * search box searches within them; its catalogue box runs a new search.
     */
    protected function graphView(Request $request): Response
    {
        // "Explore this collection": a collection filter and no search draws the
        // whole collection (up to explorer_collection_limit records, in its own
        // order), leaving out names on fewer than explorer_min_mentions records
        // and keeping explorer_hide_words off the starting list - as the
        // offline explorer export does. A search draws the first page of results.
        $collection = $this->parentId && ! $this->queryFilter;
        $cap = $collection ? max(100, min(5000, \AhgCore\Services\AhgSettingsService::getInt('explorer_collection_limit', 2000))) : 1000;
        $limit = max(100, min($cap, (int) $request->input('graphLimit', $collection ? $cap : 100)));
        $query = DB::table('information_object as io')->where('io.id', '>', 1);
        if ($this->typeFilter) {
            $query->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id');
        }
        $this->applyFilters($query);
        $total = $this->cachedCount($query);
        if ($this->semanticIds) {
            $marks = implode(',', array_fill(0, count($this->semanticIds), '?'));
            $query->orderByRaw("FIELD(io.id, $marks) = 0, FIELD(io.id, $marks)", array_merge($this->semanticIds, $this->semanticIds));
        }
        $collection ? $query->orderBy('io.lft') : $query->orderBy('io.id', 'desc');
        $ids = $query->limit($limit)->pluck('io.id')->map(fn ($i) => (int) $i)->all();

        $data = \AhgApi\Services\ExplorerDataService::build($ids, url('/'),
            $collection ? max(1, \AhgCore\Services\AhgSettingsService::getInt('explorer_min_mentions', 2)) : 1,
            $collection ? (string) \AhgCore\Services\AhgSettingsService::get('explorer_hide_words', '') : '');
        $collectionTitle = $collection ? (string) DB::table('information_object_i18n')->where('id', $this->parentId)->whereIn('culture', [app()->getLocale(), 'en'])->value('title') : '';
        $data['site'] = ['title' => $collection ? ($collectionTitle ?: __('This collection')) : __('Visual graph'), 'generated' => now()->toDateString(),
            'lang' => app()->getLocale(), // the explorer opens in the interface language when it has it (en, af)
            'scope' => $collection ? __('Explore this collection') : ($this->queryFilter ? __('Search: :q', ['q' => $this->queryFilter]) : __('Filtered results'))];
        if ($collection) {
            // The home screen's introduction: the collection's own description and page.
            $about = DB::table('information_object_i18n')->where('id', $this->parentId)->whereIn('culture', [app()->getLocale(), 'en'])->value('scope_and_content');
            $data['site']['about'] = mb_substr(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $about), ENT_QUOTES))), 0, 1200);
            $slug = DB::table('slug')->where('object_id', $this->parentId)->value('slug');
            $data['site']['url'] = $slug ? url('/'.$slug) : null;
        }
        $params = $request->except(['view', 'graphLimit', 'page']);
        $live = ['shown' => count($ids), 'total' => $total, 'query' => (string) $this->queryFilter,
            'list' => route('glam.browse', $params),
            'more' => $total > count($ids) && $limit < $cap ? route('glam.browse', $params + ['view' => 'graph', 'graphLimit' => min($cap, $limit + 100)]) : null,
            'across' => route('glam.browse', ['view' => 'graph'])];

        return response(\AhgApi\Services\ExplorerDataService::page($data, $live));
    }

    /**
     * The first $limit ids of the filtered list in its sort order, and the
     * filtered total, for print and export. The order comes off the sort
     * sidecar like the list's own pages; without the sidecar the ids are in
     * record order (ponytail: no sort fallback - every install builds it).
     *
     * @return array{0: list<int>, 1: int}
     */
    protected function filteredIdPage(string $sort, string $sortDir, int $limit): array
    {
        $dir = $sort === 'relevance' ? 'desc' : ($sortDir === 'desc' ? 'desc' : 'asc');
        $query = DB::table('information_object as io')->where('io.id', '>', 1);
        if ($this->typeFilter) {
            $query->leftJoin('display_object_config as doc', 'io.id', '=', 'doc.object_id');
        }
        $this->applyFilters($query);
        $total = $this->cachedCount($query);
        $column = $this->sidecarSortColumn($sort);
        $ids = $column ? $this->alphabeticIdPage(app()->getLocale(), $dir, 1, $limit, $column) : null;

        return [$ids ?? $query->orderBy('io.id', $dir)->limit($limit)->pluck('io.id')->map(fn ($i) => (int) $i)->all(), $total];
    }

    /**
     * Read the browse filters from the request into this controller, as the
     * list, print, CSV export and visual graph all apply them through
     * applyFilters(). Returns whether semantic search is on.
     */
    protected function loadFilters(Request $request): bool
    {
        $this->isAuthenticated = auth()->check();
        // Get all filter parameters
        $this->typeFilter = $request->input('type');
        // When the user lands on /glam/browse without an explicit type filter
        // and no other narrowing parameter, fall back to the operator's
        // default_sector (issue #93). Lets a museum-only deployment skip the
        // archive default. Empty string in the setting means "no default".
        // type=all: the visitor removed the default sector's filter; without it
        // the chip's x led back to the default and could never be cleared
        // (heratio#1589).
        if ($this->typeFilter === 'all') {
            $this->typeFilter = null;
        } elseif ($this->typeFilter === null && !$request->hasAny(['parent', 'collection', 'ancestor', 'creator', 'subject', 'place', 'genre', 'level', 'media', 'repo', 'query', 'topLevel', 'topLod', 'hasDigital', 'onlyMedia', 'materialType', 'conditionGrade', 'acquisitionMethod', 'circulationStatus'])) {
            $defaultSector = trim((string) \AhgCore\Services\AhgSettingsService::get('default_sector', ''));
            if ($defaultSector !== '') {
                $this->typeFilter = $defaultSector;
            }
        }
        $this->parentId = $request->input('parent');
        $this->topLevelOnly = $request->input('topLevel', self::defaultTopLevel());
        $this->hasDigital = $request->input('hasDigital');

        // Map standard AtoM parameters to display plugin native names
        if (!$this->hasDigital && $request->input('onlyMedia')) {
            $this->hasDigital = '1';
        }
        if ($request->input('topLod') !== null) {
            $this->topLevelOnly = filter_var($request->input('topLod'), FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }
        if (!$this->parentId && $request->input('ancestor')) {
            $this->parentId = $request->input('ancestor');
        }
        // AtoM compat: collection=X means filter to descendants of collection root X
        if (!$this->parentId && $request->input('collection')) {
            $this->parentId = $request->input('collection');
        }

        // Facet filters
        $this->creatorFilter = $request->input('creator');
        $this->subjectFilter = $request->input('subject');
        $this->placeFilter = $request->input('place');
        $this->genreFilter = $request->input('genre');
        $this->levelFilter = $request->input('level');
        $this->mediaFilter = $request->input('media');
        $this->materialTypeFilter = $request->input('materialType') ?: null;
        $this->conditionGradeFilter = $request->input('conditionGrade') ?: null;
        $this->acquisitionMethodFilter = $request->input('acquisitionMethod') ?: null;
        $this->circulationStatusFilter = $request->input('circulationStatus') ?: null;

        // Text search filters
        $this->queryFilter = $request->input('query');
        if ($this->queryFilter !== null) {
            // Strip wildcard-only input: MySQL FULLTEXT rejects bare '*' with
            // "unexpected $end, expecting FTS_TERM". Treat '*', '***', etc. as "no filter".
            $trimmed = trim($this->queryFilter);
            if ($trimmed === '' || preg_match('/^[\*\s]+$/', $trimmed)) {
                $this->queryFilter = null;
            } else {
                $this->queryFilter = $trimmed;
            }
        }
        $semanticEnabled = $request->input('semantic') == '1';
        // Semantic expansion (P5.a) - when ?semantic=1 is on, ask the thesaurus
        // (ahg-semantic-search) to expand the query into related terms; the search
        // builder then runs them as an OR-match in the FULLTEXT branch and as
        // additional should-match clauses in the ES branch.
        $this->queryFilterTerms = null;
        if ($semanticEnabled
            && $this->queryFilter
            && class_exists(\AhgSemanticSearch\Services\SemanticSearchService::class)
        ) {
            try {
                $svc = app(\AhgSemanticSearch\Services\SemanticSearchService::class);
                $expansion = $svc->expandQuery((string) $this->queryFilter, app()->getLocale());
                if (! empty($expansion['expanded_terms'])) {
                    $bag = [(string) $this->queryFilter];
                    foreach ($expansion['expanded_terms'] as $orig => $syns) {
                        foreach ((array) $syns as $s) {
                            $bag[] = (string) $s;
                        }
                    }
                    // Deduplicate case-insensitively while preserving order.
                    $seen = [];
                    $uniq = [];
                    foreach ($bag as $t) {
                        $k = mb_strtolower(trim($t));
                        if ($k === '' || isset($seen[$k])) {
                            continue;
                        }
                        $seen[$k] = true;
                        $uniq[] = $t;
                    }
                    if (count($uniq) > 1) {
                        $this->queryFilterTerms = $uniq;
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::info('semantic expansion skipped: ' . $e->getMessage());
            }
        }

        // Semantic search also matches by meaning: the records nearest the query
        // in the vector index join the keyword matches and lead the relevance order.
        $this->semanticIds = [];
        if ($semanticEnabled && $this->queryFilter && class_exists(\AhgSearch\Services\VectorSearchService::class)) {
            try {
                $res = app(\AhgSearch\Services\VectorSearchService::class)->searchSimilar((string) $this->queryFilter, 100);
                if (! empty($res['ok'])) {
                    $this->semanticIds = array_values(array_unique(array_map(fn ($h) => (int) $h['id'], $res['hits'])));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::info('semantic vector search skipped: ' . $e->getMessage());
            }
        }

        // Advanced text filters
        $this->titleFilter = $request->input('title');
        $this->identifierFilter = $request->input('identifier');
        $this->referenceCodeFilter = $request->input('referenceCode');
        $this->scopeAndContentFilter = $request->input('scopeAndContent');
        $this->extentAndMediumFilter = $request->input('extentAndMedium');
        $this->archivalHistoryFilter = $request->input('archivalHistory');
        $this->acquisitionFilter = $request->input('acquisition');
        $this->creatorSearchFilter = $request->input('creatorSearch');
        $this->subjectSearchFilter = $request->input('subjectSearch');
        $this->placeSearchFilter = $request->input('placeSearch');
        $this->genreSearchFilter = $request->input('genreSearch');
        $this->repoFilter = $request->input('repo');

        // #114 multi_repository: when off, force the repo filter to the
        // operator-pinned single_repo_id regardless of any user-supplied
        // ?repo= override. This makes the entire browse surface behave as
        // a single-institution catalogue (the alternate UX the audit was
        // describing) without needing per-route hide-or-show plumbing.
        if (!\AhgCore\Support\GlobalSettings::multiRepository()) {
            $forced = \AhgCore\Support\GlobalSettings::singleRepoId();
            if ($forced) {
                $this->repoFilter = (string) $forced;
            }
        }

        $this->startDateFilter = $request->input('startDate');
        $this->endDateFilter = $request->input('endDate');
        $this->rangeTypeFilter = $request->input('rangeType', 'inclusive');

        return $semanticEnabled;
    }

    /**
     * heratio#1765: the advanced-search criteria rows - so[] (and|or|not),
     * sq[] (term) and sf[] (field, empty = any field) - combined left to
     * right: ((row1 op2 row2) op3 row3) ... A leading "not" excludes.
     * Numbered sq0/so0/sf0 parameters from older links are read too.
     */
    protected function applyCriteriaRows($query): void
    {
        $req = request();
        $sq = (array) $req->input('sq', []);
        $so = (array) $req->input('so', []);
        $sf = (array) $req->input('sf', []);
        for ($n = 0; $n < 20; $n++) {
            if ($req->filled('sq'.$n)) {
                $sq[] = $req->input('sq'.$n);
                $so[count($sq) - 1] = $req->input('so'.$n, 'and');
                $sf[count($sq) - 1] = $req->input('sf'.$n, '');
            }
        }
        $rows = [];
        foreach ($sq as $k => $text) {
            if (is_array($text)) {
                continue;
            }
            $text = trim((string) $text);
            if ($text === '') {
                continue;
            }
            $op = strtolower((string) ($so[$k] ?? 'and'));
            $rows[] = ['op' => in_array($op, ['and', 'or', 'not'], true) ? $op : 'and', 'field' => (string) ($sf[$k] ?? ''), 'text' => mb_substr($text, 0, 255)];
        }
        if (! $rows) {
            return;
        }

        $combined = null;
        foreach (array_slice($rows, 0, 10) as $i => $row) {
            $one = fn ($q) => $this->applyCriterion($q, $row['field'], $row['text']);
            if ($combined === null) {
                $combined = $row['op'] === 'not' ? fn ($q) => $q->whereNot($one) : $one;
                continue;
            }
            $prev = $combined;
            $combined = match ($row['op']) {
                'or' => fn ($q) => $q->where($prev)->orWhere($one),
                'not' => fn ($q) => $q->where($prev)->whereNot($one),
                default => fn ($q) => $q->where($prev)->where($one),
            };
        }
        $query->where($combined);
    }

    /** One criterion: $text in $field, or in any field when $field is empty or unknown. */
    protected function applyCriterion($q, string $field, string $text): void
    {
        $like = '%'.\AhgCore\Support\EscapeQueriesHelper::escapeForLike($text).'%';
        $i18n = [
            'title' => 'title', 'scopeAndContent' => 'scope_and_content', 'extentAndMedium' => 'extent_and_medium',
            'archivalHistory' => 'archival_history', 'acquisition' => 'acquisition', 'arrangement' => 'arrangement',
            'accessConditions' => 'access_conditions', 'reproductionConditions' => 'reproduction_conditions',
            'physicalCharacteristics' => 'physical_characteristics', 'findingAids' => 'finding_aids',
            'locationOfOriginals' => 'location_of_originals', 'locationOfCopies' => 'location_of_copies',
            'relatedUnits' => 'related_units_of_description', 'rules' => 'rules', 'sources' => 'sources',
        ];
        $taxonomies = ['subjectSearch' => 35, 'placeSearch' => 42, 'genreSearch' => 78];

        if (isset($i18n[$field])) {
            $col = $i18n[$field];
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('information_object_i18n as ioi_c')
                ->whereRaw('ioi_c.id = io.id')->where('ioi_c.'.$col, 'like', $like));
        } elseif ($field === 'identifier' || $field === 'referenceCode') {
            $q->where('io.identifier', 'like', $like);
        } elseif (isset($taxonomies[$field])) {
            $tax = $taxonomies[$field];
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('object_term_relation as otr_c')
                ->join('term as t_c', 'otr_c.term_id', '=', 't_c.id')
                ->join('term_i18n as ti_c', 't_c.id', '=', 'ti_c.id')
                ->whereRaw('otr_c.object_id = io.id')->where('t_c.taxonomy_id', $tax)->where('ti_c.name', 'like', $like));
        } elseif ($field === 'creatorSearch') {
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('event as e_c')
                ->join('actor_i18n as ai_c', 'e_c.actor_id', '=', 'ai_c.id')
                ->whereRaw('e_c.object_id = io.id')->where('ai_c.authorized_form_of_name', 'like', $like));
        } elseif ($field === 'noteContent') {
            $q->whereExists(fn ($s) => $s->select(DB::raw(1))->from('note as n_c')
                ->join('note_i18n as ni_c', 'n_c.id', '=', 'ni_c.id')
                ->whereRaw('n_c.object_id = io.id')->where('ni_c.content', 'like', $like));
        } else {
            $this->applyTextSearchFilter($q, $text);
        }
    }

    /** Administrators, editors and contributors see drafts and withheld records in browse. */
    protected function viewerIsStaff(): bool
    {
        $u = auth()->user();

        return $u !== null && (\AhgCore\Services\AclService::isAdministrator($u)
            || \AhgCore\Services\AclService::isEditor($u)
            || \AhgCore\Services\AclService::isContributor($u));
    }

    /**
     * Child counts, digital-object thumbnails and library covers for one page
     * of browse rows, in a fixed number of queries. "First" rows are the lowest
     * id, the order the old per-row ->first() lookups returned through their
     * indexes. The display type of an unconfigured row is detected but not
     * stored: a GET must not write display_object_config.
     */
    protected function enrichBrowseRows(array $objects): void
    {
        if (empty($objects)) {
            return;
        }
        $ids = array_map(fn ($o) => (int) $o->id, $objects);

        $childCounts = DB::table('information_object')
            ->whereIn('parent_id', $ids)
            ->groupBy('parent_id')
            ->select('parent_id', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'parent_id');

        $masters = DB::table('digital_object')
            ->whereIn('object_id', $ids)
            ->whereNull('parent_id')
            ->orderBy('id')
            ->get(['id', 'object_id'])
            ->unique('object_id')
            ->keyBy('object_id');

        $derivatives = [];
        if ($masters->isNotEmpty()) {
            $rows = DB::table('digital_object')
                ->whereIn('parent_id', $masters->pluck('id')->all())
                ->whereIn('usage_id', [141, 142])
                ->orderBy('id')
                ->get(['parent_id', 'usage_id', 'path', 'name']);
            foreach ($rows as $row) {
                $derivatives[$row->parent_id][$row->usage_id] ??= $row;
            }
        }

        // Only use a derivative as a browse thumbnail when it is actually an IMAGE.
        // Audio/video/PDF masters often have no image derivative, so usage 142/141
        // can resolve to the media file itself (e.g. an .mp3); rendering that as an
        // <img> shows a blank/broken cell. Leaving the thumbnail null lets the card
        // fall back to the type icon. (A jpg/png poster frame still passes through.)
        $isImageName = static fn (?string $name): bool => is_string($name)
            && (bool) preg_match('/\.(jpe?g|png|gif|webp|avif|svg|tiff?|bmp)$/i', $name);

        foreach ($objects as $obj) {
            $obj->child_count = (int) ($childCounts[$obj->id] ?? 0);

            if (!$obj->object_type) {
                $obj->object_type = DisplayTypeDetector::detectWithoutSaving((int) $obj->id);
            }

            $obj->thumbnail = null;
            $obj->reference = null;
            $master = $masters->get($obj->id);
            $obj->has_digital = !empty($master);

            if ($master) {
                $thumb = $derivatives[$master->id][142] ?? null;
                $ref = $derivatives[$master->id][141] ?? null;
                if ($thumb && $thumb->path && $thumb->name && $isImageName($thumb->name)) {
                    $obj->thumbnail = rtrim($thumb->path, '/') . '/' . $thumb->name;
                }
                if ($ref && $ref->path && $ref->name && $isImageName($ref->name)) {
                    $obj->reference = rtrim($ref->path, '/') . '/' . $ref->name;
                }
                // If no separate thumbnail, fall back to reference for the small slot too
                if (!$obj->thumbnail && $obj->reference) {
                    $obj->thumbnail = $obj->reference;
                }
            }
        }

        // Fallback to library_item cover_url for library items without a thumbnail
        $needCover = array_values(array_map(fn ($o) => (int) $o->id, array_filter($objects, fn ($o) => !$o->thumbnail)));
        if (!empty($needCover)) {
            try {
                $covers = DB::table('library_item')
                    ->whereIn('information_object_id', $needCover)
                    ->orderBy('id')
                    ->get(['information_object_id', 'cover_url'])
                    ->unique('information_object_id')
                    ->keyBy('information_object_id');
            } catch (\Illuminate\Database\QueryException $e) {
                $covers = collect(); // table does not exist - library package not installed
            }
            foreach ($objects as $obj) {
                $cover = $obj->thumbnail ? null : $covers->get($obj->id);
                if ($cover && $cover->cover_url) {
                    $obj->thumbnail = $cover->cover_url;
                    $obj->has_digital = true;
                }
            }
        }
    }

    protected function applyFilters($query): void
    {
        // Filter by publication status - only staff (administrators, editors,
        // contributors) see drafts. heratio#1765: this used to exempt any
        // signed-in user, so a researcher or learner account saw unpublished
        // records in browse.
        $isStaff = $this->viewerIsStaff();
        if (! $isStaff) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('status as pub_st')
                    ->whereRaw('pub_st.object_id = io.id')
                    ->where('pub_st.type_id', '=', 158)
                    ->where('pub_st.status_id', '=', 160);
            });
        }

        // #1388: hide records tagged with a restricted-protocol term from
        // guests/non-editors (editors/admins bypass inside the gate).
        \AhgCore\Services\TermProtocolGate::excludeRestrictedRecords($query, 'io.id');

        // heratio#1766: the same disclosure gate the API, OAI-PMH and sitemap use
        // (ICIP/TK restrictions, ODRL prohibitions, active embargoes, security
        // classification), so a restricted record is not listed to someone who
        // could not open it - whether keyword or vector search found it. Staff
        // see everything, as on the show pages.
        if (! $isStaff) {
            app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($query, 'io.id');
        }

        if ($this->parentId) {
            // #1333 read-swap: the record itself + all descendants via the closure
            // table. scopeDescendants uses the closure when built, and falls back
            // to the lft/rgt range, then to direct children when there are no
            // nested-set bounds - so this is identical to the old MPTT logic
            // pre-build and a drift-correcting superset once the closure exists.
            app(\AhgCore\Services\HierarchyQueryService::class)
                ->scopeDescendants($query, 'information_object', (int) $this->parentId, 'io.id', true);
        } elseif ($this->topLevelOnly === '1') {
            $query->where('io.parent_id', 1);
        }

        if ($this->typeFilter) {
            $query->where('doc.object_type', $this->typeFilter);
        }

        if ($this->hasDigital) {
            $query->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('digital_object')
                    ->whereRaw('digital_object.object_id = io.id')
                    ->whereNull('digital_object.parent_id');
            });
        }

        if ($this->creatorFilter) {
            // For DAM type, use dam_iptc_metadata.creator field (stores actor name as string)
            // For other types, use event.actor_id (stores actor ID)
            if ($this->typeFilter === 'dam') {
                $query->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('dam_iptc_metadata')
                        ->whereColumn('dam_iptc_metadata.object_id', 'io.id')
                        ->where('dam_iptc_metadata.creator', $this->creatorFilter);
                });
            } else {
                $query->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('event')
                        ->whereRaw('event.object_id = io.id')
                        ->where('event.actor_id', $this->creatorFilter);
                });
            }
        }

        $useDenorm = $this->useDenormFacets();
        $relTable  = $useDenorm ? 'ahg_io_facet_denorm' : 'object_term_relation';
        $relIoCol  = $useDenorm ? 'io_id' : 'object_id';

        if ($this->subjectFilter) {
            $query->whereExists(function ($q) use ($relTable, $relIoCol, $useDenorm) {
                $q->select(DB::raw(1))
                    ->from($relTable)
                    ->whereRaw("{$relTable}.{$relIoCol} = io.id")
                    ->where("{$relTable}.term_id", $this->subjectFilter);
                if ($useDenorm) {
                    $q->where("{$relTable}.taxonomy_id", 35);
                }
            });
        }

        if ($this->placeFilter) {
            $query->whereExists(function ($q) use ($relTable, $relIoCol, $useDenorm) {
                $q->select(DB::raw(1))
                    ->from($relTable)
                    ->whereRaw("{$relTable}.{$relIoCol} = io.id")
                    ->where("{$relTable}.term_id", $this->placeFilter);
                if ($useDenorm) {
                    $q->where("{$relTable}.taxonomy_id", 42);
                }
            });
        }

        if ($this->genreFilter) {
            $query->whereExists(function ($q) use ($relTable, $relIoCol, $useDenorm) {
                $q->select(DB::raw(1))
                    ->from($relTable)
                    ->whereRaw("{$relTable}.{$relIoCol} = io.id")
                    ->where("{$relTable}.term_id", $this->genreFilter);
                if ($useDenorm) {
                    $q->where("{$relTable}.taxonomy_id", 78);
                }
            });
        }

        if ($this->levelFilter) {
            $query->where('io.level_of_description_id', $this->levelFilter);
        }

        if ($this->mediaFilter) {
            $query->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('digital_object')
                    ->whereRaw('digital_object.object_id = io.id')
                    ->whereNull('digital_object.parent_id')
                    ->whereRaw('digital_object.mime_type LIKE ?', [$this->mediaFilter . '/%']);
            });
        }

        if ($this->repoFilter) {
            $query->where('io.repository_id', $this->repoFilter);
        }

        // Library-only filters: each scopes the result set to IOs whose paired
        // library_item row matches the value (and therefore excludes non-library
        // records entirely when any of these is set).
        $libFilters = [
            'material_type'      => $this->materialTypeFilter,
            'condition_grade'    => $this->conditionGradeFilter,
            'acquisition_method' => $this->acquisitionMethodFilter,
            'circulation_status' => $this->circulationStatusFilter,
        ];
        foreach ($libFilters as $col => $val) {
            if ($val === null || $val === '') continue;
            $query->whereExists(function ($q) use ($col, $val) {
                $q->select(DB::raw(1))
                    ->from('library_item as li_w')
                    ->whereRaw('li_w.information_object_id = io.id')
                    ->where("li_w.{$col}", $val);
            });
        }

        // Multi-tenant scope. Applied after the user-driven repoFilter so a
        // tenant user can't widen their scope via URL param: both ANDed, the
        // narrower wins. No-op when multi-tenancy is disabled or the user is
        // a Heratio admin.
        TenantScope::apply($query, 'io.repository_id');

        // Text search filters - use OR logic for semantic search
        if ($this->queryFilter && $this->fuzzyMatchIds !== null) {
            // heratio#1583: the labelled close-match retry; same filters otherwise.
            $query->whereIn('io.id', $this->fuzzyMatchIds);
        } elseif ($this->queryFilter) {
            $terms = $this->queryFilterTerms ?: $this->queryFilter;
            if ($this->semanticIds) {
                $query->where(function ($w) use ($terms) {
                    $this->applyTextSearchFilter($w, $terms);
                    $w->orWhereIn('io.id', $this->semanticIds);
                });
            } else {
                $this->applyTextSearchFilter($query, $terms);
            }
        }

        $this->applyCriteriaRows($query);

        if ($this->titleFilter) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('information_object_i18n as ioi')
                    ->whereRaw('ioi.id = io.id')
                    ->where('ioi.title', 'like', '%' . $this->titleFilter . '%');
            });
        }

        if ($this->identifierFilter) {
            $query->where('io.identifier', 'like', '%' . $this->identifierFilter . '%');
        }

        if ($this->scopeAndContentFilter) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('information_object_i18n as ioi')
                    ->whereRaw('ioi.id = io.id')
                    ->where('ioi.scope_and_content', 'like', '%' . $this->scopeAndContentFilter . '%');
            });
        }

        if ($this->creatorSearchFilter) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('event as e')
                    ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'e.actor_id', app()->getLocale(), required: true))
                    ->whereRaw('e.object_id = io.id')
                    ->where(I18nFallback::col('ai', 'authorized_form_of_name'), 'like', '%' . $this->creatorSearchFilter . '%');
            });
        }

        if ($this->subjectSearchFilter) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('object_term_relation as otr')
                    ->join('term as t', 'otr.term_id', '=', 't.id')
                    ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', app()->getLocale(), required: true))
                    ->whereRaw('otr.object_id = io.id')
                    ->where('t.taxonomy_id', 35)
                    ->where(I18nFallback::col('ti', 'name'), 'like', '%' . $this->subjectSearchFilter . '%');
            });
        }

        if ($this->placeSearchFilter) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('object_term_relation as otr')
                    ->join('term as t', 'otr.term_id', '=', 't.id')
                    ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', app()->getLocale(), required: true))
                    ->whereRaw('otr.object_id = io.id')
                    ->where('t.taxonomy_id', 42)
                    ->where(I18nFallback::col('ti', 'name'), 'like', '%' . $this->placeSearchFilter . '%');
            });
        }

        if ($this->genreSearchFilter) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('object_term_relation as otr')
                    ->join('term as t', 'otr.term_id', '=', 't.id')
                    ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', app()->getLocale(), required: true))
                    ->whereRaw('otr.object_id = io.id')
                    ->where('t.taxonomy_id', 78)
                    ->where(I18nFallback::col('ti', 'name'), 'like', '%' . $this->genreSearchFilter . '%');
            });
        }

        if ($this->referenceCodeFilter) {
            $query->where('io.identifier', 'like', '%' . $this->referenceCodeFilter . '%');
        }

        if ($this->extentAndMediumFilter) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('information_object_i18n as ioi')
                    ->whereRaw('ioi.id = io.id')
                    ->where('ioi.extent_and_medium', 'like', '%' . $this->extentAndMediumFilter . '%');
            });
        }

        if ($this->archivalHistoryFilter) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('information_object_i18n as ioi')
                    ->whereRaw('ioi.id = io.id')
                    ->where('ioi.archival_history', 'like', '%' . $this->archivalHistoryFilter . '%');
            });
        }

        if ($this->acquisitionFilter) {
            $query->whereExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('information_object_i18n as ioi')
                    ->whereRaw('ioi.id = io.id')
                    ->where('ioi.acquisition', 'like', '%' . $this->acquisitionFilter . '%');
            });
        }

        if ($this->startDateFilter || $this->endDateFilter) {
            $startDate = $this->startDateFilter;
            $endDate = $this->endDateFilter;
            $rangeType = $this->rangeTypeFilter ?? 'inclusive';

            $query->whereExists(function ($sub) use ($startDate, $endDate, $rangeType) {
                $sub->select(DB::raw(1))
                    ->from('event as evt_date')
                    ->whereRaw('evt_date.object_id = io.id');

                if ($rangeType === 'exact') {
                    if ($startDate) {
                        $sub->where('evt_date.start_date', '>=', $startDate);
                    }
                    if ($endDate) {
                        $sub->where('evt_date.end_date', '<=', $endDate);
                    }
                } else {
                    // Inclusive/overlapping: event overlaps with search range
                    if ($startDate) {
                        $sub->where(function ($q) use ($startDate) {
                            $q->where('evt_date.end_date', '>=', $startDate)
                                ->orWhereNull('evt_date.end_date');
                        });
                    }
                    if ($endDate) {
                        $sub->where(function ($q) use ($endDate) {
                            $q->where('evt_date.start_date', '<=', $endDate)
                                ->orWhereNull('evt_date.start_date');
                        });
                    }
                }
            });
        }
    }

    /**
     * Build breadcrumb trail from an object ID up to root.
     */
    protected function buildBreadcrumb(int $objectId): array
    {
        $breadcrumb = [];
        $currentId = $objectId;
        $maxDepth = 20;
        $culture = app()->getLocale();

        while ($currentId > 1 && $maxDepth-- > 0) {
            $item = DB::table('information_object as io')
                ->leftJoin('information_object_i18n as i18n', function ($j) use ($culture) {
                    $j->on('io.id', '=', 'i18n.id')->where('i18n.culture', '=', $culture);
                })
                ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
                ->where('io.id', $currentId)
                ->select('io.id', 'io.parent_id', 'i18n.title', 'slug.slug')
                ->first();
            if (!$item) break;
            array_unshift($breadcrumb, $item);
            $currentId = $item->parent_id;
        }
        return $breadcrumb;
    }

    /**
     * Compute live facet counts scoped to the current browse filters.
     * Returns array of stdClass with id, name, count (matching getCachedFacet format).
     */
    /** Longest one sidebar count may run, in ms (MySQL); over that the facet is left out. */
    public static int $liveFacetMaxMs = 3000;

    public function browseEmbedded(Request $request)
    {
        // Reuse browse logic to populate all variables
        $browseResponse = $this->browse($request);
        $viewData = $browseResponse->getData();
        $viewData['showSidebar'] = $request->input('showSidebar', '1') !== '0';

        return view('ahg-display::browse-embedded', $viewData);
    }

    public function reindex(Request $request) { return view('ahg-display::reindex'); }

    public function glamSearch(Request $request) { return view('ahg-display::search', ['rows' => collect()]); }

    public function treeviewPage(Request $request) { return view('ahg-display::treeview-page'); }

    /** The browse view to open with when the URL does not name one. */
    protected function defaultViewMode(Request $request): string
    {
        if (auth()->check()) {
            $mine = $this->settingsRepo->getSettings((int) auth()->id());
            if (! empty($mine['id'])) {
                $v = (string) ($mine['default_view'] ?? '');
                if ($v === 'list') {
                    $v = 'table';
                }
                if (in_array($v, ['card', 'table', 'grid', 'full'], true)) {
                    return $v;
                }
            }
        }
        $kind = $request->boolean('hasDigital') || $request->input('onlyMedia') ? 'digital_object' : 'archival_description';

        return \AhgCore\Support\GlobalSettings::defaultBrowseView($kind) ?: 'card';
    }

    /** /explore/{slug}: the relationship explorer for a collection and everything in it. */
    public function exploreCollection(string $slug)
    {
        $id = (int) \AhgCore\Models\Slug::idFor($slug);
        abort_unless($id > 1 && DB::table('information_object')->where('id', $id)->exists(), 404);

        // ?lang=af opens the explorer in Afrikaans (its interface language switch).
        $lang = in_array(request('lang'), ['en', 'af'], true) ? ['lang' => request('lang')] : [];

        return redirect()->route('glam.browse', ['ancestor' => $id, 'view' => 'graph', 'topLevel' => 0, 'type' => 'all'] + $lang);
    }
}
