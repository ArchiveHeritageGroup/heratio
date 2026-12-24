<?php

/**
 * DriveClassifyJob - one classifier run over a shared drive crawl
 * (heratio#1833, item 3). Started by a person from the crawl screen, never on
 * a schedule. It classifies at most drive_classify_max_files files and stops;
 * the next run picks up the files still unclassified. Outside the GPU window
 * it does nothing but log why.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Jobs;

use AhgScan\Services\DriveClassifyService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class DriveClassifyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    /** One gateway call per undecided file: a full run can take a while. */
    public int $timeout = 3600;

    public function __construct(public int $crawlId) {}

    public function handle(): void
    {
        if (! DriveClassifyService::inWindow()) {
            \Illuminate\Support\Facades\Log::info('[drive-classify] crawl '.$this->crawlId.' not run: '.DriveClassifyService::nightMessage());

            return;
        }
        DriveClassifyService::run($this->crawlId);
    }
}
