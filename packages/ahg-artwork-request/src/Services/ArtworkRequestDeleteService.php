<?php

/**
 * Heratio - deleting and withdrawing artwork requests (heratio#1840).
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgArtworkRequest\Services;

use Illuminate\Support\Facades\DB;

class ArtworkRequestDeleteService
{
    /**
     * Why this user may not delete the request, or null when they may (heratio#1840).
     * Administrators may delete any request; a requester may withdraw their own
     * while it still waits for a decision. A request that became a loan, or has
     * works still handed over, is never deleted.
     */
    public static function deleteBlocker(object $request, ?int $userId, bool $isAdmin): ?string
    {
        $ownPending = $userId && (int) $request->requester_user_id === $userId && $request->status === 'submitted';
        if (! $isAdmin && ! $ownPending) {
            return __('Only an administrator, or the requester before a decision, can delete this request.');
        }
        if ($request->loan_id) {
            return __('This request has a loan record. Close or delete the loan instead.');
        }
        $stillOut = DB::table('artwork_request_object')->where('request_id', $request->id)
            ->whereNotNull('issued_at')->whereNull('returned_at')->exists();

        return $stillOut ? __('Works from this request are still handed over. Mark them returned first.') : null;
    }

    /** Delete a request with its works and log, and record it in the audit trail (heratio#1840). */
    public static function delete(object $request): void
    {
        $works = DB::table('artwork_request_object')->where('request_id', $request->id)->count();
        DB::transaction(function () use ($request) {
            DB::table('artwork_request_object')->where('request_id', $request->id)->delete();
            DB::table('artwork_request_log')->where('request_id', $request->id)->delete();
            DB::table('artwork_request')->where('id', $request->id)->delete();
        });
        if (class_exists(\AhgAuditTrail\Services\AuditLogger::class)) {
            app(\AhgAuditTrail\Services\AuditLogger::class)->logDelete('artwork_request', (int) $request->id, [
                'request_number' => $request->request_number, 'status' => $request->status,
                'requester_user_id' => $request->requester_user_id, 'requested_from' => $request->requested_from,
                'requested_to' => $request->requested_to,
            ], ['works' => $works], null, (string) $request->request_number);
        }
    }
}
