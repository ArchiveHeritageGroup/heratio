<?php

/**
 * AhgReparativeServiceProvider - reparative description review (heratio#1862).
 *
 * Guideline packs in the MicroPasts format (neutral starter pack in core,
 * market and language packs registered by their own packages), a deterministic
 * scan, a review queue, revisions kept as versions, recorded decisions, content
 * notes on the public record page, an optional AI suggestion through the AHG AI
 * gateway (off by default), reports and linked-data exports. Tables come from
 * the migration 2026_12_27_100000_reparative_description_review_1862.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Providers;

use AhgReparative\Console\ReparativePacksCommand;
use AhgReparative\Console\ReparativeScanCommand;
use AhgReparative\Services\PackRegistry;
use AhgReparative\Services\PackService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AhgReparativeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'reparative');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        PackRegistry::register(PackRegistry::corePack());
        if ($this->app->runningInConsole()) {
            $this->commands([ReparativeScanCommand::class, ReparativePacksCommand::class]);
        }
        $this->installStarterPack();
    }

    /** First boot after the migration: install the neutral starter pack once. */
    private function installStarterPack(): void
    {
        try {
            if (cache()->get('reparative:starter-checked') || ! Schema::hasTable('reparative_pack')) {
                return;
            }
            if (! DB::table('reparative_pack')->where('is_core', 1)->exists()) {
                $this->app->make(PackService::class)->importFile(PackRegistry::corePack(), null, true);
            }
            cache()->forever('reparative:starter-checked', true);
        } catch (\Throwable $e) {
            // Never break boot; `php artisan ahg:reparative-packs --sync` installs it.
        }
    }
}
