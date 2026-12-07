<?php

/**
 * CcoRecordWriter - shared write rules for the museum and gallery records.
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

namespace AhgCore\Support;

use Illuminate\Support\Facades\DB;

/**
 * The museum and gallery services both write information_object, its i18n
 * row and museum_metadata from a CCO edit form. The rules they share live
 * here, once: how a museum_metadata row is built from posted data, that an
 * update writes only what was posted (never null over a column the form does
 * not show), and how the display standard is chosen and passed to children.
 */
final class CcoRecordWriter
{
    /** Taxonomy of the description (display) standards. */
    private const DISPLAY_STANDARD_TAXONOMY = 70;

    /**
     * A museum_metadata row from posted data: each column => its value, null
     * when absent; date columns turn '' into null. The shared CCO fields
     * (CcoFields) are added.
     */
    public static function metadataRow(array $data, array $columns, array $dateColumns = []): array
    {
        $row = [];
        foreach ($columns as $column) {
            $value = $data[$column] ?? null;
            $row[$column] = in_array($column, $dateColumns, true) ? ($value ?: null) : $value;
        }

        return $row + CcoFields::values($data);
    }

    /** metadataRow() limited to the columns that were posted, for an update. */
    public static function postedMetadataRow(array $data, array $columns, array $dateColumns = []): array
    {
        return CcoFields::postedOnly(self::metadataRow($data, $columns, $dateColumns), $data);
    }

    /**
     * Posted values for the given columns only; columns in $emptyToNull store
     * null for an empty value (foreign keys such as repository_id).
     */
    public static function postedColumns(array $data, array $columns, array $emptyToNull = []): array
    {
        $out = [];
        foreach (CcoFields::postedOnly(array_flip($columns), $data) as $column => $unused) {
            $out[$column] = in_array($column, $emptyToNull, true) ? ($data[$column] ?: null) : $data[$column];
        }

        return $out;
    }

    /**
     * Update the record's information_object_i18n row with the posted keys
     * only. Returns [before, written] for the override detection the callers
     * run afterwards.
     */
    public static function updateI18n(int $id, string $culture, array $data, array $keys): array
    {
        $before = (array) (DB::table('information_object_i18n')
            ->where('id', $id)->where('culture', $culture)->first($keys) ?? []);
        $update = array_intersect_key($data, array_flip($keys));
        if ($update !== []) {
            DB::table('information_object_i18n')->where('id', $id)->where('culture', $culture)->update($update);
        }

        return [$before, $update];
    }

    /**
     * Term id of the first display standard found among $codes (taxonomy 70).
     * Looked up by code because term ids differ per database.
     */
    public static function standardIdByCode(string ...$codes): ?int
    {
        try {
            foreach ($codes as $code) {
                $id = DB::table('term')->where('taxonomy_id', self::DISPLAY_STANDARD_TAXONOMY)->where('code', $code)->value('id');
                if ($id) {
                    return (int) $id;
                }
            }
        } catch (\Throwable $e) {
            // Term table may not exist on a bare install
        }

        return null;
    }

    /**
     * The display standard posted by the edit form ("displayStandard"), or
     * display_standard_id from other callers, accepted only when it is a
     * real display standard term.
     */
    public static function postedStandardId(array $data): ?int
    {
        $id = (int) ($data['displayStandard'] ?? $data['display_standard_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }

        return DB::table('term')->where('id', $id)->where('taxonomy_id', self::DISPLAY_STANDARD_TAXONOMY)->exists() ? $id : null;
    }

    /**
     * "Make this selection the new default for existing children": copy the
     * chosen standard to every descendant, as the archival editor does.
     */
    public static function cascadeStandard(int $ioId, ?int $standardId, array $data): void
    {
        if (! $standardId || empty($data['displayStandardUpdateDescendants'])) {
            return;
        }
        $ids = app(\AhgCore\Services\HierarchyQueryService::class)->descendantIds('information_object', $ioId);
        foreach (array_chunk($ids, 1000) as $chunk) {
            DB::table('information_object')->whereIn('id', $chunk)->update(['display_standard_id' => $standardId]);
        }
    }
}
