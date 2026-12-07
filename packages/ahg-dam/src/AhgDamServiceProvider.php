<?php

namespace AhgDam;

use Illuminate\Support\ServiceProvider;

class AhgDamServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')
            ->group(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'ahg-dam');

        // Dropdown Manager values this package ships, on first boot (once per release).
        \AhgCore\Services\PackageInstaller::seedDropdownsOnce(dirname(__DIR__), 'dam');

        if ($this->app->runningInConsole()) {
            $this->commands([
                \AhgDam\Console\Commands\ImportDamCsvCommand::class,
            ]);
        }
    }
}
