<?php

/**
 * RightsBatchService - assign rights, apply an embargo or clear rights on many
 * records at once.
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

use Illuminate\Support\Facades\DB;

class RightsBatchService
{
    public function __construct(protected ExtendedRightsService $rights)
    {
    }

    /**
     * Run one batch action over the given records. Ids that are not
     * descriptions are skipped. Without $overwrite a record that already has
     * rights (assign) or an active embargo (embargo) is left as it is.
     *
     * @param  array<int>  $objectIds
     * @return array{processed:int, skipped:int}
     */
    public function run(string $action, array $objectIds, array $opts, bool $overwrite, ?int $userId = null): array
    {
        $valid = DB::table('information_object')->whereIn('id', $objectIds)->where('id', '!=', 1)->pluck('id')->all();
        $result = ['processed' => 0, 'skipped' => count($objectIds) - count($valid)];

        foreach ($valid as $objectId) {
            $done = match ($action) {
                'assign' => $this->assign((int) $objectId, $opts, $overwrite, $userId),
                'embargo' => $this->embargo((int) $objectId, $opts, $overwrite, $userId),
                'clear' => $this->clear((int) $objectId),
                default => false,
            };
            $result[$done ? 'processed' : 'skipped']++;
        }

        return $result;
    }

    private function assign(int $objectId, array $opts, bool $overwrite, ?int $userId): bool
    {
        $existing = DB::table('rights_record')->where('object_id', $objectId)->where('is_primary', 1)->value('id');
        if ($existing && ! $overwrite) {
            return false;
        }
        // Only what the batch form filled in is written; an overwrite keeps the
        // fields the batch screen does not carry (dates, notes, basis).
        $data = array_filter([
            'rights_statement_id' => $opts['rights_statement_id'] ?? null,
            'cc_license_id' => $opts['cc_license_id'] ?? null,
            'copyright_holder_actor_id' => $opts['rights_holder_id'] ?? null,
            'copyright_note' => $opts['copyright_notice'] ?? null,
        ], fn ($v) => $v !== null && $v !== '' && $v !== 0);
        if (! empty($opts['tk_label_ids'])) {
            $data['tk_label_ids'] = (array) $opts['tk_label_ids'];
        }
        if (! $data) {
            return false;
        }

        $existing
            ? $this->rights->updateExtendedRight((int) $existing, $data, $userId)
            : $this->rights->saveExtendedRight($objectId, $data, $userId);

        return true;
    }

    private function embargo(int $objectId, array $opts, bool $overwrite, ?int $userId): bool
    {
        $data = array_filter([
            'embargo_type' => $opts['embargo_type'] ?? null,
            'reason' => $opts['embargo_reason'] ?? null,
            'end_date' => $opts['embargo_end_date'] ?? null,
        ]);
        $active = $this->rights->getEmbargo($objectId);
        if ($active) {
            return $overwrite && $this->rights->updateEmbargo((int) $active->id, $data);
        }
        $this->rights->createEmbargo($data + ['object_id' => $objectId, 'start_date' => date('Y-m-d'), 'created_by' => $userId]);

        return true;
    }

    /** Remove the record's rights records. TK labels and embargoes stay: they are separate decisions. */
    private function clear(int $objectId): bool
    {
        $ids = DB::table('rights_record')->where('object_id', $objectId)->pluck('id');
        foreach ($ids as $id) {
            $this->rights->deleteRightsRecord((int) $id);
        }

        return $ids->isNotEmpty();
    }
}
