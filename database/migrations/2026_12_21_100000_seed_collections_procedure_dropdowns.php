<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Dropdown Manager groups for the collections procedure forms (heratio#1817).
 * The forms offer the same values without these rows; the rows make them
 * editable. insertOrIgnore on (taxonomy, code) never overwrites an edit.
 */
return new class extends Migration
{
    public const TAXONOMIES = [
        ['object_entry_method', 'Object entry method', [['in_person', 'Brought in person'], ['courier', 'Courier or post'], ['collected', 'Collected by staff'], ['found_in_collection', 'Found in the collection'], ['other', 'Other']]],
        ['object_exit_reason', 'Object exit reason', [['loan', 'Loan'], ['return_to_owner', 'Return to owner'], ['conservation', 'Conservation'], ['transfer', 'Transfer'], ['disposal', 'Disposal'], ['other', 'Other']]],
        ['inventory_check_result', 'Inventory check result', [['found', 'Found where expected'], ['found_elsewhere', 'Found somewhere else'], ['not_found', 'Not found']]],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as [$taxonomy, $taxonomyLabel, $values]) {
            foreach ($values as $i => [$code, $label]) {
                DB::table('ahg_dropdown')->insertOrIgnore([
                    'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => 'spectrum',
                    'code' => $code, 'label' => $label, 'sort_order' => ($i + 1) * 10, 'is_default' => 0, 'is_active' => 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Additive only.
    }
};
