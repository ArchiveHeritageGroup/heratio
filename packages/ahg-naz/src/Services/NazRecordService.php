<?php

/**
 * NazRecordService - register numbers and settings for the NAZ forms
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

use Illuminate\Support\Facades\DB;

class NazRecordService
{
    /** The settings the configuration page edits, with their validation rules. */
    public const CONFIG_RULES = [
        'closure_period_years' => 'nullable|integer|min:0|max:200',
        'foreign_permit_fee_usd' => 'nullable|numeric|min:0',
        'local_permit_fee_usd' => 'nullable|numeric|min:0',
        'permit_validity_months' => 'nullable|integer|min:1|max:120',
        'transfer_reminder_months' => 'nullable|integer|min:0|max:120',
        'naz_repository_name' => 'nullable|string|max:255',
        'director_name' => 'nullable|string|max:255',
        'naz_email' => 'nullable|email|max:255',
        'naz_phone' => 'nullable|string|max:50',
    ];

    /**
     * Give a new schedule, permit or transfer its number when the form left it
     * blank: PREFIX-YEAR-NNNN, the numbering the registers have always used.
     */
    public static function withNumber(array $data, string $table, string $column, string $prefix): array
    {
        if (! empty($data[$column])) {
            return $data;
        }
        $stem = sprintf('%s-%s-', $prefix, date('Y'));
        $last = DB::table($table)->where($column, 'like', $stem.'%')->orderByDesc($column)->value($column);
        $data[$column] = $stem.sprintf('%04d', $last ? ((int) substr($last, strlen($stem))) + 1 : 1);

        return $data;
    }

    /**
     * Save the submitted settings. Returns the ones that changed, as
     * [key => ['id' => row id, 'old' => old value, 'new' => new value]],
     * for the audit log.
     */
    public static function saveConfig(array $values): array
    {
        $changed = [];
        foreach ($values as $key => $val) {
            $val = $val === null ? null : (string) $val;
            $row = DB::table('naz_config')->where('config_key', $key)->first();
            DB::table('naz_config')->updateOrInsert(['config_key' => $key], ['config_value' => $val, 'updated_at' => now()]);
            if (($row->config_value ?? null) !== $val) {
                $id = $row->id ?? DB::table('naz_config')->where('config_key', $key)->value('id');
                $changed[$key] = ['id' => (int) $id, 'old' => $row->config_value ?? null, 'new' => $val];
            }
        }

        return $changed;
    }
}
