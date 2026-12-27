<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * rotation_speed is degrees per second (the viewer's rotation-per-second, the
 * edit form allows 0 to 360, an upload writes 30), but the column was
 * decimal(3,2), which holds at most 9.99: saving a 3D model's settings or
 * uploading a model failed with "Out of range value". Widened to decimal(5,2).
 * Existing values are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['object_3d_model', 'object_3d_settings'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'rotation_speed')) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `rotation_speed` DECIMAL(5,2) DEFAULT '30.00'");
            }
        }
    }

    public function down(): void
    {
        // Narrowing would fail on any value of 10 or more; left as is.
    }
};
