<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Retired. It used to start another application's job worker, which worked on
 * that application's data, not Heratio's. Heratio's background jobs run on the
 * queue worker.
 */
class JobWorkerCommand extends Command
{
    protected $signature = 'heratio:jobs:worker
        {--once : Ignored}
        {--sleep=5 : Ignored}';

    protected $description = 'Retired: use queue:work (Heratio jobs run on the queue worker)';

    public function handle(): int
    {
        $this->error('heratio:jobs:worker is retired. Heratio\'s background jobs run on the queue worker:');
        $this->line('  php artisan queue:work            (jobs such as finding aids and exports)');
        $this->line('  php artisan heratio:queue:work    (the AHG task queue)');

        return self::FAILURE;
    }
}
