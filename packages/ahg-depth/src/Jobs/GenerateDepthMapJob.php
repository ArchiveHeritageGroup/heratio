<?php

/**
 * GenerateDepthMapJob - make the depth map for one queued image on demand
 * (heratio#1857). At night it does nothing and the image stays queued for
 * the next daytime run of ahg:depth-generate (GPUs are off 18:00-06:00 SAST).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Jobs;

use AhgDepth\Services\DepthMapService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateDepthMapJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(public int $rowId) {}

    public function handle(DepthMapService $depth): void
    {
        $depth->generate($this->rowId);
    }
}
