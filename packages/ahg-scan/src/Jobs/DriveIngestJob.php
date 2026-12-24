<?php

/**
 * DriveIngestJob - ingest queued shared drive files in batches (heratio#1833).
 *
 * Works through batches for up to a time budget, then queues itself again
 * while files remain, so a long ingest never holds one worker for hours and
 * an interrupted one resumes from the files still queued.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Jobs;

use AhgScan\Services\DriveIngestService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class DriveIngestJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const BUDGET_SECONDS = 240;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $crawlId) {}

    public function handle(): void
    {
        $until = microtime(true) + self::BUDGET_SECONDS;
        do {
            $done = array_sum(DriveIngestService::batch($this->crawlId));
        } while ($done > 0 && microtime(true) < $until);

        if ($done > 0 && DriveIngestService::remaining($this->crawlId) > 0) {
            self::dispatch($this->crawlId);
        }
    }
}
