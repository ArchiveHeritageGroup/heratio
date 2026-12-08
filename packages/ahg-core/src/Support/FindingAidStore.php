<?php

/**
 * FindingAidStore - where generated and uploaded finding aids live.
 *
 * They used to be written to the public disk (storage/app/public/downloads),
 * which the web server serves directly, so a draft or restricted record's
 * finding aid could be fetched by URL without any access check. They now live
 * outside the web root and are only served by the finding-aid download route,
 * which applies the record's disclosure rules.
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

class FindingAidStore
{
    public static function dir(): string
    {
        $dir = rtrim((string) config('heratio.finding_aids_path', storage_path('app/finding-aids')), '/');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /** The downloadable finding aid file for a record (what the download route serves), or null. */
    public static function path(int $objectId): ?string
    {
        foreach (['pdf', 'rtf'] as $ext) {
            $file = self::dir().'/finding-aid-'.$objectId.'.'.$ext;
            if (is_file($file)) {
                return $file;
            }
        }

        return null;
    }

    /** The old public folder; read only to move files out of it. */
    public static function legacyDir(): string
    {
        return storage_path('app/public/downloads');
    }

    /** Move finding aids left on the public disk into the private folder. Returns true when done. */
    public static function moveLegacyFiles(): bool
    {
        $old = self::legacyDir();
        if (! is_dir($old)) {
            return true;
        }
        $ok = true;
        foreach (glob($old.'/finding-aid-*') ?: [] as $file) {
            $target = self::dir().'/'.basename($file);
            if (! @rename($file, $target)) {
                $ok = false;
            }
        }

        return $ok;
    }
}
