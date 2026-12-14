<?php

/**
 * RightsAdminController - Controller for Heratio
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
use AhgExtendedRights\Services\RightsExportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

/**
 * RightsAdminController
 *
 * Admin pages for managing rights, embargoes, orphan works, TK labels.
 * Migrated from AtoM ahgRightsPlugin rightsAdminActions.
 */
class RightsAdminController extends Controller
{
    protected ExtendedRightsService $service;

    public function __construct(ExtendedRightsService $service)
    {
        $this->service = $service;
    }

    // =========================================================================
    // DASHBOARD
    // =========================================================================

    public function index()
    {
        $stats = $this->service->getStatistics();
        $expiringEmbargoes = $this->service->getExpiringEmbargoes(30);
        $reviewDue = $this->service->getEmbargoesForReview();
        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::admin.index', compact('stats', 'expiringEmbargoes', 'reviewDue', 'formOptions'));
    }

    // =========================================================================
    // EMBARGOES
    // =========================================================================

    public function embargoes(Request $request)
    {
        $status = $request->input('status', 'active');
        $embargoes = $this->service->embargoQuery($status)->paginate(50)->withQueryString();
        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::admin.embargoes', compact('embargoes', 'status', 'formOptions'));
    }

    public function embargoEdit(Request $request, ?int $id = null)
    {
        $embargo = null;
        $embargoLog = collect();

        if ($id) {
            $embargo = $this->service->getEmbargoById($id);
            if (!$embargo) {
                abort(404);
            }
            $embargoLog = $this->service->getEmbargoLog($id);
        }

        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::admin.embargo-edit', compact('embargo', 'embargoLog', 'formOptions'));
    }

