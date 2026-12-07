<?php

/**
 * TkLabelResolver - translate the rights forms' TK/BC label picks into the
 * ICIP label vocabulary the protocol layer enforces against.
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

use AhgCore\Services\IcipLabelAssignmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The forms offer the 19 legacy rights_tk_label rows; assignments live in
 * icip_tk_label against icip_tk_label_type. Matching the two by code alone was
 * wrong twice over:
 *
 *  - two codes point at a DIFFERENT label: legacy TK-CV is "TK Culturally
 *    Sensitive" but ICIP tk_cv is "TK Community Voice"; legacy TK-SS is
 *    "TK Secret/Sacred" but ICIP tk_ss is "TK Seasonal";
 *  - four had no ICIP code at all (TK-C, TK-SR, TK-NV, BC-CB) and were
 *    dropped without a word.
 *
 * So the label NAME decides first (an exact match), then the code, but only
 * when that ICIP type is not another legacy label's name match. A legacy label
 * with no ICIP type at all gets one made from its own code, name and
 * description (marked as not from Local Contexts), so a tick is never lost.
 */
class TkLabelResolver
{
    /** @var array<int, int>|null legacy id => icip type id, per request */
    private static ?array $map = null;


    /**
     * @param  array<int|string>  $legacyIds
     * @return array<int, int> legacy id => icip type id
     */
    public static function typeIds(array $legacyIds, bool $create = false): array
    {
        $ids = array_map('intval', $legacyIds);
        $found = array_intersect_key(self::map(), array_flip($ids));
        $missing = array_diff($ids, array_keys($found));
        if ($create && $missing) {
            // Only a label actually ticked gets a type made for it.
            self::$map = null;
            $found += array_intersect_key(self::map($missing), array_flip($ids));
        }

        return $found;
    }

    /**
     * Replace an object's labels with the given legacy-id set. Only labels the
     * form can show are removed; one set in the ICIP module that has no
     * legacy counterpart (TK Women General, say) is kept.
     */
    public static function replace(int $objectId, array $legacyIds): int
    {
        if (! $objectId || ! Schema::hasTable('icip_tk_label')) {
            return 0;
        }
        $keep = array_values(self::typeIds($legacyIds, true));
        DB::table('icip_tk_label')->where('information_object_id', $objectId)
            ->whereIn('label_type_id', array_values(self::map()) ?: [0])
            ->whereNotIn('label_type_id', $keep ?: [0])
            ->delete();

        return IcipLabelAssignmentService::applyTypeIds($objectId, $keep);
    }

    /** Remove one assignment by its ICIP type id (what the admin assignment list posts). */
    public static function removeType(int $objectId, int $typeId): bool
    {
        return DB::table('icip_tk_label')->where('information_object_id', $objectId)
            ->where('label_type_id', $typeId)->delete() > 0;
    }

    /** Add labels (legacy ids) to an object, keeping what it has. */
    public static function add(int $objectId, array $legacyIds): int
    {
        return IcipLabelAssignmentService::applyTypeIds($objectId, array_values(self::typeIds($legacyIds, true)));
    }

    /**
     * The legacy ids of the labels an object carries, to tick the form on reopen.
     *
     * @return array<int>
     */
    public static function legacyIdsForObject(int $objectId): array
    {
        if (! $objectId || ! Schema::hasTable('icip_tk_label')) {
            return [];
        }
        $assigned = DB::table('icip_tk_label')->where('information_object_id', $objectId)
            ->pluck('label_type_id')->map(fn ($v) => (int) $v)->all();

        return array_keys(array_intersect(self::map(), $assigned));
    }

    /**
     * Reads never create a type; a save may, for the legacy ids in $create.
     *
     * @param  array<int>  $create
     * @return array<int, int>
     */
    private static function map(array $create = []): array
    {
        if (self::$map !== null && ! $create && ! app()->runningUnitTests()) {
            return self::$map;
        }
        if (! Schema::hasTable('rights_tk_label') || ! Schema::hasTable('icip_tk_label_type')) {
            return [];
        }

        $legacy = DB::table('rights_tk_label as t')
            ->leftJoin('rights_tk_label_i18n as i', function ($j) {
                $j->on('i.id', '=', 't.id')->where('i.culture', '=', 'en');
            })
            ->get(['t.id', 't.code', 't.category', 'i.name', 'i.description']);
        $legacyNames = $legacy->pluck('name')->filter()->all();

        $map = [];
        foreach ($legacy as $row) {
            $typeId = self::resolve($row, $legacyNames, in_array((int) $row->id, $create, true));
            if ($typeId) {
                $map[(int) $row->id] = $typeId;
            }
        }

        return self::$map = $map;
    }

    private static function resolve(object $row, array $legacyNames, bool $create): ?int
    {
        $name = trim((string) $row->name);
        $code = strtolower(str_replace('-', '_', (string) $row->code));

        $byName = $name !== '' ? DB::table('icip_tk_label_type')->where('name', $name)->value('id') : null;
        if ($byName) {
            return (int) $byName;
        }
        $byCode = DB::table('icip_tk_label_type')->where('code', $code)->first(['id', 'name']);
        if ($byCode) {
            // The code is taken by a label that another legacy row means by name.
            return in_array($byCode->name, $legacyNames, true) ? null : (int) $byCode->id;
        }
        if ($name === '' || ! $create) {
            return null;
        }

        return (int) DB::table('icip_tk_label_type')->insertGetId([
            'code' => $code,
            'category' => $row->category === 'bc' ? 'BC' : 'TK',
            'default_access_condition' => 'open',
            'name' => $name,
            'description' => $row->description,
            'is_local_contexts' => 0,
            'display_order' => 900,
            'is_active' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
