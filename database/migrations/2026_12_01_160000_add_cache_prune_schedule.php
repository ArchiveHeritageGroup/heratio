<?php

use AhgCore\Services\CronSchedulerService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Schedule ahg:cache-prune on existing installs (new ones get it from the defaults). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cron_schedule') || DB::table('cron_schedule')->where('slug', 'cache-prune')->exists()) {
            return;
        }
        $svc = new CronSchedulerService;
        if ($row = collect($svc->getDefaultSchedules())->firstWhere('slug', 'cache-prune')) {
            DB::table('cron_schedule')->insert(array_merge($row, [
                'next_run_at' => $svc->computeNextRun($row['cron_expression']),
                'created_at' => now(), 'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        DB::table('cron_schedule')->where('slug', 'cache-prune')->delete();
    }
};
