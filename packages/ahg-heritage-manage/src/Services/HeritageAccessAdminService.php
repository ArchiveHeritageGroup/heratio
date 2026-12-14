<?php

/**
 * HeritageAccessAdminService - access mediation for the heritage portal:
 * access requests and their decisions, purposes, POPIA/privacy flags, user
 * trust levels, and the embargo list (which reads the one embargo service).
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

namespace AhgHeritageManage\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;

/**
 * Ported from the PSIS AccessRequestService, POPIAService and
 * UserManagementService. The purposes live in heritage_purpose (name,
 * requires_approval); heritage_access_purpose has neither column, which is why
 * the Purpose of Access list always rendered empty.
 */
class HeritageAccessAdminService
{
    public const PER_PAGE = 25;

    /** Enabled access purposes, in display order. */
    public function purposes(): array
    {
        return DB::table('heritage_purpose')->where('is_enabled', 1)->orderBy('display_order')->orderBy('name')
            ->get(['id', 'code', 'name', 'description', 'requires_approval'])->all();
    }

    /** Save a request; a purpose that needs no approval is granted at once. */
    public function createRequest(int $userId, int $objectId, array $v): int
    {
        $purpose = DB::table('heritage_purpose')->where('id', (int) $v['purpose_id'])->first();
        $auto = $purpose && ! $purpose->requires_approval;

        return (int) DB::table('heritage_access_request')->insertGetId([
            'user_id' => $userId,
            'object_id' => $objectId,
            'purpose_id' => $purpose->id ?? null,
            'purpose_text' => $purpose->name ?? null,
            'justification' => $v['justification'],
            'research_description' => $v['research_description'] ?? null,
            'institution_affiliation' => $v['institution_affiliation'] ?? null,
            'status' => $auto ? 'approved' : 'pending',
            'decision_at' => $auto ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Pending requests with requester and record. */
    public function pendingRequests(int $page): array
    {
        $q = DB::table('heritage_access_request as r')
            ->leftJoin('user as u', 'u.id', '=', 'r.user_id')
            ->leftJoin('heritage_purpose as p', 'p.id', '=', 'r.purpose_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'r.object_id', app()->getLocale()))
            ->where('r.status', 'pending');
        $total = (clone $q)->count();
        $rows = $q->select('r.*', 'u.username', 'u.email', 'p.name as purpose_name', I18nFallback::col('ioi', 'title', 'object_title'))
            ->orderBy('r.created_at')->forPage($page, self::PER_PAGE)->get()->all();

        return ['requests' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE))];
    }

    public function requestStats(): array
    {
        $t = DB::table('heritage_access_request');
        $decided = (clone $t)->whereIn('status', ['approved', 'denied'])->count();
        $approved = (clone $t)->where('status', 'approved')->count();

        return [
            'pending' => (clone $t)->where('status', 'pending')->count(),
            'this_month' => (clone $t)->where('created_at', '>=', now()->startOfMonth())->count(),
            'approval_rate' => $decided ? (int) round($approved / $decided * 100) : 0,
        ];
    }

    /** Approve or deny a pending request. */
    public function decide(int $requestId, string $decision, ?int $deciderId, ?string $notes, ?string $validUntil): bool
    {
        if (! in_array($decision, ['approve', 'deny'], true)) {
            return false;
        }

        return DB::table('heritage_access_request')->where('id', $requestId)->where('status', 'pending')->update([
            'status' => $decision === 'approve' ? 'approved' : 'denied',
            'decision_by' => $deciderId,
            'decision_at' => now(),
            'decision_notes' => $notes,
            'valid_from' => $decision === 'approve' ? now()->toDateString() : null,
            'valid_until' => $decision === 'approve' ? ($validUntil ?: null) : null,
            'updated_at' => now(),
        ]) > 0;
    }

    /** Unresolved POPIA flags, filtered by severity and type. */
    public function popiaFlags(array $f, int $page): array
    {
        $q = DB::table('heritage_popia_flag as f')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'f.object_id', app()->getLocale()))
            ->where('f.is_resolved', 0);
        foreach (['severity', 'flag_type'] as $k) {
            if (! empty($f[$k])) {
                $q->where('f.'.$k, $f[$k]);
            }
        }
        $total = (clone $q)->count();
        $rows = $q->select('f.*', I18nFallback::col('ioi', 'title', 'object_title'))
            ->orderByRaw("FIELD(f.severity,'critical','high','medium','low')")->orderByDesc('f.created_at')
            ->forPage($page, self::PER_PAGE)->get()->all();

        return ['flags' => $rows, 'total' => $total];
    }

