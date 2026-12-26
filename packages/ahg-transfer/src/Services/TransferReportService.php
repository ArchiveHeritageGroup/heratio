<?php

/**
 * heratio#1855 - reports: offers by department and status, take-on rate,
 * reasons for not taking on, transfers overdue after selection, receipts with
 * discrepancies.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Services;

use Illuminate\Support\Facades\DB;

class TransferReportService
{
    public function summary(?string $from = null, ?string $to = null): array
    {
        $offers = fn () => DB::table('transfer_offer as o')
            ->when($from, fn ($q) => $q->where('o.submitted_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('o.submitted_at', '<=', $to.' 23:59:59'));

        $lines = $offers()->join('transfer_offer_line as l', 'l.offer_id', '=', 'o.id');

        return [
            'by_body_status' => $offers()->join('transfer_body as b', 'b.id', '=', 'o.body_id')
                ->groupBy('b.name', 'o.status')->orderBy('b.name')->orderBy('o.status')
                ->selectRaw('b.name as body, o.status, COUNT(*) as total')->get()->all(),
            'take_on' => (clone $lines)->join('transfer_body as b', 'b.id', '=', 'o.body_id')->whereNotNull('l.decision')
                ->groupBy('b.name')->orderBy('b.name')
                ->selectRaw("b.name as body, COUNT(*) as decided, SUM(l.decision = 'take') as taken, SUM(l.decision = 'decline') as declined, SUM(l.decision = 'query') as queried")
                ->get()->all(),
            'reasons' => (clone $lines)->where('l.decision', 'decline')->groupBy('l.reason')->orderByRaw('COUNT(*) DESC')
                ->selectRaw('l.reason, COUNT(*) as total')->get()->all(),
            'overdue' => $offers()->join('transfer_body as b', 'b.id', '=', 'o.body_id')
                ->whereIn('o.status', ['decided', 'packaged'])->whereNotNull('o.transfer_due')->where('o.transfer_due', '<', now()->toDateString())
                ->orderBy('o.transfer_due')->select('o.id', 'o.reference', 'o.title', 'o.transfer_due', 'b.name as body')->get()->all(),
            'discrepancies' => $offers()->join('transfer_receipt_issue as i', 'i.offer_id', '=', 'o.id')
                ->groupBy('o.id', 'o.reference')->orderByDesc('o.id')
                ->selectRaw('o.id, o.reference, COUNT(*) as issues, SUM(i.resolved_at IS NULL) as unresolved')->get()->all(),
        ];
    }
}
