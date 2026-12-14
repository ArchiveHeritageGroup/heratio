<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * QA tick lists 14 and 15 (8 Dec 2026).
 *
 * 1. display_collection_type shipped empty, so Bulk Set Object Types had no
 *    type to choose and no record could be typed. Seed the five sector types
 *    the GLAM browse renders (same rows as ahg-display install.sql and PSIS).
 * 2. Heritage portal and accounting forms kept their option lists in code.
 *    Seed them into the Dropdown Manager with the same values, so they can be
 *    relabelled and reordered there. Existing rows are left alone.
 */
return new class extends Migration
{
    private const TAXONOMIES = [
        'heritage_hero_effect' => ['Heritage hero background effect', ['kenburns' => 'Ken Burns', 'fade' => 'Fade', 'none' => 'None']],
        'heritage_featured_source_type' => ['Heritage featured collection source', ['archival' => 'Archival Collection (Fonds)', 'iiif' => 'IIIF Collection (Manifest)']],
        'heritage_hero_overlay_type' => ['Heritage hero overlay', ['gradient' => 'Gradient', 'solid' => 'Solid', 'none' => 'None']],
        'heritage_hero_text_position' => ['Heritage hero text position', ['left' => 'Left', 'center' => 'Center', 'right' => 'Right', 'bottom-left' => 'Bottom left', 'bottom-right' => 'Bottom right']],
        'heritage_hero_cta_style' => ['Heritage hero button style', ['primary' => 'Primary', 'secondary' => 'Secondary', 'light' => 'Light', 'outline' => 'Outline']],
        'heritage_popia_severity' => ['Privacy flag severity', ['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low']],
        'heritage_popia_flag_type' => ['Privacy flag type', ['personal_info' => 'Personal Information', 'sensitive' => 'Sensitive Data', 'children' => "Children's Data", 'health' => 'Health Information']],
        'heritage_valuation_method' => ['Heritage valuation method (Add Valuation)', [
            'market_value' => 'Market value', 'depreciated_replacement_cost' => 'Depreciated replacement cost',
            'replacement_cost' => 'Replacement cost', 'income_approach' => 'Income approach', 'cost' => 'Cost',
            'insurance_valuation' => 'Insurance valuation', 'expert_appraisal' => 'Expert appraisal', 'nominal' => 'Nominal / R1',
        ]],
        'heritage_oci_entry_type' => ['OCI entry kind (Record OCI movement)', [
            'revaluation' => 'Revaluation (use previous + new value)', 'impairment' => 'Impairment (use amount)',
            'reversal' => 'Reversal of prior impairment (use amount)', 'disposal' => 'Disposal (use proceeds + carrying at disposal)',
        ]],
    ];

    private const TYPES = [
        [1, 'archive', 'fa-archive', 'success', 10, 'Archive', 'ISAD(G) hierarchical view'],
        [2, 'museum', 'fa-landmark', 'warning', 20, 'Museum', 'Collections procedures object records'],
        [3, 'gallery', 'fa-palette', 'info', 30, 'Gallery', 'Artwork and artist focus'],
        [4, 'library', 'fa-book', 'primary', 40, 'Library', 'Bibliographic view'],
        [5, 'dam', 'fa-images', 'danger', 50, 'Photo/DAM', 'Visual grid and lightbox'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('display_collection_type') && Schema::hasTable('display_collection_type_i18n')) {
            foreach (self::TYPES as [$id, $code, $icon, $color, $sort, $name, $desc]) {
                if (DB::table('display_collection_type')->where('code', $code)->exists()) {
                    continue;
                }
                DB::table('display_collection_type')->insert(['id' => $id, 'code' => $code, 'icon' => $icon, 'color' => $color, 'sort_order' => $sort, 'is_active' => 1]);
                DB::table('display_collection_type_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name, 'description' => $desc]);
            }
        }

        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as $taxonomy => [$taxonomyLabel, $values]) {
            $i = 0;
            foreach ($values as $code => $label) {
                $i++;
                if (DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('code', $code)->exists()) {
                    continue;
                }
                DB::table('ahg_dropdown')->insert([
                    'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'code' => $code, 'label' => $label,
                    'sort_order' => $i * 10, 'is_default' => $i === 1 ? 1 : 0, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('ahg_dropdown')->whereIn('taxonomy', array_keys(self::TAXONOMIES))->delete();
    }
};
