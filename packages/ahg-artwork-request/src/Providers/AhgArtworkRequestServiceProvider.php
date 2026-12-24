<?php

/*
 * AhgArtworkRequestServiceProvider - staff artwork placement requests (#1459).
 *
 * Registered explicitly in bootstrap/providers.php with a PSR-4 autoload entry
 * in the root composer.json, following ahg-archaeology / ahg-articles. That
 * avoids a composer require and so leaves composer.lock untouched.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgArtworkRequest\Providers;

use AhgArtworkRequest\Controllers\ArtworkRequestController;
use Illuminate\Support\ServiceProvider;

class AhgArtworkRequestServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/ahg-artwork-request.php', 'ahg-artwork-request');

        // `/artwork-request` is a single top-level segment, so it must be
        // registered before the locked `/{slug}` catch-all or the screens 404
        // while their own child routes resolve. Loading the route file from
        // boot() is too late. Same approach as ahg-archaeology.
        $this->callAfterResolving('router', function ($router) {
            // heratio#1800: Request to Exhibit, public (no account). Two
            // segments, so clear of the /{slug} catch-all. The form posts are
            // rate-limited per address; the receipt is opened by its token only.
            $router->middleware(['web'])->prefix('request-to-exhibit')->group(function () use ($router) {
                $router->get('/receipt/{token}', [\AhgArtworkRequest\Controllers\ExhibitRequestController::class, 'receipt'])
                    ->where('token', '[a-f0-9]{40}')->middleware('throttle:30,1')->name('artwork-exhibit.receipt');
                $router->get('/{slug}', [\AhgArtworkRequest\Controllers\ExhibitRequestController::class, 'form'])
                    ->where('slug', '[A-Za-z0-9][A-Za-z0-9_-]*')->name('artwork-exhibit.form');
                $router->post('/{slug}', [\AhgArtworkRequest\Controllers\ExhibitRequestController::class, 'submit'])
                    ->where('slug', '[A-Za-z0-9][A-Za-z0-9_-]*')->middleware('throttle:5,10')->name('artwork-exhibit.submit');
            });

            $router->middleware(['web', 'auth'])->prefix('artwork-request')->group(function () use ($router) {
                // My requests.
                $router->get('/', [ArtworkRequestController::class, 'index'])
                    ->name('artwork-request.index');

                // Ask for works (any authenticated user). Declared before /{id}.
                $router->match(['get', 'post'], '/new', [ArtworkRequestController::class, 'requestForm'])
                    ->name('artwork-request.new');

                // Clash JSON for the request form.
                $router->get('/availability', [ArtworkRequestController::class, 'availability'])
                    ->name('artwork-request.availability');

                // Work picker for the request form (JSON).
                $router->get('/works', [ArtworkRequestController::class, 'searchWorks'])
                    ->name('artwork-request.works');

                // Staff screens - editors and administrators.
                $router->match(['get', 'post'], '/review', [ArtworkRequestController::class, 'review'])
                    ->middleware('acl:update')->name('artwork-request.review');
                $router->get('/placements', [ArtworkRequestController::class, 'placements'])
                    ->middleware('acl:update')->name('artwork-request.placements');

                // Approver settings - administrator-only (enforced in the controller).
                $router->match(['get', 'post'], '/approvers', [ArtworkRequestController::class, 'approvers'])
                    ->name('artwork-request.approvers');

                // Loan hand-off for an approved request.
                // heratio#1840: delete or withdraw; who may is checked in the controller.
                $router->post('/{id}/delete', [ArtworkRequestController::class, 'destroy'])
                    ->whereNumber('id')->name('artwork-request.destroy');

                $router->post('/{id}/create-loan', [ArtworkRequestController::class, 'createLoan'])
                    ->whereNumber('id')->middleware('acl:update')->name('artwork-request.create-loan');

                // heratio#1800: after approval, internal placement or formal loan.
                $router->post('/{id}/route', [ArtworkRequestController::class, 'chooseRoute'])
                    ->whereNumber('id')->middleware('acl:update')->name('artwork-request.route');

                // Request to Exhibit site settings - administrator-only (controller).
                $router->post('/exhibit-settings', [ArtworkRequestController::class, 'exhibitSettings'])
                    ->middleware('admin')->name('artwork-request.exhibit-settings');

                // A placement starts (work handed over) and ends (work back).
                $router->post('/{id}/issue', [ArtworkRequestController::class, 'issue'])
                    ->whereNumber('id')->middleware('acl:update')->name('artwork-request.issue');
                $router->post('/{id}/return', [ArtworkRequestController::class, 'returnWorks'])
                    ->whereNumber('id')->middleware('acl:update')->name('artwork-request.return');

                // One request. Numeric-only, and declared last, so none of the
                // word routes above are ever captured as an id.
                $router->get('/{id}', [ArtworkRequestController::class, 'view'])
                    ->whereNumber('id')->name('artwork-request.view');
            });
        });
    }

    public function boot(): void
    {
        // Migrations must be loaded here or they silently never run and prod
        // drifts behind dev without any error.
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');

        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'ahg-artwork-request');

        if ($this->app->runningInConsole()) {
            $this->commands([
                \AhgArtworkRequest\Console\Commands\ArtworkRemindCommand::class,
            ]);
        }
    }
}
