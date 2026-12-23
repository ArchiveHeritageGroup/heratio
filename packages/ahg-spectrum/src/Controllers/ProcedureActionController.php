<?php

/**
 * ProcedureActionController - Controller for Heratio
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

namespace AhgSpectrum\Controllers;

use AhgCore\Support\I18nFallback;
use AhgSpectrum\Services\ConservationTreatmentService;
use AhgSpectrum\Services\ProcedureActionService;
use AhgSpectrum\Services\SpectrumInsuranceService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** The forms on the workflow page that carry a collections procedure out (heratio#1817). */
class ProcedureActionController extends Controller
{
    public function __construct(private ProcedureActionService $service) {}

    public function move(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $data = $request->validate([
            'from_container_id' => 'nullable|integer',
            'to_container_id' => 'required|integer|exists:physical_object,id',
            'shelf' => 'nullable|string|max:50', 'row' => 'nullable|string|max:50', 'position' => 'nullable|string|max:50',
            'movement_date' => 'required|date|before_or_equal:tomorrow',
            'movement_reason' => ['required', self::in(ProcedureActionService::movementReasons())],
            'handler_name' => 'required|string|max:255',
            'removal_authorization' => 'nullable|string|max:255',
            'planned_return_date' => 'nullable|date|after_or_equal:movement_date',
            'movement_note' => 'nullable|string|max:5000',
        ]);
        $number = $this->service->move($id, $data, (int) auth()->id());

        return $this->done($request, $slug, $id, 'location_movement', 'move', __('Move :number recorded and the storage location updated.', ['number' => $number]));
    }

    public function entry(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $data = $request->validate([
            'entry_date' => 'required|date|before_or_equal:tomorrow',
            'entry_method' => ['required', self::in(ProcedureActionService::entryMethods())],
            'entry_reason' => 'required|string|max:5000',
            'depositor_name' => 'required|string|max:255',
            'depositor_contact' => 'nullable|string|max:2000', 'depositor_address' => 'nullable|string|max:2000',
            'current_owner' => 'nullable|string|max:255',
            'return_date' => 'nullable|date|after_or_equal:entry_date',
            'received_by' => 'required|string|max:255',
            'entry_note' => 'nullable|string|max:5000',
        ]);
        $this->service->recordEntry($id, $data, (int) auth()->id());

        return $this->done($request, $slug, $id, 'object_entry', 'entry', __('Object entry recorded. Print the receipt from the list below.'));
    }

    public function receipt(string $slug, int $entry)
    {
        $id = $this->objectId($slug);
        $row = DB::table('spectrum_object_entry')->where('id', $entry)->where('object_id', $id)->first();
        abort_unless($row, 404);
        $object = DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', app()->getLocale()))
            ->where('information_object.id', $id)
            ->select('information_object.identifier', I18nFallback::col('information_object_i18n', 'title', 'title'))->first();

        return view('spectrum::entry-receipt', ['entry' => $row, 'object' => $object, 'slug' => $slug, 'methods' => ProcedureActionService::entryMethods()]);
    }

    public function exit(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $data = $request->validate([
            'exit_date' => 'required|date',
            'exit_reason' => ['required', self::in(ProcedureActionService::exitReasons())],
            'exit_destination' => 'required|string|max:200',
            'recipient_name' => 'required|string|max:255',
            'recipient_contact' => 'nullable|string|max:2000', 'recipient_address' => 'nullable|string|max:2000',
            'authorization_name' => 'required|string|max:255', 'authorization_date' => 'nullable|date|before_or_equal:tomorrow',
            'expected_return_date' => 'nullable|date|after_or_equal:exit_date',
            'exit_note' => 'nullable|string|max:5000',
        ]);
        $number = $this->service->recordExit($id, $data, (int) auth()->id());

        return $this->done($request, $slug, $id, 'object_exit', 'exit', __('Exit :number recorded. Dispatch it when the object leaves.', ['number' => $number]));
    }

