<?php

/*
 * heratio#1800 - Request to Exhibit: people without an account ask for a
 * museum or gallery item for a place of theirs. The request is an ordinary
 * artwork_request marked origin = external, with the extra details the public
 * form asks for. Purposes and conditions go into the Dropdown Manager; the
 * site switches go into ahg_settings (all off by default except the two
 * compulsory conditions).
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'origin' => "VARCHAR(20) NOT NULL DEFAULT 'internal' COMMENT 'internal, external'",
        'organisation' => 'VARCHAR(255) NULL',
        'requester_phone' => 'VARCHAR(50) NULL',
        'placement_address' => 'TEXT NULL',
        'placement_responsible' => 'VARCHAR(255) NULL',
        'conditions_json' => 'TEXT NULL COMMENT \'answers per artwork_exhibit_condition code\'',
        'consent_at' => 'DATETIME NULL',
        'receipt_token' => 'CHAR(40) NULL',
        'approval_route' => "VARCHAR(20) NULL COMMENT 'loan, placement'",
    ];

    public function up(): void
    {
        if (Schema::hasTable('artwork_request')) {
            foreach (self::COLUMNS as $column => $definition) {
                if (! Schema::hasColumn('artwork_request', $column)) {
                    DB::statement("ALTER TABLE artwork_request ADD COLUMN `{$column}` {$definition}");
                }
            }
            $hasIndex = DB::selectOne("SELECT COUNT(*) AS n FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'artwork_request' AND index_name = 'uniq_artwork_request_receipt'");
            if (! $hasIndex->n) {
                DB::statement('ALTER TABLE artwork_request ADD UNIQUE KEY uniq_artwork_request_receipt (receipt_token)');
            }
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [
                ['artwork_exhibit_purpose', 'Request to Exhibit purpose', [
                    'exhibition' => 'Exhibition', 'display' => 'Display', 'event' => 'Event',
                    'education' => 'Education', 'research' => 'Research', 'other' => 'Other',
                ]],
                ['artwork_exhibit_condition', 'Request to Exhibit condition', [
                    'security' => 'Security', 'light_climate' => 'Light and climate', 'public_access' => 'Public access',
                    'insurance' => 'Insurance', 'transport' => 'Transport', 'hanging' => 'Hanging and mounting',
                ]],
            ];
            foreach ($rows as [$taxonomy, $label, $values]) {
                $order = 10;
                foreach ($values as $code => $valueLabel) {
                    DB::statement(
                        'INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, sort_order, is_active, created_at)
                         VALUES (?, ?, ?, ?, ?, ?, 1, NOW())',
                        [$taxonomy, $label, 'exhibition_loan', $code, $valueLabel, $order]
                    );
                    $order += 10;
                }
            }
        }

        if (Schema::hasTable('ahg_settings')) {
            $settings = [
                'artwork_exhibit_enabled' => ['0', 'boolean', 'Show the Request to Exhibit button on museum and gallery records'],
                'artwork_exhibit_required_conditions' => ['security,insurance', 'string', 'Request to Exhibit conditions the requester must answer (codes, comma separated)'],
                'artwork_exhibit_require_loan_agreement' => ['0', 'boolean', 'A signed loan agreement must be on the loan before the handover can be signed'],
                'artwork_handover_required_internal' => ['0', 'boolean', 'Internal placements also need a signed handover document before items are handed over'],
                'artwork_exhibit_privacy_notice' => ['', 'text', 'Privacy notice on the Request to Exhibit form (blank = standard wording)'],
                'artwork_handover_wording' => ['', 'text', 'Wording above the signatures on the handover document (blank = standard wording)'],
            ];
            foreach ($settings as $key => [$value, $type, $description]) {
                DB::statement(
                    'INSERT IGNORE INTO ahg_settings (setting_key, setting_value, setting_type, setting_group, description) VALUES (?, ?, ?, ?, ?)',
                    [$key, $value, $type, 'artwork_request', $description]
                );
            }
        }
    }

    public function down(): void
    {
        // Columns, dropdown rows and settings are left in place: they may hold
        // requests and site choices.
    }
};
