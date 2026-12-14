<?php

/**
 * ExhibitionVocabulary - Dropdown Manager lists for exhibition spaces and
 * live openings.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services;

use AhgCore\Support\DropdownOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Space types, space capacity units and opening statuses were option lists
 * fixed in code. They now come from the Dropdown Manager (/admin/dropdowns),
 * seeded on first use with the values the code always had, so labels can be
 * renamed and (for types and units) values added without a release.
 *
 * Opening statuses drive the live-opening workflow (live, ended, cancelled),
 * so only their labels are editable: a code the workflow does not know is
 * never offered.
 */
class ExhibitionVocabulary
{
    public const SPACE_TYPE = 'exhibition_space_type';

    public const CAPACITY_UNIT = 'exhibition_space_capacity_unit';

    public const OPENING_STATUS = 'exhibition_opening_status';

    private const LABELS = [
        self::SPACE_TYPE => 'Exhibition space type',
        self::CAPACITY_UNIT => 'Exhibition space capacity unit',
        self::OPENING_STATUS => 'Exhibition opening status',
    ];

    /** @return array<string,string> code => label */
    public static function spaceTypes(): array
    {
        return self::resolve(self::SPACE_TYPE, ExhibitionSpaceService::SPACE_TYPES);
    }

    /** @return array<string,string> code => label */
    public static function capacityUnits(): array
    {
        return self::resolve(self::CAPACITY_UNIT, ExhibitionSpaceService::CAPACITY_UNITS);
    }

    /** @return array<string,string> code => label, workflow codes only */
    public static function openingStatuses(): array
    {
        return array_intersect_key(self::resolve(self::OPENING_STATUS, ExhibitionEventService::STATUSES), ExhibitionEventService::STATUSES);
    }

    /** The Dropdown Manager list, seeded from $defaults the first time it is empty. */
    private static function resolve(string $taxonomy, array $defaults): array
    {
        $values = DropdownOptions::resolve($taxonomy, []);
        if ($values !== []) {
            return $values;
        }
        try {
            if (Schema::hasTable('ahg_dropdown')) {
                $order = 0;
                DB::table('ahg_dropdown')->insertOrIgnore(array_map(fn ($code, $label) => [
                    'taxonomy' => $taxonomy, 'taxonomy_label' => self::LABELS[$taxonomy], 'taxonomy_section' => 'exhibition',
                    'code' => $code, 'label' => $label, 'sort_order' => $order += 10, 'is_default' => 0, 'is_active' => 1,
                    'created_at' => now(), 'updated_at' => now(),
                ], array_keys($defaults), $defaults));
            }
        } catch (\Throwable $e) {
            // Read-only or older install: the shipped values still work.
        }

        return $defaults;
    }
}
