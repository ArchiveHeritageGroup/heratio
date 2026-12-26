<?php

/**
 * heratio#1855 - transfer offer and selection.
 *
 * Tables come from database/migrations/2026_12_26_260000_transfer_offer_selection_1855.php.
 * Jurisdiction modules add packagers to PackagerRegistry (ahg-narssa: "narssa").
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Providers;

use AhgTransfer\Services\ManifestPackager;
use AhgTransfer\Services\PackagerRegistry;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AhgTransferServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PackagerRegistry::class, function () {
            $r = new PackagerRegistry;
            $r->register('manifest', ManifestPackager::class);

            return $r;
        });
    }

    public function boot(): void
    {
        Route::middleware('web')->group(__DIR__.'/../../routes/web.php');
        Route::middleware('api')->group(__DIR__.'/../../routes/api.php');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'ahg-transfer');
    }
}
