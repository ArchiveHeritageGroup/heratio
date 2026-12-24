<?php

/**
 * DriveCrawlJob - run a shared drive crawl in the background (heratio#1833).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Jobs;

use AhgScan\Services\DriveCrawlService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class DriveCrawlJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 7200;

    public function __construct(public int $crawlId) {}

    public function handle(): void
    {
        DriveCrawlService::run($this->crawlId);
    }
}
