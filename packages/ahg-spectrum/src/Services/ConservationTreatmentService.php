<?php

/**
 * ConservationTreatmentService - Heratio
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

namespace AhgSpectrum\Services;

use AhgCore\Support\AuditLog;
use AhgCore\Support\DropdownOptions;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Conservation treatments of an object (heratio#1823): proposed, carried out
 * and completed, each optionally linked to the condition check whose
 * recommendation started it. Backed by spectrum_conservation; the treatment's
 * own status is kept in its workflow_state column.
 */
class ConservationTreatmentService
{
    public const TABLE = 'spectrum_conservation';

    public const PROPOSED = 'proposed';

    public const IN_PROGRESS = 'in_progress';

    public const COMPLETED = 'completed';

    /** Fields a person fills in on the form. */
    public const FIELDS = [
        'workflow_state', 'treatment_type', 'condition_check_id', 'treatment_date', 'treatment_end_date', 'conservator_name', 'conservator_organization',
        'condition_before', 'treatment_proposal', 'treatment_performed', 'materials_used', 'condition_after', 'recommendations',
        'next_treatment_date', 'treatment_cost', 'cost_currency', 'report_reference', 'treatment_note',
    ];

    /** Two saves taking the next number can deadlock; the loser simply runs again. */
    private const ATTEMPTS = 3;

    // ---------- Vocabularies (Dropdown Manager) -----------------------

    /** The three statuses drive the form and the workflow steps, so only their labels are editable. */
    public static function statuses(): array
    {
        return DropdownOptions::known('conservation_treatment_status', [self::PROPOSED => 'Proposed', self::IN_PROGRESS => 'In progress', self::COMPLETED => 'Completed']);
    }

    public static function types(): array
    {
        return DropdownOptions::resolve('conservation_treatment_type', ['cleaning' => 'Cleaning', 'stabilisation' => 'Stabilisation', 'consolidation' => 'Consolidation', 'repair' => 'Repair', 'restoration' => 'Restoration', 'preventive' => 'Preventive care', 'other' => 'Other']);
    }

    /** The workflow action a save carries out: proposing, or the treatment itself. */
    public static function action(string $status): string
    {
        return $status === self::PROPOSED ? 'propose' : 'treat';
    }

    // ---------- Read --------------------------------------------------

    /** Every treatment of the object, newest first, with its condition check reference. */
    public static function listForObject(int $objectId): Collection
    {
        if (! Schema::hasTable(self::TABLE)) {
            return collect();
        }

        return DB::table(self::TABLE.' as t')
            ->leftJoin('spectrum_condition_check as cc', 'cc.id', '=', 't.condition_check_id')
            ->where('t.object_id', $objectId)
            ->orderByDesc('t.treatment_date')->orderByDesc('t.id')
            ->get(['t.*', DB::raw('COALESCE(cc.condition_check_reference, cc.condition_reference) as check_reference'), 'cc.check_date']);
    }

    public static function find(int $objectId, int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->where('object_id', $objectId)->first();
    }

    /**
     * Condition checks of the object, newest first, with what they recommend
     * and whether a treatment already follows from them.
     */
    public static function conditionChecks(int $objectId): Collection
    {
        if (! Schema::hasTable('spectrum_condition_check')) {
            return collect();
        }
        $linked = DB::table(self::TABLE)->where('object_id', $objectId)->whereNotNull('condition_check_id')->pluck('condition_check_id')->map(fn ($v) => (int) $v)->all();

        return DB::table('spectrum_condition_check')->where('object_id', $objectId)
            ->orderByDesc('check_date')->orderByDesc('id')
            ->get(['id', 'check_date', 'overall_condition', 'condition_rating', 'condition_note', 'condition_description', 'recommended_treatment', 'recommendations', 'treatment_priority', DB::raw('COALESCE(condition_check_reference, condition_reference) as reference')])
            ->map(function ($c) use ($linked) {
                $c->recommendation = trim((string) ($c->recommended_treatment ?: $c->recommendations));
                $c->has_treatment = in_array((int) $c->id, $linked, true);
                $c->label = trim(($c->reference ?: '#'.$c->id).' - '.substr((string) $c->check_date, 0, 10), ' -');

                return $c;
            });
    }

    /** What a new treatment starts from when it follows a condition check. */
    public static function prefillFromCheck(int $objectId, int $checkId): array
    {
        $c = self::conditionChecks($objectId)->firstWhere('id', $checkId);
        if (! $c) {
            return [];
        }
        $before = trim(implode("\n", array_filter([$c->overall_condition ?: $c->condition_rating, $c->condition_note ?: $c->condition_description])));

        return ['condition_check_id' => $c->id, 'condition_before' => $before ?: null, 'treatment_proposal' => $c->recommendation ?: null];
    }

    // ---------- Write -------------------------------------------------

    /** @return string the new treatment's reference, CT-YYYY-NNNN */
    public static function record(int $objectId, array $data, int $userId): string
    {
        return DB::transaction(function () use ($objectId, $data, $userId) {
            $reference = self::nextReference();
            $row = self::only($data) + [
                'object_id' => $objectId, 'conservation_reference' => $reference,
                'created_by' => $userId, 'updated_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ];
            $id = (int) DB::table(self::TABLE)->insertGetId($row);
            self::history($objectId, $id, 'treatment_'.$row['workflow_state'], $reference, $userId);
            AuditLog::captureMutation($id, self::TABLE, 'create', ['data' => array_intersect_key($row, array_flip(['object_id', 'conservation_reference', 'workflow_state', 'treatment_type', 'condition_check_id', 'treatment_date', 'conservator_name']))]);

            return $reference;
        }, self::ATTEMPTS);
    }

    /** Change a treatment of this object. Returns its reference, or null when it is not the object's. */
    public static function update(int $objectId, int $id, array $data, int $userId): ?string
    {
        $before = self::find($objectId, $id);
        if (! $before) {
            return null;
        }
        $changes = self::only($data);
        DB::table(self::TABLE)->where('id', $id)->update($changes + ['updated_by' => $userId, 'updated_at' => now()]);
        if (($changes['workflow_state'] ?? $before->workflow_state) !== $before->workflow_state) {
            self::history($objectId, $id, 'treatment_'.$changes['workflow_state'], (string) $before->conservation_reference, $userId);
        }
        AuditLog::captureMutation($id, self::TABLE, 'update', ['data' => $changes]);

        return (string) $before->conservation_reference;
    }

    private static function only(array $data): array
    {
        $out = array_intersect_key($data, array_flip(self::FIELDS));
        foreach ($out as $k => $v) {
            if ($v === '') {
                $out[$k] = null;
            }
        }

        return $out;
    }

    private static function nextReference(): string
    {
        $stem = 'CT-'.now()->format('Y').'-';
        $last = DB::table(self::TABLE)->where('conservation_reference', 'like', $stem.'%')->lockForUpdate()
            ->selectRaw('MAX(CAST(SUBSTRING(conservation_reference, ?) AS UNSIGNED)) AS n', [strlen($stem) + 1])->value('n');

        return $stem.str_pad((string) ((int) $last + 1), 4, '0', STR_PAD_LEFT);
    }

    private static function history(int $objectId, int $id, string $action, string $description, int $userId): void
    {
        DB::table('spectrum_procedure_history')->insert([
            'object_id' => $objectId, 'procedure_type' => 'conservation', 'procedure_id' => $id, 'action' => $action,
            'description' => $description, 'user_id' => $userId, 'created_at' => now(),
        ]);
    }
}
