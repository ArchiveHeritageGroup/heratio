<?php

/**
 * ProcedureRecordController - Controller for Heratio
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

use AhgCore\Services\AclService;
use AhgSpectrum\Services\CollectionReviewService;
use AhgSpectrum\Services\DocumentationBacklogService;
use AhgSpectrum\Services\EmergencyPlanService;
use AhgSpectrum\Services\LossDamageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The records behind emergency planning, loss and damage, documentation
 * planning and collections review (heratio#1824 to #1827), carried out from
 * the workflow page like the other procedure forms.
 */
class ProcedureRecordController extends ProcedureActionController
{
    // ---------- Emergency planning (heratio#1824) ---------------------

    /** The object's salvage priority and those of the containers it is in. */
    public function salvage(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $boxes = array_map(fn ($c) => (string) $c->id, EmergencyPlanService::containersOf($id));
        $data = $request->validate([
            'priority' => ['nullable', self::in(EmergencyPlanService::priorities())],
            'handling_note' => 'nullable|string|max:5000',
            'containers' => 'nullable|array',
            'containers.*.priority' => ['nullable', self::in(EmergencyPlanService::priorities())],
            'containers.*.handling_note' => 'nullable|string|max:5000',
        ], [], ['priority' => __('Salvage priority'), 'handling_note' => __('Handling note')]);
        $user = (int) auth()->id();
        EmergencyPlanService::setPriority('object_id', $id, $data['priority'] ?? null, $data['handling_note'] ?? null, $user);
        foreach ($data['containers'] ?? [] as $boxId => $box) {
            if (in_array((string) $boxId, $boxes, true)) {
                EmergencyPlanService::setPriority('container_id', (int) $boxId, $box['priority'] ?? null, $box['handling_note'] ?? null, $user);
            }
        }

        return $this->done($request, $slug, $id, 'emergency_planning', 'salvage', __('Salvage priorities saved.'));
    }

    /** The institution's plan document; any staff member who can edit records, except a practice account. */
    public function plan(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $this->institutionWide();
        $data = $request->validate([
            'plan_title' => 'nullable|string|max:255',
            'plan_url' => 'nullable|url:http,https|max:1000',
            'next_review_date' => 'nullable|date',
            'plan_note' => 'nullable|string|max:5000',
        ], [], ['plan_url' => __('Link to the plan document')]);
        EmergencyPlanService::savePlan($data + ['plan_title' => null, 'plan_url' => null, 'next_review_date' => null, 'plan_note' => null], (int) auth()->id());

        return $this->back($slug, 'emergency_planning', __('Emergency plan saved.'));
    }

    public function contact(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $this->institutionWide();
        $data = $request->validate([
            'name' => 'required|string|max:255', 'role' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:100', 'email' => 'nullable|email|max:255',
        ], [], ['name' => __('Contact name')]);
        EmergencyPlanService::addContact($data + ['role' => null, 'phone' => null, 'email' => null], (int) auth()->id());

        return $this->done($request, $slug, $id, 'emergency_planning', 'contacts', __('Emergency contact :name added.', ['name' => $data['name']]));
    }

    public function contactRemove(string $slug, int $contact): RedirectResponse
    {
        $this->objectId($slug);
        $this->institutionWide();
        abort_unless(EmergencyPlanService::removeContact($contact), 404);

        return $this->back($slug, 'emergency_planning', __('Emergency contact removed.'));
    }

    /** Printable salvage list for the team, by location and priority. */
    public function salvageList()
    {
        $this->institutionWide();

        return view('spectrum::salvage-list', [
            'groups' => EmergencyPlanService::salvageList(),
            'plan' => EmergencyPlanService::plan(),
            'contacts' => EmergencyPlanService::contacts(),
            'priorities' => EmergencyPlanService::priorities(),
        ]);
    }

    // ---------- Loss and damage (heratio#1825) ------------------------

