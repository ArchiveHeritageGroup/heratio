<?php

/**
 * AhgDecisionRecordsServiceProvider - decision records (heratio#1851).
 *
 * Keeps the records of decisions that other systems make: a capture API,
 * classified outcomes, a signed hash chain, retention under records
 * management, legal holds, review bundles, handover as an accession, reports
 * and RiC-O / PROV-O export. Tables come from the migration
 * 2026_12_26_220000_decision_records_1851.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Providers;

use AhgDecisionRecords\Console\VerifyChainCommand;
use AhgDecisionRecords\Services\DecisionIntegrityService;
use AhgDecisionRecords\Services\OutcomeClasses;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AhgDecisionRecordsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(OutcomeClasses::class);
        $this->app->scoped(DecisionIntegrityService::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'decision-records');
        Route::group([], __DIR__.'/../../routes/api.php');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        if ($this->app->runningInConsole()) {
            $this->commands([VerifyChainCommand::class]);
        }
    }
}
