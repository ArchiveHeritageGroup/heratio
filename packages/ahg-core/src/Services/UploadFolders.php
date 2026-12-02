<?php

/**
 * UploadFolders - Heratio ahg-core
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgCore\Services;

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
        'r', '3d', '3dmodels', 'animations', 'audio', 'condition_photos', 'heritage', 'images', 'logos',
        'exhibition-ceilings', 'exhibition-floorplans', 'exhibition-floors', 'exhibition-furniture',
        'exhibition-plans', 'exhibition-scans', 'exhibition-tour-audio', 'exhibition-walls',
        'lost-place-3d', 'lost-place-demo', 'repository', 'research-works', 'triposr', 'video', 'waveforms',
    ];

    /** Never by URL, whoever asks: these have their own checked download routes, or none. */
    private const PRIVATE = [
        'backups', 'versions', 'dsar-exports', 'rm', 'research', 'research-inbox', 'research-export', 'research-studio', 'research-offline',
        'sharepoint-inbox', 'redaction-cache', 'portable-export-staging', 'portable-releases', 'pdf-combine-trash',
        'pii_redacted', 'preservation', 'archivematica-work', 'tmp', 'cache',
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
        if (in_array($top, self::PRIVATE, true)) {
            return true;
        }
        if (ctype_digit($top) || in_array($top, self::PUBLIC, true)
            || in_array($top, array_map('strtolower', (array) config('heratio.public_upload_folders', [])), true)) {
            return false;
        }

        return ! MediaProtection::isStaff();
    }
}
