<?php

/**
 * DecisionSystemService - register the decision systems that post records.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DecisionSystemService
{
    public function rules(?int $id = null): array
    {
        return [
            'code' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9][a-z0-9._-]*$/', Rule::unique('decision_system', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'operator_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'authority' => ['required', 'string', 'max:5000'],
            'decision_period_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'disposal_class_id' => ['nullable', 'integer', 'exists:rm_disposal_class,id'],
            'information_object_id' => ['nullable', 'integer', 'exists:information_object,id'],
            'api_key_id' => ['nullable', 'integer', 'exists:ahg_api_key,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function all(): array
    {
        return DB::table('decision_system as s')
            ->leftJoin('rm_disposal_class as c', 'c.id', '=', 's.disposal_class_id')
            ->orderBy('s.name')
            ->get(['s.*', 'c.class_ref', 'c.title as class_title'])->all();
    }

    public function find(int $id): ?object
    {
        return DB::table('decision_system')->where('id', $id)->first();
    }

    public function save(array $data, int $userId, ?int $id = null): int
    {
        $row = [
            'code' => $data['code'],
            'name' => $data['name'],
            'operator_name' => $data['operator_name'],
            'description' => $data['description'] ?? null,
            'authority' => $data['authority'],
            'decision_period_days' => (int) $data['decision_period_days'],
            'disposal_class_id' => $data['disposal_class_id'] ?? null,
            'information_object_id' => $data['information_object_id'] ?? null,
            'api_key_id' => $data['api_key_id'] ?? null,
            'is_active' => empty($data['is_active']) ? 0 : 1,
            'updated_at' => now(),
        ];
        if ($id) {
            DB::table('decision_system')->where('id', $id)->update($row);

            return $id;
        }

        return (int) DB::table('decision_system')->insertGetId($row + ['created_by' => $userId, 'created_at' => now()]);
    }

    /** Active disposal classes records managers have set up, for the select list. */
    public function disposalClasses(): array
    {
        return DB::table('rm_disposal_class')->where('is_active', 1)->orderBy('class_ref')
            ->get(['id', 'class_ref', 'title', 'retention_period_years', 'retention_period_months'])->all();
    }

    /** API keys carrying the decision-capture scope, for binding a system to one key. */
    public function captureKeys(): array
    {
        return DB::table('ahg_api_key')->where('is_active', 1)->where('scopes', 'like', '%decision-capture%')
            ->orderBy('name')->get(['id', 'name', 'api_key_prefix'])->all();
    }
}
