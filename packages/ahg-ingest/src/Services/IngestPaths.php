<?php

/**
 * IngestPaths - which files and folders on the server an import may read.
 *
 * A file an import uploaded itself (staged under the session's own folder, or
 * registered on the session by a SharePoint capture) is always allowed. Beyond
 * that: the folders named in HERATIO_INGEST_SOURCE_DIRS for anyone who may
 * import, and the uploads and storage folders for administrators. Files that
 * already belong to records (uploads/r), backups and packages are never read.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgIngest\Services;

use AhgCore\Services\AclService;
use Illuminate\Support\Facades\DB;

class IngestPaths
{
    public static function staging(int $sessionId): string
    {
        return rtrim((string) config('ahg-ingest.upload_dir', storage_path('app/ingest')), '/').'/'.$sessionId;
    }

    /** @return list<string> existing folders a path may be in */
    public static function roots(bool $admin): array
    {
        $dirs = (array) config('heratio.ingest.source_dirs', []);
        if ($admin) {
            $dirs[] = (string) config('heratio.uploads_path');
            $dirs[] = (string) config('heratio.storage_path');
        }

        return array_values(array_unique(array_filter(array_map(fn ($d) => trim((string) $d) === '' ? false : realpath(trim((string) $d)), $dirs))));
    }

    /** A folder typed on the Upload step: its real path, or null when it may not be read. */
    public static function folder(string $path, bool $admin): ?string
    {
        $real = realpath(trim($path));
        if ($real === false || ! is_dir($real) || ! self::inAny($real, self::roots($admin))) {
            return null;
        }
        foreach (self::closed() as $dir) {
            if (self::within($real, $dir) || self::within($dir, $real)) {
                return null;
            }
        }

        return $real;
    }

    /**
     * A file named by a row.
     *
     * @return array{0: ?string, 1: ?string} real path, or null and the reason
     */
    public static function file(string $path, object $session): array
    {
        $name = basename($path);
        $real = str_contains($path, "\0") ? false : realpath($path);
        if ($real !== false && is_file($real) && self::ownFile($real, $session)) {
            return [$real, null];
        }
        // A path outside the allowed folders and a missing file get the same
        // answer, so a row cannot be used to find out what is on the server.
        $problem = __('The file :name was not found in a folder this import may read.', ['name' => $name]);
        $admin = empty($session->user_id) || AclService::isAdministrator((object) ['id' => (int) $session->user_id]);
        if ($real === false || ! is_file($real) || ! self::inAny($real, self::roots($admin)) || self::inAny($real, self::closed())) {
            return [null, $problem];
        }

        return [$real, null];
    }

    /** True when the file was staged for this session, so attaching may move it instead of copying it. */
    public static function mayMove(string $real, object $session): bool
    {
        $staging = realpath(self::staging((int) $session->id));

        return ($staging !== false && self::within($real, $staging))
            || DB::table('ingest_file')->where('session_id', $session->id)->where('file_type', 'sharepoint')->where('stored_path', $real)->exists();
    }

    private static function ownFile(string $real, object $session): bool
    {
        if (self::mayMove($real, $session)) {
            return true;
        }
        foreach (DB::table('ingest_file')->where('session_id', $session->id)->get(['file_type', 'stored_path']) as $f) {
            $stored = realpath((string) $f->stored_path);
            if ($stored !== false && ($stored === $real || ($f->file_type === 'directory' && self::within($real, $stored)))) {
                return true;
            }
        }

        return false;
    }

    /** Folders an import never reads: record files, backups, packages. */
    private static function closed(): array
    {
        $uploads = rtrim((string) config('heratio.uploads_path'), '/');
        $dirs = [str_ends_with($uploads, '/r') ? $uploads : $uploads.'/r', (string) config('heratio.backups_path'), (string) config('heratio.packages_path')];

        return array_values(array_filter(array_map(fn ($d) => $d === '' ? false : realpath($d), $dirs)));
    }

    private static function inAny(string $real, array $dirs): bool
    {
        foreach ($dirs as $dir) {
            if (self::within($real, $dir)) {
                return true;
            }
        }

        return false;
    }

    private static function within(string $path, string $dir): bool
    {
        return $path === $dir || str_starts_with($path, rtrim($dir, '/').'/');
    }
}