    public function popiaStats(): array
    {
        $open = DB::table('heritage_popia_flag')->where('is_resolved', 0);

        return [
            'unresolved' => (clone $open)->count(),
            'critical' => (clone $open)->where('severity', 'critical')->count(),
            'high' => (clone $open)->where('severity', 'high')->count(),
            'resolved_this_month' => DB::table('heritage_popia_flag')->where('is_resolved', 1)->where('resolved_at', '>=', now()->startOfMonth())->count(),
        ];
    }

    public function resolveFlag(int $flagId, ?int $userId, ?string $notes): bool
    {
        return DB::table('heritage_popia_flag')->where('id', $flagId)->where('is_resolved', 0)->update([
            'is_resolved' => 1, 'resolved_by' => $userId, 'resolved_at' => now(), 'resolution_notes' => $notes,
        ]) > 0;
    }

    public function trustLevels(): array
    {
        return DB::table('heritage_trust_level')->orderBy('level')->get()->all();
    }

    /** Users with their current trust level, searchable and filterable by level code. */
    public function users(?string $search, ?string $trustCode, int $page): array
    {
        $q = DB::table('user as u')
            ->join('object as o', 'o.id', '=', 'u.id')
            ->leftJoin('heritage_user_trust as ut', function ($j) {
                $j->on('ut.user_id', '=', 'u.id')->whereNull('ut.institution_id')->where('ut.is_active', '=', 1);
            })
            ->leftJoin('heritage_trust_level as tl', 'tl.id', '=', 'ut.trust_level_id');
        if ($search) {
            $q->where(fn ($w) => $w->where('u.username', 'like', '%'.$search.'%')->orWhere('u.email', 'like', '%'.$search.'%'));
        }
        if ($trustCode) {
            $q->where('tl.code', $trustCode);
        }
        $total = (clone $q)->count();
        $rows = $q->select('u.id', 'u.username', 'u.email', 'u.active', 'o.created_at', 'tl.code as trust_code', 'tl.name as trust_name', 'ut.expires_at')
            ->orderBy('u.username')->forPage($page, self::PER_PAGE)->get()->all();

        return ['users' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE))];
    }

    /** Give a user a trust level (one site-wide row per user). */
    public function assignTrust(int $userId, int $levelId, ?int $grantedBy, ?string $expiresAt, ?string $notes): void
    {
        DB::table('heritage_user_trust')->updateOrInsert(
            ['user_id' => $userId, 'institution_id' => null],
            ['trust_level_id' => $levelId, 'granted_by' => $grantedBy, 'granted_at' => now(), 'expires_at' => $expiresAt ?: null,
                'notes' => $notes, 'is_active' => 1]
        );
    }

    /** Active embargoes from the one embargo service, in the shape the page reads. */
    public function embargoes(): array
    {
        $svc = app(\AhgExtendedRights\Services\EmbargoService::class);
        $map = fn ($e) => (object) ((array) $e + ['title' => $e->object_title ?? null, 'slug' => $e->object_slug ?? null]);
        $active = $svc->getActiveEmbargoes()->map($map)->all();
        $expiring = $svc->getExpiringEmbargoes(30)->map($map)->all();

        return [
            'embargoData' => ['embargoes' => $active, 'total' => count($active)],
            'expiringEmbargoes' => $expiring,
            'stats' => ['active' => count($active), 'expiring_soon' => count($expiring)],
        ];
    }

    public function liftEmbargo(int $id, int $userId): bool
    {
        return app(\AhgExtendedRights\Services\EmbargoService::class)->liftEmbargo($id, $userId, __('Lifted from Heritage > Embargo Management'));
    }
}
