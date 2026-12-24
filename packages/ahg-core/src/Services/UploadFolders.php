<?php

/**
 * UploadFolders - Heratio ahg-core
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgCore\Services;

use Illuminate\Support\Facades\DB;

/**
 * Which folders below /uploads/ a visitor may fetch files from at all.
 *
 * On some installs (the Docker stack, for one) the storage folder and the
 * served uploads folder are the same, so working folders of staff features -
 * replaced file versions, privacy exports, captured mail, research uploads,
 * the trash - sit beside the public files. The gate used to allow any file
 * that belongs to no record, which handed all of those out to anyone with the
 * address. Now a folder is served only when it is listed here.
 *
 * This is the first check only: a file in a public folder still has to pass
 * every record rule in PrivacyController::refusesFile().
 */
class UploadFolders
{
    /** Folders whose files are part of public pages. */
    private const PUBLIC = [
        'r', '3d', '3dmodels', 'animations', 'audio', 'heritage', 'images', 'logos',
        'exhibition-ceilings', 'exhibition-floorplans', 'exhibition-floors', 'exhibition-furniture',
        'exhibition-plans', 'exhibition-scans', 'exhibition-tour-audio', 'exhibition-walls',
        'lost-place-3d', 'lost-place-demo', 'repository', 'research-works', 'triposr', 'video', 'waveforms',
    ];

    /** Never by URL, whoever asks: these have their own checked download routes, or none. */
    private const PRIVATE = [
        'backups', 'versions', 'dsar-exports', 'rm', 'research', 'research-inbox', 'research-export', 'research-studio', 'research-offline',
        'sharepoint-inbox', 'redaction-cache', 'portable-export-staging', 'portable-releases', 'pdf-combine-trash',
        'pii_redacted', 'preservation', 'archivematica-work', 'tmp', 'cache',
        'loans', // loan agreements and insurance papers: checked route loan.document only
        'document-copies', // issued redacted and watermarked copies: checked, logged route only (heratio#1834)
    ];

    /** @param string $plain the decoded path nginx will serve, without a leading slash */
    public static function refuses(string $plain): bool
    {
        $segments = explode('/', $plain);
        if (array_shift($segments) !== 'uploads' || $segments === []) {
            return false;
        }
        foreach ($segments as $s) {
            if ($s !== '' && $s[0] === '.') {
                return true; // .trash, .chunks and any other hidden folder or file
            }
        }
        $top = strtolower($segments[0]);
        if (count($segments) === 1) { // a file straight in uploads/: logos and the like
            return ! preg_match('/\.(png|jpe?g|gif|webp|svg|ico)$/', $top) && ! MediaProtection::isStaff();
        }
        // Pictures pasted into research notes: for people who are signed in.
        if ($top === 'research' && strtolower($segments[1]) === 'notes' && auth()->check()) {
            return false;
        }
        // Condition photos show damage, hazards and where things are kept. They
        // belong to condition reports, which only signed-in users can open.
        if ($top === 'condition_photos') {
            return ! self::conditionPhotoReadable((string) end($segments));
        }
        if (in_array($top, self::PRIVATE, true)) {
            return true;
        }
        if (ctype_digit($top) || in_array($top, self::PUBLIC, true)
            || in_array($top, array_map('strtolower', (array) config('heratio.public_upload_folders', [])), true)) {
            return false;
        }

        return ! MediaProtection::isStaff();
    }

    /**
     * A condition photo goes to a signed-in user who may read the record its
     * report or check is about; others also need that record published and
     * unrestricted. A photo with no known record is for staff only.
     */
    private static function conditionPhotoReadable(string $file): bool
    {
        $user = auth()->user();
        if ($user === null || $file === '') {
            return false;
        }
        try {
            $photo = DB::table('spectrum_condition_photo')->where('filename', $file)
                ->first(['condition_check_id', 'source_type', 'source_id']);
            $ioId = null;
            if ($photo && $photo->condition_check_id) {
                $ioId = DB::table('spectrum_condition_check')->where('id', $photo->condition_check_id)->value('object_id');
            } elseif ($photo && $photo->source_type === 'report') {
                $ioId = DB::table('condition_report')->where('id', $photo->source_id)->value('information_object_id');
            }
        } catch (\Throwable $e) {
            $ioId = null;
        }

        return self::recordReadable((int) $ioId);
    }

    /**
     * May the signed-in user see material kept about this record (condition
     * reports, checks, photos)? They must be allowed to read it, and for anyone
     * but staff it must be published and unrestricted. No record: staff only.
     */
    public static function recordReadable(int $ioId): bool
    {
        $user = auth()->user();
        if ($user === null) {
            return false;
        }
        if (! $ioId) {
            return MediaProtection::isStaff($user);
        }
        if (! AclService::hasPermission((int) $user->id, 'read', $ioId)) {
            return false;
        }

        return MediaProtection::isStaff($user) || app(DisclosureGate::class)->allows($ioId);
    }

    /**
     * SECURITY: material kept about a record (condition, rights, embargoes)
     * follows the record. Stops with 404 when the signed-in user may not read
     * the record (so its existence is not confirmed), and with 403 when they
     * may read it but not $action it.
     */
    public static function authorise(int $ioId, string $action = 'read'): void
    {
        $exists = $ioId && \Illuminate\Support\Facades\DB::table('information_object')->where('id', $ioId)->exists();
        abort_unless(self::recordReadable($exists ? $ioId : 0), 404);
        abort_unless($action === 'read' || AclService::hasPermission((int) auth()->id(), $action, $exists ? $ioId : null), 403);
    }
}
