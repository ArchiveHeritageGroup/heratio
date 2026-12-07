<?php

namespace AhgCdpa\Providers;

use Illuminate\Support\ServiceProvider;

class AhgCdpaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'cdpa');

        // Dropdown Manager values this package ships, on first boot (once per release).
        \AhgCore\Services\PackageInstaller::seedDropdownsOnce(dirname(__DIR__, 2), 'cdpa');
    }
}
