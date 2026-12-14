<?php

/**
 * GalleryItemLocation - the "Item Physical Location" section of the gallery
 * artwork form, kept in information_object_physical_location (one row per
 * record), the table the library form and the record export already use.
 *
 * The form read item_physical_location, a stub table with no data columns,
 * and nothing saved the section, so every value typed there was lost.
 *
 * ponytail: same mapping as LibraryController::collectItemLocation and
 * LibraryService::upsertItemLocation (private there). Upgrade path: move this
 * class to ahg-core and let library and museum call it too.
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

namespace AhgGallery\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GalleryItemLocation
{
    private const TABLE = 'information_object_physical_location';

    /** Column => form input. */
    public const FIELDS = [
        'physical_object_id' => 'item_physical_object_id',
        'barcode' => 'item_barcode',
        'box_number' => 'item_box_number',
        'folder_number' => 'item_folder_number',
        'shelf' => 'item_shelf',
        'row' => 'item_row',
        'position' => 'item_position',
        'item_number' => 'item_item_number',
        'extent_value' => 'item_extent_value',
        'extent_unit' => 'item_extent_unit',
        'condition_status' => 'item_condition_status',
        'access_status' => 'item_access_status',
        'condition_notes' => 'item_condition_notes',
        'notes' => 'item_location_notes',
    ];

    public static function rules(): array
    {
        return [
            'item_physical_object_id' => 'nullable|integer|exists:physical_object,id',
            'item_barcode' => 'nullable|string|max:100',
            'item_box_number' => 'nullable|string|max:50', 'item_folder_number' => 'nullable|string|max:50',
            'item_shelf' => 'nullable|string|max:50', 'item_row' => 'nullable|string|max:50',
            'item_position' => 'nullable|string|max:50', 'item_item_number' => 'nullable|string|max:50',
            'item_extent_value' => 'nullable|numeric|min:0|max:99999999.99',
            'item_extent_unit' => 'nullable|string|max:50', 'item_condition_status' => 'nullable|string|max:43',
            'item_access_status' => 'nullable|string|max:53', 'item_condition_notes' => 'nullable|string|max:65000',
            'item_location_notes' => 'nullable|string|max:65000',
        ];
    }

    /**
     * Save the section when the form sent it. A request without any item_
     * input (API, import, another form) leaves the stored row alone; a section
     * left entirely blank removes the row.
     */
    public function saveFromRequest(int $objectId, Request $request): void
    {
        if (! array_intersect(array_values(self::FIELDS), array_keys($request->all()))) {
            return;
        }
        $row = [];
        foreach (self::FIELDS as $col => $input) {
            $v = $request->input($input);
            $row[$col] = is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v);
        }
        $query = DB::table(self::TABLE)->where('information_object_id', $objectId);
        if (array_filter($row, fn ($v) => $v !== null) === []) {
            $query->delete();
        } elseif ($query->exists()) {
            $query->update($row + ['updated_at' => now()]);
        } else {
            DB::table(self::TABLE)->insert($row + ['information_object_id' => $objectId, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /** The stored row (form keys are the column names) with the container's name. */
    public function load(int $objectId, string $culture): array
    {
        $row = DB::table(self::TABLE.' as l')
            ->leftJoin('physical_object as po', 'l.physical_object_id', '=', 'po.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'physical_object_i18n as poi', 'po.id', $culture))
            ->where('l.information_object_id', $objectId)
            ->select('l.*', I18nFallback::col('poi', 'name', 'physical_object_name'), I18nFallback::col('poi', 'location', 'physical_object_location'))
            ->first();
        if ($row && $row->extent_value !== null) {
            $row->extent_value = rtrim(rtrim((string) $row->extent_value, '0'), '.');   // decimal(10,2): 7 came back as 7.00
        }

        return $row ? (array) $row : [];
    }
}
