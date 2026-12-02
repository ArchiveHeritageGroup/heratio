<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-object visit columns. They were only added by the package at start-up,
 * which stops at its first failure, so some installs never got them and the
 * walkthrough's presence call returned 500.
 */
return new class extends Migration
{
    private const COLUMNS = ['cur_object' => 'integer', 'object_entered_at' => 'dateTime', 'object_seconds_json' => 'json'];

    public function up(): void
    {
        if (! Schema::hasTable('ahg_exhibition_visit')) {
            return;
        }
        foreach (self::COLUMNS as $column => $type) {
            if (! Schema::hasColumn('ahg_exhibition_visit', $column)) {
                Schema::table('ahg_exhibition_visit', fn (Blueprint $t) => $t->{$type}($column)->nullable());
            }
        }
    }

    public function down(): void
    {
        // The columns may predate this migration and hold visit data: keep them.
    }
};
