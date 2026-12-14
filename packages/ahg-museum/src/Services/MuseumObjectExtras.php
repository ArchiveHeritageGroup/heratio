<?php

/**
 * MuseumObjectExtras - the two museum form sections that live outside the
 * record tables: Item physical location (information_object_physical_location,
 * the table PSIS ItemPhysicalLocationRepository and the library editor use) and
 * Watermark settings (object_watermark_setting + custom_watermark, the tables
 * WatermarkService reads).
 *
 * The museum form showed both sections but MuseumController never saved them,
 * and the edit form read the location from item_physical_location, a table with
 * no data columns, so every value typed there was lost on save.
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

namespace AhgMuseum\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MuseumObjectExtras
{
    private const LOCATION_TABLE = 'information_object_physical_location';

    /** Column => form input. */
    private const LOCATION_FIELDS = [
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

    private const WATERMARK_INPUTS = ['watermark_enabled', 'watermark_type_id', 'custom_watermark_id', 'new_watermark_file'];

    /** Save both sections from a posted museum form. */
    public static function save(int $objectId, Request $request): void
    {
        self::saveLocation($objectId, $request);
        self::saveWatermark($objectId, $request);
    }

    /** The stored location keyed by column, or [] when there is none. */
    public static function location(int $objectId): array
    {
        if (! Schema::hasTable(self::LOCATION_TABLE)) {
            return [];
        }
        $row = DB::table(self::LOCATION_TABLE)->where('information_object_id', $objectId)->first();

        return $row ? (array) $row : [];
    }

    /** English label => column, in form order, for the record page. */
    private const SHOW_LABELS = [
        'Storage container' => 'physical_object_id', 'Item barcode' => 'barcode', 'Box' => 'box_number',
        'Folder' => 'folder_number', 'Shelf' => 'shelf', 'Row' => 'row', 'Position' => 'position',
        'Item #' => 'item_number', 'Extent' => 'extent_value', 'Condition' => 'condition_status',
        'Access status' => 'access_status', 'Condition notes' => 'condition_notes', 'Location notes' => 'notes',
    ];

    /** Coded columns => Dropdown Manager list (as the edit form uses). */
    private const SHOW_LISTS = [
        'extent_unit' => 'physical_extent_unit', 'condition_status' => 'condition_rating', 'access_status' => 'physical_access_status',
    ];

    /** Filled location rows for the record page: English label => display value. */
    public static function locationForShow(int $objectId, string $culture): array
    {
        $loc = self::location($objectId);
        foreach (self::SHOW_LISTS as $col => $taxonomy) {
            if (! empty($loc[$col])) {
                $loc[$col] = \AhgCore\Support\DropdownOptions::resolve($taxonomy, [])[$loc[$col]] ?? $loc[$col];
            }
        }
        if (! empty($loc['physical_object_id'])) {
            $loc['physical_object_id'] = DB::table('physical_object_i18n')->where('id', $loc['physical_object_id'])
                ->orderByRaw('culture = ? desc', [$culture])->value('name') ?? $loc['physical_object_id'];
        }
        if (isset($loc['extent_value']) && $loc['extent_value'] !== null) {
            $loc['extent_value'] = trim($loc['extent_value'].' '.($loc['extent_unit'] ?? ''));
        }
        $rows = [];
        foreach (self::SHOW_LABELS as $label => $col) {
            if (isset($loc[$col]) && $loc[$col] !== '') {
                $rows[$label] = (string) $loc[$col];
            }
        }

        return $rows;
    }

    /**
     * Only when the form carries the section: a posted form with every field
     * blank removes the row, as the library editor does.
     */
    private static function saveLocation(int $objectId, Request $request): void
    {
        if (! Schema::hasTable(self::LOCATION_TABLE) || ! $request->hasAny(array_values(self::LOCATION_FIELDS))) {
            return;
        }
        $row = [];
        foreach (self::LOCATION_FIELDS as $column => $input) {
            $v = $request->input($input);
            $v = is_string($v) ? trim($v) : $v;
            $row[$column] = ($v === '' ? null : $v);
        }
        if (array_filter($row, fn ($v) => $v !== null) === []) {
            DB::table(self::LOCATION_TABLE)->where('information_object_id', $objectId)->delete();

            return;
        }
        DB::table(self::LOCATION_TABLE)->updateOrInsert(['information_object_id' => $objectId], $row + ['updated_at' => now()]);
    }

    /** Mirrors the archival editor's watermark block (InformationObjectController). */
    private static function saveWatermark(int $objectId, Request $request): void
    {
        if (! Schema::hasTable('object_watermark_setting') || ! $request->hasAny(self::WATERMARK_INPUTS)) {
            return;
        }
        $position = (string) $request->input('new_watermark_position', 'center');
        $opacity = ((int) $request->input('new_watermark_opacity', 40)) / 100;
        $typeId = $request->filled('watermark_type_id') ? (int) $request->input('watermark_type_id') : null;
        $customId = $request->filled('custom_watermark_id') ? (int) $request->input('custom_watermark_id') : null;

        $uploaded = self::storeCustomWatermark($objectId, $request, $position, $opacity);
        if ($uploaded !== null) {
            // A newly uploaded mark takes precedence over a system pick.
            [$customId, $typeId] = [$uploaded, null];
        }

        DB::table('object_watermark_setting')->updateOrInsert(['object_id' => $objectId], [
            'watermark_enabled' => $request->boolean('watermark_enabled') ? 1 : 0,
            'watermark_type_id' => $typeId,
            'custom_watermark_id' => $customId,
            'position' => $position,
            'opacity' => $opacity,
            'updated_at' => now(),
        ]);

        if ($request->boolean('regenerate_watermark')) {
            app(\AhgMediaProcessing\Services\WatermarkService::class)->forgetPreviewCopies($objectId);
        }
    }

    /** A PNG or GIF upload becomes a custom_watermark row; returns its id. */
    private static function storeCustomWatermark(int $objectId, Request $request, string $position, float $opacity): ?int
    {
        $file = $request->file('new_watermark_file');
        if (! $file || ! $file->isValid() || ! in_array($file->getMimeType(), ['image/png', 'image/gif'], true)) {
            return null;
        }
        $filename = 'watermark_'.uniqid().'.'.($file->getMimeType() === 'image/gif' ? 'gif' : 'png');
        $dir = rtrim((string) config('heratio.uploads_path'), '/').'/watermarks';
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file->move($dir, $filename);
        @chmod($dir.'/'.$filename, 0644);

        return (int) DB::table('custom_watermark')->insertGetId([
            'object_id' => $request->boolean('new_watermark_global') ? null : $objectId,
            'name' => $request->input('new_watermark_name') ?: 'Custom Watermark',
            'filename' => $filename,
            'file_path' => $dir.'/'.$filename,
            'position' => $position,
            'opacity' => $opacity,
            'created_by' => (int) (auth()->id() ?? 0),
            'active' => 1,
            'created_at' => now(),
        ]);
    }
}
