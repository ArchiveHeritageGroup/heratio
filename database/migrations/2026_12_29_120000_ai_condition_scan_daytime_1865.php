<?php

/**
 * heratio#1865: ahg:ai-condition-scan now does real work through the AI
 * gateway. The scheduled row stays as the site left it (off unless someone
 * switched it on), but its description is brought up to date, and the old
 * 03:00 default moves to weekdays at 10:00, because AI work runs in the day.
 * The damage_severity dropdown the assessment uses had no seed, so a fresh
 * install lacked it; its three values are added where missing.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ahg_dropdown')) {
            foreach ([['minor', 'Minor', '#28a745', 10], ['moderate', 'Moderate', '#ffc107', 20], ['severe', 'Severe', '#dc3545', 30]] as [$code, $label, $color, $sort]) {
                if (! DB::table('ahg_dropdown')->where('taxonomy', 'damage_severity')->where('code', $code)->exists()) {
                    DB::table('ahg_dropdown')->insert([
                        'taxonomy' => 'damage_severity', 'taxonomy_label' => 'Damage Severity', 'taxonomy_section' => 'condition',
                        'code' => $code, 'label' => $label, 'color' => $color, 'sort_order' => $sort, 'is_default' => 0, 'is_active' => 1,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
        if (! Schema::hasTable('cron_schedule')) {
            return;
        }

        DB::table('cron_schedule')->where('slug', 'ai-condition-scan')->update([
            'description' => \AhgCore\Services\CronSchedulerService::AI_CONDITION_SCAN_UNAVAILABLE,
            'updated_at' => now(),
        ]);
        DB::table('cron_schedule')->where('slug', 'ai-condition-scan')->where('cron_expression', '0 3 * * *')
            ->update(['cron_expression' => '0 10 * * 1-5']);
    }

    public function down(): void
    {
        // Not reversed: the old description said the command does nothing.
    }
};