    public function embargoStore(Request $request, ?int $id = null)
    {
        $opts = $this->service->getFormOptions();
        $current = $id ? $this->service->getEmbargoById($id) : null;
        abort_if($id && ! $current, 404);
        // A code stored before its list existed may be kept as it is.
        $in = fn (string $list, string $col) => \Illuminate\Validation\Rule::in(array_merge(array_keys($opts[$list]), array_filter([$current->$col ?? null])));
        $request->validate([
            'object_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('information_object', 'id')->whereNot('id', 1)],
            'embargo_type' => ['required', 'string', $in('embargo_type_options', 'embargo_type')],
            'reason' => ['required', 'string', $in('embargo_reason_options', 'reason')],
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'review_date' => 'nullable|date',
            'review_interval_months' => 'nullable|integer|min:1|max:120',
            'notify_before_days' => 'nullable|integer|min:1|max:365',
            'notify_emails' => ['nullable', 'string', 'max:1000', function ($attribute, $value, $fail) {
                foreach (array_filter(array_map('trim', preg_split('/[,;]/', (string) $value))) as $email) {
                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $fail(__(':email is not a valid email address.', ['email' => $email]));
                    }
                }
            }],
            'reason_note' => 'nullable|string|max:5000',
            'internal_note' => 'nullable|string|max:5000',
        ]);
        if (! $id && $this->service->getOpenEmbargo((int) $request->input('object_id'))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['object_id' => __('This record already has an embargo. Edit that one instead.')]);
        }

        $data = $request->only([
            'object_id', 'embargo_type', 'reason', 'start_date', 'end_date',
            'auto_release', 'review_date', 'review_interval_months',
            'notify_before_days', 'notify_emails', 'reason_note', 'internal_note',
        ]);
        $data['auto_release'] = $request->has('auto_release') ? 1 : 0;

        if ($id) {
            unset($data['object_id']);   // an embargo stays on its record
            $this->service->updateEmbargo($id, $data);
            return redirect()->route('ext-rights-admin.embargoes')->with('success', __('Embargo updated successfully.'));
        } else {
            $this->service->createEmbargo($data);
            return redirect()->route('ext-rights-admin.embargoes')->with('success', __('Embargo created successfully.'));
        }
    }

    public function embargoLift(Request $request, int $id)
    {
        $request->validate(['lift_reason' => 'nullable|string|max:5000']);
        $reason = $request->input('lift_reason');
        if ($this->service->liftEmbargo($id, $reason)) {
            return redirect()->route('ext-rights-admin.embargoes')->with('success', __('Embargo lifted successfully.'));
        }
        return redirect()->route('ext-rights-admin.embargoes')->with('error', __('Failed to lift embargo.'));
    }

    public function embargoExtend(Request $request, int $id)
    {
        $request->validate([
            'new_end_date' => 'required|date|after:today',
            'extend_reason' => 'nullable|string|max:5000',
        ]);

        $reason = $request->input('extend_reason');
        if ($this->service->extendEmbargo($id, $request->input('new_end_date'), $reason)) {
            return redirect()->route('ext-rights-admin.embargoes')->with('success', __('Embargo extended successfully.'));
        }
        return redirect()->route('ext-rights-admin.embargoes')->with('error', __('Failed to extend embargo.'));
    }

    public function processExpired()
    {
        $count = $this->service->processExpiredEmbargoes();
        return redirect()->route('ext-rights-admin.embargoes')->with('success', __('Processed :count expired embargoes.', ['count' => $count]));
    }

    // =========================================================================
    // ORPHAN WORKS
    // =========================================================================

    public function orphanWorks(Request $request)
    {
        $status = $request->input('status', 'all');
        $orphanWorks = $this->service->orphanWorkQuery($status)->paginate(50)->withQueryString();
        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::admin.orphan-works', compact('orphanWorks', 'status', 'formOptions'));
    }

    public function orphanWorkEdit(Request $request, ?int $id = null)
    {
        $orphanWork = null;
        $searchSteps = collect();

        if ($id) {
            $orphanWork = $this->service->getOrphanWorkById($id);
            if (!$orphanWork) {
                abort(404);
            }
            $searchSteps = $this->service->getOrphanWorkSearchSteps($id);
        }

        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::admin.orphan-work-edit', compact('orphanWork', 'searchSteps', 'formOptions'));
    }

    public function orphanWorkStore(Request $request, ?int $id = null)
    {
        $opts = $this->service->getFormOptions();
        $current = $id ? $this->service->getOrphanWorkById($id) : null;
        abort_if($id && ! $current, 404);
        $request->validate([
            'object_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('information_object', 'id')->whereNot('id', 1)],
            'work_type' => ['required', 'string', \Illuminate\Validation\Rule::in(array_merge(array_keys($opts['work_type_options']), array_filter([$current->work_type ?? null])))],
            'search_jurisdiction' => 'nullable|string|max:10',
            'search_started_date' => 'nullable|date|before_or_equal:today',
            'proposed_fee' => 'nullable|numeric|min:0|max:99999999.99',
            'intended_use' => 'nullable|string|max:5000',
            'contact_response' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:5000',
        ]);

        $data = $request->only([
            'object_id', 'work_type', 'search_jurisdiction', 'search_started_date',
            'intended_use', 'proposed_fee', 'contact_response', 'notes',
        ]);
        if ($id) {
            unset($data['object_id']);   // a search stays on its record
        }

        if ($id) {
            $this->service->updateOrphanWork($id, $data);
            return redirect()->route('ext-rights-admin.orphan-work-edit', $id)->with('success', __('Orphan work record updated.'));
        } else {
            $newId = $this->service->createOrphanWork($data);
            return redirect()->route('ext-rights-admin.orphan-work-edit', $newId)->with('success', __('Orphan work record created.'));
        }
    }

    public function addSearchStep(Request $request, int $orphanWorkId)
    {
        abort_unless($this->service->getOrphanWorkById($orphanWorkId), 404);
        $request->validate([
            'source_type' => ['required', 'string', \Illuminate\Validation\Rule::in(array_keys($this->service->getFormOptions()['search_source_options']))],
            'source_name' => 'required|string|max:255',
            'source_url' => 'nullable|url:http,https|max:500',
            'search_date' => 'required|date|before_or_equal:today',
            'search_terms' => 'nullable|string|max:5000',
            'results_description' => 'nullable|string|max:5000',
        ]);

        $data = $request->only([
            'source_type', 'source_name', 'source_url', 'search_date',
            'search_terms', 'results_found', 'results_description',
        ]);
        $data['results_found'] = $request->has('results_found') ? 1 : 0;

        $this->service->addOrphanWorkSearchStep($orphanWorkId, $data);

        return redirect()->route('ext-rights-admin.orphan-work-edit', $orphanWorkId)->with('success', __('Search step added.'));
    }

    public function completeOrphanSearch(Request $request, int $id)
    {
        $found = $request->boolean('rights_holder_found');
        abort_unless($this->service->getOrphanWorkById($id), 404);
        if (! $this->service->completeOrphanWorkSearch($id, $found)) {
            return redirect()->route('ext-rights-admin.orphan-work-edit', $id)->with('error', __('This search is already closed.'));
        }

        return redirect()->route('ext-rights-admin.orphan-works')->with('success', __('Search marked as complete.'));
    }

    // =========================================================================
    // TK LABELS
    // =========================================================================

    public function tkLabels()
    {
        $tkLabels = $this->service->getTkLabels();
        $assignments = $this->service->tkAssignmentQuery()->paginate(50)->withQueryString();

        return view('ahg-extended-rights::admin.tk-labels', compact('tkLabels', 'assignments'));
    }

    public function assignTkLabel(Request $request)
    {
        $request->validate([
            'object_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('information_object', 'id')->whereNot('id', 1)],
            'tk_label_id' => 'required|integer|exists:rights_tk_label,id',
            'community_name' => 'nullable|string|max:255',
            'community_contact' => 'nullable|string|max:1000',
            'custom_text' => 'nullable|string|max:5000',
        ]);

        $ok = $this->service->assignTkLabel(
            (int) $request->input('object_id'),
            (int) $request->input('tk_label_id'),
            $request->only(['community_name', 'community_contact', 'custom_text'])
        );
        if (! $ok) {
            return redirect()->route('ext-rights-admin.tk-labels')->with('error', __('The label could not be assigned.'));
        }

        return redirect()->route('ext-rights-admin.tk-labels')->with('success', __('TK Label assigned successfully.'));
    }

    public function removeTkLabel(Request $request)
    {
        $objectId = (int) $request->input('object_id');
        $labelId = (int) $request->input('label_id');

        // The assignment list posts the ICIP label type id, not a legacy id.
        if (\AhgExtendedRights\Services\TkLabelResolver::removeType($objectId, $labelId)) {
            return redirect()->route('ext-rights-admin.tk-labels')->with('success', __('TK Label removed.'));
        }
        return redirect()->route('ext-rights-admin.tk-labels')->with('error', __('Failed to remove TK Label.'));
    }

    // =========================================================================
    // RIGHTS STATEMENTS & CC LICENSES
    // =========================================================================

    public function statements()
    {
        $rightsStatements = $this->service->getRightsStatements();
        $ccLicenses = $this->service->getCcLicenses();

        return view('ahg-extended-rights::admin.statements', compact('rightsStatements', 'ccLicenses'));
    }

    // =========================================================================
    // REPORTS
    // =========================================================================

    public function report(Request $request)
    {
        $type = $request->input('type', 'summary');
        if (! in_array($type, ['embargoes', 'orphan_works', 'tk_labels'], true)) {
            $type = 'summary';
        }
        $data = $this->service->getReportData($type);
        $table = $type === 'summary' ? null : $this->service->reportTable($type, $data);

        if ($table && $request->input('export') === 'csv') {
            return app(\AhgReports\Services\ReportExporter::class)
                ->csv($table['headings'], array_column($table['rows'], 'cells'), $type.'_report_'.date('Y-m-d').'.csv');
        }
        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::admin.report', compact('type', 'data', 'table', 'formOptions'));
    }

    // =========================================================================
    // BATCH RIGHTS ASSIGNMENT (cloned from AtoM extendedRights/batchAction)
    // =========================================================================

    public function batch()
    {
        return view('ahg-extended-rights::admin.batch', $this->service->batchFormData());
    }

    public function batchStore(Request $request)
    {
        [$level, $message] = app(\AhgExtendedRights\Services\RightsBatchService::class)->fromRequest($request);

        return redirect()->route('ext-rights-admin.batch')->with($level, $message);
    }

    // =========================================================================
    // BROWSE RIGHTS (cloned from AtoM extendedRights/browseAction)
    // =========================================================================

    public function browse(Request $request)
    {
        $rows = app(RightsExportService::class)->rows(
            $request->input('type'), [], (int) $request->input('repository') ?: null, $request->input('q')
        );
        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $rights = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, 50)->values(), $rows->count(), 50, $page, ['path' => $request->url()]
        );
        $rights->withQueryString();
        $repositories = $this->repositories();
        $kinds = RightsExportService::kinds();

        return view('ahg-extended-rights::admin.browse', compact('rights', 'repositories', 'kinds'));
    }

    // =========================================================================
    // EXPORT RIGHTS
    // =========================================================================

    public function export()
    {
        return view('ahg-extended-rights::admin.export', [
            'stats' => $this->service->getStatistics(),
            'repositories' => $this->repositories(),
            'topLevelRecords' => $this->service->topLevelRecords(),
            'kinds' => RightsExportService::kinds(),
        ]);
    }

    public function exportCsv(Request $request)
    {
        return app(RightsExportService::class)->download($request);
    }

    public function exportJsonld(Request $request)
    {
        return app(RightsExportService::class)->download($request->merge(['format' => 'json-ld']));
    }

    /** Repositories by name, in the reader's language where there is one. */
    private function repositories(): \Illuminate\Support\Collection
    {
        return DB::table('repository as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n as ai', 'r.id'))
            ->whereNotNull(I18nFallback::col('ai', 'authorized_form_of_name'))
            ->select('r.id', I18nFallback::col('ai', 'authorized_form_of_name', 'name'))
            ->orderBy(I18nFallback::col('ai', 'authorized_form_of_name'))->get();
    }

    // =========================================================================
    // EXPIRING EMBARGOES (the dashboard's "Expiring Soon" page)
    // =========================================================================

    public function expiringEmbargoes(Request $request)
    {
        $days = min(365, max(1, (int) $request->input('days', 30)));
        $embargoes = $this->service->getExpiringEmbargoes($days);
        $formOptions = $this->service->getFormOptions();

        return view('ahg-extended-rights::admin.expiring-embargoes', compact('embargoes', 'days', 'formOptions'));
    }
}
