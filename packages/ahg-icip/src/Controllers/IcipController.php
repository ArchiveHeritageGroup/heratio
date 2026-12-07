<?php

/**
 * IcipController - ICIP dashboard, TK labels, notices and notice types, restrictions, reports, the summary and access-check API and OCAP settings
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
 * ICIP dashboard, TK labels, notices and notice types, restrictions, reports, the summary and access-check API and OCAP settings
 *
 * Split out of IcipController (shared code in IcipControllerBase).
 */
class IcipController extends IcipControllerBase
{
    // ========================================
    // DASHBOARD
    // ========================================

    /**
     * ICIP Dashboard
     */
    public function dashboard()
    {
        if (! Schema::hasTable('icip_community')) {
            return view('icip::dashboard', [
                'stats' => [],
                'pendingConsultations' => [],
                'expiringConsents' => [],
                'recentConsultations' => [],
                'statusOptions' => self::CONSENT_STATUSES,
                'consultationTypes' => self::CONSULTATION_TYPES,
                'consultationStatuses' => self::CONSULTATION_STATUSES,
                'tablesExist' => false,
            ]);
        }

        $stats = $this->getDashboardStats();
        $pendingConsultations = $this->getPendingConsultation(10);
        $expiringConsents = $this->getExpiringConsents(90);

        $recentConsultations = DB::table('icip_consultation as c')
            ->join('icip_community as com', 'c.community_id', '=', 'com.id')
            ->select(['c.*', 'com.name as community_name'])
            ->orderBy('c.created_at', 'desc')
            ->limit(5)
            ->get();

        return view('icip::dashboard', [
            'stats' => $stats,
            'pendingConsultations' => $pendingConsultations,
            'expiringConsents' => $expiringConsents,
            'recentConsultations' => $recentConsultations,
            'statusOptions' => self::CONSENT_STATUSES,
            'consultationTypes' => self::CONSULTATION_TYPES,
            'consultationStatuses' => self::CONSULTATION_STATUSES,
            'tablesExist' => true,
        ]);
    }

    // ========================================
    // TK LABELS
    // ========================================

