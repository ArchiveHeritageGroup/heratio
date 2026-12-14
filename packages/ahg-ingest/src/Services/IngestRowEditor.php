<?php

/**
 * IngestRowEditor - the row-level actions of the validate and map steps
 * (PSIS IngestService::fixRow, excludeRow, matchDigitalObjects).
 *
 * Before (QA, 8 Dec 2026) the validation page's Apply Fix and Exclude
 * buttons posted form_action=fix / exclude, which the controller did not
 * handle: the page re-validated and nothing changed. The map page's
 * Digital Object Matching choice was never read.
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

namespace AhgIngest\Services;

use Illuminate\Support\Facades\DB;

class IngestRowEditor
{
    /** Row columns that mirror a mapped field, so validation and commit see the fix. */
    private const MIRRORED = ['title' => 'title', 'levelOfDescription' => 'level_of_description', 'legacyId' => 'legacy_id',
        'parentId' => 'parent_id_ref', 'qubitParentSlug' => 'parent_id_ref'];

    /** Set one mapped field of one row. False when the row does not exist. */
    public function fix(int $sessionId, int $rowNumber, string $field, string $value): bool
    {
        $row = DB::table('ingest_row')->where('session_id', $sessionId)->where('row_number', $rowNumber)->first();
        if (! $row || $field === '') {
            return false;
        }
        $enriched = json_decode((string) $row->enriched_data, true) ?: [];
        $enriched[$field] = $value;
        $update = ['enriched_data' => json_encode($enriched)];
        if (isset(self::MIRRORED[$field])) {
            $update[self::MIRRORED[$field]] = $value;
        }
        DB::table('ingest_row')->where('id', $row->id)->update($update);

        return true;
    }

    /** Leave a row out of the import (or bring it back). */
    public function exclude(int $sessionId, int $rowNumber, bool $exclude = true): void
    {
        DB::table('ingest_row')->where('session_id', $sessionId)->where('row_number', $rowNumber)
            ->update(['is_excluded' => $exclude ? 1 : 0]);
    }

    /**
     * Pair rows with files extracted from an uploaded ZIP: by the row's file
     * name, its legacyId or its title (letters and digits only), with or
     * without the extension. Returns how many rows were matched.
     */
    public function matchDigitalObjects(int $sessionId, string $strategy): int
    {
        $dir = DB::table('ingest_file')->where('session_id', $sessionId)->whereNotNull('extracted_path')->value('extracted_path');
        if (! $dir || ! is_dir($dir)) {
            return 0;
        }
        $index = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile() && strtolower($f->getExtension()) !== 'csv') {
                $index[strtolower($f->getFilename())] = (string) $f;
                $index[strtolower(pathinfo($f->getFilename(), PATHINFO_FILENAME))] ??= (string) $f;
                $index[preg_replace('/[^a-z0-9]/', '', strtolower(pathinfo($f->getFilename(), PATHINFO_FILENAME)))] ??= (string) $f;
            }
        }
        $matched = 0;
        foreach (DB::table('ingest_row')->where('session_id', $sessionId)->get() as $row) {
            $key = $this->key($row, $strategy);
            $path = $key === null ? null : ($index[$key] ?? $index[pathinfo($key, PATHINFO_FILENAME)] ?? null);
            if ($path) {
                DB::table('ingest_row')->where('id', $row->id)->update(['digital_object_path' => $path, 'digital_object_matched' => 1]);
                $matched++;
            }
        }

        return $matched;
    }

    private function key(object $row, string $strategy): ?string
    {
        $data = json_decode((string) ($row->enriched_data ?: $row->data), true) ?: [];
        $file = $row->digital_object_path ?: ($data['digitalObjectPath'] ?? $data['filename'] ?? null);

        return match (true) {
            $strategy === 'legacyId' && (string) $row->legacy_id !== '' => strtolower((string) $row->legacy_id),
            $strategy === 'title' && (string) $row->title !== '' => preg_replace('/[^a-z0-9]/', '', strtolower((string) $row->title)),
            $file !== null && $file !== '' => strtolower(basename((string) $file)),
            default => null,
        };
    }
}
