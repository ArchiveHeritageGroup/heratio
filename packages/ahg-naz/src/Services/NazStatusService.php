<?php

/**
 * NazStatusService - Service for Heratio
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

namespace AhgNaz\Services;

use AhgCore\Support\DropdownOptions;
use Illuminate\Support\Facades\DB;

/**
 * Status changes made from the NAZ record pages, as PSIS makes them:
 * approving a retention schedule and moving a records transfer through its
 * statuses. Each change is written to the NAZ audit log.
 */
class NazStatusService
{
    /** Transfer statuses, from the Dropdown Manager (PSIS's list when the group is empty). */
    public function transferStatusOptions(): array
    {
        return DropdownOptions::resolve('naz_transfer_status', [
            'proposed' => __('Proposed'), 'scheduled' => __('Scheduled'), 'in_transit' => __('In Transit'),
            'received' => __('Received'), 'accessioned' => __('Accessioned'), 'rejected' => __('Rejected'), 'cancelled' => __('Cancelled'),
        ]);
    }

    /** Approves a schedule; false when it was already approved. */
    public function approveSchedule(object $old, string $approvedBy, ?string $effectiveDate, int $userId): bool
    {
        if ($old->status === 'approved') {
            return false;
        }
        $data = [
            'status' => 'approved',
            'approved_by' => $approvedBy,
            'approval_date' => now()->toDateString(),
            'effective_date' => $effectiveDate ?: now()->toDateString(),
            'updated_at' => now(),
        ];
        DB::table('naz_records_schedule')->where('id', $old->id)->update($data);
        $this->audit('approve', 'records_schedule', (int) $old->id, (array) $old, $data, $userId);

        return true;
    }

    /** Moves a transfer to $status; received and accessioned record when and by whom. */
    public function changeTransferStatus(object $old, string $status, array $input, int $userId): void
    {
        $data = ['status' => $status, 'updated_at' => now()];
        if (in_array($status, ['received', 'accessioned'], true)) {
            $data['actual_date'] = $old->actual_date ?: now()->toDateString();
            $data['received_by'] = $old->received_by ?: $userId;
        }
        if ($status === 'accessioned') {
            $data['accession_number'] = $input['accession_number'] ?? null;
            $data['location_assigned'] = ($input['location_assigned'] ?? null) ?: $old->location_assigned;
        }
        if ($status === 'rejected') {
            $data['rejection_reason'] = $input['rejection_reason'] ?? null;
        }
        DB::table('naz_transfer')->where('id', $old->id)->update($data);
        $this->audit('transfer_'.$status, 'transfer', (int) $old->id, (array) $old, $data, $userId);
    }

    private function audit(string $action, string $entityType, int $entityId, array $old, array $new, int $userId): void
    {
        DB::table('naz_audit_log')->insert([
            'action_type' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'user_id' => $userId ?: null,
            'ip_address' => request()->ip(),
            'old_value' => json_encode($old),
            'new_value' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
