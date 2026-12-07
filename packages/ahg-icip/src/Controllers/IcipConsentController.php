<?php

/**
 * IcipConsentController - ICIP consent records and community consultations: list, edit and view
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

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use AhgCore\Support\I18nFallback;

/**
 * ICIP consent records and community consultations: list, edit and view
 *
 * Split out of IcipController (shared code in IcipControllerBase).
 */
class IcipConsentController extends IcipControllerBase
{
    // ========================================
    // CONSENT MANAGEMENT
    // ========================================

    /**
     * List consent records
     */
    public function consentList(Request $request)
    {
        if (! Schema::hasTable('icip_consent')) {
            return view('icip::consent-list', [
                'consents' => collect(),
                'statusOptions' => self::CONSENT_STATUSES,
                'communities' => collect(),
                'filters' => ['status' => null, 'community_id' => null],
                'tablesExist' => false,
            ]);
        }

        $query = DB::table('icip_consent as c')
            ->leftJoin('icip_community as com', 'c.community_id', '=', 'com.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'c.information_object_id', $this->culture))
            ->leftJoin('slug as s', 'c.information_object_id', '=', 's.object_id')
            ->select([
                'c.*',
                'com.name as community_name',
                I18nFallback::col('ioi', 'title', 'object_title'),
                's.slug',
            ]);

        $status = $request->query('status');
        $communityId = $request->query('community_id');

        if ($status) {
            $query->where('c.consent_status', $status);
        }
        if ($communityId) {
            $query->where('c.community_id', $communityId);
        }

        $consents = $query->orderBy('c.created_at', 'desc')->get();

        $communities = DB::table('icip_community')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        return view('icip::consent-list', [
            'consents' => $consents,
            'statusOptions' => self::CONSENT_STATUSES,
            'communities' => $communities,
            'filters' => [
                'status' => $status,
                'community_id' => $communityId,
            ],
            'tablesExist' => true,
        ]);
    }

    /**
     * Add/Edit consent record (GET + POST)
     */
    public function consentEdit(Request $request)
    {
        $id = $request->query('id') ?? $request->input('id');
        $objectId = $request->query('object_id') ?? $request->input('object_id');
        $consent = null;

        if ($id) {
            $consent = DB::table('icip_consent')->where('id', $id)->first();
            if (! $consent) {
                abort(404, 'Consent record not found');
            }
            $objectId = $consent->information_object_id;
        }

        // Get object info if available
        $object = null;
        if ($objectId) {
            $object = DB::table('information_object as io')
                ->leftJoin('information_object_i18n as ioi', function ($join) {
                    $join->on('io.id', '=', 'ioi.id')
                        ->where('ioi.culture', '=', $this->culture);
                })
                ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
                ->where('io.id', $objectId)
                ->select(['io.id', 'io.identifier', 'ioi.title', 's.slug'])
                ->first();
        }

        $communities = DB::table('icip_community')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        if ($request->isMethod('post')) {
            $this->requireIcipWrite();

            $request->validate([
                'information_object_id' => 'required|integer',
                'consent_status' => 'required|string|max:135',
            ]);

            $scopeArray = $request->input('consent_scope', []);
            $data = [
                'information_object_id' => $request->input('information_object_id'),
                'community_id' => $request->input('community_id') ?: null,
                'consent_status' => $request->input('consent_status'),
                'consent_scope' => ! empty($scopeArray) ? json_encode($scopeArray) : null,
                'consent_date' => $request->input('consent_date') ?: null,
                'consent_expiry_date' => $request->input('consent_expiry_date') ?: null,
                'consent_granted_by' => $request->input('consent_granted_by'),
                'consent_document_path' => $request->input('consent_document_path'),
                'conditions' => $request->input('conditions'),
                'restrictions' => $request->input('restrictions'),
                'notes' => $request->input('notes'),
                'updated_at' => now(),
            ];

            if ($id) {
                DB::table('icip_consent')->where('id', $id)->update($data);
            } else {
                $data['created_by'] = auth()->id();
                $data['created_at'] = now();
                $id = DB::table('icip_consent')->insertGetId($data);
            }

            $this->updateObjectSummary($data['information_object_id']);

            if ($object) {
                return redirect()->route('ahgicip.object-icip', ['slug' => $object->slug])
                    ->with('notice', __('Consent record saved successfully.'));
            }

            return redirect()->route('ahgicip.consent-list')
                ->with('notice', __('Consent record saved successfully.'));
        }

        return view('icip::consent-edit', [
            'id' => $id,
            'consent' => $consent,
            'object' => $object,
            'objectId' => $objectId,
            'statusOptions' => self::CONSENT_STATUSES,
            'scopeOptions' => self::CONSENT_SCOPES,
            'communities' => $communities,
        ]);
    }

    /**
     * View consent details
     */
    public function consentView(Request $request)
    {
        $id = $request->query('id');

        $consent = DB::table('icip_consent as c')
            ->leftJoin('icip_community as com', 'c.community_id', '=', 'com.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'c.information_object_id', $this->culture))
            ->leftJoin('slug as s', 'c.information_object_id', '=', 's.object_id')
            ->where('c.id', $id)
            ->select([
                'c.*',
                'com.name as community_name',
                I18nFallback::col('ioi', 'title', 'object_title'),
                's.slug',
            ])
            ->first();

        if (! $consent) {
            abort(404, 'Consent record not found');
        }

        return view('icip::consent-view', [
            'consent' => $consent,
            'statusOptions' => self::CONSENT_STATUSES,
            'scopeOptions' => self::CONSENT_SCOPES,
        ]);
    }

    // ========================================
    // CONSULTATIONS
    // ========================================

    /**
     * List consultations
     */
    public function consultations(Request $request)
    {
        if (! Schema::hasTable('icip_consultation')) {
            return view('icip::consultations', [
                'consultations' => collect(),
                'communities' => collect(),
                'filters' => ['type' => null, 'community_id' => null, 'status' => null],
                'tablesExist' => false,
            ]);
        }

        $query = DB::table('icip_consultation as c')
            ->join('icip_community as com', 'c.community_id', '=', 'com.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'c.information_object_id', $this->culture))
            ->select([
                'c.*',
                'com.name as community_name',
                I18nFallback::col('ioi', 'title', 'object_title'),
            ]);

        $type = $request->query('type');
        $communityId = $request->query('community_id');
        $status = $request->query('status');

        if ($type) {
            $query->where('c.consultation_type', $type);
        }
        if ($communityId) {
            $query->where('c.community_id', $communityId);
        }
        if ($status) {
            $query->where('c.status', $status);
        }

        $consultations = $query->orderBy('c.consultation_date', 'desc')->get();

        $communities = DB::table('icip_community')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        return view('icip::consultations', [
            'consultations' => $consultations,
            'communities' => $communities,
            'consultationTypes' => self::CONSULTATION_TYPES,
            'consultationStatuses' => self::CONSULTATION_STATUSES,
            'filters' => [
                'type' => $type,
                'community_id' => $communityId,
                'status' => $status,
            ],
            'tablesExist' => true,
        ]);
    }

    /**
     * Add/Edit consultation (GET + POST)
     */
    public function consultationEdit(Request $request)
    {
        $id = $request->query('id') ?? $request->input('id');
        $objectId = $request->query('object_id') ?? $request->input('object_id');
        $consultation = null;

        if ($id) {
            $consultation = DB::table('icip_consultation')->where('id', $id)->first();
            if (! $consultation) {
                abort(404, 'Consultation not found');
            }
            $objectId = $consultation->information_object_id;
        }

        // Get object info if available
        $object = null;
        if ($objectId) {
            $object = DB::table('information_object as io')
                ->leftJoin('information_object_i18n as ioi', function ($join) {
                    $join->on('io.id', '=', 'ioi.id')
                        ->where('ioi.culture', '=', $this->culture);
                })
                ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
                ->where('io.id', $objectId)
                ->select(['io.id', 'io.identifier', 'ioi.title', 's.slug'])
                ->first();
        }

        $communities = DB::table('icip_community')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        // Get consent records for linking
        $consentRecords = collect();
        if ($objectId) {
            $consentRecords = DB::table('icip_consent')
                ->where('information_object_id', $objectId)
                ->get();
        }

        if ($request->isMethod('post')) {
            $this->requireIcipWrite();

            $request->validate([
                'community_id' => 'required|integer',
                'consultation_type' => 'required|string|max:132',
                'consultation_date' => 'required|date',
                'consultation_method' => 'required|string|max:50',
                'summary' => 'required|string',
            ]);

            $data = [
                'information_object_id' => $request->input('information_object_id') ?: null,
                'community_id' => $request->input('community_id'),
                'consultation_type' => $request->input('consultation_type'),
                'consultation_date' => $request->input('consultation_date'),
                'consultation_method' => $request->input('consultation_method'),
                'location' => $request->input('location'),
                'attendees' => $request->input('attendees'),
                'community_representatives' => $request->input('community_representatives'),
                'institution_representatives' => $request->input('institution_representatives'),
                'summary' => $request->input('summary'),
                'outcomes' => $request->input('outcomes'),
                'follow_up_date' => $request->input('follow_up_date') ?: null,
                'follow_up_notes' => $request->input('follow_up_notes'),
                'is_confidential' => $request->input('is_confidential', 0) ? 1 : 0,
                'linked_consent_id' => $request->input('linked_consent_id') ?: null,
                'status' => $request->input('status'),
                'updated_at' => now(),
            ];

            if ($id) {
                DB::table('icip_consultation')->where('id', $id)->update($data);
            } else {
                $data['created_by'] = auth()->id();
                $data['created_at'] = now();
                $id = DB::table('icip_consultation')->insertGetId($data);
            }

            // Update object summary if linked
            if ($data['information_object_id']) {
                $this->updateObjectSummary($data['information_object_id']);
            }

            return redirect()->route('ahgicip.consultations')
                ->with('notice', __('Consultation saved successfully.'));
        }

        return view('icip::consultation-edit', [
            'id' => $id,
            'consultation' => $consultation,
            'object' => $object,
            'objectId' => $objectId,
            'communities' => $communities,
            'consentRecords' => $consentRecords,
            'consultationTypes' => self::CONSULTATION_TYPES,
            'consultationMethods' => self::CONSULTATION_METHODS,
            'consultationStatuses' => self::CONSULTATION_STATUSES,
        ]);
    }

    /**
     * View consultation details
     */
    public function consultationView(Request $request)
    {
        $id = $request->query('id');

        $consultation = DB::table('icip_consultation as c')
            ->join('icip_community as com', 'c.community_id', '=', 'com.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'c.information_object_id', $this->culture))
            ->leftJoin('slug as s', 'c.information_object_id', '=', 's.object_id')
            ->where('c.id', $id)
            ->select([
                'c.*',
                'com.name as community_name',
                I18nFallback::col('ioi', 'title', 'object_title'),
                's.slug',
            ])
            ->first();

        if (! $consultation) {
            abort(404, 'Consultation not found');
        }

        return view('icip::consultation-view', [
            'consultation' => $consultation,
            'consultationTypes' => self::CONSULTATION_TYPES,
            'consultationMethods' => self::CONSULTATION_METHODS,
            'consultationStatuses' => self::CONSULTATION_STATUSES,
        ]);
    }
}
