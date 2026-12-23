<?php

/**
 * LossDamageService - Heratio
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
use AhgCore\Support\I18nFallback;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Loss and damage reports (heratio#1825): what happened, when, who reported
 * it, the objects affected, the police reference, the insurance cover and
 * claim, and the outcome. A damage report keeps its condition check link.
 * A report belongs to the object it was opened on and lists the others it
 * affects; it shows on the page of every one of them.
 */
class LossDamageService
{
    public const TABLE = 'spectrum_loss_damage';

    public const OPEN = 'open';

    public const CLOSED = 'closed';

    public const FIELDS = ['incident_kind', 'incident_date', 'discovered_date', 'reported_by', 'description', 'condition_check_id', 'police_reference', 'insurance_cover_id', 'insurance_claim_reference', 'outcome', 'status', 'closed_date'];

    private const ATTEMPTS = 3;

    public static function kinds(): array
    {
        return DropdownOptions::known('loss_damage_kind', ['damage' => 'Damage', 'loss' => 'Loss', 'theft' => 'Theft']);
    }

    public static function statuses(): array
    {
        return DropdownOptions::known('loss_damage_status', [self::OPEN => 'Open', self::CLOSED => 'Closed']);
    }

    /** Reports that name the object, as its own or as one it affects, newest first. */
    public static function forObject(int $objectId): Collection
    {
        $culture = app()->getLocale();
        $reports = DB::table(self::TABLE.' as r')
            ->leftJoin('spectrum_object_insurance as ins', 'ins.id', '=', 'r.insurance_cover_id')
            ->leftJoin('spectrum_condition_check as cc', 'cc.id', '=', 'r.condition_check_id')
            ->where(fn ($q) => $q->where('r.object_id', $objectId)->orWhereIn('r.id', DB::table('spectrum_loss_damage_object')->where('object_id', $objectId)->select('report_id')))
            ->orderByDesc('r.discovered_date')->orderByDesc('r.id')
            ->get(['r.*', 'ins.policy_number', 'ins.insurer', DB::raw('COALESCE(cc.condition_check_reference, cc.condition_reference) as check_reference')]);
        if ($reports->isEmpty()) {
            return $reports;
        }

        $links = DB::table('spectrum_loss_damage_object as lo')
            ->join('information_object as io', 'io.id', '=', 'lo.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'io.id', $culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->whereIn('lo.report_id', $reports->pluck('id'))
            ->get(['lo.report_id', 'io.id', 'io.identifier', 'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'title')])
            ->groupBy('report_id');
        $owners = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'io.id', $culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->whereIn('io.id', $reports->pluck('object_id')->unique())
            ->get(['io.id', 'io.identifier', 'slug.slug', I18nFallback::col('information_object_i18n', 'title', 'title')])->keyBy('id');

        return $reports->map(function ($r) use ($links, $owners) {
            $r->owner = $owners[$r->object_id] ?? null;
            $r->others = ($links[$r->id] ?? collect())->values();
            $r->identifiers = $r->others->pluck('identifier')->filter()->implode(', ');

            return $r;
        });
    }

    /** A report opened on this object (only there can it be changed). */
    public static function find(int $objectId, int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->where('object_id', $objectId)->first();
    }

    /** id => label of the object's condition checks, for linking a damage report. */
    public static function conditionChecks(int $objectId): array
    {
        return ConservationTreatmentService::conditionChecks($objectId)->mapWithKeys(fn ($c) => [(int) $c->id => $c->label])->all();
    }

    /** id => label of the object's insurance and indemnity covers. */
    public static function covers(int $objectId): array
    {
        return SpectrumInsuranceService::listForObject($objectId)->mapWithKeys(fn ($c) => [(int) $c->id => $c->policy_number.' - '.$c->insurer])->all();
    }

    /**
     * Turn "A1, A2" into object ids. Unknown identifiers are an error.
     *
     * @return int[]
     */
    public static function resolveIdentifiers(?string $list, int $ownObjectId, string $field = 'other_objects'): array
    {
        $wanted = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\n]+/', (string) $list)))));
        if (! $wanted) {
            return [];
        }
        // A record the user may not work on is treated as unknown, so a scoped account learns nothing about it.
        $found = DB::table('information_object')->whereIn('identifier', $wanted)->where('id', '>', 1)->pluck('id', 'identifier')
            ->filter(fn ($id) => \AhgCore\Services\AclService::mayWorkOn((int) $id));
        $missing = array_diff($wanted, $found->keys()->map(fn ($v) => (string) $v)->all());
        if ($missing) {
            throw ValidationException::withMessages([$field => __('No record has the identifier :list.', ['list' => implode(', ', $missing)])]);
        }

        return array_values(array_diff($found->map(fn ($v) => (int) $v)->unique()->all(), [$ownObjectId]));
    }

    /** @return string the report's reference, LD-YYYY-NNNN */
    public static function record(int $objectId, array $data, array $others, int $userId): string
    {
        return DB::transaction(function () use ($objectId, $data, $others, $userId) {
            $stem = 'LD-'.now()->format('Y').'-';
            $last = DB::table(self::TABLE)->where('report_reference', 'like', $stem.'%')->lockForUpdate()
                ->selectRaw('MAX(CAST(SUBSTRING(report_reference, ?) AS UNSIGNED)) AS n', [strlen($stem) + 1])->value('n');
            $reference = $stem.str_pad((string) ((int) $last + 1), 4, '0', STR_PAD_LEFT);
            $row = self::only($data) + ['object_id' => $objectId, 'report_reference' => $reference, 'created_by' => $userId, 'updated_by' => $userId, 'created_at' => now(), 'updated_at' => now()];
            $id = (int) DB::table(self::TABLE)->insertGetId($row);
            self::link($id, $others);
            self::history($objectId, $id, 'report_'.$row['status'], $reference, $userId);
            AuditLog::captureMutation($id, self::TABLE, 'create', ['data' => array_intersect_key($row, array_flip(['object_id', 'report_reference', 'incident_kind', 'discovered_date', 'status'])) + ['other_objects' => $others]]);

            return $reference;
        }, self::ATTEMPTS);
    }

    public static function update(int $objectId, int $id, array $data, array $others, int $userId): ?string
    {
        $before = self::find($objectId, $id);
        if (! $before) {
            return null;
        }
        DB::transaction(function () use ($before, $id, $data, $others, $userId, $objectId) {
            $changes = self::only($data);
            DB::table(self::TABLE)->where('id', $id)->update($changes + ['updated_by' => $userId, 'updated_at' => now()]);
            DB::table('spectrum_loss_damage_object')->where('report_id', $id)->delete();
            self::link($id, $others);
            if (($changes['status'] ?? $before->status) !== $before->status) {
                self::history($objectId, $id, 'report_'.$changes['status'], (string) $before->report_reference, $userId);
            }
            AuditLog::captureMutation($id, self::TABLE, 'update', ['data' => $changes + ['other_objects' => $others]]);
        });

        return (string) $before->report_reference;
    }

    private static function link(int $id, array $others): void
    {
        foreach ($others as $oid) {
            DB::table('spectrum_loss_damage_object')->insertOrIgnore(['report_id' => $id, 'object_id' => $oid]);
        }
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

    private static function history(int $objectId, int $id, string $action, string $description, int $userId): void
    {
        DB::table('spectrum_procedure_history')->insert([
            'object_id' => $objectId, 'procedure_type' => 'loss_damage', 'procedure_id' => $id, 'action' => $action,
            'description' => $description, 'user_id' => $userId, 'created_at' => now(),
        ]);
    }
}