    /**
     * Manage TK Labels
     */
    public function tkLabels()
    {
        if (! Schema::hasTable('icip_tk_label_type')) {
            return view('icip::tk-labels', [
                'labelTypes' => collect(),
                'appliedLabels' => collect(),
                'recentLabels' => collect(),
                'tablesExist' => false,
            ]);
        }

        $labelTypes = DB::table('icip_tk_label_type')
            ->orderBy('category')
            ->orderBy('display_order')
            ->get();

        $appliedLabels = DB::table('icip_tk_label as l')
            ->join('icip_tk_label_type as t', 'l.label_type_id', '=', 't.id')
            ->select([
                't.code',
                't.name',
                't.category',
                DB::raw('COUNT(*) as usage_count'),
            ])
            ->groupBy('t.code', 't.name', 't.category')
            ->orderBy('usage_count', 'desc')
            ->get();

        $recentLabels = DB::table('icip_tk_label as l')
            ->join('icip_tk_label_type as t', 'l.label_type_id', '=', 't.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'l.information_object_id', $this->culture))
            ->leftJoin('slug as s', 'l.information_object_id', '=', 's.object_id')
            ->leftJoin('icip_community as c', 'l.community_id', '=', 'c.id')
            ->select([
                'l.*',
                't.code as label_code',
                't.name as label_name',
                't.category',
                I18nFallback::col('ioi', 'title', 'object_title'),
                's.slug',
                'c.name as community_name',
            ])
            ->orderBy('l.created_at', 'desc')
            ->limit(20)
            ->get();

        return view('icip::tk-labels', [
            'labelTypes' => $labelTypes,
            'appliedLabels' => $appliedLabels,
            'recentLabels' => $recentLabels,
            'tablesExist' => true,
        ]);
    }

    // ========================================
    // CULTURAL NOTICES
    // ========================================

    /**
     * Manage Cultural Notices
     */
    public function notices()
    {
        if (! Schema::hasTable('icip_cultural_notice_type')) {
            return view('icip::notices', [
                'noticeTypes' => collect(),
                'appliedNotices' => collect(),
                'tablesExist' => false,
            ]);
        }

        $noticeTypes = DB::table('icip_cultural_notice_type')
            ->orderBy('display_order')
            ->get();

        $appliedNotices = DB::table('icip_cultural_notice as n')
            ->join('icip_cultural_notice_type as t', 'n.notice_type_id', '=', 't.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'n.information_object_id', $this->culture))
            ->leftJoin('slug as s', 'n.information_object_id', '=', 's.object_id')
            ->leftJoin('icip_community as c', 'n.community_id', '=', 'c.id')
            ->select([
                'n.*',
                't.code as notice_code',
                't.name as notice_name',
                't.severity',
                I18nFallback::col('ioi', 'title', 'object_title'),
                's.slug',
                'c.name as community_name',
            ])
            ->orderBy('n.created_at', 'desc')
            ->limit(50)
            ->get();

        return view('icip::notices', [
            'noticeTypes' => $noticeTypes,
            'appliedNotices' => $appliedNotices,
            'tablesExist' => true,
        ]);
    }

    /**
     * Manage Notice Types (GET + POST)
     */
    public function noticeTypes(Request $request)
    {
        if (! Schema::hasTable('icip_cultural_notice_type')) {
            return view('icip::notice-types', [
                'noticeTypes' => collect(),
                'tablesExist' => false,
            ]);
        }

        if ($request->isMethod('post')) {
            $this->requireIcipWrite();

            $action = $request->input('form_action');
            $typeId = $request->input('type_id');

            if ($action === 'add') {
                $request->validate([
                    'code' => 'required|string|max:50|unique:icip_cultural_notice_type,code',
                    'name' => 'required|string|max:255',
                ]);

                DB::table('icip_cultural_notice_type')->insert([
                    'code' => $request->input('code'),
                    'name' => $request->input('name'),
                    'description' => $request->input('description'),
                    'default_text' => $request->input('default_text'),
                    'severity' => $request->input('severity', 'info'),
                    'requires_acknowledgement' => $request->input('requires_acknowledgement', 0) ? 1 : 0,
                    'blocks_access' => $request->input('blocks_access', 0) ? 1 : 0,
                    'display_public' => $request->input('display_public', 1) ? 1 : 0,
                    'display_staff' => $request->input('display_staff', 1) ? 1 : 0,
                    'display_order' => $request->input('display_order', 100),
                    'is_active' => 1,
                    'created_at' => now(),
                ]);

                return redirect()->route('ahgicip.notice-types')
                    ->with('notice', __('Notice type added.'));
            } elseif ($action === 'toggle' && $typeId) {
                $current = DB::table('icip_cultural_notice_type')
                    ->where('id', $typeId)
                    ->value('is_active');
                DB::table('icip_cultural_notice_type')
                    ->where('id', $typeId)
                    ->update(['is_active' => $current ? 0 : 1, 'updated_at' => now()]);

                return redirect()->route('ahgicip.notice-types')
                    ->with('notice', __('Notice type toggled.'));
            }
        }

        $noticeTypes = DB::table('icip_cultural_notice_type')
            ->orderBy('display_order')
            ->get();

        return view('icip::notice-types', [
            'noticeTypes' => $noticeTypes,
            'tablesExist' => true,
        ]);
    }

    // ========================================
    // ACCESS RESTRICTIONS
    // ========================================

    /**
     * Manage Access Restrictions
     */
    public function restrictions()
    {
        if (! Schema::hasTable('icip_access_restriction')) {
            return view('icip::restrictions', [
                'restrictionTypes' => self::RESTRICTION_TYPES,
                'restrictions' => collect(),
                'tablesExist' => false,
            ]);
        }

        $restrictions = DB::table('icip_access_restriction as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'r.information_object_id', $this->culture))
            ->leftJoin('slug as s', 'r.information_object_id', '=', 's.object_id')
            ->leftJoin('icip_community as c', 'r.community_id', '=', 'c.id')
            ->select([
                'r.*',
                I18nFallback::col('ioi', 'title', 'object_title'),
                's.slug',
                'c.name as community_name',
            ])
            ->orderBy('r.created_at', 'desc')
            ->get();

        return view('icip::restrictions', [
            'restrictionTypes' => self::RESTRICTION_TYPES,
            'restrictions' => $restrictions,
            'tablesExist' => true,
        ]);
    }

    // ========================================
    // REPORTS
    // ========================================

    /**
     * Reports overview
     */
    public function reports()
    {
        if (! Schema::hasTable('icip_consent')) {
            return view('icip::reports', [
                'stats' => [],
                'consentByStatus' => collect(),
                'recordsByCommunity' => collect(),
                'tablesExist' => false,
            ]);
        }

        $stats = $this->getDashboardStats();

        $consentByStatus = DB::table('icip_consent')
            ->select('consent_status', DB::raw('COUNT(*) as count'))
            ->groupBy('consent_status')
            ->get();

        $recordsByCommunity = DB::table('icip_consent as c')
            ->join('icip_community as com', 'c.community_id', '=', 'com.id')
            ->select([
                'com.id',
                'com.name',
                'com.state_territory',
                DB::raw('COUNT(*) as record_count'),
            ])
            ->groupBy('com.id', 'com.name', 'com.state_territory')
            ->orderBy('record_count', 'desc')
            ->get();

        return view('icip::reports', [
            'stats' => $stats,
            'consentByStatus' => $consentByStatus,
            'recordsByCommunity' => $recordsByCommunity,
            'statusOptions' => self::CONSENT_STATUSES,
            'tablesExist' => true,
        ]);
    }

    /**
     * Pending consultations report
     */
    public function reportPending()
    {
        $records = $this->getPendingConsultation(200);

        return view('icip::report-pending', [
            'records' => $records,
            'statusOptions' => self::CONSENT_STATUSES,
        ]);
    }

    /**
     * Expiring consents report
     */
    public function reportExpiry(Request $request)
    {
        $days = (int) $request->query('days', 90);
        $records = $this->getExpiringConsents($days);

        return view('icip::report-expiry', [
            'days' => $days,
            'records' => $records,
        ]);
    }

    /**
     * Community-specific report
     */
    public function reportCommunity(Request $request)
    {
        $id = $request->query('id');
        $community = DB::table('icip_community')->where('id', $id)->first();

        if (! $community) {
            abort(404, 'Community not found');
        }

        $consents = DB::table('icip_consent as c')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'c.information_object_id', $this->culture))
            ->leftJoin('slug as s', 'c.information_object_id', '=', 's.object_id')
            ->where('c.community_id', $id)
            ->select(['c.*', I18nFallback::col('ioi', 'title', 'object_title'), 's.slug'])
            ->orderBy('c.created_at', 'desc')
            ->get();

        $consultations = DB::table('icip_consultation')
            ->where('community_id', $id)
            ->orderBy('consultation_date', 'desc')
            ->get();

        $notices = DB::table('icip_cultural_notice as n')
            ->join('icip_cultural_notice_type as t', 'n.notice_type_id', '=', 't.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'n.information_object_id', $this->culture))
            ->where('n.community_id', $id)
            ->select(['n.*', 't.name as notice_name', I18nFallback::col('ioi', 'title', 'object_title')])
            ->get();

        $labels = DB::table('icip_tk_label as l')
            ->join('icip_tk_label_type as t', 'l.label_type_id', '=', 't.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'l.information_object_id', $this->culture))
            ->where('l.community_id', $id)
            ->select(['l.*', 't.name as label_name', 't.code', I18nFallback::col('ioi', 'title', 'object_title')])
            ->get();

        return view('icip::report-community', [
            'community' => $community,
            'consents' => $consents,
            'consultations' => $consultations,
            'notices' => $notices,
            'labels' => $labels,
            'statusOptions' => self::CONSENT_STATUSES,
            'states' => $this->regions(),
        ]);
    }

    // ========================================
    // API ENDPOINTS
    // ========================================

    /**
     * API: Get ICIP summary for an object
     */
    public function apiSummary(Request $request)
    {
        $objectId = (int) $request->query('object_id');

        $summary = DB::table('icip_object_summary')
            ->where('information_object_id', $objectId)
            ->first();

        return response()->json([
            'object_id' => $objectId,
            'has_icip_content' => $summary ? (bool) $summary->has_icip_content : false,
            'consent_status' => $summary ? $summary->consent_status : null,
            'has_cultural_notices' => $summary ? (bool) $summary->has_cultural_notices : false,
            'has_tk_labels' => $summary ? (bool) $summary->has_tk_labels : false,
            'has_restrictions' => $summary ? (bool) $summary->has_restrictions : false,
            'requires_acknowledgement' => $summary ? (bool) $summary->requires_acknowledgement : false,
            'blocks_access' => $summary ? (bool) $summary->blocks_access : false,
        ]);
    }

    /**
     * API: Check access for an object
     */
    public function apiCheckAccess(Request $request)
    {
        $objectId = (int) $request->query('object_id');
        $userId = auth()->id();

        $access = $this->checkAccess($objectId, $userId);

        return response()->json($access);
    }

    /**
     * Get dashboard statistics
     */
    protected function getDashboardStats(): array
    {
        $stats = [];

        $stats['total_icip_objects'] = Schema::hasTable('icip_object_summary')
            ? DB::table('icip_object_summary')->where('has_icip_content', 1)->count()
            : 0;

        $stats['consent_by_status'] = Schema::hasTable('icip_consent')
            ? DB::table('icip_consent')
                ->select('consent_status', DB::raw('COUNT(*) as count'))
                ->groupBy('consent_status')
                ->pluck('count', 'consent_status')
                ->toArray()
            : [];

        $stats['pending_consultations'] = Schema::hasTable('icip_consent')
            ? DB::table('icip_consent')
                ->whereIn('consent_status', ['pending_consultation', 'consultation_in_progress'])
                ->count()
            : 0;

        $expiryDays = $this->getIcipConfig('consent_expiry_warning_days', 90);
        $expiryDate = now()->addDays((int) $expiryDays)->toDateString();

        $stats['expiring_consents'] = Schema::hasTable('icip_consent')
            ? DB::table('icip_consent')
                ->whereNotNull('consent_expiry_date')
                ->where('consent_expiry_date', '<=', $expiryDate)
                ->where('consent_expiry_date', '>=', now()->toDateString())
                ->count()
            : 0;

        $stats['total_communities'] = Schema::hasTable('icip_community')
            ? DB::table('icip_community')->where('is_active', 1)->count()
            : 0;

        $stats['follow_ups_due'] = Schema::hasTable('icip_consultation')
            ? DB::table('icip_consultation')
                ->where('status', 'follow_up_required')
                ->whereNotNull('follow_up_date')
                ->where('follow_up_date', '<=', now()->toDateString())
                ->count()
            : 0;

        $stats['tk_labels_applied'] = Schema::hasTable('icip_tk_label')
            ? DB::table('icip_tk_label')->count()
            : 0;

        $stats['active_restrictions'] = Schema::hasTable('icip_access_restriction')
            ? DB::table('icip_access_restriction')
                ->where(function ($query) {
                    $query->whereNull('start_date')
                        ->orWhere('start_date', '<=', now()->toDateString());
                })
                ->where(function ($query) {
                    $query->whereNull('end_date')
                        ->orWhere('end_date', '>=', now()->toDateString());
                })
                ->count()
            : 0;

        return $stats;
    }

    /**
     * Get records pending consultation
     */
    protected function getPendingConsultation(int $limit = 50)
    {
        if (! Schema::hasTable('icip_consent')) {
            return collect();
        }

        return DB::table('icip_consent as c')
            ->join('information_object as io', 'c.information_object_id', '=', 'io.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
            ->leftJoin('icip_community as com', 'c.community_id', '=', 'com.id')
            ->whereIn('c.consent_status', [
                'pending_consultation',
                'consultation_in_progress',
                'unknown',
            ])
            ->select([
                'c.*',
                I18nFallback::col('ioi', 'title', 'object_title'),
                'io.identifier',
                's.slug',
                'com.name as community_name',
            ])
            ->orderBy('c.created_at', 'asc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get consents expiring soon
     */
    protected function getExpiringConsents(int $days = 90)
    {
        if (! Schema::hasTable('icip_consent')) {
            return collect();
        }

        $expiryDate = now()->addDays($days)->toDateString();

        return DB::table('icip_consent as c')
            ->join('information_object as io', 'c.information_object_id', '=', 'io.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->leftJoin('slug as s', 'io.id', '=', 's.object_id')
            ->leftJoin('icip_community as com', 'c.community_id', '=', 'com.id')
            ->whereNotNull('c.consent_expiry_date')
            ->where('c.consent_expiry_date', '<=', $expiryDate)
            ->where('c.consent_expiry_date', '>=', now()->toDateString())
            ->select([
                'c.*',
                I18nFallback::col('ioi', 'title', 'object_title'),
                'io.identifier',
                's.slug',
                'com.name as community_name',
            ])
            ->orderBy('c.consent_expiry_date', 'asc')
            ->get();
    }

    /**
     * Check if user can access an object based on ICIP restrictions
     */
    protected function checkAccess(int $objectId, ?int $userId = null): array
    {
        // #1427 - the graded ICIP access decision now lives in a single shared
        // service (IcipAccessService) so the archival show page and any other
        // surface can consult the exact same logic without duplicating it.
        return app(\AhgIcip\Services\IcipAccessService::class)->check($objectId, $userId);
    }

    /**
     * Get ICIP config value
     */
    protected function getIcipConfig(string $key, $default = null)
    {
        if (! Schema::hasTable('icip_config')) {
            return $default;
        }

        $value = DB::table('icip_config')
            ->where('config_key', $key)
            ->value('config_value');

        return $value !== null ? $value : $default;
    }

    // ========================================
    // OCAP OVERLAY - Ownership, Control, Access, Possession
    // Pluggable per-market (Canada, Australia, Aotearoa, etc.). No defaults are applied
    // to the platform unless icip_config.ocap_enabled = '1'.
    // ========================================

    public function ocapDashboard()
    {
        $svc = new \AhgIcip\Services\OcapService;
        if (! $svc->isEnabled()) {
            return view('icip::ocap-disabled', [
                'enableUrl' => route('ahgicip.ocap-settings'),
            ]);
        }

        return view('icip::ocap-dashboard', [
            'agg' => $svc->aggregate(),
            'rollup' => $svc->rollup(),
            'events' => $svc->recentEvents(50),
        ]);
    }

    public function ocapSettings(Request $request)
    {
        if (! Schema::hasTable('icip_config')) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            $this->requireIcipWrite();

            $val = $request->input('ocap_enabled') === '1' ? '1' : '0';
            DB::table('icip_config')->updateOrInsert(
                ['config_key' => 'ocap_enabled'],
                ['config_value' => $val, 'updated_at' => now()]
            );

            return redirect()->route('ahgicip.ocap-settings')->with('success', __('OCAP overlay :status.', [
                'status' => $val === '1' ? __('enabled') : __('disabled'),
            ]));
        }

        return view('icip::ocap-settings', [
            'enabled' => (string) $this->getIcipConfig('ocap_enabled', '0') === '1',
        ]);
    }

    public function ocapSetPossession(Request $request)
    {
        $request->validate([
            'information_object_id' => 'required|integer',
            'possession' => 'nullable|in:community,repository,shared',
        ]);

        $ioId = (int) $request->input('information_object_id');
        $possession = $request->input('possession') ?: null;

        if (! Schema::hasTable('icip_object_summary') || ! Schema::hasColumn('icip_object_summary', 'possession_assertion')) {
            abort(409, 'OCAP columns missing.');
        }

        $exists = DB::table('icip_object_summary')->where('information_object_id', $ioId)->exists();
        if ($exists) {
            DB::table('icip_object_summary')
                ->where('information_object_id', $ioId)
                ->update(['possession_assertion' => $possession, 'updated_at' => now()]);
        } else {
            DB::table('icip_object_summary')->insert([
                'information_object_id' => $ioId,
                'possession_assertion' => $possession,
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', __('Possession assertion updated.'));
    }
}
