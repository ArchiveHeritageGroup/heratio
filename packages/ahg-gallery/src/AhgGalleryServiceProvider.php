<?php

namespace AhgGallery;

use Illuminate\Support\ServiceProvider;

class AhgGalleryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')
            ->group(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'ahg-gallery');

        // Dropdown Manager values this package ships, on first boot (once per release).
        \AhgCore\Services\PackageInstaller::seedDropdownsOnce(dirname(__DIR__), 'gallery');

        if ($this->app->runningInConsole()) {
            $this->commands([
                \AhgGallery\Console\Commands\ImportGalleryCsvCommand::class,
                \AhgGallery\Console\Commands\SeedGalleryDemoCommand::class,
            ]);
        }
    }
}
