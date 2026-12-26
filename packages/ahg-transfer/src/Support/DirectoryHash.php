<?php

/**
 * heratio#1855 - one fixity value for a directory of files: SHA-256 over the
 * sorted files, each as "<basename>:" plus its bytes. The same algorithm the
 * NARSSA packager uses per item, so either side can recompute it.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class DirectoryHash
{
    /** @param array<int,string> $exclude basenames left out (e.g. a checksum file written afterwards) */
    public static function of(string $dir, array $exclude = []): string
    {
        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)) as $f) {
            if ($f->isFile() && ! in_array($f->getFilename(), $exclude, true)) {
                $files[] = $f->getPathname();
            }
        }
        sort($files);
        $hash = hash_init('sha256');
        foreach ($files as $f) {
            hash_update($hash, basename($f).':');
            hash_update_file($hash, $f);
        }

        return hash_final($hash);
    }

    /** A reference made safe as a directory name (same rule as the NARSSA packager). */
    public static function safeName(string $s): string
    {
        $s = (string) preg_replace('/[^a-zA-Z0-9_\-\.]+/', '_', $s);

        return trim($s, '_') ?: 'unknown';
    }
}