    public function dispatchExit(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $data = $request->validate([
            'exit_date' => 'required|date|before_or_equal:tomorrow',
            'courier_name' => 'required|string|max:255',
            'packing_note' => 'nullable|string|max:5000', 'dispatch_note' => 'nullable|string|max:5000',
        ]);
        $number = $this->service->dispatchExit($id, $data, (int) auth()->id());

        return $this->done($request, $slug, $id, 'object_exit', 'dispatch', __('Exit :number dispatched and the location set to out.', ['number' => $number]));
    }

    public function check(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $data = $request->validate([
            'result' => ['required', self::in(ProcedureActionService::inventoryResults())],
            'check_date' => 'required|date|before_or_equal:tomorrow',
            'found_location' => 'nullable|required_if:result,'.ProcedureActionService::FOUND_ELSEWHERE.'|string|max:255',
            'note' => 'nullable|string|max:5000',
        ]);
        $this->service->recordInventoryCheck($id, $data, (int) auth()->id());

        return $this->done($request, $slug, $id, 'inventory_control', 'check', __('Inventory check recorded.'));
    }

    public function inventoryReport()
    {
        return view('spectrum::reports.inventory', ['items' => $this->service->latestChecks(), 'results' => ProcedureActionService::inventoryResults()]);
    }

    /** Record an insurance policy or an indemnity for the object (heratio#1822). */
    public function insurance(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $data = $this->validateCover($request, $id);
        SpectrumInsuranceService::recordPolicy($id, $data, (int) auth()->id());
        $kind = SpectrumInsuranceService::coverKinds()[$data['cover_kind']] ?? $data['cover_kind'];

        return $this->done($request, $slug, $id, 'insurance', 'insurance', __(':kind :reference recorded.', ['kind' => __($kind), 'reference' => $data['policy_number']]));
    }

    public function insuranceUpdate(Request $request, string $slug, int $cover): RedirectResponse
    {
        $id = $this->objectId($slug);
        abort_unless(SpectrumInsuranceService::find($id, $cover), 404);
        $data = $this->validateCover($request, $id);
        SpectrumInsuranceService::updatePolicy($id, $cover, $data, (int) auth()->id());

        return $this->done($request, $slug, $id, 'insurance', 'insurance', __('Cover :reference updated.', ['reference' => $data['policy_number']]));
    }

    /** Mark a cover as no longer in force; the record stays in the list. */
    public function insuranceExpire(Request $request, string $slug, int $cover): RedirectResponse
    {
        $id = $this->objectId($slug);
        $row = SpectrumInsuranceService::find($id, $cover);
        abort_unless($row, 404);
        SpectrumInsuranceService::expirePolicy($cover, (int) auth()->id());

        return redirect()->to(route('ahgspectrum.workflow', ['slug' => $slug, 'procedure_type' => 'insurance']).'#procedure-action')
            ->with('success', __('Cover :reference marked as no longer in force.', ['reference' => $row->policy_number]));
    }

    /** Propose or record a conservation treatment (heratio#1823). */
    public function treatment(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $data = $this->validateTreatment($request, $id);
        $reference = ConservationTreatmentService::record($id, $data, (int) auth()->id());

        return $this->done($request, $slug, $id, 'conservation', ConservationTreatmentService::action($data['workflow_state']), $data['workflow_state'] === ConservationTreatmentService::PROPOSED
            ? __('Treatment :reference proposed.', ['reference' => $reference])
            : __('Treatment :reference recorded.', ['reference' => $reference]));
    }

    public function treatmentUpdate(Request $request, string $slug, int $treatment): RedirectResponse
    {
        $id = $this->objectId($slug);
        abort_unless(ConservationTreatmentService::find($id, $treatment), 404);
        $data = $this->validateTreatment($request, $id);
        $reference = ConservationTreatmentService::update($id, $treatment, $data, (int) auth()->id());

        return $this->done($request, $slug, $id, 'conservation', ConservationTreatmentService::action($data['workflow_state']), __('Treatment :reference updated.', ['reference' => $reference]));
    }

