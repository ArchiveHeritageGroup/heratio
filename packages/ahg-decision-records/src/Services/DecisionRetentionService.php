<?php

/**
 * DecisionRetentionService - legal holds and disposal of decision records.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Services;

use AhgRecordsManage\Services\Concerns\WritesDisposalAuditLog;
use AhgRecordsManage\Services\LegalHoldGuard;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Retention is set by records managers: a decision system points at a
 * disposal class in records management, and each record's retention date is
 * worked out from it when the decision is captured. A legal hold blocks
 * disposal, as for any record. A hold may sit on one request, on every
 * request of one person, or on a whole system; and a records-management legal
 * hold on the archival series a system's records are filed under (or a file
 * or fonds above it) holds them too.
 *
 * Disposal removes the record's content and keeps its identity, its hash and
 * a signed disposal event in the chain, so the chain still verifies and the
 * disposal itself is evidence.
 */
class DecisionRetentionService
{
    use WritesDisposalAuditLog;

    public function __construct(private DecisionIntegrityService $integrity)
    {
    }

    public function holdRules(): array
    {
        return [
            'scope' => ['required', 'in:request,subject,system'],
            'request_id' => ['nullable', 'required_if:scope,request', 'integer', 'exists:decision_request,id'],
            'subject_ref' => ['nullable', 'required_if:scope,subject', 'string', 'max:191'],
            'system_id' => ['nullable', 'required_if:scope,system', 'integer', 'exists:decision_system,id'],
            'reason' => ['required', 'string', 'max:5000'],
        ];
    }

    public function placeHold(array $data, int $userId): int
    {
        $scope = $data['scope'];

        return (int) DB::table('decision_hold')->insertGetId([
            'request_id' => $scope === 'request' ? (int) $data['request_id'] : null,
            'subject_ref' => $scope === 'subject' ? $data['subject_ref'] : null,
            'system_id' => $scope === 'system' ? (int) $data['system_id'] : null,
            'reason' => $data['reason'],
            'placed_by' => $userId,
            'placed_at' => now(),
            'status' => 'active',
        ]);
    }

    public function releaseHold(int $holdId, int $userId, string $reason): bool
    {
        return DB::table('decision_hold')->where('id', $holdId)->where('status', 'active')->update([
            'status' => 'released', 'released_by' => $userId, 'released_at' => now(), 'release_reason' => $reason,
        ]) > 0;
    }

    /** @return list<object> active holds, newest first */
    public function activeHolds(): array
    {
        return DB::table('decision_hold as h')
            ->leftJoin('decision_request as r', 'r.id', '=', 'h.request_id')
            ->leftJoin('decision_system as s', 's.id', '=', 'h.system_id')
            ->where('h.status', 'active')->orderByDesc('h.placed_at')
            ->get(['h.*', 'r.request_ref', 's.name as system_name'])->all();
    }

    /** A description of the hold blocking this request's records, or null. */
    public function blockingHold(int $requestId): ?string
    {
        $request = DB::table('decision_request')->where('id', $requestId)->first();
        if (! $request) {
            return null;
        }
        $hold = DB::table('decision_hold')->where('status', 'active')
            ->where(fn ($q) => $q->where('request_id', $request->id)
                ->orWhere('subject_ref', $request->subject_ref)
                ->orWhere('system_id', $request->system_id))
            ->orderBy('placed_at')->first();
        if ($hold) {
            return 'decision records legal hold #'.$hold->id.': '.$hold->reason;
        }
        $seriesId = (int) DB::table('decision_system')->where('id', $request->system_id)->value('information_object_id');
        $series = $seriesId ? LegalHoldGuard::activeHoldFor($seriesId) : null;

        return $series ? 'records management legal hold #'.$series->id.' on the series: '.$series->reason : null;
    }

    public function disposeRules(): array
    {
        return ['reason' => ['required', 'string', 'max:5000']];
    }

    /**
     * Dispose of one decision record's content.
     *
     * @throws \RuntimeException when held, not yet due, already disposed or missing
     */
    public function dispose(int $recordId, int $userId, string $reason): void
    {
        DB::transaction(function () use ($recordId, $userId, $reason) {
            $record = DB::table('decision_record')->where('id', $recordId)->lockForUpdate()->first();
            if (! $record) {
                throw new \RuntimeException(__('Decision record not found.'));
            }
            $hold = $this->blockingHold((int) $record->request_id);
            if ($hold !== null) {
                throw new \RuntimeException(__('Disposal refused: the record is under a legal hold (:hold).', ['hold' => $hold]));
            }
            if ($record->disposed_at) {
                throw new \RuntimeException(__('This decision record was already disposed of.'));
            }
            if (! $record->retention_until || Carbon::parse($record->retention_until)->isFuture()) {
                throw new \RuntimeException(__('Disposal refused: the retention period set by the disposal class has not ended.'));
            }

            DB::table('decision_record')->where('id', $recordId)->update([
                'content' => null, 'disposed_at' => now(), 'disposed_by' => $userId,
                'disposal_reason' => $reason, 'updated_at' => now(),
            ]);
            $this->integrity->append('disposal', [
                'record_uuid' => $record->uuid,
                'content_sha256' => $record->content_sha256,
                'disposal_class_id' => $record->disposal_class_id,
            ], (int) $record->request_id, $recordId);
            $this->auditLog($userId, 'decision_record_dispose', 'decision_record', $recordId, 'Decision record '.$record->uuid.' disposed', [
                'content_sha256' => $record->content_sha256, 'reason' => $reason,
            ]);
        });
    }
}
