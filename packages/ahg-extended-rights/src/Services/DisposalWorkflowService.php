<?php

/**
 * DisposalWorkflowService - Service for Heratio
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

namespace AhgExtendedRights\Services;

use AhgRecordsManage\Services\DisposalClassService;
use AhgRecordsManage\Services\DisposalExecutionService;
use AhgRecordsManage\Services\DisposalWorkflowService as RmWorkflow;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Thin adapter onto the records-management disposal workflow (rm_disposal_action).
 * Ids are rm_disposal_action ids. The sign-offs map onto the records-management
 * steps, and follow that order:
 *
 *   officerSign   -> recommend
 *   executiveSign -> approve      (someone other than the initiator)
 *   legalSign     -> legal clearance (after approval; someone other than the approver)
 *   execute       -> destroy / transfer / retain, from "cleared"
 *
 * The old disposal_action table is RETIRED: no code reads or writes it. Its rows
 * were copied by the migration
 * 2026_12_05_120000_merge_extended_rights_retention_into_records_management.
 */
class DisposalWorkflowService
{
    /** Disposal-class action -> disposal action type. */
    public const ACTION_TYPES = [
        'destroy' => 'destroy', 'transfer_archives' => 'transfer_archives', 'transfer_external' => 'transfer_external',
        'transfer' => 'transfer_archives', 'archive' => 'transfer_archives', 'review' => 'review',
        'retain' => 'retain_permanent', 'retain_permanent' => 'retain_permanent', 'permanent' => 'retain_permanent',
    ];

    public const OPEN_STATUSES = ['pending', 'recommended', 'approved', 'cleared'];

    public function __construct(private RmWorkflow $workflow, private DisposalClassService $classes, private DisposalExecutionService $execution) {}

    public function propose(int $informationObjectId, ?int $userId = null, ?string $notes = null): int
    {
        $assignment = $this->classes->getAssignmentForRecord($informationObjectId);
        if (! $assignment) {
            throw new RuntimeException("No retention assignment for IO {$informationObjectId}");
        }

        $existing = DB::table('rm_disposal_action')
            ->where('information_object_id', $informationObjectId)
            ->whereIn('status', self::OPEN_STATUSES)
            ->value('id');
        if ($existing) {
            return (int) $existing;
        }

        return $this->workflow->initiateDisposal(
            $informationObjectId,
            (int) $assignment->disposal_class_id,
            self::ACTION_TYPES[$assignment->disposal_action] ?? 'review',
            (int) ($userId ?? 0),
            $notes,
        );
    }

    public function officerSign(int $disposalId, int $userId): void
    {
        $this->must($this->workflow->recommend($disposalId, $userId), $disposalId, 'recommended');
    }

    public function executiveSign(int $disposalId, int $userId): void
    {
        $this->must($this->workflow->approve($disposalId, $userId), $disposalId, 'approved');
    }

    public function legalSign(int $disposalId, int $userId): void
    {
        $this->must($this->workflow->clearLegal($disposalId, $userId), $disposalId, 'legally cleared');
    }

    public function reject(int $disposalId, int $userId, string $reason): void
    {
        $this->must($this->workflow->reject($disposalId, $userId, $reason), $disposalId, 'rejected');
        DB::table('rm_disposal_action')->where('id', $disposalId)->update(['rejected_by' => $userId, 'rejected_at' => now()]);
    }

    /** Records management has no "deferred": the proposal is cancelled with the reason and can be raised again. */
    public function defer(int $disposalId, int $userId, string $reason): void
    {
        $this->must($this->workflow->cancel($disposalId, $userId, 'Deferred: '.$reason), $disposalId, 'deferred');
    }

    public function execute(int $disposalId, int $userId, ?string $transferManifestPath = null): void
    {
        $action = DB::table('rm_disposal_action')->where('id', $disposalId)->first();
        if (! $action) {
            throw new RuntimeException("disposal action {$disposalId} not found");
        }
        $result = match ($action->action_type) {
            'destroy' => $this->execution->executeDestroy($disposalId, $userId),
            'transfer_archives', 'transfer_external' => $this->execution->executeTransfer($disposalId, (string) ($action->transfer_destination ?? 'Not specified'), $userId),
            default => $this->execution->executeRetain($disposalId, $userId, 'Retained per disposal policy'),
        };
        if (! ($result['success'] ?? false)) {
            throw new RuntimeException($result['error'] ?? "disposal action {$disposalId} could not be executed");
        }
        if ($transferManifestPath !== null) {
            DB::table('rm_disposal_action')->where('id', $disposalId)->update(['transfer_manifest_path' => $transferManifestPath]);
        }
    }

    private function must(bool $ok, int $disposalId, string $what): void
    {
        if (! $ok) {
            $status = DB::table('rm_disposal_action')->where('id', $disposalId)->value('status');
            throw new RuntimeException(sprintf('disposal action %d could not be %s (status "%s", or the same person signed an earlier step)', $disposalId, $what, $status ?? 'missing'));
        }
    }
}
