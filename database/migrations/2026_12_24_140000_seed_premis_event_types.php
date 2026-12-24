<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * PREMIS event types in the Dropdown Manager. They were never seeded, so a new
 * install had none: preservation events could not be typed, and imported
 * provenance histories fell back to depositor_history. Existing rows are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        $now = now();
        foreach ([
            ['capture', 'Capture', '#007bff', 10],
            ['compression', 'Compression', '#28a745', 20],
            ['creation', 'Creation', '#6f42c1', 30],
            ['deaccession', 'Deaccession', '#dc3545', 40],
            ['decompression', 'Decompression', '#17a2b8', 50],
            ['decryption', 'Decryption', '#fd7e14', 60],
            ['deletion', 'Deletion', '#343a40', 70],
            ['digital_signature_validation', 'Digital Signature Validation', '#ffc107', 80],
            ['dissemination', 'Dissemination', '#e83e8c', 90],
            ['encryption', 'Encryption', '#20c997', 100],
            ['fixity_check', 'Fixity Check', '#28a745', 110],
            ['format_identification', 'Format Identification', '#007bff', 120],
            ['ingestion', 'Ingestion', '#6f42c1', 130],
            ['message_digest_calculation', 'Message Digest Calculation', '#17a2b8', 140],
            ['migration', 'Migration', '#fd7e14', 150],
            ['normalization', 'Normalization', '#ffc107', 160],
            ['replication', 'Replication', '#28a745', 170],
            ['validation', 'Validation', '#007bff', 180],
            ['virus_check', 'Virus Check', '#dc3545', 190],
        ] as [$code, $label, $color, $sort]) {
            $exists = DB::table('ahg_dropdown')->where('taxonomy', 'premis_event_type')->where('code', $code)->exists();
            if (! $exists) {
                DB::table('ahg_dropdown')->insert([
                    'taxonomy' => 'premis_event_type', 'taxonomy_label' => 'PREMIS Event Type', 'taxonomy_section' => 'preservation',
                    'code' => $code, 'label' => $label, 'color' => $color, 'sort_order' => $sort,
                    'is_default' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Rows may be in use by preservation events; leave them.
    }
};
