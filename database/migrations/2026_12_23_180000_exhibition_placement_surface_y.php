<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * heratio#1793: an exhibition placement can sit inside a library display case at a
 * set height (metres), with no table or pedestal of its own. NULL keeps the old
 * behaviour.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ahg_exhibition_placement') && ! Schema::hasColumn('ahg_exhibition_placement', 'surface_y')) {
            Schema::table('ahg_exhibition_placement', function (Blueprint $table) {
                $table->decimal('surface_y', 5, 3)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ahg_exhibition_placement', 'surface_y')) {
            Schema::table('ahg_exhibition_placement', fn (Blueprint $table) => $table->dropColumn('surface_y'));
        }
    }
};
