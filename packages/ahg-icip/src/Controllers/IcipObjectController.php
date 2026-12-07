<?php

/**
 * IcipObjectController - ICIP for one archival record: overview, consent, notices, TK labels, restrictions, consultations and acknowledgement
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

namespace AhgIcip\Controllers;

use AhgCore\Services\AclService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

/**
 * ICIP for one archival record: overview, consent, notices, TK labels, restrictions, consultations and acknowledgement
 *
 * Split out of IcipController (shared code in IcipControllerBase).
 */
class IcipObjectController extends IcipControllerBase
{
    /**
     * #1406 P2 - append a CARE provenance entry for a TK/BC label apply/withdraw.
     * Append-only; never throws into the request (the assignment itself has
     * already happened, and a missing log table must not 500 the operator).
     */
    private function logLabelAssignment(
        int $objectId,
        ?int $labelTypeId,
        ?int $communityId,
        string $action,
        ?string $appliedBy = null,
        ?string $authority = null,
        ?string $notes = null,
        ?int $inferenceReceiptId = null
    ): void {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('icip_label_assignment_log')) {
                return;
            }
            DB::table('icip_label_assignment_log')->insert([
                'information_object_id' => $objectId,
                'label_type_id'        => $labelTypeId,
                'community_id'          => $communityId,
                'action'                => $action,
                'applied_by'            => $appliedBy,
                'authority'             => $authority,
                'inference_receipt_id'  => $inferenceReceiptId,
                'notes'                 => $notes,
                'actor_id'              => auth()->id(),
                'created_at'            => now(),
            ]);
        } catch (\Throwable $e) {
            // provenance log is best-effort; never break the operator flow
        }
    }

    /** #1406 P2c - does this community have any designated stewards? */
    private function communityHasStewards(int $communityId): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasTable('icip_community_steward')
                && DB::table('icip_community_steward')->where('community_id', $communityId)->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** #1406 P2c - is $userId a steward of $communityId? */
    private function isCommunitySteward(?int $userId, int $communityId): bool
    {
        if (! $userId) {
            return false;
        }
        try {
            return \Illuminate\Support\Facades\Schema::hasTable('icip_community_steward')
                && DB::table('icip_community_steward')
                    ->where('community_id', $communityId)
                    ->where('user_id', $userId)
                    ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * #1406 P2c - governance gate for community-authored labels (Principle 4).
     * When a label is applied with applied_by='community' on a community that HAS
     * designated stewards, only a steward of that community (or an administrator)
     * may apply/withdraw it. A community with no stewards falls back to the staff
     * ICIP-write permission already checked by requireIcipWrite() - so nothing
     * breaks for institutions that haven't stood up community stewardship yet.
     */
    private function requireStewardship(string $appliedBy, ?int $communityId): void
    {
        if ($appliedBy !== 'community' || ! $communityId || ! $this->communityHasStewards($communityId)) {
            return;
        }
        $groups = AclService::getUserGroups(auth()->id());
        $isAdmin = in_array(\AhgCore\Models\AclGroup::ADMINISTRATOR_ID, $groups);
        if (! $isAdmin && ! $this->isCommunitySteward(auth()->id(), $communityId)) {
            abort(403, 'Only a steward of this community (or an administrator) may apply or withdraw its community-authored labels.');
        }
    }

    // ========================================
    // OBJECT-SPECIFIC ICIP
    // ========================================

    /**
     * ICIP overview for a specific object
     */
    public function objectIcip(Request $request)
    {
        $slug = $request->query('slug');
        $object = $this->getObjectBySlug($slug);

        if (! $object) {
            abort(404, 'Record not found');
        }

        $summary = DB::table('icip_object_summary')
            ->where('information_object_id', $object->id)
            ->first();

        $consents = $this->getObjectConsent($object->id);
        $notices = $this->getObjectNotices($object->id);
        $labels = $this->getObjectTKLabels($object->id);
        $restrictions = $this->getObjectRestrictions($object->id);
        $consultations = $this->getObjectConsultations($object->id);

        return view('icip::object-icip', [
            'object' => $object,
            'summary' => $summary,
            'consents' => $consents,
            'notices' => $notices,
            'labels' => $labels,
            'restrictions' => $restrictions,
            'consultations' => $consultations,
            'statusOptions' => self::CONSENT_STATUSES,
            'scopeOptions' => self::CONSENT_SCOPES,
            'restrictionTypes' => self::RESTRICTION_TYPES,
        ]);
    }

    /**
     * Manage consent for an object (GET + POST)
     */
    public function objectConsent(Request $request)
    {
        $slug = $request->query('slug') ?? $request->input('slug');
        $object = $this->getObjectBySlug($slug);

        if (! $object) {
            abort(404, 'Record not found');
        }

        $communities = DB::table('icip_community')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        $consents = $this->getObjectConsent($object->id);

        if ($request->isMethod('post')) {
            $this->requireIcipWrite();

            $request->validate([
                'consent_status' => 'required|string|max:135',
            ]);

            $scopeArray = $request->input('consent_scope', []);
            $data = [
                'information_object_id' => $object->id,
                'community_id' => $request->input('community_id') ?: null,
                'consent_status' => $request->input('consent_status'),
                'consent_scope' => ! empty($scopeArray) ? json_encode($scopeArray) : null,
                'consent_date' => $request->input('consent_date') ?: null,
                'consent_expiry_date' => $request->input('consent_expiry_date') ?: null,
                'consent_granted_by' => $request->input('consent_granted_by'),
                'conditions' => $request->input('conditions'),
                'notes' => $request->input('notes'),
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            DB::table('icip_consent')->insert($data);
            $this->updateObjectSummary($object->id);

            return redirect()->route('ahgicip.object-icip', ['slug' => $slug])
                ->with('notice', __('Consent record added.'));
        }

        return view('icip::object-consent', [
            'object' => $object,
            'consents' => $consents,
            'statusOptions' => self::CONSENT_STATUSES,
            'scopeOptions' => self::CONSENT_SCOPES,
            'communities' => $communities,
        ]);
    }

    /**
     * Manage notices for an object (GET + POST)
     */
    public function objectNotices(Request $request)
    {
        $slug = $request->query('slug') ?? $request->input('slug');
        $object = $this->getObjectBySlug($slug);

        if (! $object) {
            abort(404, 'Record not found');
        }

        $noticeTypes = DB::table('icip_cultural_notice_type')
            ->where('is_active', 1)
            ->orderBy('display_order')
            ->get();

        $communities = DB::table('icip_community')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        $notices = $this->getObjectNotices($object->id);

        if ($request->isMethod('post')) {
            $this->requireIcipWrite();

            $action = $request->input('form_action');

            if ($action === 'add') {
                $request->validate([
                    'notice_type_id' => 'required|integer',
                ]);

                DB::table('icip_cultural_notice')->insert([
                    'information_object_id' => $object->id,
                    'notice_type_id' => $request->input('notice_type_id'),
                    'custom_text' => $request->input('custom_text') ?: null,
                    'community_id' => $request->input('community_id') ?: null,
                    'applies_to_descendants' => $request->input('applies_to_descendants', 1) ? 1 : 0,
                    'start_date' => $request->input('start_date') ?: null,
                    'end_date' => $request->input('end_date') ?: null,
                    'notes' => $request->input('notes'),
                    'created_by' => auth()->id(),
                    'created_at' => now(),
                ]);

                $this->updateObjectSummary($object->id);

                return redirect()->route('ahgicip.object-notices', ['slug' => $slug])
                    ->with('notice', __('Cultural notice added.'));
            } elseif ($action === 'remove') {
                DB::table('icip_cultural_notice')
                    ->where('id', $request->input('notice_id'))
                    ->where('information_object_id', $object->id)
                    ->delete();

                $this->updateObjectSummary($object->id);

                return redirect()->route('ahgicip.object-notices', ['slug' => $slug])
                    ->with('notice', __('Cultural notice removed.'));
            }
        }

        return view('icip::object-notices', [
            'object' => $object,
            'noticeTypes' => $noticeTypes,
            'communities' => $communities,
            'notices' => $notices,
        ]);
    }

    /**
     * Manage TK labels for an object (GET + POST)
     */
    public function objectLabels(Request $request)
    {
        $slug = $request->query('slug') ?? $request->input('slug');
        $object = $this->getObjectBySlug($slug);

        if (! $object) {
            abort(404, 'Record not found');
        }

        $labelTypes = DB::table('icip_tk_label_type')
            ->where('is_active', 1)
            ->orderBy('category')
            ->orderBy('display_order')
            ->get();

        $communities = DB::table('icip_community')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        $labels = $this->getObjectTKLabels($object->id);

        if ($request->isMethod('post')) {
            $this->requireIcipWrite();

            $action = $request->input('form_action');

            if ($action === 'add') {
                $request->validate([
                    'label_type_id' => 'required|integer',
                ]);

                $labelTypeId = (int) $request->input('label_type_id');
                $communityId = $request->input('community_id') ?: null;
                $appliedBy = $request->input('applied_by', 'institution');

                // #1406 P2c - community-authored labels are steward-governed
                $this->requireStewardship($appliedBy, $communityId ? (int) $communityId : null);

                DB::table('icip_tk_label')->insertOrIgnore([
                    'information_object_id' => $object->id,
                    'label_type_id' => $labelTypeId,
                    'community_id' => $communityId,
                    'applied_by' => $appliedBy,
                    'local_contexts_project_id' => $request->input('local_contexts_project_id'),
                    'notes' => $request->input('notes'),
                    'created_by' => auth()->id(),
                    'created_at' => now(),
                ]);

                $this->updateObjectSummary($object->id);
                $this->logLabelAssignment(
                    $object->id, $labelTypeId, $communityId ? (int) $communityId : null,
                    'apply', $appliedBy, null, $request->input('notes')
                );

                return redirect()->route('ahgicip.object-labels', ['slug' => $slug])
                    ->with('notice', __('TK Label added.'));
            } elseif ($action === 'remove') {
                $removed = DB::table('icip_tk_label')
                    ->where('id', $request->input('label_id'))
                    ->where('information_object_id', $object->id)
                    ->first();

                // #1406 P2c - withdrawing a community-authored label is steward-governed too
                if ($removed) {
                    $this->requireStewardship(
                        $removed->applied_by ?? 'institution',
                        $removed->community_id ? (int) $removed->community_id : null
                    );
                }

                DB::table('icip_tk_label')
                    ->where('id', $request->input('label_id'))
                    ->where('information_object_id', $object->id)
                    ->delete();

                $this->updateObjectSummary($object->id);
                if ($removed) {
                    $this->logLabelAssignment(
                        $object->id, (int) $removed->label_type_id,
                        $removed->community_id ? (int) $removed->community_id : null,
                        'withdraw', $removed->applied_by ?? null, null, $removed->notes ?? null
                    );
                }

                return redirect()->route('ahgicip.object-labels', ['slug' => $slug])
                    ->with('notice', __('TK Label removed.'));
            }
        }

        return view('icip::object-labels', [
            'object' => $object,
            'labelTypes' => $labelTypes,
            'communities' => $communities,
            'labels' => $labels,
        ]);
    }

    /**
     * Manage restrictions for an object (GET + POST)
     */
    public function objectRestrictions(Request $request)
    {
        $slug = $request->query('slug') ?? $request->input('slug');
        $object = $this->getObjectBySlug($slug);

        if (! $object) {
            abort(404, 'Record not found');
        }

        $communities = DB::table('icip_community')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        $restrictions = $this->getObjectRestrictions($object->id);

        if ($request->isMethod('post')) {
            $this->requireIcipWrite();

            $action = $request->input('form_action');

            if ($action === 'add') {
                $request->validate([
                    'restriction_type' => 'required|string|max:198',
                ]);

                DB::table('icip_access_restriction')->insert([
                    'information_object_id' => $object->id,
                    'restriction_type' => $request->input('restriction_type'),
                    'community_id' => $request->input('community_id') ?: null,
                    'start_date' => $request->input('start_date') ?: null,
                    'end_date' => $request->input('end_date') ?: null,
                    'applies_to_descendants' => $request->input('applies_to_descendants', 1) ? 1 : 0,
                    'override_security_clearance' => $request->input('override_security_clearance', 1) ? 1 : 0,
                    'custom_restriction_text' => $request->input('custom_restriction_text'),
                    'notes' => $request->input('notes'),
                    'created_by' => auth()->id(),
                    'created_at' => now(),
                ]);

                $this->updateObjectSummary($object->id);

                return redirect()->route('ahgicip.object-restrictions', ['slug' => $slug])
                    ->with('notice', __('Restriction added.'));
            } elseif ($action === 'remove') {
                DB::table('icip_access_restriction')
                    ->where('id', $request->input('restriction_id'))
                    ->where('information_object_id', $object->id)
                    ->delete();

                $this->updateObjectSummary($object->id);

                return redirect()->route('ahgicip.object-restrictions', ['slug' => $slug])
                    ->with('notice', __('Restriction removed.'));
            }
        }

        return view('icip::object-restrictions', [
            'object' => $object,
            'restrictionTypes' => self::RESTRICTION_TYPES,
            'communities' => $communities,
            'restrictions' => $restrictions,
        ]);
    }

    /**
     * View consultations for an object
     */
    public function objectConsultations(Request $request)
    {
        $slug = $request->query('slug');
        $object = $this->getObjectBySlug($slug);

        if (! $object) {
            abort(404, 'Record not found');
        }

        $communities = DB::table('icip_community')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        $consultations = $this->getObjectConsultations($object->id);

        return view('icip::object-consultations', [
            'object' => $object,
            'communities' => $communities,
            'consultations' => $consultations,
            'consultationTypes' => self::CONSULTATION_TYPES,
            'consultationMethods' => self::CONSULTATION_METHODS,
        ]);
    }

    // ========================================
    // ACKNOWLEDGEMENT (JSON)
    // ========================================

    /**
     * Record user acknowledgement of a notice (AJAX)
     */
    public function acknowledge(Request $request)
    {
        $noticeId = $request->input('notice_id');
        $userId = auth()->id();

        if (! $userId) {
            return response()->json(['success' => false, 'error' => 'Not authenticated'], 401);
        }

        $notice = DB::table('icip_cultural_notice')->where('id', $noticeId)->first();
        if (! $notice) {
            return response()->json(['success' => false, 'error' => 'Notice not found'], 404);
        }

        $alreadyAcknowledged = DB::table('icip_notice_acknowledgement')
            ->where('notice_id', $noticeId)
            ->where('user_id', $userId)
            ->exists();

        if (! $alreadyAcknowledged) {
            DB::table('icip_notice_acknowledgement')->insert([
                'notice_id' => $noticeId,
                'user_id' => $userId,
                'acknowledged_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => substr($request->userAgent() ?? '', 0, 500),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('notice', __('Acknowledgement recorded.'));
    }

    // ========================================
    // HELPER: Get object by slug
    // ========================================

    protected function getObjectBySlug(?string $slug): ?object
    {
        if (! $slug) {
            return null;
        }

        return DB::table('information_object as io')
            ->join('slug as s', 'io.id', '=', 's.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->where('s.slug', $slug)
            ->select([
                'io.id',
                'io.identifier',
                'io.level_of_description_id',
                I18nFallback::col('ioi', 'title', 'title'),
                's.slug',
            ])
            ->first();
    }

    // ========================================
    // SERVICE METHODS (ported from ahgICIPService)
    // ========================================

    /**
     * Get consent records for an object
     */
    protected function getObjectConsent(int $objectId)
    {
        return DB::table('icip_consent as c')
            ->leftJoin('icip_community as com', 'c.community_id', '=', 'com.id')
            ->where('c.information_object_id', $objectId)
            ->select([
                'c.*',
                'com.name as community_name',
                'com.language_group',
                'com.state_territory',
            ])
            ->orderBy('c.created_at', 'desc')
            ->get();
    }

    /**
     * Get cultural notices for an object (active only, date-filtered)
     */
    protected function getObjectNotices(int $objectId)
    {
        return DB::table('icip_cultural_notice as n')
            ->join('icip_cultural_notice_type as t', 'n.notice_type_id', '=', 't.id')
            ->leftJoin('icip_community as c', 'n.community_id', '=', 'c.id')
            ->where('n.information_object_id', $objectId)
            ->where('t.is_active', 1)
            ->where(function ($query) {
                $query->whereNull('n.start_date')
                    ->orWhere('n.start_date', '<=', now()->toDateString());
            })
            ->where(function ($query) {
                $query->whereNull('n.end_date')
                    ->orWhere('n.end_date', '>=', now()->toDateString());
            })
            ->select([
                'n.*',
                't.code as notice_code',
                't.name as notice_name',
                't.default_text',
                't.icon',
                't.severity',
                't.requires_acknowledgement',
                't.blocks_access',
                't.display_public',
                't.display_staff',
                'c.name as community_name',
            ])
            ->orderBy('t.display_order')
            ->get();
    }

    /**
     * Get TK labels for an object (active types only)
     */
    protected function getObjectTKLabels(int $objectId)
    {
        return DB::table('icip_tk_label as l')
            ->join('icip_tk_label_type as t', 'l.label_type_id', '=', 't.id')
            ->leftJoin('icip_community as c', 'l.community_id', '=', 'c.id')
            ->where('l.information_object_id', $objectId)
            ->where('t.is_active', 1)
            ->select([
                'l.*',
                't.code as label_code',
                't.category',
                't.name as label_name',
                't.description',
                't.icon_path',
                't.local_contexts_url',
                'c.name as community_name',
            ])
            ->orderBy('t.display_order')
            ->get();
    }

    /**
     * Get access restrictions for an object (active only, date-filtered)
     */
    protected function getObjectRestrictions(int $objectId)
    {
        return DB::table('icip_access_restriction as r')
            ->leftJoin('icip_community as c', 'r.community_id', '=', 'c.id')
            ->where('r.information_object_id', $objectId)
            ->where(function ($query) {
                $query->whereNull('r.start_date')
                    ->orWhere('r.start_date', '<=', now()->toDateString());
            })
            ->where(function ($query) {
                $query->whereNull('r.end_date')
                    ->orWhere('r.end_date', '>=', now()->toDateString());
            })
            ->select([
                'r.*',
                'c.name as community_name',
            ])
            ->orderBy('r.created_at', 'desc')
            ->get();
    }

    /**
     * Get consultations for an object (non-confidential only)
     */
    protected function getObjectConsultations(int $objectId)
    {
        return DB::table('icip_consultation as con')
            ->join('icip_community as c', 'con.community_id', '=', 'c.id')
            ->where('con.information_object_id', $objectId)
            ->where('con.is_confidential', 0)
            ->select([
                'con.*',
                'c.name as community_name',
            ])
            ->orderBy('con.consultation_date', 'desc')
            ->get();
    }
}
