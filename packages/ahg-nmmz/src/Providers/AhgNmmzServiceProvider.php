<?php

namespace AhgNmmz\Providers;

use Illuminate\Support\ServiceProvider;

class AhgNmmzServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')
            ->group(__DIR__.'/../../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'ahg-nmmz');

        // Dropdown Manager values this package ships, on first boot (once per release).
        \AhgCore\Services\PackageInstaller::seedDropdownsOnce(dirname(__DIR__, 2), 'nmmz');
    }
}
