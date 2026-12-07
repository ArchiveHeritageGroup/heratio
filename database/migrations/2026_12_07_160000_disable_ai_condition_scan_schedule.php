<?php

/**
 * Audit H-22: ahg:ai-condition-scan does no work - there is no AHG gateway
 * route for condition assessment and no ConditionService behind it (#1268).
 * The schedule ran it nightly and the run looked green. The stored row (not
 * the seed) is what runs, so this disables it and says why in its
 * description, which the cron admin shows. Nothing is deleted; re-enable once
 * the gateway route and service exist.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cron_schedule')) {
            return;
        }

        DB::table('cron_schedule')->where('slug', 'ai-condition-scan')->update([
            'is_enabled' => 0,
            'description' => \AhgCore\Services\CronSchedulerService::AI_CONDITION_SCAN_UNAVAILABLE,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Not reversed: re-enabling would schedule a command that does nothing.
    }
};
