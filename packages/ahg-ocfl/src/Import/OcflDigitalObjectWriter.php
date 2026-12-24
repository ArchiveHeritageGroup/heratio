<?php

/**
 * OcflDigitalObjectWriter - attach a file from an imported OCFL object to a
 * record as its master digital object (heratio#1789), through the same code
 * the ingest wizard uses (checksum duplicate flag, technical and embedded
 * metadata extraction, media derivatives).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgOcfl\Import;

use AhgIngest\Services\IngestService;

class OcflDigitalObjectWriter extends IngestService
{
    /** Moves $stagedPath into the uploads tree; pass a copy, never the deposited file. */
    public function attach(int $ioId, string $stagedPath, string $originalName): int
    {
        return $this->createDigitalObjectFromPath($ioId, $stagedPath, $originalName);
    }

    /** The directory a record's digital objects are stored in (as createDigitalObjectFromPath builds it). */
    public static function uploadsDir(int $ioId): string
    {
        $base = rtrim((string) config('heratio.uploads_path'), '/');

        return (preg_match('#/r$#', $base) ? $base : $base.'/r').'/'.$ioId;
    }
}