    /** A completed treatment says what was done, when it ended and how the object came out of it. */
    private function validateTreatment(Request $request, int $objectId): array
    {
        $completed = 'required_if:workflow_state,'.ConservationTreatmentService::COMPLETED;

        return $request->validate([
            'workflow_state' => ['required', self::in(ConservationTreatmentService::statuses())],
            'treatment_type' => ['nullable', self::in(ConservationTreatmentService::types())],
            'condition_check_id' => ['nullable', 'integer', Rule::in(ConservationTreatmentService::conditionChecks($objectId)->pluck('id')->map(fn ($v) => (string) $v)->all())],
            'treatment_date' => 'required|date',
            'treatment_end_date' => ['nullable', $completed, 'date', 'after_or_equal:treatment_date'],
            'conservator_name' => 'required|string|max:255',
            'conservator_organization' => 'nullable|string|max:255',
            'condition_before' => 'nullable|string|max:20000',
            'treatment_proposal' => 'required|string|max:20000',
            'treatment_performed' => ['nullable', $completed, 'string', 'max:20000'],
            'materials_used' => 'nullable|string|max:20000',
            'condition_after' => ['nullable', $completed, 'string', 'max:20000'],
            'recommendations' => 'nullable|string|max:20000',
            'next_treatment_date' => 'nullable|date',
            'treatment_cost' => 'nullable|numeric|min:0|max:9999999999999',
            'cost_currency' => ['nullable', self::in(SpectrumInsuranceService::currencies())],
            'report_reference' => 'nullable|string|max:100',
            'treatment_note' => 'nullable|string|max:5000',
        ], [], [
            'workflow_state' => __('Status'), 'treatment_type' => __('Treatment type'), 'condition_check_id' => __('Condition check'),
            'treatment_date' => __('Treatment date'), 'treatment_end_date' => __('Date completed'), 'conservator_name' => __('Conservator'),
            'condition_before' => __('Condition before'), 'treatment_proposal' => __('Proposed treatment'), 'treatment_performed' => __('Treatment carried out'),
            'materials_used' => __('Materials and methods'), 'condition_after' => __('Outcome'), 'recommendations' => __('Future care'),
        ]);
    }

    private function validateCover(Request $request, int $objectId): array
    {
        return $request->validate([
            'cover_kind' => ['required', self::in(SpectrumInsuranceService::coverKinds())],
            'loan_id' => ['nullable', 'integer', self::in(SpectrumInsuranceService::loansOutForObject($objectId))],
            'policy_number' => 'required|string|max:100',
            'insurer' => 'required|string|max:255',
            'policy_type' => ['nullable', self::in(SpectrumInsuranceService::policyTypes())],
            'coverage_amount' => 'nullable|numeric|min:0|max:9999999999999',
            'currency' => ['required', self::in(SpectrumInsuranceService::currencies())],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'renewal_date' => 'nullable|date',
            'notes' => 'nullable|string|max:5000',
        ], [], [
            'cover_kind' => __('Kind of cover'), 'loan_id' => __('Loan covered'), 'policy_number' => __('Policy or indemnity reference'),
            'insurer' => __('Insurer or indemnifier'), 'policy_type' => __('Policy type'), 'coverage_amount' => __('Insured value'),
            'currency' => __('Currency'), 'start_date' => __('Cover starts'), 'end_date' => __('Cover ends'), 'renewal_date' => __('Renewal date'),
        ]);
    }

    protected static function in(array $options)
    {
        return Rule::in(array_map('strval', array_keys($options)));
    }

    protected function objectId(string $slug): int
    {
        $id = DB::table('slug')->join('information_object', 'information_object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)->where('information_object.id', '>', 1)->value('information_object.id');
        abort_unless($id, 404);

        return (int) $id;
    }

    /** Back to the workflow page; the tick box also completes the steps just carried out. */
    protected function done(Request $request, string $slug, int $id, string $type, string $action, string $message): RedirectResponse
    {
        $steps = $request->boolean('complete_steps') ? $this->service->completeSteps($id, $type, $action, (int) auth()->id()) : 0;
        if ($request->boolean('complete_steps')) {
            $message .= ' '.($steps
                ? trans_choice(':count workflow step completed.|:count workflow steps completed.', $steps, ['count' => $steps])
                : __('No workflow step was completed: the step before it still has to be done.'));
        }

        return redirect()->to(route('ahgspectrum.workflow', ['slug' => $slug, 'procedure_type' => $type]).'#procedure-action')->with('success', $message);
    }
}
