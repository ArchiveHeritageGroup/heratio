<?php

/*
 * Artwork request approver settings: who decides requests, per department or
 * the general queue. Moved out of ArtworkRequestService (audit H-26), which
 * keeps one-line delegates so callers are unchanged.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgArtworkRequest\Services;

use Illuminate\Support\Facades\DB;

class ArtworkApproverService
{
    public static function approvers(): array
    {
        return DB::table('artwork_request_approver as ara')
            ->join('user as u', 'ara.user_id', '=', 'u.id')
            ->select('ara.id', 'ara.user_id', 'ara.department', 'ara.email_notifications',
                'ara.active', 'ara.created_at', 'u.username', 'u.email')
            ->orderByDesc('ara.active')
            ->orderBy('u.username')
            ->get()
            ->all();
    }

    /**
     * Add an approver, identified by username or email. Returns null when no such
     * user exists, so the screen can say which of the two things went wrong.
     */
    public static function addApprover(string $userRef, ?string $department, bool $emailNotifications = true): ?int
    {
        $userRef = trim($userRef);

        if ('' === $userRef) {
            return null;
        }

        $user = DB::table('user')
            ->where('username', $userRef)
            ->orWhere('email', $userRef)
            ->select('id')
            ->first();

        if (! $user) {
            return null;
        }

        $department = ('' === trim((string) $department)) ? null : trim((string) $department);

        // The unique key is (user_id, department), and NULL never equals NULL in
        // MySQL, so the general queue would take the same person twice if this
        // relied on the constraint alone.
        $existing = DB::table('artwork_request_approver')
            ->where('user_id', $user->id)
            ->when(null === $department,
                static fn ($q) => $q->whereNull('department'),
                static fn ($q) => $q->where('department', $department))
            ->first();

        if ($existing) {
            DB::table('artwork_request_approver')
                ->where('id', $existing->id)
                ->update(['active' => 1, 'email_notifications' => $emailNotifications ? 1 : 0]);

            return (int) $existing->id;
        }

        return (int) DB::table('artwork_request_approver')->insertGetId([
            'user_id' => (int) $user->id,
            'department' => $department,
            'email_notifications' => $emailNotifications ? 1 : 0,
            'active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function setApproverActive(int $approverId, bool $active): void
    {
        DB::table('artwork_request_approver')
            ->where('id', $approverId)
            ->update(['active' => $active ? 1 : 0]);
    }

    public static function setApproverNotifications(int $approverId, bool $on): void
    {
        DB::table('artwork_request_approver')
            ->where('id', $approverId)
            ->update(['email_notifications' => $on ? 1 : 0]);
    }

    public static function removeApprover(int $approverId): void
    {
        DB::table('artwork_request_approver')->where('id', $approverId)->delete();
    }

    public static function candidateUsers(int $limit = 500): array
    {
        return DB::table('user')
            ->whereNotNull('username')
            ->select('id', 'username', 'email')
            ->orderBy('username')
            ->limit($limit)
            ->get()
            ->all();
    }
}
