<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A picture placed in a room can lie flat instead of standing or hanging. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ahg_exhibition_placement') && ! Schema::hasColumn('ahg_exhibition_placement', 'lay_flat')) {
            Schema::table('ahg_exhibition_placement', fn (Blueprint $t) => $t->boolean('lay_flat')->nullable()->default(0));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ahg_exhibition_placement') && Schema::hasColumn('ahg_exhibition_placement', 'lay_flat')) {
            Schema::table('ahg_exhibition_placement', fn (Blueprint $t) => $t->dropColumn('lay_flat'));
        }
    }
};
