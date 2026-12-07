<?php

/*
 * Artwork placement clashes (#1459): is a work free over a date range, and how
 * a clash is shown to people who may not see who else asked.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgArtworkRequest\Services;

use AhgArtworkRequest\Services\ArtworkRequestService as Requests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ArtworkClashService
{
    /**
     * ahg_loan statuses after which a loan no longer holds the work. Loans use
     * the workflow in AhgLoan\Services\LoanService::STATUS_TRANSITIONS; there
     * is no 'completed' status there.
     */
    public const FINISHED_LOAN_STATUSES = ['returned', 'closed', 'rejected', 'cancelled'];
    /** Start of a stored clash note segment that names another requester. */
    private const REQUEST_CLASH_PREFIX = 'Requested by ';
    /** What everyone but reviewers sees for another person's request. */
    public const REQUEST_CLASH_SAFE = 'Already asked for by someone else for these dates';

    /**
     * Whether this user may see who else asked for a work: reviewers (the
     * update permission, which administrators have) and active approvers.
     */
    public static function seesRequesterDetail(?int $userId): bool
    {
        if (! $userId) {
            return false;
        }

        return \AhgCore\Services\AclService::hasPermission($userId, 'update')
            || DB::table('artwork_request_approver')->where('user_id', $userId)->where('active', 1)->exists();
    }

    /**
     * Clashes with the other requests' names and numbers taken out, for people
     * who may not see them. Loans and exhibitions are institutional and stay.
     */
    public static function redactConflicts(array $conflicts): array
    {
        foreach ($conflicts as &$c) {
            if ('request' === ($c['source'] ?? null)) {
                $c['who'] = null;
                $c['reference'] = null;
                $c['detail'] = self::REQUEST_CLASH_SAFE;
            }
        }
        unset($c);

        return $conflicts;
    }

    /**
     * A stored clash note as this viewer may see it. Notes are stored in full
     * (reviewers need to know who else asked); for anyone else each "Requested
     * by ..." part is replaced, which also covers notes stored before this
     * change.
     */
    public static function conflictNoteFor(?string $note, bool $full): ?string
    {
        if (null === $note || '' === $note || $full) {
            return $note;
        }

        $parts = array_map(
            static fn ($p) => str_starts_with(ltrim($p), self::REQUEST_CLASH_PREFIX) ? self::REQUEST_CLASH_SAFE : $p,
            explode('; ', $note)
        );

        return implode('; ', array_values(array_unique($parts)));
    }

    /**
     * Availability for one work over a date range.
     *
     * Three sources have to agree before a work is free: other placement
     * requests, institutional loans (ahg-loan), and exhibition commitments
     * (ahg-exhibition). The last two are checked only when their tables exist,
     * so a site without those packages still gets a useful answer. Returns a
     * list of clashes, empty when the work is free. Never throws on a missing
     * optional table.
     */
    public static function findConflicts(int $objectId, string $from, string $to, ?int $ignoreRequestId = null): array
    {
        $conflicts = [];

        // A work handed back through its loan is free again: bring the
        // placement rows up to date before reading them.
        ArtworkPlacementService::syncReturnsFromLoans();

        // Other placement requests, live ones only.
        $query = DB::table('artwork_request_object as aro')
            ->join('artwork_request as ar', 'ar.id', '=', 'aro.request_id')
            ->where('aro.information_object_id', $objectId)
            ->whereIn('ar.status', ['submitted', 'approved', 'fulfilled'])
            ->whereIn('aro.status', ['requested', 'approved', 'issued'])
            ->where('ar.requested_from', '<=', $to)
            ->where('ar.requested_to', '>=', $from);

        if ($ignoreRequestId) {
            $query->where('ar.id', '!=', $ignoreRequestId);
        }

        foreach ($query->select('ar.id', 'ar.request_number', 'ar.requester_name', 'ar.requested_from', 'ar.requested_to', 'ar.status')->get() as $row) {
            $conflicts[] = [
                'source' => 'request',
                'reference' => $row->request_number,
                'who' => $row->requester_name,
                'from' => $row->requested_from,
                'to' => $row->requested_to,
                'detail' => sprintf(self::REQUEST_CLASH_PREFIX.'%s (%s)', $row->requester_name ?: 'unknown', $row->status),
            ];
        }

        // Institutional loans, when ahg-loan is installed.
        if (Requests::hasTable('ahg_loan_object') && Requests::hasTable('ahg_loan')) {
            $loans = DB::table('ahg_loan_object as lo')
                ->join('ahg_loan as l', 'l.id', '=', 'lo.loan_id')
                ->where('lo.information_object_id', $objectId)
                // The loan statuses that mean the work is back or never left
                // (LoanService::STATUS_TRANSITIONS), and a work the loan itself
                // records as returned.
                ->whereNotIn('l.status', self::FINISHED_LOAN_STATUSES)
                ->where(fn ($q) => $q->whereNull('lo.status')->orWhere('lo.status', '!=', 'returned'))
                ->where('l.start_date', '<=', $to)
                ->where('l.end_date', '>=', $from)
                ->select('l.loan_number', 'l.partner_institution', 'l.start_date', 'l.end_date')
                ->get();

            foreach ($loans as $row) {
                $conflicts[] = [
                    'source' => 'loan',
                    'reference' => $row->loan_number,
                    'who' => $row->partner_institution,
                    'from' => $row->start_date,
                    'to' => $row->end_date,
                    'detail' => 'On loan to '.$row->partner_institution,
                ];
            }
        }

        // Exhibition commitments, when ahg-exhibition is installed. Heratio's
        // exhibition table dates its run with opening_date / closing_date.
        if (Requests::hasTable('exhibition_object') && Requests::hasTable('exhibition')) {
            $shows = DB::table('exhibition_object as eo')
                ->join('exhibition as e', 'e.id', '=', 'eo.exhibition_id')
                ->where('eo.information_object_id', $objectId)
                ->whereNotNull('e.opening_date')
                ->whereNotNull('e.closing_date')
                ->where('e.opening_date', '<=', $to)
                ->where('e.closing_date', '>=', $from)
                // A work taken off an exhibition (soft removal) is not committed.
                ->tap(function ($q) {
                    if (class_exists(\AhgExhibition\Services\ExhibitionService::class)
                        && method_exists(\AhgExhibition\Services\ExhibitionService::class, 'onlyCurrent')) {
                        \AhgExhibition\Services\ExhibitionService::onlyCurrent($q, 'eo');
                    } elseif (Schema::hasColumn('exhibition_object', 'withdrawn_at')) {
                        $q->whereNull('eo.withdrawn_at');
                    }
                })
                ->select('e.title', 'e.opening_date', 'e.closing_date')
                ->get();

            foreach ($shows as $row) {
                $conflicts[] = [
                    'source' => 'exhibition',
                    'reference' => $row->title,
                    'who' => $row->title,
                    'from' => $row->opening_date,
                    'to' => $row->closing_date,
                    'detail' => 'Committed to exhibition: '.$row->title,
                ];
            }
        }

        return $conflicts;
    }
}
