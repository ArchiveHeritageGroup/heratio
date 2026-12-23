<?php

/**
 * MuseumController - Controller for Heratio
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



namespace AhgMuseum\Controllers;

use AhgMuseum\Services\MuseumAuthorityLinkService;

use AhgCore\Support\CcoFields;
use AhgCore\Services\CcoTemplateService;
use AhgCore\Pagination\SimplePager;
use AhgCore\Services\DigitalObjectService;
use AhgCore\Services\SettingHelper;
use AhgMuseum\Services\MuseumObjectExtras;
use AhgMuseum\Services\MuseumQualityService;
use AhgMuseum\Services\MuseumService;
use AhgRic\Crm\CrmSerializer;
use AhgRic\Crm\RicToCrmMapper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

class MuseumController extends Controller
{
    protected MuseumService $service;

    public function __construct()
    {
        $this->service = new MuseumService(app()->getLocale());
    }

    /**
     * Browse museum objects with filtering and pagination.
     */
    public function browse(Request $request)
    {
        $culture = app()->getLocale();

        $params = [
            'page' => $request->get('page', 1),
            'limit' => $request->get('limit', SettingHelper::hitsPerPage()),
            'sort' => $request->get('sort', 'alphabetic'),
            'sortDir' => $request->get('sortDir', ''),
            'subquery' => $request->get('subquery', ''),
        ];

        // Single-value facets pulled from museum_metadata. Empty values are
        // skipped so the URL stays clean when "All …" is selected.
        $facetKeys = [
            'work_type', 'classification', 'materials', 'techniques',
            'period', 'style', 'school', 'dynasty',
            'cultural_context', 'creator_identity',
        ];
        $selected = [];
        foreach ($facetKeys as $k) {
            $v = trim((string) $request->get($k, ''));
            if ($v !== '') {
                $params['filters'][$k] = $v;
                $selected[$k] = $v;
            }
        }

        // Creation date range (creation_date_earliest / creation_date_latest).
        $dateFrom = trim((string) $request->get('date_from', ''));
        $dateTo   = trim((string) $request->get('date_to', ''));
        if ($dateFrom !== '') $params['filters']['date_from'] = $dateFrom;
        if ($dateTo   !== '') $params['filters']['date_to']   = $dateTo;

        // Identifier search across accession_number / barcode / object_number
        // (museum_object table). Distinct from the keyword $subquery so users
        // can paste a barcode and not get false positives from a similar word
        // appearing in a description.
        $idSearch = trim((string) $request->get('id_search', ''));
        if ($idSearch !== '') $params['filters']['id_search'] = $idSearch;

        $result = $this->service->browse($params);
        $pager = new SimplePager($result);

        return view('ahg-museum::museum.browse', [
            'pager' => $pager,
            // Distinct-values lists for each facet dropdown
            'workTypes'         => $result['workTypes']         ?? [],
            'classifications'   => $result['classifications']   ?? [],
            'materialsList'     => $result['materials']         ?? [],
            'techniquesList'    => $result['techniques']        ?? [],
            'periods'           => $result['periods']           ?? [],
            'styles'            => $result['styles']            ?? [],
            'schools'           => $result['schools']           ?? [],
            'dynasties'         => $result['dynasties']         ?? [],
            'culturalContexts'  => $result['cultural_contexts'] ?? [],
            'creators'          => $result['creators']          ?? [],
            // Currently-applied selections (drive the dropdown labels)
            'selectedWorkType'         => $selected['work_type']         ?? null,
            'selectedClassification'   => $selected['classification']    ?? null,
            'selectedMaterials'        => $selected['materials']         ?? null,
            'selectedTechniques'       => $selected['techniques']        ?? null,
            'selectedPeriod'           => $selected['period']            ?? null,
            'selectedStyle'            => $selected['style']             ?? null,
            'selectedSchool'           => $selected['school']            ?? null,
            'selectedDynasty'          => $selected['dynasty']           ?? null,
            'selectedCulturalContext'  => $selected['cultural_context']  ?? null,
            'selectedCreator'          => $selected['creator_identity']  ?? null,
            'selectedDateFrom'         => $dateFrom,
            'selectedDateTo'           => $dateTo,
            'selectedIdSearch'         => $idSearch,
            'sortOptions' => [
                'alphabetic' => 'Title',
                'lastUpdated' => 'Date modified',
                'identifier' => 'Identifier',
                'workType' => 'Work type',
                'creator' => 'Creator',
            ],
        ]);
    }

    /**
     * Show a museum object.
     */
    public function show(string $slug)
    {
        $culture = app()->getLocale();
        $museum = $this->service->getBySlug($slug);

        if (!$museum) {
            abort(404);
        }

        // Draft records must never leak to anonymous visitors (guests see
        // published only; the ACL 'read' gate is a no-op for anonymous).
        if (\Illuminate\Support\Facades\Auth::guest()
            && ! app(\AhgCore\Services\MultilingualRecordService::class)->isPublished((int) $museum->id)) {
            abort(404);
        }

        // #1464: community-protocol gate. A record carrying a restricting
        // TK/BC label was already withheld from browse, exports and OAI but
        // still served on its direct URL. 404 like the draft gate above -
        // a restricted record is not confirmed to exist. Staff bypass is
        // handled inside allowsRecord().
        // #1731: ICIP cultural-access gate, shared with the archival show page.
        if (class_exists(\AhgIcip\Services\IcipAccessService::class)) {
            app(\AhgIcip\Services\IcipAccessService::class)->enforce((int) $museum->id);
        }
        if (! \AhgCore\Services\TermProtocolGate::allowsRecord((int) $museum->id)) {
            abort(404);
        }

        // Digital objects
        $digitalObjects = DigitalObjectService::getForObject($museum->id);

        // Repository
        $repository = null;
        if ($museum->repository_id) {
            $repository = DB::table('repository')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $culture, required: true))
                ->join('slug', 'repository.id', '=', 'slug.object_id')
                ->where('repository.id', $museum->repository_id)
                ->select('repository.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'), 'slug.slug')
                ->first();
        }

        // Level of description name
        $levelName = null;
        if ($museum->level_of_description_id) {
            $levelName = DB::table('term_i18n')
                ->where('id', $museum->level_of_description_id)
                ->where('culture', $culture)
                ->value('name');
        }

        // Subject access points (taxonomy_id = 35)
        $subjects = DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $museum->id)
            ->where('term.taxonomy_id', 35)
            ->select(I18nFallback::col('term_i18n', 'name', 'name'))
            ->get();

        // Place access points (taxonomy_id = 42)
        $places = DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $museum->id)
            ->where('term.taxonomy_id', 42)
            ->select(I18nFallback::col('term_i18n', 'name', 'name'))
            ->get();

        // Publication status
        $publicationStatus = null;
        $publicationStatusId = null;
        $statusRow = DB::table('status')
            ->where('object_id', $museum->id)
            ->where('type_id', 158)
            ->first();
        if ($statusRow && $statusRow->status_id) {
            $publicationStatusId = (int) $statusRow->status_id;
            $publicationStatus = DB::table('term_i18n')
                ->where('id', $statusRow->status_id)
                ->where('culture', $culture)
                ->value('name');
        }

        // Parent breadcrumb chain
        $breadcrumbs = [];
        $parentId = $museum->parent_id;
        while ($parentId && $parentId != 1) {
            $parent = DB::table('information_object')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
                ->join('slug', 'information_object.id', '=', 'slug.object_id')
                ->where('information_object.id', $parentId)
                ->select('information_object.id', 'information_object.parent_id', I18nFallback::col('information_object_i18n', 'title', 'title'), 'slug.slug')
                ->first();

            if (!$parent) {
                break;
            }

            array_unshift($breadcrumbs, $parent);
            $parentId = $parent->parent_id;
        }

        // Child image carousel (imageflow) - thumbnails from the WHOLE descendant
        // subtree via the closure, so a museum collection whose images live below
        // the first level still shows the carousel. Feeds the shared
        // _digital-object-viewer partial (its strip is gated on $childThumbnails).
        // Mirrors the archival + DAM show fix.
        // #1493: honour the 'Digital object carousel' switch on Admin -> Settings ->
        // Default page elements. It has always been written by that form and read by
        // nothing, so unticking it did nothing at all. Gated here rather than in the
        // view so a disabled carousel also skips the queries that build it.
        $carouselOn = \AhgCore\Support\DisplayToggles::carousel();

        $childThumbnails = collect();
        $carouselIds = [];
        if (class_exists(\AhgCore\Services\HierarchyQueryService::class)) {
            $carouselIds = app(\AhgCore\Services\HierarchyQueryService::class)
                ->descendantIds('information_object', (int) $museum->id, false);
        }
        if (count($carouselIds) > 20000) {
            $carouselIds = array_slice($carouselIds, 0, 20000);
        }
        if (!empty($carouselIds)) {
            $childThumbnails = ! $carouselOn ? collect() : DB::table('digital_object')
                ->join('slug', 'digital_object.object_id', '=', 'slug.object_id')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'digital_object.object_id', $culture))
                ->whereIn('digital_object.object_id', $carouselIds)
                ->where('digital_object.usage_id', 142)
                ->select(
                    'digital_object.id', 'digital_object.object_id', 'digital_object.name',
                    'digital_object.path', 'digital_object.mime_type', 'digital_object.byte_size',
                    'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'title')
                )
                // Book order (the record tree), not database id: a page moved first shows first.
                ->orderBy(\Illuminate\Support\Facades\DB::table('information_object')->select('lft')->whereColumn('information_object.id', 'digital_object.object_id'))
                ->orderBy('digital_object.object_id')
                ->limit(10)
                ->get();
        }
        $childThumbnailTotal = !empty($carouselIds) ? DB::table('digital_object')
            ->whereIn('digital_object.object_id', $carouselIds)
            ->where('digital_object.usage_id', 142)
            ->count() : 0;

        \AhgCore\Services\DeliveryLog::view((int) $museum->id); // heratio#1739/#1772: counted where delivered
        CcoTemplateService::decorateForShow($museum); // title type label, creator authority
        return view('ahg-museum::museum.show', [
            'provenanceEntries' => \AhgCore\Support\ProvenanceChain::for((int) $museum->id),
            'itemLocation' => MuseumObjectExtras::locationForShow((int) $museum->id, $culture),
            'museum' => $museum,
            'authorityLinks' => MuseumAuthorityLinkService::linksForObject((int) $museum->id),
            'digitalObjects' => $digitalObjects,
            'repository' => $repository,
            'childThumbnails' => $childThumbnails,
            'childThumbnailTotal' => $childThumbnailTotal,
            'levelName' => $levelName,
            'subjects' => $subjects,
            'places' => $places,
            'publicationStatus' => $publicationStatus,
            'publicationStatusId' => $publicationStatusId,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }

    /**
     * Show create form.
     */
    public function create(Request $request)
    {
        $culture = app()->getLocale();
        // "Add new" on a record passes ?parent_id (the new object is its child);
        // "Duplicate" adds ?copy_from (the form opens filled from that object).
        $parentId = (int) $request->query('parent_id') ?: null;
        $parentId = $parentId && DB::table('information_object')->where('id', $parentId)->exists() ? $parentId : null;
        $source = $this->service->copySource((int) $request->query('copy_from'));
        $formChoices = $this->service->getFormChoices($culture);
        $editExtras = $this->service->getEditExtras($source ? (int) $source->copied_from : null, $culture);

        return view('ahg-museum::museum.edit', array_merge(
            ['museum' => $source, 'isNew' => true, 'parentId' => $parentId],
            $formChoices,
            $editExtras,
            CcoTemplateService::viewData(null, 'museum', request()->query('template'))
        ));
    }

    /**
     * Store a new museum object.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:1024',
            'work_type' => 'nullable|string|max:50',
            'identifier' => 'nullable|string|max:1024',
            'creation_date_earliest' => 'nullable|date',
            'creation_date_latest' => 'nullable|date',
            'condition_date' => 'nullable|date',
            'treatment_date' => 'nullable|date',
            'cataloging_date' => 'nullable|date',
            'template' => 'nullable|string|max:64',
            'creator' => 'nullable|integer|exists:actor,id',
            'parent_id' => 'nullable|integer|exists:information_object,id',
        ] + CcoFields::rules());

        \AhgCustomFields\Services\CustomFieldService::validateRequest($request, \AhgCustomFields\Services\CustomFieldService::MUSEUM);
        if ($refused = CcoTemplateService::refuse($request, 'museum', true)) {
            return $refused;
        }

        $slug = $this->service->create(CcoTemplateService::mapFormInput($request->all()));
        CcoTemplateService::remember($slug, $request);
        MuseumObjectExtras::save((int) \AhgCore\Models\Slug::idFor($slug), $request);
        \AhgCustomFields\Services\CustomFieldService::saveForSlug($slug, $request, \AhgCustomFields\Services\CustomFieldService::MUSEUM);

        return redirect()->route('museum.show', $slug)->with('success', __('Museum object created successfully.'));
    }

    /**
     * Show edit form.
     */
    public function edit(string $slug)
    {
        $culture = app()->getLocale();
        $museum = $this->service->getBySlug($slug);

        if (!$museum) {
            abort(404);
        }

        $formChoices = $this->service->getFormChoices($culture);
        $editExtras = $this->service->getEditExtras($museum->id ?? null, $culture);
        // Saved columns back under the form's CCO names (object_number, ...).
        CcoTemplateService::fillFormFields($museum);

        return view('ahg-museum::museum.edit', array_merge(
            ['museum' => $museum, 'isNew' => false],
            $formChoices,
            $editExtras,
            CcoTemplateService::viewData($museum, 'museum')
        ));
    }

    /**
     * Update an existing museum object.
     */
    public function update(Request $request, string $slug)
    {
        $request->validate([
            'title' => 'required|string|max:1024',
            'work_type' => 'nullable|string|max:50',
            'identifier' => 'nullable|string|max:1024',
            'creation_date_earliest' => 'nullable|date',
            'creation_date_latest' => 'nullable|date',
            'condition_date' => 'nullable|date',
            'treatment_date' => 'nullable|date',
            'cataloging_date' => 'nullable|date',
            'template' => 'nullable|string|max:64',
            'creator' => 'nullable|integer|exists:actor,id',
        ] + CcoFields::rules());

        \AhgCustomFields\Services\CustomFieldService::validateRequest($request, \AhgCustomFields\Services\CustomFieldService::MUSEUM);
        if ($refused = CcoTemplateService::refuse($request, 'museum', false)) {
            return $refused;
        }

        $this->service->update($slug, CcoTemplateService::mapFormInput($request->all()));
        CcoTemplateService::remember($slug, $request);
        MuseumObjectExtras::save((int) \AhgCore\Models\Slug::idFor($slug), $request);
        \AhgCustomFields\Services\CustomFieldService::saveForSlug($slug, $request, \AhgCustomFields\Services\CustomFieldService::MUSEUM);

        return redirect()->route('museum.show', $slug)->with('success', __('Museum object updated successfully.'));
    }

    /**
     * Delete a museum object.
     */
    public function destroy(string $slug)
    {
        $this->service->delete($slug);

        return redirect()
            ->route('museum.browse')
            ->with('success', __('Museum object deleted successfully.'));
    }

    // ── Dashboard & Reports ────────────────────────────────────────

    public function dashboard()
    {
        $totalItems = 0;
        $itemsWithMedia = 0;
        $itemsWithCondition = 0;
        $itemsWithProvenance = 0;
        $workTypeStats = collect();
        $recentItems = collect();

        try {
            if (\Schema::hasTable('museum_metadata')) {
                $totalItems = DB::table('museum_metadata')->count();

                $itemsWithMedia = DB::table('museum_metadata as mm')
                    ->join('digital_object as do', 'mm.object_id', '=', 'do.object_id')
                    ->distinct()->count('mm.object_id');

                $itemsWithCondition = DB::table('museum_metadata')
                    ->where(function ($q) {
                        $q->whereNotNull('condition_term')->where('condition_term', '!=', '');
                    })
                    ->orWhere(function ($q) {
                        $q->whereNotNull('condition_notes')->where('condition_notes', '!=', '');
                    })
                    ->count();

                $itemsWithProvenance = DB::table('museum_metadata')
                    ->where(function ($q) {
                        $q->whereNotNull('provenance')->where('provenance', '!=', '')
                          ->orWhere(function ($q2) {
                              $q2->whereNotNull('provenance_text')->where('provenance_text', '!=', '');
                          });
                    })
                    ->count();

                $workTypeStats = DB::table('museum_metadata')
                    ->whereNotNull('work_type')->where('work_type', '!=', '')
                    ->select('work_type', DB::raw('COUNT(*) as count'))
                    ->groupBy('work_type')
                    ->orderByDesc('count')
                    ->limit(5)
                    ->get();

                // heratio#1614: this list ordered by io.created_at, a column
                // information_object does not have, so the query threw, the
                // catch below swallowed it and the table said "No museum objects
                // yet" under cards counting every museum_metadata row. It now
                // reads museum_metadata - the same rows the cards count - in the
                // order the museum records were made. Only the master file is
                // joined: derivatives share object_id and tripled each row.
                $recentItems = $this->museumRecords()
                    ->join('information_object as io', 'mm.object_id', '=', 'io.id')
                    ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
                    ->leftJoin('digital_object as do', function ($j) {
                        $j->on('io.id', '=', 'do.object_id')->whereNull('do.parent_id');
                    })
                    ->select(
                        'io.id',
                        'io.identifier',
                        'io_i18n.title',
                        'slug.slug',
                        'do.id as digital_object_id'
                    )
                    ->orderByDesc('mm.created_at')
                    ->orderByDesc('mm.id')
                    ->limit(10)
                    ->get();
            }
        } catch (\Throwable $e) {
            \Log::warning('[ahg-museum] dashboard: '.$e->getMessage());
        }

        return view('ahg-museum::museum.dashboard', compact(
            'totalItems',
            'itemsWithMedia',
            'itemsWithCondition',
            'itemsWithProvenance',
            'workTypeStats',
            'recentItems'
        ));
    }

    /**
     * museum_metadata joined to the record title in the current culture -
     * the one source the dashboard cards, the recent list and the reports
     * read. museum_metadata keys on object_id; the reports joined a
     * non-existent information_object_id and rendered empty (heratio#1614).
     */
    private function museumRecords(): \Illuminate\Database\Query\Builder
    {
        $culture = app()->getLocale();

        return DB::table('museum_metadata as mm')
            ->leftJoin('information_object_i18n as io_i18n', function ($j) use ($culture) {
                $j->on('mm.object_id', '=', 'io_i18n.id')->where('io_i18n.culture', '=', $culture);
            });
    }

    /** Records with a provenance text or recorded provenance entries. */
    private function withProvenance(\Illuminate\Database\Query\Builder $query): \Illuminate\Database\Query\Builder
    {
        return $query->where(fn ($q) => $q->where('mm.provenance_text', '<>', '')->orWhere('mm.provenance', '<>', '')
            ->orWhereExists(fn ($s) => $s->from('provenance_entry')->whereColumn('provenance_entry.information_object_id', 'mm.object_id')));
    }

    /** Condition code => label, for records from the form and older ones. */
    private function conditionLabels(): array
    {
        return \AhgCore\Support\DropdownOptions::resolve('museum_condition_summary', [])
            + \AhgCore\Support\DropdownOptions::resolve('condition_rating', []);
    }

    public function reports()
    {
        $stats = [
            'totalObjects' => 0, 'withProvenance' => 0,
            'byCondition' => collect(), 'byWorkType' => collect(),
        ];
        try {
            if (\Schema::hasTable('museum_metadata')) {
                $stats['totalObjects'] = DB::table('museum_metadata')->count();
                $stats['withProvenance'] = $this->withProvenance(DB::table('museum_metadata as mm'))->count();
                $stats['byCondition'] = DB::table('museum_metadata as mm')->whereRaw(CcoFields::effective('condition_term', 'mm')." <> ''")
                    ->selectRaw(CcoFields::effective('condition_term', 'mm').' as code, COUNT(*) as count')->groupBy('code')->orderByDesc('count')->get();
                $stats['byWorkType'] = DB::table('museum_metadata')->whereNotNull('work_type')
                    ->select('work_type', DB::raw('COUNT(*) as count'))->groupBy('work_type')->orderByDesc('count')->limit(10)->get();
            }
        } catch (\Throwable $e) {
            \Log::warning('[ahg-museum] report: '.$e->getMessage());
        }
        return view('ahg-museum::reports.index', compact('stats') + ['conditionLabels' => $this->conditionLabels()]);
    }

    public function reportObjects()
    {
        $objects = collect();
        try {
            if (\Schema::hasTable('museum_metadata')) {
                $objects = $this->museumRecords()
                    ->addSelect('mm.*', 'io_i18n.title', DB::raw(CcoFields::effective('condition_term', 'mm').' as condition_term'))
                    ->orderByDesc('mm.created_at')->limit(500)->get();
            }
        } catch (\Throwable $e) {
            \Log::warning('[ahg-museum] report: '.$e->getMessage());
        }
        return view('ahg-museum::reports.objects', compact('objects') + ['conditionLabels' => $this->conditionLabels()]);
    }

    /** Link an authority record to museum objects (heratio#1815). */
    public function authorityLink(string $slug)
    {
        $actor = MuseumAuthorityLinkService::actorBySlug($slug) ?? abort(404);

        return view('ahg-museum::museum.authority-link', [
            'actor' => $actor,
            'links' => MuseumAuthorityLinkService::linksForActor((int) $actor->id),
            'roles' => MuseumAuthorityLinkService::roles(),
        ]);
    }

    public function authorityLinkStore(Request $request, string $slug)
    {
        $actor = MuseumAuthorityLinkService::actorBySlug($slug) ?? abort(404);
        $data = $request->validate([
            'identifiers' => 'required|string|max:5000',
            'role' => ['required', 'integer', \Illuminate\Validation\Rule::in(array_keys(MuseumAuthorityLinkService::roles()))],
        ]);
        $made = MuseumAuthorityLinkService::link((int) $actor->id, $data['identifiers'], (int) $data['role'], (int) auth()->id());

        return redirect()->route('museum.authority-link', $slug)
            ->with('success', $made ? trans_choice(':count museum object linked.|:count museum objects linked.', $made) : __('Those objects were already linked in that role.'));
    }

    public function authorityUnlink(string $slug, int $event)
    {
        $actor = MuseumAuthorityLinkService::actorBySlug($slug) ?? abort(404);
        abort_unless(MuseumAuthorityLinkService::unlink((int) $actor->id, $event), 404);

        return redirect()->route('museum.authority-link', $slug)->with('success', __('Link removed.'));
    }

    public function reportCreators()
    {
        $creators = collect();
        try {
            if (\Schema::hasTable('museum_metadata')) {
                // The form saves creator_display, attribution_qualifier and school_group;
                // imports fill creator_identity, creator_attribution and school.
                $creators = DB::table('museum_metadata as mm')
                    ->whereRaw(CcoFields::effective('creator_identity', 'mm')." <> ''")
                    ->selectRaw(CcoFields::effective('creator_identity', 'mm')." as creator_name, mm.creator_role,
                        COALESCE(NULLIF(mm.attribution_qualifier, ''), mm.creator_attribution) as attribution, ".CcoFields::effective('school', 'mm').' as school_name, COUNT(*) as object_count')
                    ->groupBy('creator_name', 'mm.creator_role', 'attribution', 'school_name')
                    ->orderByDesc('object_count')->limit(500)->get();
            }
        } catch (\Throwable $e) {
            \Log::warning('[ahg-museum] report: '.$e->getMessage());
        }
        $qualifiers = \AhgCore\Support\DropdownOptions::resolve('cco_attribution_qualifier', []);

        return view('ahg-museum::reports.creators', compact('creators', 'qualifiers'));
    }

    public function reportCondition()
    {
        $records = collect();
        try {
            if (\Schema::hasTable('museum_metadata')) {
                $records = $this->museumRecords()
                    ->whereRaw(CcoFields::effective('condition_term', 'mm')." <> ''")
                    ->addSelect('mm.*', 'io_i18n.title', DB::raw(CcoFields::effective('condition_term', 'mm').' as condition_term'))
                    ->orderByDesc('mm.condition_date')->limit(500)->get();
            }
        } catch (\Throwable $e) {
            \Log::warning('[ahg-museum] report: '.$e->getMessage());
        }
        return view('ahg-museum::reports.condition', compact('records') + ['conditionLabels' => $this->conditionLabels()]);
    }

    public function reportProvenance()
    {
        $records = collect();
        try {
            if (\Schema::hasTable('museum_metadata')) {
                $records = $this->withProvenance($this->museumRecords())
                    ->addSelect('mm.*', 'io_i18n.title')
                    ->selectRaw("COALESCE(NULLIF(mm.provenance_text, ''), NULLIF(mm.provenance, ''), (SELECT GROUP_CONCAT(pe.owner_name ORDER BY pe.sequence SEPARATOR '; ') FROM provenance_entry pe WHERE pe.information_object_id = mm.object_id)) as provenance_text")
                    ->orderBy('io_i18n.title')->limit(500)->get();
            }
        } catch (\Throwable $e) {
            \Log::warning('[ahg-museum] report: '.$e->getMessage());
        }
        return view('ahg-museum::reports.provenance', compact('records'));
    }

    public function reportStylePeriod()
    {
        $byStyle = collect(); $byPeriod = collect();
        try {
            if (\Schema::hasTable('museum_metadata')) {
                $byStyle = DB::table('museum_metadata')->whereNotNull('style')->where('style', '!=', '')
                    ->select('style', DB::raw('COUNT(*) as count'))->groupBy('style')->orderByDesc('count')->get();
                $byPeriod = DB::table('museum_metadata')->whereNotNull('period')->where('period', '!=', '')
                    ->select('period', DB::raw('COUNT(*) as count'))->groupBy('period')->orderByDesc('count')->get();
            }
        } catch (\Throwable $e) {
            \Log::warning('[ahg-museum] report: '.$e->getMessage());
        }
        return view('ahg-museum::reports.style-period', compact('byStyle', 'byPeriod'));
    }

    public function reportMaterials()
    {
        $records = collect();
        try {
            if (\Schema::hasTable('museum_metadata')) {
                $records = $this->museumRecords()
                    ->whereRaw("CONCAT_WS('', mm.materials_display, mm.materials, mm.techniques) <> ''")
                    ->addSelect('mm.*', 'io_i18n.title', DB::raw("COALESCE(NULLIF(mm.materials, ''), mm.materials_display) as materials"),
                        DB::raw("COALESCE(NULLIF(mm.dimensions_display, ''), NULLIF(mm.dimensions, ''), mm.measurements) as dimensions"))
                    ->orderBy('io_i18n.title')->limit(500)->get();
            }
        } catch (\Throwable $e) {
            \Log::warning('[ahg-museum] report: '.$e->getMessage());
        }
        return view('ahg-museum::reports.materials', compact('records'));
    }

    // These three addresses showed hard-coded zeros and empty lists; the working
    // pages live in the condition, loan and heritage accounting modules.
    /**
     * heratio#1829: the object as a LIDO 1.1 record, for exchange with other
     * collections systems and aggregators. Same gates as the object page.
     */
    public function lido(string $slug)
    {
        $museum = $this->service->getBySlug($slug);
        if (! $museum) {
            abort(404);
        }
        if (class_exists(\AhgIcip\Services\IcipAccessService::class)) {
            app(\AhgIcip\Services\IcipAccessService::class)->enforce((int) $museum->id);
        }
        if (! \AhgCore\Services\TermProtocolGate::allowsRecord((int) $museum->id)) {
            abort(404);
        }
        $xml = (new \AhgMuseum\Services\LidoExportService(app()->getLocale()))->export((int) $museum->id);
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($museum->identifier ?: $museum->slug)).'-lido.xml';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }

    public function conditionReport(string $slug)
    {
        abort_unless($this->service->getBySlug($slug), 404);

        return redirect('/condition/'.$slug);
    }

    public function grapDashboard(string $slug)
    {
        abort_unless($this->service->getBySlug($slug) && \Route::has('heritage.grap.dashboard'), 404);

        return redirect()->route('heritage.grap.dashboard');
    }

    public function loanDashboard(string $slug)
    {
        $museum = $this->service->getBySlug($slug);
        abort_unless($museum && \Route::has('loan.index'), 404);

        return redirect()->route('loan.index', ['object_id' => $museum->id]);
    }

    /**
     * "Import digital objects" opens the archival multi-file importer (the AtoM
     * multiFileUpload port), which creates one child record per file. The
     * museum page used to post to multiUploadStore(), which saved nothing and
     * still said "Files uploaded."
     */
    public function multiFileUpload(string $slug)
    {
        abort_unless($this->service->getBySlug($slug), 404);

        return redirect()->route('io.multiFileUpload', $slug);
    }

    public function multiUploadStore(Request $request, string $slug)
    {
        return redirect()->route('io.multiFileUpload', $slug)
            ->with('error', __('Add the files here; each file becomes a child record.'));
    }

    /**
     * Provenance and custody history for a museum object.
     *
     * This used to be `$provenanceChain = collect();` - a hardcoded empty
     * collection, so the page rendered "No provenance data." for every object
     * forever, while `provenance_entry` held real chains against those very
     * objects (53 rows on dev at the time of writing, one object with 7).
     *
     * A museum record IS an information object - MuseumService::getBySlug()
     * queries `information_object` and filters on the presence of
     * museum_metadata - so its id is the information_object_id these tables key
     * on, and the data was always reachable.
     *
     * Reads through ahg-io-manage's ProvenanceService rather than requerying:
     * that service already owns the chain, overview, documents and timeline,
     * and a second implementation of one lookup is how the two drift apart.
     * Resolution is class_exists-guarded because ahg-museum has no declared
     * dependency on that package; where it is absent the page degrades to the
     * old empty state instead of 500ing.
     *
     * Gated with the same ACL check the information-object provenance page
     * uses: if you may READ the object, you may see its provenance. Provenance
     * carries acquisition prices, Nazi-era due-diligence findings and cultural
     * property status - it must not be looser than the record it describes.
     */
    public function provenance(string $slug)
    {
        $museum = $this->service->getBySlug($slug);
        if (!$museum) abort(404);

        abort_unless(
            \AhgCore\Services\AclService::hasPermission(
                \Illuminate\Support\Facades\Auth::id(),
                'read',
                (int) $museum->id
            ),
            403
        );

        $svc = class_exists(\AhgInformationObjectManage\Services\ProvenanceService::class)
            ? app(\AhgInformationObjectManage\Services\ProvenanceService::class)
            : null;

        $objectId = (int) $museum->id;

        return view('ahg-museum::museum.provenance', [
            'resource'        => $museum,
            'provenanceChain' => $svc ? $svc->getChain($objectId)     : collect(),
            'overview'        => $svc ? $svc->getOverview($objectId)  : null,
            'documents'       => $svc ? $svc->getDocuments($objectId) : collect(),
        ]);
    }

    /**
     * Side-by-side comparison of museum objects.
     *
     * Was `$objects = collect();` - a hardcoded empty collection, so the page
     * rendered an empty row for every request and no comparison was possible.
     *
     * Nothing in the codebase linked to this route, so the parameter contract
     * was undefined; it is now `?with=slug,slug`. The base object is always
     * first, and the view divides a 12-column grid by the object count, so the
     * total is capped at FOUR - beyond that each card is a 2-column sliver and
     * the comparison stops being readable.
     *
     * Every object is ACL-gated individually. Comparison must not become a way
     * to read a record you could not open on its own.
     */
    public function objectComparison(Request $request, string $slug)
    {
        $slugs = collect([$slug])
            ->merge(explode(',', (string) $request->query('with', '')))
            ->map(fn ($s) => trim((string) $s))
            ->filter()
            ->unique()
            ->take(4);

        $objects = $slugs->map(function (string $s) {
                $obj = $this->service->getBySlug($s);
                if (! $obj) {
                    return null;
                }

                if (! \AhgCore\Services\AclService::hasPermission(
                    \Illuminate\Support\Facades\Auth::id(), 'read', (int) $obj->id
                )) {
                    return null;
                }

                $meta = $this->service->getMuseumMetadata((int) $obj->id);

                // The view wants a single date string; the schema stores a range.
                $from = $meta['creation_date_earliest'] ?? null;
                $to   = $meta['creation_date_latest'] ?? null;
                $obj->creation_date_display = $meta['creation_date_display']
                    ?? (($from && $to && $from !== $to) ? $from . '-' . $to : ($from ?: $to));

                $obj->work_type        = $meta['work_type'] ?? ($obj->work_type ?? null);
                $obj->creator_identity = ($obj->creator_display ?? null) ?: ($meta['creator_identity'] ?? null);

                return $obj;
            })
            ->filter()
            ->values();

        if ($objects->isEmpty()) {
            abort(404);
        }

        return view('ahg-museum::museum.object-comparison', compact('objects'));
    }

    /**
     * Cataloguing-completeness dashboard for museum records. The counting is in
     * MuseumQualityService; see there for how a field counts as present.
     */
    public function qualityDashboard()
    {
        return view('ahg-museum::dashboard.index', MuseumQualityService::summary());
    }

    /**
     * Drill-down from the dashboard: the records missing one tracked field.
     * Was a stub that always passed an empty list, so it said "All records have
     * this field." for every field the dashboard counted as missing.
     */
    public function missingField(string $field)
    {
        $label = MuseumQualityService::FIELDS[$field] ?? abort(404);

        return view('ahg-museum::dashboard.missing-field', [
            'fieldName' => $label,
            'records' => MuseumQualityService::missing($field, app()->getLocale()),
        ]);
    }

    /**
     * Map the export-form format id to the CrmSerializer format constant
     * plus the file extension and MIME type used on the download.
     */
    protected const CIDOC_FORMATS = [
        'rdf'    => ['label' => 'RDF/XML',  'extension' => 'rdf',    'serializer' => CrmSerializer::FORMAT_RDFXML, 'mime' => 'application/rdf+xml'],
        'turtle' => ['label' => 'Turtle',   'extension' => 'ttl',    'serializer' => CrmSerializer::FORMAT_TURTLE, 'mime' => 'text/turtle'],
        'jsonld' => ['label' => 'JSON-LD',  'extension' => 'jsonld', 'serializer' => CrmSerializer::FORMAT_JSONLD, 'mime' => 'application/ld+json'],
    ];

    public function cidocExport()
    {
        $formats = self::CIDOC_FORMATS;
        $includeLinkedData = false;
        return view('ahg-museum::cidoc.export', compact('formats', 'includeLinkedData'));
    }

    /**
     * Serialise museum object(s) to the requested CIDOC-CRM format and
     * return the document as a file download. When a `slug` (or
     * `object_id`) is supplied only that object is exported; otherwise
     * every museum object is merged into a single CRM graph.
     *
     * Museum objects are physical artefacts, so the central node is
     * typed crm:E22_Human-Made_Object (rico:Item) via the serializer's
     * record-class override, not the archival E73 default.
     */
    public function cidocExportDownload(Request $request)
    {
        $formatId = (string) $request->input('format', 'rdf');
        if (! isset(self::CIDOC_FORMATS[$formatId])) {
            $formatId = 'rdf';
        }
        $fmt = self::CIDOC_FORMATS[$formatId];
        $culture = app()->getLocale() ?: 'en';
        $serializerFormat = $fmt['serializer'];
        $recordClass = RicToCrmMapper::classFor('rico:Item'); // crm:E22_Human-Made_Object

        // Resolve target object id(s). A single slug/object_id exports one
        // record; absent that, export the whole museum collection.
        $objectIds = [];
        $single = false;
        $slug = trim((string) $request->input('slug', ''));
        $objectId = (int) $request->input('object_id', 0);
        if ($slug !== '') {
            $id = (int) \AhgCore\Models\Slug::idFor($slug);
            if ($id) {
                $objectIds = [$id];
                $single = true;
            }
        } elseif ($objectId > 0) {
            $objectIds = [$objectId];
            $single = true;
        }

        if (empty($objectIds)) {
            $objectIds = DB::table('museum_metadata')
                ->whereNotNull('object_id')
                ->orderBy('object_id')
                ->pluck('object_id')
                ->map(fn ($v) => (int) $v)
                ->all();
        }

        $serializer = new CrmSerializer();
        $docs = [];
        foreach ($objectIds as $id) {
            $body = $serializer->serializeRecord($id, $culture, $serializerFormat, $recordClass);
            if ($body !== '') {
                $docs[] = $body;
            }
        }

        if (empty($docs)) {
            return redirect()
                ->route('museum.cidoc-export')
                ->with('error', __('No museum objects available to export in culture :culture.', ['culture' => $culture]));
        }

        $body = $this->mergeCrmDocuments($docs, $serializerFormat);

        $stamp = date('Ymd-His');
        $base = $single ? 'cidoc-crm-' . $objectIds[0] : 'cidoc-crm-museum-' . $stamp;
        $filename = $base . '.' . $fmt['extension'];

        return response($body, 200, [
            'Content-Type'        => $fmt['mime'] . '; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'X-CRM-Version'       => '7.1.3',
        ]);
    }

    /**
     * Merge per-record CRM documents into one document of the same
     * format. Each input is a complete standalone serialisation; merging
     * concatenates the inner statements so the result is a single valid
     * graph (one rdf:RDF root / one @graph array / one Turtle body).
     */
    protected function mergeCrmDocuments(array $docs, string $format): string
    {
        if (count($docs) === 1) {
            return $docs[0];
        }

        if ($format === CrmSerializer::FORMAT_JSONLD) {
            $context = null;
            $graph = [];
            foreach ($docs as $doc) {
                $decoded = json_decode($doc, true);
                if (! is_array($decoded)) {
                    continue;
                }
                $context = $context ?? ($decoded['@context'] ?? null);
                foreach ($decoded['@graph'] ?? [] as $node) {
                    $graph[] = $node;
                }
            }
            return json_encode([
                '@context' => $context ?? new \stdClass(),
                '@graph'   => $graph,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        if ($format === CrmSerializer::FORMAT_TURTLE) {
            // Keep the @prefix block from the first doc, then strip the
            // prefix lines from the rest and concatenate the bodies.
            $out = rtrim($docs[0]) . "\n\n";
            foreach (array_slice($docs, 1) as $doc) {
                $lines = preg_split('/\r\n|\r|\n/', $doc);
                $stmt = array_filter($lines, fn ($l) => ! preg_match('/^\s*@prefix\b/', $l));
                $out .= trim(implode("\n", $stmt)) . "\n\n";
            }
            return $out;
        }

        // RDF/XML: keep the <rdf:RDF ...> envelope from the first doc and
        // inject every other doc's inner <rdf:Description> nodes before
        // the closing tag.
        $first = $docs[0];
        $closePos = strrpos($first, '</rdf:RDF>');
        if ($closePos === false) {
            return implode("\n", $docs); // defensive; shouldn't happen
        }
        $head = substr($first, 0, $closePos);
        $inner = '';
        foreach (array_slice($docs, 1) as $doc) {
            if (preg_match('#<rdf:RDF\b[^>]*>(.*)</rdf:RDF>#s', $doc, $m)) {
                $inner .= $m[1];
            }
        }
        return $head . $inner . "</rdf:RDF>\n";
    }
}
