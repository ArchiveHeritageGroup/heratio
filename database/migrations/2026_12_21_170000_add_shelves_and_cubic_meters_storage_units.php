<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Storage locations can be measured in shelves and cubic meters, as strongrooms
 * already can, so a CSV file that uses them imports (heratio#1819).
 * insertOrIgnore on (taxonomy, code) never overwrites an edit.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach ([['shelves', 'Shelves', 70], ['cubic_meters', 'Cubic meters', 80]] as [$code, $label, $order]) {
            DB::table('ahg_dropdown')->insertOrIgnore([
                'taxonomy' => 'storage_capacity_unit', 'taxonomy_label' => 'Storage capacity unit', 'taxonomy_section' => 'storage',
                'code' => $code, 'label' => $label, 'sort_order' => $order, 'is_default' => 0, 'is_active' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Additive only.
    }
};
