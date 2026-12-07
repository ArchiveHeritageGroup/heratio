<?php

/*
 * Artwork placements (#1459): what is out, handing works over and getting them
 * back, and ending placements whose loan was returned or closed.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgArtworkRequest\Services;

use AhgArtworkRequest\Services\ArtworkRequestService as Requests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ArtworkPlacementService
{
    /** ahg_loan statuses that mean the work has come back. */
    public const RETURNED_LOAN_STATUSES = ['returned', 'closed'];

    /**
     * Mark approved works as handed over (issued). $workIds limits it to some
     * artwork_request_object rows; empty means every approved work.
     *
     * @return int how many works were marked
     */
    public static function issueWorks(int $requestId, array $workIds = [], ?int $actorId = null): int
    {
        $request = Requests::get($requestId);

        if (! $request || ! in_array($request->status, ['approved', 'fulfilled'], true)) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $query = DB::table('artwork_request_object')
            ->where('request_id', $requestId)
            ->where('status', 'approved');

        if ($workIds) {
            $query->whereIn('id', array_map('intval', $workIds));
        }

        $rows = $query->get(['id', 'object_title', 'information_object_id']);

        foreach ($rows as $row) {
            DB::table('artwork_request_object')->where('id', $row->id)
                ->update(['status' => 'issued', 'issued_at' => $now, 'updated_at' => $now]);
        }

        if ($rows->isNotEmpty()) {
            Requests::log($requestId, 'issued', null, 'Handed over: '.self::titles($rows), $actorId);
        }

        return $rows->count();
    }

    /**
     * Mark works as back with the gallery. Ends the placement for those works:
     * they leave the placements list, stop getting reminders and no longer
     * clash. The linked loan's own row for the work is marked returned too, so
     * the loan stops blocking the work. When nothing on the request is still
     * out, the request itself becomes 'returned'.
     *
     * @return int how many works were marked
     */
    public static function returnWorks(int $requestId, array $workIds = [], ?int $actorId = null, ?string $detail = null): int
    {
        $request = Requests::get($requestId);

        if (! $request) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $query = DB::table('artwork_request_object')
            ->where('request_id', $requestId)
            ->whereIn('status', ['approved', 'issued']);

        if ($workIds) {
            $query->whereIn('id', array_map('intval', $workIds));
        }

        $rows = $query->get(['id', 'object_title', 'information_object_id']);

        foreach ($rows as $row) {
            DB::table('artwork_request_object')->where('id', $row->id)
                ->update(['status' => 'returned', 'returned_at' => $now, 'updated_at' => $now]);

            if ($request->loan_id && Requests::hasTable('ahg_loan_object')) {
                DB::table('ahg_loan_object')
                    ->where('loan_id', $request->loan_id)
                    ->where('information_object_id', $row->information_object_id)
                    ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'returned'))
                    ->update(['status' => 'returned', 'returned_date' => date('Y-m-d'), 'updated_at' => $now]);
            }
        }

        if ($rows->isNotEmpty()) {
            Requests::log($requestId, 'returned', null, $detail ?: 'Back with the gallery: '.self::titles($rows), $actorId);
            self::closeIfAllBack($requestId);
        }

        return $rows->count();
    }

    /**
     * Placements whose loan has been returned or closed on the loan record
     * (or whose work the loan marks as returned) are ended here too. Runs at
     * read time - placements list, reminders, clash check, request page - so
     * nothing has to listen to ahg-loan. Idempotent and cheap: it only looks
     * at works still out on a request that has a loan.
     *
     * @return int how many works were ended
     */
    public static function syncReturnsFromLoans(): int
    {
        if (! Requests::hasTable('ahg_loan') || ! Requests::hasTable('ahg_loan_object')) {
            return 0;
        }

        try {
            $rows = DB::table('artwork_request_object as aro')
                ->join('artwork_request as ar', 'ar.id', '=', 'aro.request_id')
                ->join('ahg_loan as l', 'l.id', '=', 'ar.loan_id')
                ->leftJoin('ahg_loan_object as lo', function ($j) {
                    $j->on('lo.loan_id', '=', 'l.id')->on('lo.information_object_id', '=', 'aro.information_object_id');
                })
                ->whereIn('aro.status', ['approved', 'issued'])
                ->where(fn ($q) => $q->whereIn('l.status', self::RETURNED_LOAN_STATUSES)->orWhere('lo.status', 'returned'))
                ->select('aro.id', 'aro.request_id', 'aro.object_title', 'l.loan_number', 'l.return_date', 'lo.returned_date')
                ->get();
        } catch (\Throwable $e) {
            return 0;
        }

        $byRequest = [];

        foreach ($rows as $row) {
            $when = $row->returned_date ?: $row->return_date;
            DB::table('artwork_request_object')->where('id', $row->id)->update([
                'status' => 'returned',
                'returned_at' => $when ? $when.' 00:00:00' : date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $byRequest[$row->request_id][] = $row;
        }

        foreach ($byRequest as $requestId => $works) {
            Requests::log((int) $requestId, 'returned', null,
                'Returned on loan '.$works[0]->loan_number.': '.self::titles(collect($works)));
            self::closeIfAllBack((int) $requestId);
        }

        return $rows->count();
    }

    /** When nothing on a request is still out, the request is returned. */
    public static function closeIfAllBack(int $requestId): void
    {
        $stillOut = DB::table('artwork_request_object')
            ->where('request_id', $requestId)
            ->whereIn('status', ['approved', 'issued'])
            ->exists();

        if (! $stillOut) {
            DB::table('artwork_request')
                ->where('id', $requestId)
                ->whereIn('status', ['approved', 'fulfilled'])
                ->update(['status' => 'returned', 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }

    protected static function titles($rows): string
    {
        return collect($rows)->map(fn ($w) => $w->object_title ?: '#'.($w->information_object_id ?? $w->id))->implode(', ');
    }

    /**
     * What is out, and what is late.
     */
    public static function placements(bool $overdueOnly = false): array
    {
        self::syncReturnsFromLoans();

        $query = DB::table('artwork_request_object as aro')
            ->join('artwork_request as ar', 'ar.id', '=', 'aro.request_id')
            ->whereIn('aro.status', ['approved', 'issued'])
            ->whereIn('ar.status', ['approved', 'fulfilled']);

        if ($overdueOnly) {
            $query->where('ar.requested_to', '<', date('Y-m-d'));
        }

        return $query->select(
            'aro.id', 'aro.object_title', 'aro.object_identifier', 'aro.status', 'aro.issued_at',
            'ar.id as request_id', 'ar.request_number', 'ar.requester_name', 'ar.department',
            'ar.placement_building', 'ar.placement_room', 'ar.placement_occupant',
            'ar.requested_from', 'ar.requested_to'
        )->orderBy('ar.requested_to')->get()->all();
    }
}
