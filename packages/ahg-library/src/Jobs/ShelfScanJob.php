<?php

/**
 * Shelf scan queue jobs (heratio#1783). A scan runs as a chain, each link
 * well inside the queue timeout:
 *   ShelfScanPhotoJob (one a photo) -> ShelfScanDedupeJob, which adds one
 *   ShelfScanIdentifyJob a shelf -> ShelfScanDraftJob.
 * ShelfScanService::dispatch() builds the chain.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgLibrary\Jobs;

use AhgLibrary\Services\ShelfScanService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

abstract class ShelfScanJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** A failed scan is started again by staff from the job page, not retried blind. */
    public int $tries = 1;

    // Under the database queue's retry_after (1900 s), so a link is never
    // handed to a second worker while it runs.
    public int $timeout = 1800;

    public function __construct(public int $jobId) {}

    public function failed(\Throwable $e): void
    {
        app(ShelfScanService::class)->fail($this->jobId, $e);
    }
}
