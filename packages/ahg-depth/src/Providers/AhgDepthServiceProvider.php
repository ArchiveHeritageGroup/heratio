<?php

/**
 * AhgDepthServiceProvider - depth pop-out for photographs (heratio#1857).
 *
 * Depth maps for still images, made through the AHG AI gateway (off by
 * default, 06:00-18:00 SAST only) or uploaded by staff, reviewed by an
 * archivist, and shown as a 2.5D parallax "Depth" view on the record page.
 * Tables come from the migration 2026_12_27_300000_depth_pop_out_1857.
 *
 * The engine is bound to DepthEngine, so another engine can replace the
 * gateway one without touching the queue, the review or the viewer.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Providers;

use AhgDepth\Console\DepthGenerateCommand;
use AhgDepth\Contracts\DepthEngine;
use AhgDepth\Engines\GatewayDepthEngine;
use Illuminate\Support\ServiceProvider;

class AhgDepthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bindIf(DepthEngine::class, GatewayDepthEngine::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'ahg-depth');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        if ($this->app->runningInConsole()) {
            $this->commands([DepthGenerateCommand::class]);
        }
    }
}
