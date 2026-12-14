<?php

/**
 * RightsController - Controller for Heratio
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



namespace AhgExtendedRights\Controllers;

use AhgExtendedRights\Services\ExtendedRightsService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

/**
 * RightsController
 *
 * Object-level rights management: view, add, edit, delete rights records,
 * embargo management per object, TK label assignment, orphan work status.
 * Migrated from AtoM ahgRightsPlugin rightsActions.
 */
class RightsController extends Controller
{
    protected ExtendedRightsService $service;

    public function __construct(ExtendedRightsService $service)
    {
        $this->service = $service;
    }

    /**
     * View rights for an object
     */
    public function index(string $slug)
    {
        $resource = $this->resolveResource($slug);

        $rights = $this->service->getRightsForObject($resource->id);
        // Staff also see an embargo waiting for its start date.
        $embargo = \AhgCore\Services\AclService::check($resource, 'update')
            ? $this->service->getOpenEmbargo($resource->id) : $this->service->getEmbargo($resource->id);
        $tkLabels = $this->service->getTkLabelsForObject($resource->id);
        $orphanWork = $this->service->getOrphanWork($resource->id);
        $accessCheck = $this->service->checkAccess($resource->id, auth()->id());
        $canEdit = \AhgCore\Services\AclService::check($resource, 'update');
        $canDelete = \AhgCore\Services\AclService::check($resource, 'delete');
        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::rights.index', compact(
            'resource', 'rights', 'embargo', 'tkLabels', 'orphanWork', 'accessCheck', 'canEdit', 'canDelete', 'formOptions'
        ));
    }

    /**
     * Add new rights record
     */
    public function add(string $slug)
    {
        $resource = $this->resolveResource($slug, 'update');
        $formOptions = $this->service->getFormOptions();
        $isNew = true;
        $right = null;
        $selectedTk = \AhgExtendedRights\Services\TkLabelResolver::legacyIdsForObject($resource->id);

        return view('ahg-extended-rights::rights.edit', compact('resource', 'formOptions', 'isNew', 'right', 'selectedTk'));
    }

    /**
     * Edit existing rights record
     */
    public function edit(string $slug, int $id)
    {
        $resource = $this->resolveResource($slug, 'update');
        $right = $this->recordOf($resource, $id);
        $formOptions = $this->service->getFormOptions();
        $isNew = false;
        $selectedTk = \AhgExtendedRights\Services\TkLabelResolver::legacyIdsForObject($resource->id);

        return view('ahg-extended-rights::rights.edit', compact('resource', 'formOptions', 'isNew', 'right', 'selectedTk'));
    }

    /**
     * Store (create or update) a rights record
     */
    public function store(Request $request, string $slug, ?int $id = null)
    {
        $resource = $this->resolveResource($slug, 'update');
        if ($id) {
            // The record must belong to the object in the URL (else 404).
            $this->recordOf($resource, $id);
        }

        $opts = $this->service->getFormOptions();
        $request->validate([
            'basis' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys($opts['basis_options']))],
            'copyright_status' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys($opts['copyright_status_options']))],
            'rights_statement_id' => 'nullable|integer|exists:rights_statement,id',
            'cc_license_id' => 'nullable|integer|exists:rights_cc_license,id',
            'copyright_holder_actor_id' => 'nullable|integer|exists:actor,id',
            'copyright_jurisdiction' => 'nullable|string|max:10',
            'statute_jurisdiction' => 'nullable|string|max:10',
            'copyright_holder' => 'nullable|string|max:255',
            'rights_holder_uri' => 'nullable|url|max:500',
            'donor_name' => 'nullable|string|max:255',
            'policy_identifier' => 'nullable|string|max:100',
            'license_identifier' => 'nullable|string|max:255',
            'statute_citation' => 'nullable|string|max:255',
            'copyright_status_date' => 'nullable|date',
            'statute_determination_date' => 'nullable|date',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'tk_label_ids' => 'nullable|array',
            'tk_label_ids.*' => 'integer',
            'acts' => 'nullable|array',
            'acts.*' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys($opts['act_options']))],
            'restrictions.*' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys($opts['restriction_options']))],
        ]);

        // only() returns just the fields the form sent, so a field this form
        // does not carry keeps its stored value.
        $data = $request->only([
            'basis', 'rights_statement_id', 'copyright_status',
            'copyright_jurisdiction', 'copyright_status_date', 'copyright_holder',
            'copyright_holder_actor_id', 'rights_holder_uri', 'copyright_note', 'cc_license_id',
            'license_identifier', 'license_terms', 'license_note',
            'statute_jurisdiction', 'statute_citation', 'statute_determination_date',
            'statute_note', 'donor_name', 'donor_note', 'policy_identifier', 'policy_note',
            'start_date', 'end_date', 'end_date_open', 'rights_note', 'restriction_note',
        ]);
        $data['id'] = $id;
        $data['object_id'] = $resource->id;
        if ($request->has('acts')) {
            $data['granted_rights'] = $this->grantsFromForm($request);
        }
        if ($request->boolean('tk_labels_present')) {
            $data['tk_label_ids'] = $request->input('tk_label_ids', []);
        }

        $this->service->saveRightsRecord($data);

        return redirect()->route('ext-rights.index', $slug)->with('success', __('Rights record saved.'));
    }

    /**
     * Delete rights record
     */
    public function delete(Request $request, string $slug, int $id)
    {
        $resource = $this->resolveResource($slug, 'delete');
        $this->recordOf($resource, $id);
        $this->service->deleteRightsRecord($id);

        return redirect()->route('ext-rights.index', $slug)->with('success', __('Rights record deleted.'));
    }

    /**
     * Edit embargo for object
     */
    public function editEmbargo(string $slug)
    {
        $resource = $this->resolveResource($slug, 'update');
        $embargo = $this->service->getOpenEmbargo($resource->id);
        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::rights.edit-embargo', compact('resource', 'embargo', 'formOptions'));
    }

    /**
     * Store embargo for object
     */
    public function storeEmbargo(Request $request, string $slug)
    {
        $resource = $this->resolveResource($slug, 'update');

        $opts = $this->service->getFormOptions();
        $current = $this->service->getOpenEmbargo($resource->id);
        $request->validate([
            'embargo_type' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys($opts['embargo_type_options']))],
            // A reason stored before the list existed may be kept as it is.
            'reason' => ['required', 'string', \Illuminate\Validation\Rule::in(array_merge(array_keys($opts['embargo_reason_options']), array_filter([$current->reason ?? null])))],
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'reason_note' => 'nullable|string|max:5000',
            'internal_note' => 'nullable|string|max:5000',
        ]);

        $data = $request->only([
            'embargo_type', 'reason', 'start_date', 'end_date',
            'auto_release', 'reason_note', 'internal_note',
        ]);
        $data['object_id'] = $resource->id;
        $data['auto_release'] = $request->has('auto_release') ? 1 : 0;

        if ($current) {
            $this->service->updateEmbargo($current->id, $data);
        } else {
            $this->service->createEmbargo($data);
        }

        return redirect()->route('ext-rights.index', $slug)->with('success', __('Embargo saved.'));
    }

    /**
     * Release embargo
     */
    public function releaseEmbargo(Request $request, string $slug, int $id)
    {
        $resource = $this->resolveResource($slug, 'update');
        $embargo = $this->service->getEmbargoById($id);
        if (! $embargo || (int) $embargo->object_id !== (int) $resource->id) {
            abort(404);
        }
        $this->service->liftEmbargo($id);
        return redirect()->route('ext-rights.index', $slug)->with('success', __('Embargo released.'));
    }

    /**
     * TK Labels management for object
     */
    public function tkLabels(Request $request, string $slug)
    {
        $resource = $this->resolveResource($slug, 'update');
        $availableLabels = $this->service->getTkLabels();
        $assignedLabels = $this->service->getTkLabelsForObject($resource->id);

        return view('ahg-extended-rights::rights.tk-labels', compact('resource', 'availableLabels', 'assignedLabels'));
    }

    public function assignTkLabel(Request $request, string $slug)
    {
        $resource = $this->resolveResource($slug, 'update');

        $request->validate([
            'tk_label_id' => 'required|integer|exists:rights_tk_label,id',
            'community_name' => 'nullable|string|max:255',
            'community_contact' => 'nullable|string|max:1000',
            'provenance_statement' => 'nullable|string|max:5000',
            'cultural_note' => 'nullable|string|max:5000',
        ]);
        $ok = $this->service->assignTkLabel($resource->id, (int) $request->input('tk_label_id'),
            $request->only(['community_name', 'community_contact', 'provenance_statement', 'cultural_note']));
        if (! $ok) {
            return redirect()->route('ext-rights.tk-labels', $slug)->with('error', __('The label could not be assigned.'));
        }

        return redirect()->route('ext-rights.tk-labels', $slug)->with('success', __('TK Label assigned.'));
    }

    /**
     * Orphan work management for object
     */
    public function orphanWork(Request $request, string $slug)
    {
        $resource = $this->resolveResource($slug);
        $orphanWork = $this->service->getOrphanWork($resource->id);
        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::rights.orphan-work', compact('resource', 'orphanWork', 'formOptions'));
    }

    /**
     * API: Check access rights (JSON)
     */
    public function apiCheck(int $id)
    {
        \AhgCore\Services\UploadFolders::authorise($id);
        $result = $this->service->checkAccess($id, auth()->id());
        return response()->json($result);
    }

    /**
     * API: Get embargo status (JSON)
     */
    public function apiEmbargo(int $id)
    {
        \AhgCore\Services\UploadFolders::authorise($id);
        $embargo = $this->service->getEmbargo($id);
        if ($embargo && ! \AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', $id)) {
            // SECURITY: notes, addresses and staff ids are for those who manage the record.
            $embargo = array_intersect_key((array) $embargo, array_flip(['id', 'object_id', 'embargo_type', 'start_date', 'end_date', 'public_message', 'is_perpetual']));
        }

        return response()->json([
            'embargoed' => $embargo !== null,
            'embargo' => $embargo,
        ]);
    }

    /** The rights record $id of this object, or 404 (also for another object's record). */
    protected function recordOf(object $resource, int $id): object
    {
        $right = $this->service->getRightsRecord($id);
        if (! $right || (int) $right->object_id !== (int) $resource->id) {
            abort(404);
        }

        return $right;
    }

    /** Parallel acts[] / restrictions[] / restriction_reasons[] rows; empty acts skipped. */
    protected function grantsFromForm(Request $request): array
    {
        $restrictions = (array) $request->input('restrictions', []);
        $reasons = (array) $request->input('restriction_reasons', []);
        $grants = [];
        foreach ((array) $request->input('acts', []) as $i => $act) {
            if (! empty($act)) {
                $grants[] = ['act' => $act, 'restriction' => $restrictions[$i] ?? 'allow', 'restriction_reason' => $reasons[$i] ?? null];
            }
        }

        return $grants;
    }

    /**
     * The record behind a slug. SECURITY: 404 when the user may not read it,
     * 403 when they may read it but not $action it.
     */
    protected function resolveResource(string $slug, string $action = 'read'): object
    {
        $culture = app()->getLocale();
        $objectId = \AhgCore\Models\Slug::idFor($slug);
        if (!$objectId) {
            abort(404);
        }

        \AhgCore\Services\UploadFolders::authorise((int) $objectId, $action);

        $resource = DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $culture))
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->where('information_object.id', $objectId)
            ->select('information_object.id', I18nFallback::col('information_object_i18n', 'title', 'title'), 'slug.slug')
            ->first();

        if (!$resource) {
            abort(404);
        }

        return $resource;
    }
}
