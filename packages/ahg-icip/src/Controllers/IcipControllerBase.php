<?php

/**
 * IcipControllerBase - shared state and helpers for the IcipController split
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
use Illuminate\Support\Facades\Schema;
use AhgIcip\Concerns\LogsIcipAccess;
use App\Http\Controllers\Controller;

/**
 * Shared base for the controllers split out of IcipController: constructor,
 * properties and the helpers used by more than one of them.
 */
abstract class IcipControllerBase extends Controller
{
    use LogsIcipAccess;

    /**
     * Culture for i18n joins
     */
    protected string $culture = 'en';

    // ========================================
    // CONSTANTS
    // ========================================

    // Consent status options
    const CONSENT_STATUSES = [
        'not_required' => 'Not Required',
        'pending_consultation' => 'Pending Consultation',
        'consultation_in_progress' => 'Consultation in Progress',
        'conditional_consent' => 'Conditional Consent',
        'full_consent' => 'Full Consent',
        'restricted_consent' => 'Restricted Consent',
        'denied' => 'Denied',
        'unknown' => 'Unknown',
    ];

    // Consent scope options
    const CONSENT_SCOPES = [
        'preservation_only' => 'Preservation Only',
        'internal_access' => 'Internal Access',
        'public_access' => 'Public Access',
        'reproduction' => 'Reproduction',
        'commercial_use' => 'Commercial Use',
        'educational_use' => 'Educational Use',
        'research_use' => 'Research Use',
        'full_rights' => 'Full Rights',
    ];

    // Restriction types
    const RESTRICTION_TYPES = [
        'community_permission_required' => 'Community Permission Required',
        'gender_restricted_male' => 'Men Only (Gender Restricted)',
        'gender_restricted_female' => 'Women Only (Gender Restricted)',
        'initiated_only' => 'Initiated Persons Only',
        'seasonal' => 'Seasonal Restriction',
        'mourning_period' => 'Mourning Period',
        'repatriation_pending' => 'Repatriation Pending',
        'under_consultation' => 'Under Consultation',
        'elder_approval_required' => 'Elder Approval Required',
        'custom' => 'Custom Restriction',
    ];

    // Consultation types
    const CONSULTATION_TYPES = [
        'initial_contact' => 'Initial Contact',
        'consent_request' => 'Consent Request',
        'access_request' => 'Access Request',
        'repatriation' => 'Repatriation',
        'digitisation' => 'Digitisation',
        'exhibition' => 'Exhibition',
        'publication' => 'Publication',
        'research' => 'Research',
        'general' => 'General',
        'follow_up' => 'Follow Up',
    ];

    // Consultation methods
    const CONSULTATION_METHODS = [
        'in_person' => 'In Person',
        'phone' => 'Phone',
        'video' => 'Video Conference',
        'email' => 'Email',
        'letter' => 'Letter',
        'other' => 'Other',
    ];

    // Consultation statuses
    const CONSULTATION_STATUSES = [
        'scheduled' => 'Scheduled',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'follow_up_required' => 'Follow Up Required',
    ];

    /**
     * Community regions, from the Dropdown Manager taxonomy icip_region
     * (heratio#1730; it was a hardcoded list of Australian states). Values
     * already stored on communities but missing from the taxonomy are kept,
     * so a filter or edit form never drops a community's region.
     *
     * @return array<string,string>
     */
    protected function regions(): array
    {
        $out = \AhgCore\Support\DropdownOptions::resolve('icip_region', []);
        try {
            if (Schema::hasTable('icip_community')) {
                foreach (DB::table('icip_community')->whereNotNull('state_territory')->where('state_territory', '!=', '')
                    ->distinct()->orderBy('state_territory')->pluck('state_territory') as $v) {
                    $out[(string) $v] ??= (string) $v;
                }
            }
        } catch (\Throwable $e) {
            // Options only; the page still renders.
        }

        return $out;
    }

