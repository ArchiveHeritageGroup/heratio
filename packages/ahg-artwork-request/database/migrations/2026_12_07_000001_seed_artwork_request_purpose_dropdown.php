<?php

/*
 * Artwork request purposes move to the Dropdown Manager (taxonomy
 * artwork_request_purpose), and the same codes are added to loan_purpose so a
 * loan created from a request has a valid purpose. Seeded with the codes the form has always stored,
 * so every existing request keeps a valid purpose. INSERT IGNORE: a site that
 * has already edited the list keeps its own labels and order.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }

        $order = 10;

        foreach (\AhgArtworkRequest\Services\ArtworkRequestService::PURPOSE_FALLBACK as $code => $label) {
            DB::statement(
                'INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, sort_order, is_active, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 1, NOW())',
                ['artwork_request_purpose', 'Artwork request purpose', 'exhibition_loan', $code, $label, $order]
            );
            $order += 10;
        }

        // A loan created from a request carries the request's purpose
        // (ArtworkRequestService::createLoan, 'office' when none was given),
        // so every purpose code must also be a valid loan_purpose. Same rows
        // as packages/ahg-loan/database/seed_dropdowns.sql for fresh installs.
        foreach (\AhgArtworkRequest\Services\ArtworkRequestService::LOAN_PURPOSES as $code => [$label, $sort]) {
            DB::statement(
                'INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, sort_order, is_active, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 1, NOW())',
                ['loan_purpose', 'Loan purpose', 'exhibition_loan', $code, $label, $sort]
            );
        }
    }

    public function down(): void
    {
        // Left in place: the rows may have been edited in the Dropdown Manager.
    }
};
