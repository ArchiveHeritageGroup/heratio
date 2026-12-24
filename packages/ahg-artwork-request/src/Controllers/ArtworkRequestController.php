<?php

/*
 * Artwork placement requests (#1459, ported from ahgArtworkRequestPlugin 0.3.1).
 *
 * Five screens: ask for a work, see your own requests, review what has been
 * asked for, see what is currently out, and one JSON endpoint the request form
 * calls to report clashes as works are added - plus the approver-settings screen.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgArtworkRequest\Controllers;

use AhgArtworkRequest\Services\ArtworkRequestDeleteService;
use AhgArtworkRequest\Services\ArtworkRequestService as Requests;
use AhgCore\Services\AclService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArtworkRequestController extends Controller
{
    /**
     * My requests.
     */
    public function index()
    {
        $userId = auth()->id();

        $requests = DB::table('artwork_request')
            ->where('requester_user_id', $userId)
            ->orderByDesc('created_at')
            ->get()
            ->all();

        $works = [];

        foreach ($requests as $r) {
            $works[$r->id] = Requests::objects($r->id);
        }

        return view('ahg-artwork-request::index', compact('requests', 'works'));
    }

    /**
     * Ask for one or more works. Everything submitted is handed back to the form
     * on a validation error, so a missed field never eats the dates, placement
     * and justification the person already typed.
     */
    public function requestForm(Request $request)
    {
        $conflicts = [];
        $errors = [];

        $fields = [
            'requested_from', 'requested_to', 'department', 'purpose', 'justification',
            'placement_building', 'placement_floor', 'placement_room',
            'placement_occupant', 'placement_notes',
        ];
        $values = array_fill_keys($fields, '');
        $works = [];
        $purposes = Requests::purposeOptions();

        // Started from an artwork (?object_id=123, or several comma-separated):
        // the work is already on the list.
        if ($request->isMethod('get') && $request->filled('object_id')) {
            $works = array_values(array_filter(
                Requests::worksByIds(Requests::objectIdsFromRequest([], (string) $request->query('object_id'))),
                static fn ($w) => $w->exists
            ));
        }

        if ($request->isMethod('post')) {
            foreach ($fields as $field) {
                $values[$field] = (string) $request->input($field, '');
            }

            $objectIds = Requests::objectIdsFromRequest(
                (array) $request->input('object_ids', []),
                $request->input('object_ids_manual')
            );

            $works = Requests::worksByIds($objectIds);

            $from = $values['requested_from'];
            $to = $values['requested_to'];

            if (! $objectIds) {
                $errors[] = 'Choose at least one work.';
            }

            foreach ($works as $w) {
                if (! $w->exists) {
                    $errors[] = sprintf('There is no record with id %d.', $w->id);
                }
            }

            if ('' !== $values['purpose'] && ! array_key_exists($values['purpose'], $purposes)) {
                $errors[] = 'Choose a purpose from the list.';
            }

            if (! $from || ! $to) {
                $errors[] = 'Give the dates the work is needed between.';
            } elseif ($to < $from) {
                $errors[] = 'The end date is before the start date.';
            }

            if (! $errors) {
                $me = DB::table('user')->where('id', auth()->id())->first();

                $requestId = Requests::create([
                    'requester_user_id' => auth()->id(),
                    'requester_name' => $me->username ?? null,
                    'requester_email' => $me->email ?? null,
                    'department' => $values['department'],
                    'purpose' => $values['purpose'],
                    'justification' => $values['justification'],
                    'requested_from' => $from,
                    'requested_to' => $to,
                    'placement_building' => $values['placement_building'],
                    'placement_floor' => $values['placement_floor'],
                    'placement_room' => $values['placement_room'],
                    'placement_occupant' => $values['placement_occupant'],
                    'placement_notes' => $values['placement_notes'],
                ], $objectIds, true);

                return redirect()->route('artwork-request.view', ['id' => $requestId])
                    ->with('success', __('Request submitted. The gallery has been notified.'));
            }
        }

        // NB: pass as $formErrors, not $errors - $errors is Laravel's shared
        // ViewErrorBag and the theme layout calls $errors->any() on it.
        return view('ahg-artwork-request::request', [
            'conflicts' => $conflicts,
            'formErrors' => $errors,
            'values' => $values,
            'works' => $works,
            'purposes' => $purposes,
        ]);
    }

    /**
     * Works matching a search term, as JSON, for the request form's picker.
     */
    public function searchWorks(Request $request)
    {
        return response()->json(Requests::searchWorks((string) $request->query('q', '')));
    }

    /**
     * Hand approved works over to the borrower (issue), from the request page
     * or the placements list. works[] picks some; none means all approved.
     */
    public function issue(Request $request, int $id)
    {
        abort_unless(Requests::get($id), 404, 'No such request');

        // heratio#1800: items go only with a signed handover document, or with
        // the reason recorded why there is none.
        if (class_exists(\AhgLoan\Services\HandoverService::class)
            && ($subject = \AhgLoan\Services\HandoverService::subject('placement', $id))
            && \AhgLoan\Services\HandoverService::required($subject)
            && ! \AhgLoan\Services\HandoverService::satisfied('placement', $id)) {
            $reason = trim((string) $request->input('handover_waiver'));
            if ($reason === '') {
                return redirect()->back()->with('error', __('Record the signed handover document first, or give the reason it was not signed.'));
            }
            \AhgLoan\Services\HandoverService::waive('placement', $id, 'out', mb_substr($reason, 0, 2000), auth()->id());
        }

        $n = Requests::issueWorks($id, (array) $request->input('works', []), auth()->id());

        return redirect()->back()->with($n ? 'success' : 'error', $n
            ? trans_choice('{1} One work marked as handed over.|[2,*] :count works marked as handed over.', $n, ['count' => $n])
            : __('Nothing to hand over: only approved works on an approved request can be issued.'));
    }

    /**
     * Record that works are back with the gallery. Ends the placement: the work
     * leaves the placements list, stops getting reminders and is free to ask for.
     */
    public function returnWorks(Request $request, int $id)
    {
        abort_unless(Requests::get($id), 404, 'No such request');

        $n = Requests::returnWorks($id, (array) $request->input('works', []), auth()->id());

        return redirect()->back()->with($n ? 'success' : 'error', $n
            ? trans_choice('{1} One work marked as returned.|[2,*] :count works marked as returned.', $n, ['count' => $n])
            : __('Nothing to return: no work on this request is out.'));
    }

    /**
     * Clashes for one work over a date range, as JSON. A clash is reported, never
     * enforced: the curator may still say yes and needs to see why.
     */
    public function availability(Request $request)
    {
        $objectId = (int) $request->input('object_id');
        $from = $request->input('from');
        $to = $request->input('to');

        $conflicts = ($objectId && $from && $to)
            ? Requests::findConflicts($objectId, $from, $to)
            : [];

        // Any signed-in user can ask about any work, so other people's
        // requests are reported without saying who made them. Reviewers and
        // approvers see the name, as on the review queue.
        if (! Requests::seesRequesterDetail(auth()->id())) {
            $conflicts = Requests::redactConflicts($conflicts);
        }

        return response()->json([
            'object_id' => $objectId,
            'free' => empty($conflicts),
            'conflicts' => $conflicts,
        ]);
    }

    /**
     * The review queue, and the decision.
     */
    public function review(Request $request)
    {
        if ($request->isMethod('post')) {
            $requestId = (int) $request->input('request_id');
            $decisions = (array) $request->input('decision', []);

            $decided = Requests::decide(
                $requestId,
                $decisions,
                $request->input('review_notes'),
                auth()->id(),
                $request->input('decision_channel', 'system')
            );

            if (! $decided) {
                return redirect()->route('artwork-request.review')->with('error', __('No such request.'));
            }

            return redirect()->route('artwork-request.review')
                ->with('success', __('Decision recorded and the requester notified.'));
        }

        $pending = DB::table('artwork_request')
            ->where('status', 'submitted')
            ->orderBy('requested_from')
            ->get()
            ->all();

        $works = [];

        foreach ($pending as $r) {
            $works[$r->id] = Requests::objects($r->id);
        }

        return view('ahg-artwork-request::review', compact('pending', 'works'));
    }

    /**
     * Create the loan record for an approved request. A separate action behind a
     * button: approving decides whether a work may hang somewhere, creating the
     * loan is the moment it physically moves.
     */
    public function createLoan(int $id)
    {
        $loanId = Requests::createLoan($id, auth()->id());

        if ($loanId) {
            return redirect()->route('artwork-request.view', ['id' => $id])
                ->with('success', __('Loan record created. Condition reports and movement are tracked there.'));
        }

        return redirect()->route('artwork-request.view', ['id' => $id])
            ->with('error', __('No loan record was created - ahg-loan may not be installed, nothing on this request is approved, or a loan already exists.'));
    }

    /**
     * heratio#1800: after approval, staff choose how the items go - an
     * internal placement (handed over from this request) or a formal loan
     * (a loan record in the loan module).
     */
    public function chooseRoute(Request $request, int $id)
    {
        $row = Requests::get($id);
        abort_unless($row, 404, 'No such request');
        $route = $request->validate(['route' => 'required|in:loan,placement'])['route'];
        if (! in_array($row->status, ['approved', 'fulfilled'], true)) {
            return redirect()->route('artwork-request.view', ['id' => $id])->with('error', __('Only an approved request can be sent on.'));
        }

        if ($route === 'loan') {
            return $this->createLoan($id);
        }

        DB::table('artwork_request')->where('id', $id)->update(['approval_route' => 'placement', 'updated_at' => now()]);
        Requests::log($id, 'note', null, 'Sent on as an internal placement', auth()->id());

        return redirect()->route('artwork-request.view', ['id' => $id])
            ->with('success', __('Internal placement chosen. Sign the handover document, then mark the items handed over.'));
    }

    /** heratio#1800: Request to Exhibit site settings. Administrator-only. */
    public function exhibitSettings(Request $request)
    {
        abort_unless(AclService::isAdministrator(), 403, 'Insufficient permissions');
        $data = $request->validate([
            'required_conditions' => 'nullable|array',
            'required_conditions.*' => 'string|max:50',
            'privacy_notice' => 'nullable|string|max:5000',
            'handover_wording' => 'nullable|string|max:5000',
        ]);
        $set = fn (string $key, $value) => \AhgCore\Services\AhgSettingsService::set($key, $value, 'artwork_request');
        $set('artwork_exhibit_enabled', $request->boolean('enabled') ? '1' : '0');
        $set('artwork_exhibit_require_loan_agreement', $request->boolean('require_loan_agreement') ? '1' : '0');
        $set('artwork_handover_required_internal', $request->boolean('handover_required_internal') ? '1' : '0');
        $codes = array_intersect((array) ($data['required_conditions'] ?? []), array_keys(Requests::conditionOptions()));
        $set('artwork_exhibit_required_conditions', implode(',', array_unique(array_merge(\AhgArtworkRequest\Services\ExhibitRequestService::ALWAYS_REQUIRED, $codes))));
        $set('artwork_exhibit_privacy_notice', (string) ($data['privacy_notice'] ?? ''));
        $set('artwork_handover_wording', (string) ($data['handover_wording'] ?? ''));

        return redirect()->route('artwork-request.approvers')->with('success', __('Request to Exhibit settings saved.'));
    }

    /**
     * What is out on campus, and what is late.
     */
    public function placements(Request $request)
    {
        $overdueOnly = (bool) $request->input('overdue');
        $placements = Requests::placements($overdueOnly);
        $today = date('Y-m-d');

        return view('ahg-artwork-request::placements', compact('placements', 'overdueOnly', 'today'));
    }

    /**
     * One request, its works, its decision and its log.
     */
    public function view(int $id)
    {
        $requestRow = Requests::get($id);

        // Requester, reviewers, approvers and administrators only. Anyone else
        // gets the same answer as for a request that does not exist, so the
        // ids cannot be walked to find out who asked for what.
        if (! $requestRow || ! Requests::canView($requestRow, auth()->id())) {
            abort(404, 'No such request');
        }

        if ($requestRow->loan_id && Requests::syncReturnsFromLoans()) {
            $requestRow = Requests::get($id);
        }

        $works = Requests::objects($id);
        $log = Requests::logEntries($id);
        $canReview = AclService::hasPermission(auth()->id(), 'update');

        // Clash notes name other requesters: in full for reviewers and
        // approvers only.
        $fullNotes = Requests::seesRequesterDetail(auth()->id());
        foreach ($works as $w) {
            $w->conflict_note = Requests::conflictNoteFor($w->conflict_note, $fullNotes);
        }

        $canDelete = ArtworkRequestDeleteService::deleteBlocker($requestRow, auth()->id(), AclService::isAdministrator()) === null;

        return view('ahg-artwork-request::view', compact('requestRow', 'works', 'log', 'canReview', 'canDelete'));
    }

    /**
     * Delete or withdraw a request (heratio#1840). Who may, and when, is decided
     * by ArtworkRequestDeleteService::deleteBlocker; anyone who may not see the
     * request gets the same 404 as for one that does not exist.
     */
    public function destroy(int $id)
    {
        $requestRow = Requests::get($id);
        if (! $requestRow || ! Requests::canView($requestRow, auth()->id())) {
            abort(404, 'No such request');
        }
        $blocker = ArtworkRequestDeleteService::deleteBlocker($requestRow, auth()->id(), AclService::isAdministrator());
        if ($blocker !== null) {
            return redirect()->route('artwork-request.view', ['id' => $id])->with('error', $blocker);
        }
        ArtworkRequestDeleteService::delete($requestRow);

        return redirect()->route('artwork-request.index')
            ->with('success', __('Request :number deleted.', ['number' => $requestRow->request_number]));
    }

    /**
     * Who reviews requests, and for which department. Administrator-only: deciding
     * who approves is an administrative function, held tighter than the review
     * queue itself.
     */
    public function approvers(Request $request)
    {
        if (! AclService::isAdministrator()) {
            abort(403, 'Insufficient permissions');
        }

        $errors = [];

        if ($request->isMethod('post')) {
            $action = $request->input('form_action');
            $id = (int) $request->input('approver_id');

            switch ($action) {
                case 'add':
                    $added = Requests::addApprover(
                        (string) $request->input('user_ref'),
                        $request->input('department'),
                        (bool) $request->input('email_notifications')
                    );

                    if (null === $added) {
                        $errors[] = 'No user matches that username or email address.';
                    } else {
                        return redirect()->route('artwork-request.approvers')->with('success', __('Approver added.'));
                    }

                    break;

                case 'activate':
                    Requests::setApproverActive($id, true);

                    return redirect()->route('artwork-request.approvers')->with('success', __('Approver enabled.'));

                case 'deactivate':
                    Requests::setApproverActive($id, false);

                    return redirect()->route('artwork-request.approvers')->with('success', __('Approver disabled.'));

                case 'notifications':
                    Requests::setApproverNotifications($id, (bool) $request->input('on'));

                    return redirect()->route('artwork-request.approvers')->with('success', __('Notification setting saved.'));

                case 'remove':
                    Requests::removeApprover($id);

                    return redirect()->route('artwork-request.approvers')->with('success', __('Approver removed.'));
            }
        }

        $approvers = Requests::approvers();
        $candidates = Requests::candidateUsers();
        $departments = DB::table('artwork_request')
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department')
            ->all();

        return view('ahg-artwork-request::approvers', [
            'approvers' => $approvers,
            'candidates' => $candidates,
            'departments' => $departments,
            'formErrors' => $errors,
        ]);
    }
}
