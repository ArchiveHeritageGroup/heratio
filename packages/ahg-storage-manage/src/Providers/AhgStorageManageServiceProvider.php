<?php

namespace AhgStorageManage\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AhgStorageManageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')
            ->group(__DIR__.'/../../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'ahg-storage-manage');
        $this->install();

        if ($this->app->runningInConsole()) {
            $this->commands([
                // heratio#1528 - flat location fields into the location tree.
                \AhgStorageManage\Commands\StorageMigrateFlatLocationsCommand::class,
                \AhgStorageManage\Commands\StorageLocationImportCommand::class,
            ]);
        }
    }

    /**
     * First-boot self-install of the storage-location tables (heratio#1514) and
     * the location-type dropdown. install.sql is all CREATE TABLE IF NOT EXISTS
     * plus an INSERT IGNORE closure backfill, so re-running it is harmless.
     */
    private function install(): void
    {
        try {
            // Both tables are checked, not just the closure: an install that
            // predates the movement log (v1.155.x) already has the closure, so
            // a closure-only guard would never give it the movement tables.
            if (! Schema::hasTable('ahg_storage_location_closure')
                || ! Schema::hasTable('ahg_storage_movement')) {
                DB::unprepared((string) file_get_contents(__DIR__.'/../../database/install.sql'));
            }
        } catch (\Throwable $e) {
            Log::warning('ahg-storage-manage: table install skipped: '.$e->getMessage());
        }
        try {
            if (Schema::hasTable('ahg_dropdown')
                && DB::table('ahg_dropdown')->whereIn('taxonomy', ['storage_location_type', 'strongroom_capacity_unit'])
                    ->distinct()->count('taxonomy') < 2) {
                // Every statement is INSERT IGNORE, so a re-run only adds the
                // taxonomies an older install is missing.
                DB::unprepared((string) file_get_contents(__DIR__.'/../../database/seed_dropdowns.sql'));
            }
        } catch (\Throwable $e) {
            Log::warning('ahg-storage-manage: dropdown seed skipped: '.$e->getMessage());
        }
    }
}
