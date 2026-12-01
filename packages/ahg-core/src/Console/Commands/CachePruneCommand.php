<?php

/**
 * CachePruneCommand - Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgCore\Console\Commands;

use Illuminate\Console\Command;

/**
 * The file cache store removes an expired entry only when the same key is read
 * again. A key that is never asked for twice stays on disk for good, and every
 * browse filter combination has its own keys. This deletes expired entries:
 * only regular files named like a cache entry, that hold one, and whose expiry
 * and last write are both over an hour old. Folders stay.
 *
 * It starts at a random folder and stops after --minutes, so a cache too large
 * for one run is worked off over several.
 */
class CachePruneCommand extends Command
{
    protected $signature = 'ahg:cache-prune
        {--minutes=15 : Stop after this many minutes}
        {--dry-run : Count what would be deleted, delete nothing}';

    protected $description = 'Delete expired entries of the file cache';

    /** An entry must have been expired, and untouched, for this long. */
    private const GRACE = 3600;

    public function handle(): int
    {
        $base = (string) config('cache.stores.file.path');
        if (config('cache.stores.'.config('cache.default').'.driver') !== 'file') {
            $this->info('The cache is not kept in files; nothing to do.');

            return self::SUCCESS;
        }
        if ($base === '' || is_link($base) || ! is_dir($base)) {
            $this->info('No cache folder; nothing to do.');

            return self::SUCCESS;
        }
        $lock = @fopen(storage_path('framework/cache/cache-prune.lock'), 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            $this->info('Already running.');

            return self::SUCCESS;
        }

        $until = microtime(true) + 60 * max(0.0, (float) $this->option('minutes'));
        $dry = (bool) $this->option('dry-run');
        $cut = time() - self::GRACE;
        $n = ['seen' => 0, 'deleted' => 0, 'failed' => 0];
        $complete = true;

        $tops = $this->folders($base);
        shuffle($tops);
        foreach ($tops as $top) {
            foreach ($this->folders($top) as $dir) {
                if (microtime(true) >= $until) {
                    $complete = false;
                    break 2;
                }
                $this->pruneFolder($dir, $cut, $until, $dry, $n);
            }
        }

        flock($lock, LOCK_UN);
        fclose($lock);
        $this->info(sprintf('Looked at %d, %s %d expired, %d failed%s.', $n['seen'], $dry ? 'would delete' : 'deleted', $n['deleted'], $n['failed'], $complete ? '' : '; stopped at the time limit'));

        return $n['failed'] > 0 && $n['deleted'] === 0 ? self::FAILURE : self::SUCCESS;
    }

    /** @return list<string> the two-character hex folders in here, real folders only */
    private function folders(string $dir): array
    {
        $out = [];
        foreach (@scandir($dir) ?: [] as $name) {
            if (preg_match('/^[0-9a-f]{2}$/D', $name) && ! is_link("$dir/$name") && is_dir("$dir/$name")) {
                $out[] = "$dir/$name";
            }
        }

        return $out;
    }

    private function pruneFolder(string $dir, int $cut, float $until, bool $dry, array &$n): void
    {
        $h = @opendir($dir);
        if (! $h) {
            return;
        }
        while (($name = readdir($h)) !== false) {
            if (! preg_match('/^[0-9a-f]{40}$/D', $name)) {
                continue;
            }
            if (++$n['seen'] % 200 === 0 && microtime(true) >= $until) {
                break;
            }
            $path = "$dir/$name";
            clearstatcache(true, $path);
            $s = @lstat($path);
            if (! $s || ($s['mode'] & 0170000) !== 0100000 || $s['mtime'] > $cut) {
                continue;
            }
            $head = @file_get_contents($path, false, null, 0, 12);
            // Ten digits of expiry, then a serialised value. Anything else is not ours.
            if (! is_string($head) || ! preg_match('/^(\d{10})[abCdEiNOs][:;]/', $head, $m) || $m[1] === '9999999999' || (int) $m[1] > $cut) {
                continue;
            }
            if ($dry) {
                $n['deleted']++;

                continue;
            }
            // Written again since it was read? Then it is a live entry.
            clearstatcache(true, $path);
            $now = @lstat($path);
            if (! $now || $now['mtime'] !== $s['mtime'] || $now['ino'] !== $s['ino'] || $now['size'] !== $s['size']) {
                continue;
            }
            @unlink($path) ? $n['deleted']++ : $n['failed']++;
        }
        closedir($h);
    }
}
