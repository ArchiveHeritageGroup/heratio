<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Dropdown Manager rule, third pass: the last real vocabularies that were
 * still hard-coded <option> lists - retention schedule status filter, NMMZ
 * site / permit / heritage impact assessment status filters, the research
 * retrieval queue status, the research graph and timeline filters, and the
 * accession default priority setting.
 *
 * Codes are exactly the values the pages always used, so existing records
 * and saved settings keep matching. insertOrIgnore on (taxonomy, code) never
 * overwrites a row an administrator already edited. Codes added to a
 * taxonomy that already existed (see EXTENDED) take the sort order given.
 */
return new class extends Migration
{
    /** Taxonomies that existed before; the sort order of each new code is given explicitly. */
    public const EXTENDED = ['rm_schedule_status', 'nmmz_site_protection_status', 'material_request_status'];

    /** [taxonomy, taxonomy label, section, [[code, label, sort], ...]] */
    public const TAXONOMIES = [
        ['rm_schedule_status', 'Retention Schedule Status', 'records', [['active', 'Active', 25], ['expired', 'Expired', 60]]],
        ['nmmz_site_protection_status', 'Site protection status', 'heritage_monuments', [['destroyed', 'Destroyed', 40]]],
        ['nmmz_permit_status', 'Export permit status', 'heritage_monuments', [['pending', 'Pending', 10], ['approved', 'Approved', 20], ['rejected', 'Rejected', 30], ['expired', 'Expired', 40]]],
        ['nmmz_hia_status', 'Heritage impact assessment status', 'heritage_monuments', [['pending', 'Pending Review', 10], ['approved', 'Approved', 20], ['rejected', 'Rejected', 30], ['conditions', 'Approved with Conditions', 40]]],
        ['material_request_status', 'Material Request Status', 'research', [['requested', 'Requested', 10], ['in_transit', 'In Transit', 15], ['delivered', 'Delivered', 30], ['in_use', 'In Use', 40], ['returned', 'Returned', 50], ['unavailable', 'Unavailable', 60]]],
        ['assertion_type', 'Assertion Type', 'research', [['biographical', 'Biographical', 10], ['chronological', 'Chronological', 20], ['spatial', 'Spatial', 30], ['relational', 'Relational', 40], ['attributive', 'Attributive', 50]]],
        ['research_assertion_status', 'Assertion status', 'research', [['proposed', 'Proposed', 10], ['verified', 'Verified', 20], ['disputed', 'Disputed', 30]]],
        ['research_timeline_date_type', 'Timeline event type', 'research', [['event', 'Event', 10], ['creation', 'Creation', 20], ['accession', 'Accession', 30], ['publication', 'Publication', 40]]],
        ['accession_priority', 'Accession default priority', 'accession', [['low', 'Low', 10], ['normal', 'Normal', 20], ['high', 'High', 30], ['urgent', 'Urgent', 40]]],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach (self::TAXONOMIES as [$taxonomy, $taxonomyLabel, $section, $values]) {
            // An existing taxonomy keeps its own label and section.
            $existing = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->first(['taxonomy_label', 'taxonomy_section']);
            $rows = [];
            foreach ($values as [$code, $label, $sort]) {
                $rows[] = [
                    'taxonomy' => $taxonomy,
                    'taxonomy_label' => $existing->taxonomy_label ?? $taxonomyLabel,
                    'taxonomy_section' => $existing->taxonomy_section ?? $section,
                    'code' => $code, 'label' => $label, 'sort_order' => $sort, 'is_default' => 0, 'is_active' => 1,
                    'metadata' => null, 'created_at' => now(), 'updated_at' => now(),
                ];
            }
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        // Additive only.
    }
};
