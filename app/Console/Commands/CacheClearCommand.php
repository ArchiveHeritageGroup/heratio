<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Clears Heratio's own Laravel caches only. It used to empty another
 * application's cache folder on the same host as well; Heratio has no such
 * cache, so that step is gone.
 */
class CacheClearCommand extends Command
{
    protected $signature = 'heratio:cache:clear';

    protected $description = 'Clear Heratio\'s caches (application, views, routes, config)';

    public function handle(): int
    {
        $this->info('Clearing caches...');
        $this->call('cache:clear');
        $this->call('view:clear');
        $this->call('route:clear');
        $this->call('config:clear');
        $this->info('All caches cleared.');

        return self::SUCCESS;
    }
}
