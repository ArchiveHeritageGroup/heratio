<?php

/**
 * ahg:drive-crawl - inventory a mounted shared drive (heratio#1833).
 *
 * Nothing is ingested: the crawl fills the inventory for the report and the
 * review queue on /admin/scan/drive.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Console;

use AhgScan\Services\DriveCrawlService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DriveCrawlCommand extends Command
{
    protected $signature = 'ahg:drive-crawl {path : Folder to crawl (must be under an allowed root)}
        {--name= : Name for the crawl}
        {--resume : Continue the latest crawl of this folder instead of starting a new one}';

    protected $description = 'Inventory a mounted shared drive for review and ingest (ingests nothing)';

    public function handle(): int
    {
        try {
            $root = DriveCrawlService::assertAllowed((string) $this->argument('path'));
            $crawlId = $this->option('resume')
                ? (int) DB::table('ahg_drive_crawl')->where('root_path', $root)->orderByDesc('id')->value('id')
                : 0;
            if (! $crawlId) {
                $crawlId = DriveCrawlService::start($root, $this->option('name'), null);
            }
            $start = microtime(true);
            $crawl = DriveCrawlService::run($crawlId);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info(sprintf('Crawl %d: %d files, %s bytes, %d links skipped, %d unreadable, %.1f s, peak memory %.1f MB.',
            $crawl->id, $crawl->files_seen, number_format($crawl->bytes_seen), $crawl->links_skipped, $crawl->unreadable,
            microtime(true) - $start, memory_get_peak_usage(true) / 1048576));

        return self::SUCCESS;
    }
}
