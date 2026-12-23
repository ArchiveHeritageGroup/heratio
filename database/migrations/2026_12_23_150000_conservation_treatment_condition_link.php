<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Conservation treatments (heratio#1823): a treatment can name the condition
 * check whose recommendation started it. The treatment statuses and types are
 * Dropdown Manager groups; insertOrIgnore on (taxonomy, code) never
 * overwrites an edit. Additive only.
 */
return new class extends Migration
{
    public const TAXONOMIES = [
        ['conservation_treatment_status', 'Conservation treatment status', [['proposed', 'Proposed'], ['in_progress', 'In progress'], ['completed', 'Completed']]],
        ['conservation_treatment_type', 'Conservation treatment type', [['cleaning', 'Cleaning'], ['stabilisation', 'Stabilisation'], ['consolidation', 'Consolidation'], ['repair', 'Repair'], ['restoration', 'Restoration'], ['preventive', 'Preventive care'], ['other', 'Other']]],
    ];

    public function up(): void
    {
        if (Schema::hasTable('spectrum_conservation') && ! Schema::hasColumn('spectrum_conservation', 'condition_check_id')) {
            Schema::table('spectrum_conservation', function (Blueprint $t) {
                $t->integer('condition_check_id')->nullable()->after('object_id');
                $t->index('condition_check_id', 'idx_conservation_condition_check');
            });
        }

        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as [$taxonomy, $taxonomyLabel, $values]) {
            foreach ($values as $i => [$code, $label]) {
                DB::table('ahg_dropdown')->insertOrIgnore([
                    'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => 'spectrum',
                    'code' => $code, 'label' => $label, 'sort_order' => ($i + 1) * 10, 'is_default' => $i === 0 ? 1 : 0, 'is_active' => 1,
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
