<?php

/**
 * PrivacyRegisterController - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio. Licensed under the GNU Affero General Public
 * License v3 or later.
 *
 * Read-mostly privacy pages: consent list, jurisdictions (list, by region,
 * detail), the signed-in user's notifications, and the compliance report.
 * Split out of PrivacyController so that file stops growing.
 */

namespace AhgPrivacy\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrivacyRegisterController extends Controller
{
    public function consentList()
    {
        $consents = Schema::hasTable('privacy_consent_record')
            ? DB::table('privacy_consent_record')->orderByDesc('consent_date')->orderByDesc('id')->paginate(50)
            : collect();

        return view('privacy::consent-list', compact('consents'));
    }

    /** One jurisdiction with the lawful bases, special categories, request types and rules loaded for it. */
    public function jurisdictionInfo(Request $request)
    {
        $code = (string) $request->query('code', '');
        $jurisdiction = $code !== '' ? DB::table('privacy_jurisdiction')->where('code', $code)->first() : null;
        abort_unless($jurisdiction, 404);

        $rows = fn (string $table) => Schema::hasTable($table)
            ? DB::table($table)->where('jurisdiction_code', $code)->where('is_active', 1)->orderBy('sort_order')->get()
            : collect();
        $lawfulBases = $rows('privacy_lawful_basis');
        $specialCategories = $rows('privacy_special_category');
        $requestTypes = $rows('privacy_request_type');
        $complianceRules = $rows('privacy_compliance_rule');
        $usage = [
            'dsars' => Schema::hasTable('privacy_dsar') ? DB::table('privacy_dsar')->where('jurisdiction', $code)->count() : 0,
            'breaches' => Schema::hasTable('privacy_breach') ? DB::table('privacy_breach')->where('jurisdiction', $code)->count() : 0,
        ];

        return view('privacy::jurisdiction-info', compact('jurisdiction', 'lawfulBases', 'specialCategories', 'requestTypes', 'complianceRules', 'usage'));
    }

    public function jurisdictionList()
    {
        $jurisdictions = DB::table('privacy_jurisdiction')->orderBy('sort_order')->orderBy('name')->get();

        return view('privacy::jurisdiction-list', compact('jurisdictions'));
    }

    /** Every configured jurisdiction, grouped by region; the active ones are the ones the privacy screens offer. */
    public function jurisdictions()
    {
        $jurisdictions = DB::table('privacy_jurisdiction')->orderBy('sort_order')->orderBy('name')->get();
        $byRegion = $jurisdictions->groupBy(fn ($j) => $j->region ?: 'International')->sortKeys();

        return view('privacy::jurisdictions', compact('jurisdictions', 'byRegion'));
    }

    /** The signed-in user's unread privacy notifications (ROPA review requests and decisions). */
    public function notifications()
    {
        $notifications = DB::table('privacy_notification')
            ->where('user_id', auth()->id())->where('is_read', 0)
            ->orderByDesc('created_at')->limit(50)->get();

        return view('privacy::notifications', compact('notifications'));
    }

    /** Mark one notification read and open what it points at. */
    public function notificationRead(int $id)
    {
        $notification = DB::table('privacy_notification')->where('id', $id)->where('user_id', auth()->id())->first();
        abort_unless($notification, 404);
        DB::table('privacy_notification')->where('id', $id)->update(['is_read' => 1, 'read_at' => now()]);

        $link = (string) ($notification->link ?? '');
        // Only follow links on this site; a stored absolute URL is reduced to its path.
        $path = $link !== '' ? (parse_url($link, PHP_URL_PATH) ?: '') . (($q = parse_url($link, PHP_URL_QUERY)) ? '?'.$q : '') : '';

        return $path !== '' && str_starts_with($path, '/') && ! str_starts_with($path, '//')
            ? redirect($path)
            : redirect()->route('ahgprivacy.notifications');
    }

    public function notificationsReadAll()
    {
        DB::table('privacy_notification')->where('user_id', auth()->id())->where('is_read', 0)
            ->update(['is_read' => 1, 'read_at' => now()]);

        return redirect()->route('ahgprivacy.notifications')->with('success', __('All notifications marked as read.'));
    }

    public function report()
    {
        $count = fn (string $table, ?\Closure $where = null) => Schema::hasTable($table)
            ? ($where ? $where(DB::table($table)) : DB::table($table))->count() : 0;
        $grouped = fn (string $table, string $column) => Schema::hasTable($table)
            ? DB::table($table)->selectRaw("`{$column}` as label, COUNT(*) as count")->groupBy($column)->orderByDesc('count')->get()
            : collect();

        $stats = [
            'total_dsars' => $count('privacy_dsar'),
            'pending_dsars' => $count('privacy_dsar', fn ($q) => $q->whereNotIn('status', ['completed', 'rejected', 'withdrawn'])),
            'total_breaches' => $count('privacy_breach'),
            'resolved_breaches' => $count('privacy_breach', fn ($q) => $q->whereIn('status', ['resolved', 'closed'])),
        ];
        $dsarsByType = $grouped('privacy_dsar', 'request_type');
        $breachesBySeverity = $grouped('privacy_breach', 'severity');
        $dsarsByJurisdiction = $grouped('privacy_dsar', 'jurisdiction');

        return view('privacy::report', compact('stats', 'dsarsByType', 'breachesBySeverity', 'dsarsByJurisdiction'));
    }
}
