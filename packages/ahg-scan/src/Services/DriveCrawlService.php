<?php

/**
 * DriveCrawlService - inventory a mounted shared drive (heratio#1833).
 *
 * Walks a folder into ahg_drive_inventory without ingesting anything. Only
 * folders under an administrator-set allow list (setting
 * drive_ingest_allowed_roots, one path per line) can be crawled. Symbolic
 * links are never followed, so nothing outside the root is read. Re-running
 * with resume skips files already inventoried for that crawl.
 *
 * Mounted SMB/NFS paths first; OneDrive and Google Drive would add a second
 * walker that yields the same row shape.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\DB;

class DriveCrawlService
{
    public const BATCH = 500;

    /** @return string[] real paths of the allowed roots */
    public static function allowedRoots(): array
    {
        $raw = (string) AhgSettingsService::get('drive_ingest_allowed_roots', '');
        $roots = [];
        foreach (preg_split('/\R/', $raw) as $line) {
            $real = trim($line) !== '' ? realpath(trim($line)) : false;
            if ($real && is_dir($real)) {
                $roots[] = rtrim($real, '/');
            }
        }

        return array_values(array_unique($roots));
    }

    /** The real path of $path if it is an allowed root or inside one; else an exception. */
    public static function assertAllowed(string $path): string
    {
        $real = realpath($path);
        if ($real === false || ! is_dir($real)) {
            throw new \InvalidArgumentException(__('The folder :path does not exist or is not a folder.', ['path' => $path]));
        }
        foreach (self::allowedRoots() as $root) {
            if ($real === $root || str_starts_with($real.'/', $root.'/')) {
                return $real;
            }
        }
        throw new \InvalidArgumentException(__('The folder :path is not under an allowed root. An administrator sets the allowed roots on the shared drive page.', ['path' => $path]));
    }

    public static function start(string $path, ?string $name, ?int $userId): int
    {
        $root = self::assertAllowed($path);

        return (int) DB::table('ahg_drive_crawl')->insertGetId([
            'name' => mb_substr($name ?: basename($root), 0, 255),
            'root_path' => $root,
            'status' => 'running',
            'started_by' => $userId,
            'started_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Walk the crawl's root. Safe to call again on the same crawl: it resumes. */
    public static function run(int $crawlId): object
    {
        $crawl = DB::table('ahg_drive_crawl')->where('id', $crawlId)->first() ?? throw new \InvalidArgumentException('Crawl not found.');
        $root = self::assertAllowed($crawl->root_path);
        DB::table('ahg_drive_crawl')->where('id', $crawlId)->update(['status' => 'running', 'error' => null, 'updated_at' => now()]);

        // ponytail: the resume set is held in memory (40-byte keys); fine into the
        // low millions of files. Past that, page it from the table by path_hash.
        $seen = array_fill_keys(DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->pluck('path_hash')->all(), true);
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $owners = [];
        $batch = [];
        $links = 0;
        $unreadable = 0;

        try {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveCallbackFilterIterator(
                    new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                    function (\SplFileInfo $f) use (&$links) {
                        if ($f->isLink()) { // never followed, file or folder
                            $links++;

                            return false;
                        }

                        return true;
                    }
                ),
                \RecursiveIteratorIterator::LEAVES_ONLY,
                \RecursiveIteratorIterator::CATCH_GET_CHILD
            );
            foreach ($it as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $rel = ltrim(substr($file->getPathname(), strlen($root)), '/');
                $hash = sha1($rel);
                if (isset($seen[$hash])) {
                    continue;
                }
                if (! $file->isReadable()) {
                    $unreadable++;

                    continue;
                }
                $batch[] = self::row($crawlId, $file, $rel, $hash, $finfo, $owners);
                $seen[$hash] = true;
                if (count($batch) >= self::BATCH) {
                    self::flush($batch);
                }
            }
            self::flush($batch);
        } catch (\Throwable $e) {
            self::flush($batch);
            DB::table('ahg_drive_crawl')->where('id', $crawlId)->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 2000), 'updated_at' => now()]);
            throw $e;
        }

        $totals = DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)->selectRaw('COUNT(*) AS n, COALESCE(SUM(size),0) AS b')->first();
        DB::table('ahg_drive_crawl')->where('id', $crawlId)->update([
            'status' => 'complete', 'files_seen' => (int) $totals->n, 'bytes_seen' => (int) $totals->b,
            'links_skipped' => $links, 'unreadable' => $unreadable, 'finished_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('ahg_drive_crawl')->where('id', $crawlId)->first();
    }

    private static function row(int $crawlId, \SplFileInfo $file, string $rel, string $hash, \finfo $finfo, array &$owners): array
    {
        $path = $file->getPathname();
        $folder = str_contains($rel, '/') ? substr($rel, 0, strrpos($rel, '/')) : '';
        $uid = @fileowner($path);
        if ($uid !== false && ! array_key_exists($uid, $owners)) {
            $owners[$uid] = function_exists('posix_getpwuid') ? ((posix_getpwuid($uid) ?: [])['name'] ?? null) : null;
        }

        return [
            'crawl_id' => $crawlId,
            'path' => mb_substr($rel, 0, 2048),
            'path_hash' => $hash,
            'folder' => mb_substr($folder, 0, 2048),
            'top_folder' => mb_substr($folder === '' ? '' : explode('/', $folder)[0], 0, 255),
            'name' => mb_substr($file->getFilename(), 0, 512),
            'extension' => mb_substr(strtolower($file->getExtension()), 0, 32),
            'size' => (int) $file->getSize(),
            'mtime' => date('Y-m-d H:i:s', (int) $file->getMTime()),
            'ctime' => date('Y-m-d H:i:s', (int) $file->getCTime()),
            'owner_uid' => $uid === false ? null : $uid,
            'owner_name' => $uid === false ? null : $owners[$uid],
            'sha256' => @hash_file('sha256', $path) ?: null, // streams the file in chunks
            'mime' => mb_substr((string) (@$finfo->file($path) ?: ''), 0, 255) ?: null,
            'status' => 'inventoried',
            'decision' => 'pending',
            'created_at' => now(),
        ];
    }

    private static function flush(array &$batch): void
    {
        if ($batch) {
            DB::table('ahg_drive_inventory')->insertOrIgnore($batch);
            $batch = [];
        }
    }
}
