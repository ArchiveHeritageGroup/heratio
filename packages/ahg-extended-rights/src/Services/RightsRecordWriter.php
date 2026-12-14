<?php

/**
 * RightsRecordWriter - the one write path for rights_record and embargo rows.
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

use AhgCore\Support\AuditLog;
use Illuminate\Support\Facades\DB;

/**
 * Every rights form (the full rights editor, the record page's short form, the
 * unified manage form, the batch screen) writes through here, so the column
 * mapping and the "only write what was sent" rule live in one place
 * (RightsFormMapper). An update never moves a record to another object.
 */
class RightsRecordWriter
{
    private string $culture;

    public function __construct(?string $culture = null)
    {
        $this->culture = $culture ?: (app()->getLocale() ?: 'en');
    }

    /**
     * Create ($data['id'] empty, $data['object_id'] set) or update a record.
     * Returns the record id, or 0 when the id to update does not exist.
     */
    public function save(array $data, ?int $userId = null): int
    {
        $id = (int) ($data['id'] ?? 0);
        $existing = $id ? DB::table('rights_record')->where('id', $id)->first() : null;
        if ($id && ! $existing) {
            return 0;
        }
        $objectId = (int) ($existing->object_id ?? $data['object_id']);
        $userId = $userId ?? ($data['created_by'] ?? auth()->id());

        $cols = $this->withHolderName(RightsFormMapper::recordColumns($data, ! $existing));
        $before = $existing ? $this->snapshot($id) : [];
        $now = date('Y-m-d H:i:s');

        if (! $existing && ! array_key_exists('is_primary', $cols)) {
            $cols['is_primary'] = DB::table('rights_record')->where('object_id', $objectId)->where('is_primary', 1)->exists() ? 0 : 1;
        }
        if (! empty($cols['is_primary'])) {
            DB::table('rights_record')->where('object_id', $objectId)->where('is_primary', 1)
                ->where('id', '!=', $id)->update(['is_primary' => 0, 'updated_at' => $now]);
        }

        if ($existing) {
            DB::table('rights_record')->where('id', $id)->update($cols + ['updated_by' => $userId, 'updated_at' => $now]);
        } else {
            $id = (int) DB::table('rights_record')->insertGetId($cols + [
                'object_id' => $objectId, 'created_by' => $userId, 'updated_by' => $userId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $this->saveI18n($id, RightsFormMapper::i18nColumns($data), ! $existing);
        if (array_key_exists('granted_rights', $data)) {
            $this->replaceGrants($id, (array) $data['granted_rights']);
        }
        if (array_key_exists('tk_label_ids', $data)) {
            TkLabelResolver::replace($objectId, (array) $data['tk_label_ids']);
        }

        $existing
            ? AuditLog::captureEdit($id, 'rights_record', $before, $this->snapshot($id))
            : AuditLog::captureCreate($id, 'rights_record', $this->snapshot($id));

        return $id;
    }

    public function createEmbargo(array $data): int
    {
        $cols = RightsFormMapper::embargoColumns($data, true);
        $now = now();

        return (int) DB::table('embargo')->insertGetId($cols + [
            'object_id' => (int) $data['object_id'],
            // A start date still to come waits as pending; EmbargoScope enforces it from that day.
            'status' => $cols['start_date'] > date('Y-m-d') ? 'pending' : 'active',
            'is_active' => 1,
            'created_by' => $data['created_by'] ?? auth()->id(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /** Update only the embargo fields the caller sent. */
    public function updateEmbargo(int $id, array $data): void
    {
        DB::table('embargo')->where('id', $id)
            ->update(RightsFormMapper::embargoColumns($data, false) + ['updated_at' => now()]);
    }

    /** A holder picked from the authority list also fills the holder name. */
    private function withHolderName(array $cols): array
    {
        if (! empty($cols['copyright_holder_actor_id']) && empty($cols['copyright_holder'])) {
            $cols['copyright_holder'] = DB::table('actor_i18n')->where('id', $cols['copyright_holder_actor_id'])
                ->orderByRaw('culture = ? desc', [$this->culture])->value('authorized_form_of_name');
        }

        return $cols;
    }

    private function saveI18n(int $id, array $i18n, bool $isCreate): void
    {
        if (! $isCreate && ! $i18n) {
            return;
        }
        if ($isCreate) {
            $i18n += ['rights_note' => null, 'restriction_note' => null];
        }
        DB::table('rights_record_i18n')->updateOrInsert(['id' => $id, 'culture' => $this->culture], $i18n);
    }

    private function replaceGrants(int $recordId, array $grants): void
    {
        $old = DB::table('rights_grant')->where('rights_record_id', $recordId)->pluck('id');
        DB::table('rights_grant_i18n')->whereIn('id', $old)->delete();
        DB::table('rights_grant')->where('rights_record_id', $recordId)->delete();

        foreach ($grants as $g) {
            if (empty($g['act'])) {
                continue;
            }
            $gid = DB::table('rights_grant')->insertGetId([
                'rights_record_id' => $recordId,
                'act' => $g['act'],
                'restriction' => ($g['restriction'] ?? null) ?: 'allow',
                'start_date' => ($g['start_date'] ?? null) ?: null,
                'end_date' => ($g['end_date'] ?? null) ?: null,
                'condition_type' => ($g['condition_type'] ?? null) ?: null,
                'condition_value' => ($g['condition_value'] ?? null) ?: null,
                'created_at' => now(),
            ]);
            $note = $g['restriction_note'] ?? $g['restriction_reason'] ?? null;
            if ($note !== null && $note !== '') {
                DB::table('rights_grant_i18n')->insert(['id' => $gid, 'culture' => $this->culture, 'restriction_note' => $note]);
            }
        }
    }

    private function snapshot(int $id): array
    {
        $row = (array) (DB::table('rights_record')->where('id', $id)->first() ?? []);
        unset($row['id'], $row['created_at'], $row['updated_at'], $row['created_by'], $row['updated_by']);
        $i18n = (array) (DB::table('rights_record_i18n')->where('id', $id)->where('culture', $this->culture)
            ->first(['rights_note', 'restriction_note']) ?? []);

        return $row + $i18n;
    }
}