    public function lossDamage(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        [$data, $others] = $this->validateLossDamage($request, $id);
        $reference = LossDamageService::record($id, $data, $others, (int) auth()->id());

        return $this->done($request, $slug, $id, 'loss_damage', $data['status'] === LossDamageService::CLOSED ? 'close' : 'report', __('Report :reference recorded.', ['reference' => $reference]));
    }

    public function lossDamageUpdate(Request $request, string $slug, int $report): RedirectResponse
    {
        $id = $this->objectId($slug);
        abort_unless(LossDamageService::find($id, $report), 404);
        [$data, $others] = $this->validateLossDamage($request, $id);
        $reference = LossDamageService::update($id, $report, $data, $others, (int) auth()->id());

        return $this->done($request, $slug, $id, 'loss_damage', $data['status'] === LossDamageService::CLOSED ? 'close' : 'report', __('Report :reference updated.', ['reference' => $reference]));
    }

    /** A closed report says how it ended and when. */
    private function validateLossDamage(Request $request, int $objectId): array
    {
        $closed = 'required_if:status,'.LossDamageService::CLOSED;
        $data = $request->validate([
            'incident_kind' => ['required', self::in(LossDamageService::kinds())],
            'incident_date' => 'nullable|date|before_or_equal:tomorrow',
            'discovered_date' => 'required|date|before_or_equal:tomorrow',
            'reported_by' => 'required|string|max:255',
            'description' => 'required|string|max:20000',
            'other_objects' => 'nullable|string|max:5000',
            'condition_check_id' => ['nullable', 'integer', Rule::in(array_map('strval', array_keys(LossDamageService::conditionChecks($objectId))))],
            'police_reference' => 'nullable|string|max:100',
            'insurance_cover_id' => ['nullable', 'integer', Rule::in(array_map('strval', array_keys(LossDamageService::covers($objectId))))],
            'insurance_claim_reference' => 'nullable|string|max:100',
            'status' => ['required', self::in(LossDamageService::statuses())],
            'outcome' => ['nullable', $closed, 'string', 'max:20000'],
            'closed_date' => ['nullable', $closed, 'date', 'after_or_equal:discovered_date'],
        ], [], [
            'incident_kind' => __('What happened'), 'discovered_date' => __('Date discovered'), 'reported_by' => __('Reported by'),
            'description' => __('Description'), 'other_objects' => __('Other objects affected'), 'condition_check_id' => __('Condition check'),
            'insurance_cover_id' => __('Insurance cover'), 'outcome' => __('Outcome'), 'closed_date' => __('Date closed'),
        ]);
        $others = LossDamageService::resolveIdentifiers($data['other_objects'] ?? null, $objectId);
        unset($data['other_objects']);

        return [$data, $others];
    }

    // ---------- Documentation planning (heratio#1826) -----------------

    public function backlog(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $data = $this->validateBacklog($request);
        DocumentationBacklogService::add($id, $data, (int) auth()->id());

        return $this->done($request, $slug, $id, 'documentation_planning', 'backlog', __('Backlog item added.'));
    }

    public function backlogUpdate(Request $request, string $slug, int $item): RedirectResponse
    {
        $id = $this->objectId($slug);
        abort_unless(DocumentationBacklogService::find($id, $item), 404);
        DocumentationBacklogService::update($id, $item, $this->validateBacklog($request), (int) auth()->id());

        return $this->back($slug, 'documentation_planning', __('Backlog item updated.'));
    }

    public function backlogOverview()
    {
        $this->institutionWide();

        return view('spectrum::documentation-backlog', ['rows' => DocumentationBacklogService::overview()]);
    }

