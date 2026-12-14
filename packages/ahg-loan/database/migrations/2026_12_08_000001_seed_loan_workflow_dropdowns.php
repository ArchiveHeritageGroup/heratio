<?php

/*
 * Loan type, loan status and tour commitment move to the Dropdown Manager.
 * The loan_status and loan_type taxonomies already existed but held codes no
 * loan ever stores (pending_approval, active, overdue; incoming, outgoing),
 * so the forms and the loan list kept their own hard-coded lists. This adds
 * the codes the loan workflow really uses, so every one has a row to name
 * and order. INSERT IGNORE: rows a site has edited are left as they are, and
 * the old codes are not touched (the forms skip codes the workflow lacks).
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** taxonomy => [label, [code, label, sort]...]. Same rows as database/seed_dropdowns.sql. */
    private const ROWS = [
        'loan_type' => ['Loan Type', [
            ['out', 'Outgoing (lending)', 10], ['in', 'Incoming (borrowing)', 20],
        ]],
        'loan_status' => ['Loan Status', [
            ['draft', 'Draft', 10], ['submitted', 'Submitted', 12], ['under_review', 'Under Review', 14],
            ['approved', 'Approved', 30], ['preparing', 'Preparing', 32], ['dispatched', 'Dispatched', 34],
            ['in_transit', 'In Transit', 50], ['received', 'Received', 52], ['on_loan', 'On Loan', 54],
            ['return_requested', 'Return Requested', 56], ['returned', 'Returned', 70], ['closed', 'Closed', 72],
            ['rejected', 'Rejected', 76], ['cancelled', 'Cancelled', 80],
        ]],
        'loan_tour_status' => ['Tour booking commitment', [
            ['committed', 'Committed (firm)', 10], ['tentative', 'Tentative (pencilled in)', 20],
        ]],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }

        foreach (self::ROWS as $taxonomy => [$taxonomyLabel, $rows]) {
            foreach ($rows as [$code, $label, $sort]) {
                DB::statement(
                    'INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, sort_order, is_active, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, 1, NOW())',
                    [$taxonomy, $taxonomyLabel, 'exhibition_loan', $code, $label, $sort]
                );
            }
        }
    }

    public function down(): void
    {
        // Left in place: the rows may have been edited in the Dropdown Manager.
    }
};
