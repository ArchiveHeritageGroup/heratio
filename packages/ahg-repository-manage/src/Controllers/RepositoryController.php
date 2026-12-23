<?php

/**
 * RepositoryController - Controller for Heratio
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

namespace AhgRepositoryManage\Controllers;

use AhgCore\Constants\TermId;
use AhgCore\Pagination\SimplePager;
use AhgCore\Services\SettingHelper;
use AhgRepositoryManage\Services\RepositoryBrowseService;
use AhgRepositoryManage\Services\RepositoryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

class RepositoryController extends Controller
{
    protected RepositoryService $service;

    public function __construct()
    {
        $this->service = new RepositoryService(app()->getLocale());
    }

    public function browse(Request $request)
    {
        $culture = app()->getLocale();
        $browseService = new RepositoryBrowseService($culture);

        $params = [
            'page' => $request->get('page', 1),
            'limit' => $request->get('limit', SettingHelper::hitsPerPage()),
            'sort' => $request->get('sort', 'lastUpdated'),
            'sortDir' => $request->get('sortDir', ''),
            'subquery' => $request->get('subquery', ''),
            'thematicArea' => $request->get('thematicAreas', ''),
            'region' => $request->get('regions', $request->get('region', '')),
            'locality' => $request->get('locality', ''),
            'hasDigitalObject' => $request->get('hasDigitalObject', ''),
            'archiveType' => $request->get('types', $request->get('archiveType', '')),
            'subregion' => $request->get('geographicSubregions', $request->get('subregion', '')),
            'languages' => $request->get('languages', ''),
        ];

        $hasAdvanced = $params['thematicArea'] || $params['region']
            || $params['locality'] || $params['hasDigitalObject']
            || $params['archiveType'] || $params['subregion']
            || $params['languages'];

        $result = $hasAdvanced
            ? $browseService->browseAdvanced($params)
            : $browseService->browse($params);

        $pager = new SimplePager($result);

        $thematicAreaFacets = $browseService->getThematicAreaFacets();
        $regions = $browseService->getRegionFacets();
        $archiveTypeFacets = $browseService->getArchiveTypeFacets();
        $subregionFacets = $browseService->getSubregionFacets();
        $languageFacets = $browseService->getLanguageFacets();
        $localityFacets = $browseService->getLocalityFacets();

        // Thematic area options for advanced search dropdown (full list from taxonomy)
        $thematicAreaOptions = \Illuminate\Support\Facades\DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->where('term.taxonomy_id', 72)
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'))
            ->get();

        // Repository types for advanced search dropdown
        $repositoryTypes = \Illuminate\Support\Facades\DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->where('term.taxonomy_id', 37)
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'))
            ->get();

        // ── Filter tags (active filter pills) ──
        $filterTags = [];

        if (! empty($params['thematicArea'])) {
            $taName = DB::table('term_i18n')->where('id', $params['thematicArea'])->where('culture', $culture)->value('name');
            if ($taName) {
                $filterTags[] = [
                    'label' => 'Thematic area: '.$taName,
                    'removeUrl' => url('/repository/browse').'?'.http_build_query($request->except(['thematicAreas', 'page'])),
                ];
            }
        }

        if (! empty($params['archiveType'])) {
            $atName = DB::table('term_i18n')->where('id', $params['archiveType'])->where('culture', $culture)->value('name');
            if ($atName) {
                $filterTags[] = [
                    'label' => 'Archive type: '.$atName,
                    'removeUrl' => url('/repository/browse').'?'.http_build_query($request->except(['types', 'page'])),
                ];
            }
        }

        if (! empty($params['region'])) {
            $filterTags[] = [
                'label' => 'Region: '.$params['region'],
                'removeUrl' => url('/repository/browse').'?'.http_build_query($request->except(['regions', 'page'])),
            ];
        }

        if (! empty($params['subregion'])) {
            $srName = DB::table('term_i18n')->where('id', $params['subregion'])->where('culture', $culture)->value('name');
            if ($srName) {
                $filterTags[] = [
                    'label' => 'Subregion: '.$srName,
                    'removeUrl' => url('/repository/browse').'?'.http_build_query($request->except(['geographicSubregions', 'page'])),
                ];
            }
        }

        if (! empty($params['locality'])) {
            $filterTags[] = [
                'label' => 'Locality: '.$params['locality'],
                'removeUrl' => url('/repository/browse').'?'.http_build_query($request->except(['locality', 'page'])),
            ];
        }

        if (! empty($params['languages'])) {
            $langDisplay = locale_get_display_language($params['languages'], 'en') ?: $params['languages'];
            $filterTags[] = [
                'label' => 'Language: '.ucfirst($langDisplay),
                'removeUrl' => url('/repository/browse').'?'.http_build_query($request->except(['languages', 'page'])),
            ];
        }

        return view('ahg-repository-manage::browse', [
            'pager' => $pager,
            'thematicAreaFacets' => $thematicAreaFacets,
            'regions' => $regions,
            'archiveTypeFacets' => $archiveTypeFacets,
            'subregionFacets' => $subregionFacets,
            'languageFacets' => $languageFacets,
            'localityFacets' => $localityFacets,
            'thematicAreaOptions' => $thematicAreaOptions,
            'repositoryTypes' => $repositoryTypes,
            'params' => $params,
            'filterTags' => $filterTags,
            'sortOptions' => [
                'lastUpdated' => 'Date modified',
                'alphabetic' => 'Name',
                'identifier' => 'Identifier',
            ],
        ]);
    }

    public function show(string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        // #51 ACL enforcement: read-side gate. Admin bypass built in.
        if (! \AhgCore\Services\AclService::hasPermission(\Illuminate\Support\Facades\Auth::id(), 'read', (int) $repository->id)) {
            abort(403, 'You do not have permission to view this repository.');
        }

        $contacts = $this->service->getContacts($repository->id);
        $digitalObjects = $this->service->getDigitalObjects($repository->id);
        $holdingsCount = $this->service->getHoldingsCount($repository->id);
        $descStatusName = $this->service->getTermName($repository->desc_status_id);
        $descDetailName = $this->service->getTermName($repository->desc_detail_id);
        $otherNames = $this->service->getOtherNames($repository->id);
        $repositoryTypes = $this->service->getRepositoryTypes($repository->id);
        $languages = $this->service->getLanguages($repository->id);
        $scripts = $this->service->getScripts($repository->id);
        $maintenanceNotes = $this->service->getMaintenanceNotes($repository->id);
        $thematicAreas = $this->service->getThematicAreas($repository->id);
        $geographicSubregions = $this->service->getGeographicSubregions($repository->id);

        // Sidebar: paginated holdings list
        $holdingsPage = (int) request('holdings_page', 1);
        $holdingsPager = $this->service->getHoldingsPaginated($repository->id, 10, $holdingsPage);
        $holdings = $holdingsPager->getCollection();

        // Sidebar: maintained actors
        $maintainedActorsList = $this->service->getMaintainedActors($repository->id, 10, (int) request('actors_page', 1));

        // Source language name
        $sourceLangName = null;
        if ($repository->source_culture ?? null) {
            $langNames = ['en' => 'English', 'fr' => 'French', 'es' => 'Spanish', 'pt' => 'Portuguese', 'de' => 'German', 'nl' => 'Dutch', 'it' => 'Italian', 'af' => 'Afrikaans', 'zu' => 'Zulu', 'xh' => 'Xhosa', 'st' => 'Southern Sotho', 'tn' => 'Tswana', 'ar' => 'Arabic', 'ja' => 'Japanese', 'zh' => 'Chinese'];
            $sourceLangName = $langNames[$repository->source_culture] ?? $repository->source_culture;
        }

        // #98 Phase 1: pick the view per setting.scope='default_template' name='repository' (isdiah default).
        // ISDIAH is the only canonical standard for archival institutions; resolver falls back to the
        // base 'show' view when the operator picks an unimplemented value.
        return view(\AhgCore\Services\SettingHelper::resolveTemplateView('repository', 'ahg-repository-manage::show', 'isdiah'), [
            'repository' => $repository,
            'contacts' => $contacts,
            'digitalObjects' => $digitalObjects,
            'holdingsCount' => $holdingsCount,
            'holdings' => $holdings,
            'holdingsPager' => $holdingsPager,
            'maintainedActorsList' => $maintainedActorsList,
            'descStatusName' => $descStatusName,
            'descDetailName' => $descDetailName,
            'otherNames' => $otherNames,
            'repositoryTypes' => $repositoryTypes,
            'languages' => $languages,
            'scripts' => $scripts,
            'maintenanceNotes' => $maintenanceNotes,
            'thematicAreas' => $thematicAreas,
            'geographicSubregions' => $geographicSubregions,
            'sourceLangName' => $sourceLangName,
        ]);
    }

    /**
     * Print-friendly view for a repository.
     */
    public function print(string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        $contacts = $this->service->getContacts($repository->id);
        $holdingsCount = $this->service->getHoldingsCount($repository->id);
        $descStatusName = $this->service->getTermName($repository->desc_status_id);
        $descDetailName = $this->service->getTermName($repository->desc_detail_id);
        $otherNames = $this->service->getOtherNames($repository->id);
        $repositoryTypes = $this->service->getRepositoryTypes($repository->id);
        $languages = $this->service->getLanguages($repository->id);
        $scripts = $this->service->getScripts($repository->id);
        $maintenanceNotes = $this->service->getMaintenanceNotes($repository->id);
        $thematicAreas = $this->service->getThematicAreas($repository->id);
        $geographicSubregions = $this->service->getGeographicSubregions($repository->id);

        return view('ahg-repository-manage::print', [
            'repository' => $repository,
            'contacts' => $contacts,
            'holdingsCount' => $holdingsCount,
            'descStatusName' => $descStatusName,
            'descDetailName' => $descDetailName,
            'otherNames' => $otherNames,
            'repositoryTypes' => $repositoryTypes,
            'languages' => $languages,
            'scripts' => $scripts,
            'maintenanceNotes' => $maintenanceNotes,
            'thematicAreas' => $thematicAreas,
            'geographicSubregions' => $geographicSubregions,
        ]);
    }

    public function create()
    {
        $formChoices = $this->service->getFormChoices();

        return view('ahg-repository-manage::edit', [
            'repository' => null,
            'contacts' => collect(),
            'formChoices' => $formChoices,
            'maintenanceNotes' => null,
            'parallelNames' => collect(),
            'otherNames' => collect(),
            'selectedTerms' => ['repository_type_ids' => [], 'thematic_area_ids' => [], 'geographic_subregion_ids' => []],
        ]);
    }

    public function edit(string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        $contacts = $this->service->getContacts($repository->id);
        $formChoices = $this->service->getFormChoices();
        $maintenanceNotes = $this->service->getMaintenanceNotes($repository->id);
        $otherNamesAll = $this->service->getOtherNames($repository->id);
        $parallelNames = $otherNamesAll->where('type_id', TermId::OTHER_NAME_PARALLEL);
        $otherNames = $otherNamesAll->where('type_id', TermId::OTHER_NAME_OTHER_FORM);

        return view('ahg-repository-manage::edit', [
            'repository' => $repository,
            'contacts' => $contacts,
            'formChoices' => $formChoices,
            'maintenanceNotes' => $maintenanceNotes,
            'parallelNames' => $parallelNames,
            'otherNames' => $otherNames,
            'selectedTerms' => [
                'repository_type_ids' => $this->service->getRepositoryTypes($repository->id)->pluck('id')->all(),
                'thematic_area_ids' => $this->service->getThematicAreas($repository->id)->pluck('id')->all(),
                'geographic_subregion_ids' => $this->service->getGeographicSubregions($repository->id)->pluck('id')->all(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'authorized_form_of_name' => 'required|string|max:1024',
            'identifier' => 'nullable|string|max:1024',
            'parallel_name' => 'nullable|array',
            'parallel_name.*' => 'nullable|string|max:1024',
            'other_name' => 'nullable|array',
            'other_name.*' => 'nullable|string|max:1024',
            'repository_type_ids' => 'nullable|array',
            'repository_type_ids.*' => 'nullable|integer',
            'thematic_area_ids' => 'nullable|array',
            'thematic_area_ids.*' => 'nullable|integer',
            'geographic_subregion_ids' => 'nullable|array',
            'geographic_subregion_ids.*' => 'nullable|integer',
            'new_terms' => 'nullable|array:repository_type_ids,thematic_area_ids,geographic_subregion_ids',
            'new_terms.*' => 'nullable|string|max:4000',
        ]);
        \AhgCustomFields\Services\CustomFieldService::validateRequest($request, 'repository'); // heratio#1548

        $data = $request->only($this->getAllFields());

        $id = $this->service->create($data);
        \AhgCustomFields\Services\CustomFieldService::saveFromRequest((int) $id, $request, 'repository'); // heratio#1548
        $slug = $this->service->getSlug($id);

        return redirect()
            ->route('repository.show', $slug)
            ->with('success', __('Repository created successfully.'));
    }

    public function update(Request $request, string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        $request->validate([
            'authorized_form_of_name' => 'required|string|max:1024',
            'identifier' => 'nullable|string|max:1024',
            'parallel_name' => 'nullable|array',
            'parallel_name.*' => 'nullable|string|max:1024',
            'other_name' => 'nullable|array',
            'other_name.*' => 'nullable|string|max:1024',
            'repository_type_ids' => 'nullable|array',
            'repository_type_ids.*' => 'nullable|integer',
            'thematic_area_ids' => 'nullable|array',
            'thematic_area_ids.*' => 'nullable|integer',
            'geographic_subregion_ids' => 'nullable|array',
            'geographic_subregion_ids.*' => 'nullable|integer',
            'new_terms' => 'nullable|array:repository_type_ids,thematic_area_ids,geographic_subregion_ids',
            'new_terms.*' => 'nullable|string|max:4000',
        ]);
        \AhgCustomFields\Services\CustomFieldService::validateRequest($request, 'repository'); // heratio#1548

        $data = $request->only($this->getAllFields());

        $this->service->update($repository->id, $data);
        \AhgCustomFields\Services\CustomFieldService::saveFromRequest((int) $repository->id, $request, 'repository'); // heratio#1548

        return redirect()
            ->route('repository.show', $slug)
            ->with('success', __('Repository updated successfully.'));
    }

    public function confirmDelete(string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        $holdingsCount = $this->service->getHoldingsCount($repository->id);

        return view('ahg-repository-manage::delete', [
            'repository' => $repository,
            'holdingsCount' => $holdingsCount,
        ]);
    }

    public function destroy(Request $request, string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        $this->service->delete($repository->id);

        return redirect()
            ->route('repository.browse')
            ->with('success', __('Repository deleted successfully.'));
    }

    /**
     * Edit theme form (GET).
     */
    public function editTheme(string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        return view('ahg-repository-manage::edit-theme', [
            'repository' => $repository,
        ]);
    }

    /**
     * Update theme (POST).
     */
    public function updateTheme(Request $request, string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        $request->validate([
            'backgroundColor' => 'nullable|string|max:7',
            'htmlSnippet' => 'nullable|string',
            'banner' => 'nullable|image|max:5120',
            'logo' => 'nullable|image|max:5120',
        ]);

        $data = $request->only(['backgroundColor', 'htmlSnippet']);

        $this->service->updateTheme($repository->id, $data, $request);

        return redirect()
            ->route('repository.show', $slug)
            ->with('success', __('Theme updated successfully.'));
    }

    /**
     * Edit upload limit (POST via AJAX modal).
     */
    public function editUploadLimit(Request $request, string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        $request->validate([
            'uploadLimit.type' => 'required|in:disabled,limited,unlimited',
            'uploadLimit.value' => 'nullable|numeric|min:0',
        ]);

        $type = $request->input('uploadLimit.type');
        $value = $request->input('uploadLimit.value');

        if ($type === 'disabled') {
            $uploadLimit = 0;
        } elseif ($type === 'unlimited') {
            $uploadLimit = -1;
        } else {
            $uploadLimit = max(0, (float) $value);
        }

        DB::table('repository')
            ->where('id', $repository->id)
            ->update(['upload_limit' => $uploadLimit]);

        return redirect()
            ->route('repository.show', $slug)
            ->with('success', __('Upload limit updated successfully.'));
    }

    /**
     * Upload limit exceeded page (GET).
     */
    public function uploadLimitExceeded(string $slug)
    {
        $repository = $this->service->getBySlug($slug);
        if (! $repository) {
            abort(404);
        }

        // Get system admin email
        $adminEmail = DB::table('user')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'user.id', app()->getLocale(), required: true))
            ->orderBy('user.id')
            ->value('user.email') ?? '';

        // disk_usage is read off the repository row by this view and has never
        // existed as a column, so the page reported 0 GB used (#1478).
        $repository->disk_usage = $this->service->diskUsageBytes((int) $repository->id);

        return view('ahg-repository-manage::upload-limit-exceeded', [
            'repository' => $repository,
            'adminEmail' => $adminEmail,
        ]);
    }

    /**
     * Autocomplete for repository names (JSON).
     */
    public function autocomplete(Request $request)
    {
        $query = $request->get('query', '');
        $culture = app()->getLocale();
        $limit = $request->get('limit', 10);

        $results = DB::table('actor')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $culture, required: true))
            ->join('repository', 'repository.id', '=', 'actor.id')
            ->join('slug', 'slug.object_id', '=', 'actor.id')
            ->where(I18nFallback::col('actor_i18n', 'authorized_form_of_name'), 'LIKE', '%'.$query.'%')
            ->select(
                'actor.id',
                I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'),
                'slug.slug'
            )
            ->limit($limit)
            ->get();

        return response()->json($results);
    }

    /**
     * All form field names accepted by store/update.
     */
    private function getAllFields(): array
    {
        return [
            // Actor i18n (ISAAR)
            'authorized_form_of_name', 'dates_of_existence', 'history', 'places',
            'legal_status', 'functions', 'mandates', 'internal_structures',
            'general_context', 'institution_responsible_identifier', 'rules',
            'sources', 'revision_history',
            // Repository
            'identifier', 'desc_status_id', 'desc_detail_id', 'desc_identifier', 'upload_limit',
            'repository_type',   // #1478: offered by the form, stripped here, so never reached the service
            // Repository i18n (ISDIAH)
            'geocultural_context', 'collecting_policies', 'buildings', 'holdings',
            'finding_aids', 'opening_times', 'access_conditions', 'disabled_access',
            'research_services', 'reproduction_services', 'public_facilities',
            'desc_institution_identifier', 'desc_rules', 'desc_sources', 'desc_revision_history',
            'desc_language', 'desc_script',
            // Special fields (stored in other_name / note tables)
            'parallel_name', 'other_name', 'maintenance_notes',
            // Terms (object_term_relation): Type, Thematic area, Geographic subregion
            'repository_type_ids', 'thematic_area_ids', 'geographic_subregion_ids', 'new_terms',
            // Contacts
            'contacts',
            // ICIP cultural-sensitivity URI (issue #36 Phase 2b) - persisted to actor.icip_sensitivity.
            'icip_sensitivity',
        ];
    }
}