    private function validateBacklog(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'gap_type' => ['nullable', self::in(DocumentationBacklogService::gapTypes())],
            'location_note' => 'nullable|string|max:255',
            'items_total' => 'nullable|integer|min:0|max:100000000',
            'items_done' => 'nullable|integer|min:0|max:100000000',
            'target_date' => 'nullable|date',
            'assigned_to' => ['nullable', 'integer', Rule::in(array_map('strval', array_keys(DocumentationBacklogService::assignees())))],
            'status' => ['required', self::in(DocumentationBacklogService::statuses())],
            'note' => 'nullable|string|max:5000',
        ], [], ['title' => __('What needs documenting'), 'items_total' => __('Items to document'), 'items_done' => __('Items documented'), 'assigned_to' => __('Assigned to')]);
    }

    // ---------- Collections review (heratio#1827) ---------------------

    public function review(Request $request, string $slug): RedirectResponse
    {
        $id = $this->objectId($slug);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'criteria' => 'required|string|max:20000',
            'reviewer' => 'required|string|max:255',
            'review_date' => 'required|date',
            'objects' => 'nullable|string|max:20000',
            'include_this' => 'nullable|boolean',
        ], [], ['criteria' => __('Criteria'), 'objects' => __('Objects to review')]);
        $objects = LossDamageService::resolveIdentifiers($data['objects'] ?? null, 0, 'objects');
        if ($request->boolean('include_this')) {
            array_unshift($objects, $id);
        }
        $reference = CollectionReviewService::create($id, $data, array_values(array_unique($objects)), (int) auth()->id());

        return $this->done($request, $slug, $id, 'collections_review', 'review', __('Review :reference started.', ['reference' => $reference]));
    }

    public function reviewFindings(Request $request, string $slug, int $review): RedirectResponse
    {
        $id = $this->objectId($slug);
        $row = CollectionReviewService::find($id, $review);
        abort_unless($row, 404);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'criteria' => 'required|string|max:20000',
            'reviewer' => 'required|string|max:255',
            'review_date' => 'required|date',
            'status' => ['required', self::in(CollectionReviewService::statuses())],
            'summary' => 'nullable|string|max:20000',
            'add_objects' => 'nullable|string|max:20000',
            'items' => 'nullable|array',
            'items.*.score' => 'nullable|integer|min:1|max:'.CollectionReviewService::MAX_SCORE,
            'items.*.recommended_action' => ['nullable', self::in(CollectionReviewService::actions())],
            'items.*.note' => 'nullable|string|max:5000',
        ], [], ['add_objects' => __('Add objects'), 'items.*.score' => __('Score'), 'items.*.recommended_action' => __('Recommended action')]);
        CollectionReviewService::saveFindings($id, $review, $data, $data['items'] ?? [], (int) auth()->id());
        CollectionReviewService::addObjects($review, LossDamageService::resolveIdentifiers($data['add_objects'] ?? null, 0, 'add_objects'));

        return $this->done($request, $slug, $id, 'collections_review', 'review', __('Review :reference saved.', ['reference' => $row->review_reference]));
    }

    /** Start the deaccession of an object the review marked for it. */
    public function reviewDeaccession(string $slug, int $review, int $item): RedirectResponse
    {
        $id = $this->objectId($slug);
        $row = CollectionReviewService::find($id, $review);
        $line = $row ? CollectionReviewService::item($review, $item) : null;
        abort_unless($line, 404);
        abort_unless(AclService::hasPermission((int) auth()->id(), 'update', (int) $line->object_id), 403);
        if (! CollectionReviewService::startDeaccession($row, $line, (int) auth()->id())) {
            return $this->back($slug, 'collections_review', __('Only an object marked for deaccession can start one. Save the review first.'), 'error');
        }
        $target = \Illuminate\Support\Facades\DB::table('slug')->where('object_id', $line->object_id)->value('slug');

        return redirect()->to(route('ahgspectrum.workflow', ['slug' => $target, 'procedure_type' => 'deaccession']).'#procedure-action')
            ->with('success', __('Deaccession started from review :reference.', ['reference' => $row->review_reference]));
    }

    // ---------- Helpers -----------------------------------------------

    /** Institution-wide records are not for a practice account limited to one repository. */
    private function institutionWide(): void
    {
        abort_if(AclService::isRepositoryScoped((int) auth()->id()), 403);
    }

    private function back(string $slug, string $type, string $message, string $level = 'success'): RedirectResponse
    {
        return redirect()->to(route('ahgspectrum.workflow', ['slug' => $slug, 'procedure_type' => $type]).'#procedure-action')->with($level, $message);
    }
}