    // ========================================
    // ACL GATE
    // ========================================

    /**
     * Gate ICIP mutations (create/upsert of communities, consents, TK labels,
     * cultural notices, access restrictions, OCAP settings).
     *
     * These methods are reached via Route::match(['get','post'], ...) handlers
     * where the ACL is intentionally enforced in the controller (the matching
     * DELETE routes use the acl:delete route-middleware). This mirrors that
     * middleware's predicate - App\Http\Middleware\CheckAcl calls
     * AclService::hasPermission($userId, $action) - using the 'update' action,
     * so only users with ICIP write permission can perform the mutation.
     */
    protected function requireIcipWrite(): void
    {
        if (! AclService::hasPermission(auth()->id(), 'update')) {
            abort(403, 'ICIP management requires the appropriate permission.');
        }
    }

    /**
     * Update ICIP summary for an object
     */
    protected function updateObjectSummary(int $objectId): void
    {
        if (! Schema::hasTable('icip_object_summary')) {
            return;
        }

        $consent = DB::table('icip_consent')
            ->where('information_object_id', $objectId)
            ->orderBy('created_at', 'desc')
            ->first();

        $noticeCount = DB::table('icip_cultural_notice')
            ->where('information_object_id', $objectId)
            ->count();

        $labelCount = DB::table('icip_tk_label')
            ->where('information_object_id', $objectId)
            ->count();

        $restrictionCount = DB::table('icip_access_restriction')
            ->where('information_object_id', $objectId)
            ->count();

        $blockingNotice = DB::table('icip_cultural_notice as n')
            ->join('icip_cultural_notice_type as t', 'n.notice_type_id', '=', 't.id')
            ->where('n.information_object_id', $objectId)
            ->where(function ($query) {
                $query->where('t.requires_acknowledgement', 1)
                    ->orWhere('t.blocks_access', 1);
            })
            ->first();

        // Collect community IDs from consent and notice records
        $communityIds = [];
        $consentCommunities = DB::table('icip_consent')
            ->where('information_object_id', $objectId)
            ->whereNotNull('community_id')
            ->pluck('community_id')
            ->toArray();
        $communityIds = array_merge($communityIds, $consentCommunities);

        $noticeCommunities = DB::table('icip_cultural_notice')
            ->where('information_object_id', $objectId)
            ->whereNotNull('community_id')
            ->pluck('community_id')
            ->toArray();
        $communityIds = array_unique(array_merge($communityIds, $noticeCommunities));

        $lastConsultation = DB::table('icip_consultation')
            ->where('information_object_id', $objectId)
            ->orderBy('consultation_date', 'desc')
            ->value('consultation_date');

        $hasContent = $consent || $noticeCount > 0 || $labelCount > 0 || $restrictionCount > 0;

        DB::table('icip_object_summary')->updateOrInsert(
            ['information_object_id' => $objectId],
            [
                'has_icip_content' => $hasContent ? 1 : 0,
                'consent_status' => $consent ? $consent->consent_status : null,
                'has_cultural_notices' => $noticeCount > 0 ? 1 : 0,
                'cultural_notice_count' => $noticeCount,
                'has_tk_labels' => $labelCount > 0 ? 1 : 0,
                'tk_label_count' => $labelCount,
                'has_restrictions' => $restrictionCount > 0 ? 1 : 0,
                'restriction_count' => $restrictionCount,
                'requires_acknowledgement' => $blockingNotice && $blockingNotice->requires_acknowledgement ? 1 : 0,
                'blocks_access' => $blockingNotice && $blockingNotice->blocks_access ? 1 : 0,
                'community_ids' => ! empty($communityIds) ? json_encode(array_values($communityIds)) : null,
                'last_consultation_date' => $lastConsultation,
                'consent_expiry_date' => $consent ? $consent->consent_expiry_date : null,
                'updated_at' => now(),
            ]
        );
    }
}
