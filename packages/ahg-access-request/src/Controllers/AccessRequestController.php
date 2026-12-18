<?php

/**
 * AccessRequestController - Controller for Heratio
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

namespace AhgAccessRequest\Controllers;

use AhgAccessRequest\Services\AccessRequestService;
use AhgCore\Services\AclService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use AhgCore\Support\I18nFallback;

class AccessRequestController extends Controller
{
    /** Levels of description that count as a "collection" for request scoping. */
    public const COLLECTION_LEVELS = ['Collection', 'Fonds', 'Subfonds', 'Series', 'Subseries'];

    /** Valid request scopes: the whole holdings, one collection, or one item. */
    public const SCOPES = ['all', 'collection', 'item'];

    public function __construct(
        protected AccessRequestService $service
    ) {}

    /**
     * Browse all access requests.
     */
    public function browse()
    {
        $requests = $this->service->getAllRequests();

        return view('ahg-access-request::browse', compact('requests'));
    }

    /**
     * New access request form.
     */
    public function create()
    {
        $classifications = \Illuminate\Support\Facades\Schema::hasTable('security_classification')
            ? \Illuminate\Support\Facades\DB::table('security_classification')
                ->orderBy('level')
                ->select('id', 'code', 'name', 'level')
                ->get()
            : collect();

        return view('ahg-access-request::new', [
            'requestTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('access_request_type', []),
            'urgencyOptions' => \AhgCore\Support\DropdownOptions::resolve('access_request_urgency', []),
            'classifications' => $classifications,
            'collections' => $this->collectionOptions(),
        ]);
    }

    /**
     * Resolved title for a scope target, stored on the scope row so reviewers
     * still see what was asked for if the record is later renamed or removed.
     */
    protected function objectTitle(int $objectId): ?string
    {
        $culture = app()->getLocale();

        $title = \Illuminate\Support\Facades\DB::table('information_object_i18n')
            ->where('id', $objectId)->where('culture', $culture)->value('title');

        if ($title === null || trim((string) $title) === '') {
            // Fall back to the record's source culture before giving up.
            $title = \Illuminate\Support\Facades\DB::table('information_object_i18n as i18n')
                ->join('information_object as io', 'io.id', '=', 'i18n.id')
                ->whereColumn('i18n.culture', 'io.source_culture')
                ->where('i18n.id', $objectId)
                ->value('i18n.title');
        }

        return $title !== null && trim((string) $title) !== '' ? mb_substr((string) $title, 0, 500) : null;
    }

    /**
     * Selectable "collections" for a collection-scoped request.
     *
     * Deliberately keyed off level of description rather than top-level-ness.
     * On atom.theahg.co.za 418,541 records sit directly under the root, so a
     * "top-level records" list is unusable - but by level there are only 65
     * genuine collections (Collection 36, Series 15, Fonds 13, Subfonds 1),
     * which is both a sensible dropdown and the archivally correct meaning of
     * "collection".
     *
     * @return \Illuminate\Support\Collection
     */
    protected function collectionOptions()
    {
        $culture = app()->getLocale();

        try {
            return \Illuminate\Support\Facades\DB::table('information_object as io')
                ->join('term_i18n as lvl', function ($j) use ($culture) {
                    $j->on('lvl.id', '=', 'io.level_of_description_id')
                        ->where('lvl.culture', '=', $culture);
                })
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as i18n', 'io.id', $culture))
                ->whereIn('lvl.name', self::COLLECTION_LEVELS)
                ->where('io.id', '>', 1)
                ->select('io.id', I18nFallback::col('i18n', 'title', 'title'), 'lvl.name as level_name')
                ->orderBy(I18nFallback::col('i18n', 'title'))
                ->limit(500)
                ->get()
                ->filter(fn ($r) => trim((string) $r->title) !== '')
                ->values();
        } catch (\Throwable $e) {
            // A missing level taxonomy must not take the whole form down; the
            // requester can still choose "everything" or a single item.
            return collect();
        }
    }

    /**
     * Request access to a specific object.
     */
    public function requestObject(Request $request, string $slug)
    {
        // The form posts the record id to storeObjectRequest, so resolve the slug
        // here; an unknown slug is a 404 rather than a form that cannot submit.
        $objectId = (int) \Illuminate\Support\Facades\DB::table('slug')
            ->join('information_object', 'information_object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            ->value('slug.object_id');
        abort_unless($objectId > 0, 404);

        $objectTitle = $this->objectTitle($objectId) ?? $slug;

        return view('ahg-access-request::request-object', compact('slug', 'objectId', 'objectTitle'));
    }

    /**
     * My requests listing.
     */
    public function myRequests()
    {
        $userId = auth()->id();
        $requests = $this->service->getMyRequests($userId);

        return view('ahg-access-request::my-requests', compact('requests'));
    }

    /**
     * Pending requests (admin/approver view).
     */
    public function pending()
    {
        $requests = $this->service->getPendingRequests();

        return view('ahg-access-request::pending', compact('requests'));
    }

    /**
     * View a single request.
     */
    public function view(string $id)
    {
        $accessRequest = $this->service->getRequest((int) $id);
        abort_unless($accessRequest, 404);

        // Ownership gate (#1366): a request exposes the requester's identity +
        // justification + the target record's classification. Only the owner or an
        // admin/approver may view it (was unguarded - any authed user by id).
        abort_unless(
            (int) ($accessRequest->user_id ?? 0) === (int) auth()->id()
                || AclService::canAdmin(auth()->id()),
            403
        );

        $id = (int) $id;
        $scopes = $this->service->getScopes($id);
        $history = $this->service->getHistory($id);
        $openStep = $this->service->getOpenStep($id);
        $isStaff = AclService::canAdmin(auth()->id());
        $files = \AhgCore\Services\ReleaseLinkService::forAccessRequests((int) $accessRequest->user_id)[$id] ?? [];

        $requesterType = $isStaff ? \AhgCore\Services\UserType::forUser((int) $accessRequest->user_id) : null;

        return view('ahg-access-request::view', compact('accessRequest', 'scopes', 'history', 'openStep', 'isStaff', 'files', 'requesterType'));
    }

    /**
     * Manage approvers.
     */
    public function approvers()
    {
        $approvers = $this->service->getApprovers();

        return view('ahg-access-request::approvers', compact('approvers'));
    }

    /**
     * Store a new (general) access request submitted from the new.blade.php form.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'request_type' => 'required|string|max:64',
            'description' => 'required|string|max:2000',
            'justification' => 'nullable|string|max:2000',
            'urgency' => 'nullable|in:low,normal,high,urgent',
            'requested_classification_id' => 'nullable|integer|exists:security_classification,id',
            // Scope: everything, one collection, or one item. The target is
            // required for the two scoped forms and ignored for 'all'.
            'scope_type' => 'required|in:'.implode(',', self::SCOPES),
            'scope_collection_id' => 'required_if:scope_type,collection|nullable|integer|exists:information_object,id',
            'scope_item_id' => 'required_if:scope_type,item|nullable|integer|exists:information_object,id',
        ], [
            'scope_collection_id.required_if' => __('Choose which collection you need access to.'),
            'scope_item_id.required_if' => __('Choose which item you need access to.'),
        ]);

        $scopeType = $validated['scope_type'];
        $targetId = match ($scopeType) {
            'collection' => (int) $validated['scope_collection_id'],
            'item' => (int) $validated['scope_item_id'],
            default => null,
        };

        $payload = [
            'subject' => $validated['subject'],
            'request_type' => $validated['request_type'],
            // #1366 - explicit classification key (null → baseline Public default).
            'requested_classification_id' => $validated['requested_classification_id'] ?? null,
            'reason' => 'Subject: '.$validated['subject']."\n\n".$validated['description'],
            'justification' => $validated['justification'] ?? null,
            'urgency' => $validated['urgency'] ?? 'normal',
            'scope_type' => $scopeType,
        ];

        if ($targetId) {
            $payload['target_object_id'] = $targetId;
            $payload['target_object_type'] = 'information_object';
            $payload['target_object_title'] = $this->objectTitle($targetId);
            // A collection request covers its children; an item request does not.
            $payload['include_descendants'] = $scopeType === 'collection';
        }

        $this->service->createRequest(auth()->id(), $payload);

        return redirect()->route('accessRequest.myRequests')->with('notice', __('Access request submitted.'));
    }

    /**
     * Approve an access request.
     */
    public function approve(Request $request, string $id)
    {
        $request->validate(['notes' => 'nullable|string|max:5000', 'conditions' => 'nullable|string|max:5000']);
        $conditional = trim((string) $request->input('conditions')) !== '';
        $this->service->approveRequest((int) $id, auth()->id(), $request->input('notes'), $request->input('conditions'));

        return redirect()->route('accessRequest.view', (int) $id)
            ->with('success', $conditional ? __('Released with conditions.') : __('Request approved.'));
    }

    /** heratio#1774: send the requester a quotation; release waits for payment. */
    public function quote(Request $request, string $id)
    {
        $data = $request->validate(['amount' => 'required|numeric|min:0.01|max:9999999', 'quote_note' => 'nullable|string|max:2000']);
        $currency = (string) (\Illuminate\Support\Facades\DB::table('ahg_ecommerce_settings')->where('id', 1)->value('currency') ?: 'ZAR');
        $ok = $this->service->sendQuote((int) $id, (int) auth()->id(), (float) $data['amount'], $data['quote_note'] ?? null, $currency);

        return redirect()->route('accessRequest.view', (int) $id)
            ->with($ok ? 'success' : 'error', $ok ? __('Quotation sent.') : __('Only a pending request can be quoted.'));
    }

    /**
     * Deny an access request.
     */
    public function deny(Request $request, string $id)
    {
        $request->validate(['reason' => 'nullable|string|max:5000']);
        $this->service->denyRequest((int) $id, auth()->id(), $request->input('reason'));

        return redirect()->route('accessRequest.view', (int) $id)->with('success', __('Request denied.'));
    }

    /**
     * Add an approver.
     */
    public function addApprover(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|integer',
        ]);

        $this->service->addApprover($validated['user_id']);

        return redirect()->route('accessRequest.approvers')->with('notice', __('Approver added.'));
    }

    /**
     * Remove an approver.
     */
    public function removeApprover(string $id)
    {
        $this->service->removeApprover((int) $id);

        return redirect()->route('accessRequest.approvers')->with('notice', __('Approver removed.'));
    }

    /**
     * Cancel an access request (by the requesting user).
     */
    public function cancel(string $id)
    {
        $this->service->cancelRequest((int) $id, auth()->id());

        return redirect()->route('accessRequest.myRequests')->with('notice', __('Access request cancelled.'));
    }

    /**
     * Store a new object-specific access request.
     */
    public function storeObjectRequest(Request $request)
    {
        $validated = $request->validate([
            'object_id' => 'required|integer|exists:information_object,id',
            'reason' => 'required|string|max:2000',
        ]);

        // #1366 - object request: the target IO goes to access_request_scope
        // (request_type=object); classification defaults to baseline Public.
        $this->service->createRequest(auth()->id(), [
            'request_type' => 'object',
            'scope_type' => 'item',
            'target_object_id' => $validated['object_id'],
            'target_object_type' => 'information_object',
            'target_object_title' => $this->objectTitle((int) $validated['object_id']),
            'reason' => $validated['reason'],
        ]);

        return redirect()->route('accessRequest.myRequests')->with('notice', __('Object access request submitted.'));
    }
}
