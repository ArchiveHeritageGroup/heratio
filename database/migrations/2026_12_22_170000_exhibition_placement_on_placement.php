<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * heratio#1793: an exhibition placement can stand on top of another placement
 * (for example a bowl on a museum table). Null means it stands on its own.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ahg_exhibition_placement') && ! Schema::hasColumn('ahg_exhibition_placement', 'on_placement_id')) {
            Schema::table('ahg_exhibition_placement', function (Blueprint $table) {
                $table->integer('on_placement_id')->nullable()->index('ix_exh_placement_on');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('ahg_exhibition_placement', 'on_placement_id')) {
            Schema::table('ahg_exhibition_placement', function (Blueprint $table) {
                $table->dropIndex('ix_exh_placement_on');
                $table->dropColumn('on_placement_id');
            });
        }
    }
};
