<?php

/**
 * heratio#1855 - lines not taken on go back to the department's disposal
 * process, so nothing is left without a decision.
 *
 * A line that names the department's record (information_object_id) gets a
 * pending "review" disposal action in records management: the department
 * then retains or destroys it under its disposal authority. A line from an
 * outside system carries the return in the decision document instead. A
 * record under legal hold cannot be put forward; the line keeps the reason.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Services;

use Illuminate\Support\Facades\DB;

class TransferDisposalReturn
{
    /** @param array<int,object> $lines */
    public function returnLines(object $offer, array $lines, ?int $userId): void
    {
        $reasons = DB::table('ahg_dropdown')->where('taxonomy', 'accession_offer_reason')->pluck('label', 'code')->all();
        foreach ($lines as $line) {
            if ($line->disposal_action_id) {
                continue;
            }
            $why = __('Not taken on by the archive in transfer offer :ref (line :n): :reason', [
                'ref' => $offer->reference, 'n' => $line->line_no,
                'reason' => trim(($reasons[$line->reason] ?? $line->reason).($line->reason_note ? ' - '.$line->reason_note : '')),
            ]);
            $update = ['updated_at' => now()];
            if ($line->information_object_id && class_exists(\AhgRecordsManage\Services\DisposalWorkflowService::class)) {
                try {
                    $update['disposal_action_id'] = app(\AhgRecordsManage\Services\DisposalWorkflowService::class)
                        ->initiateDisposal((int) $line->information_object_id, (int) $line->disposal_class_id, 'review', (int) $userId, $why);
                    $update['return_note'] = __('Returned to the disposal queue for review.');
                } catch (\RuntimeException $e) {
                    $update['return_note'] = $e->getMessage();
                }
            } else {
                $update['return_note'] = __('Returned to the department in the decision document.');
            }
            DB::table('transfer_offer_line')->where('id', $line->id)->update($update);
        }
    }
}
