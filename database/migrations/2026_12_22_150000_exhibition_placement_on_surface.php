<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * heratio#1793: an exhibition placement can stand on the furniture under it
 * (a desk, table, case or uploaded model) instead of on a pedestal.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ahg_exhibition_placement') && ! Schema::hasColumn('ahg_exhibition_placement', 'on_surface')) {
            Schema::table('ahg_exhibition_placement', function (Blueprint $table) {
                $table->boolean('on_surface')->nullable()->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ahg_exhibition_placement', 'on_surface')) {
            Schema::table('ahg_exhibition_placement', fn (Blueprint $table) => $table->dropColumn('on_surface'));
        }
    }
};
