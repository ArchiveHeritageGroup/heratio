<?php

/*
 * Label template page size, barcode source and QR target move to the
 * Dropdown Manager (label_page_size, label_barcode_source, label_qr_target).
 * Each code has code behind it (a CSS page size, a field the barcode is read
 * from, what the QR holds), so the form only offers codes LabelTemplate
 * knows; the Dropdown Manager names, orders and switches them. INSERT
 * IGNORE: rows a site has edited are left as they are.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

use AhgLabel\Models\LabelTemplate;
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

        $lists = [
            'label_page_size' => ['Label page size', LabelTemplate::PAGE_SIZES],
            'label_barcode_source' => ['Label barcode source', LabelTemplate::BARCODE_SOURCES],
            'label_qr_target' => ['Label QR content', LabelTemplate::QR_TARGETS],
        ];
        foreach ($lists as $taxonomy => [$taxonomyLabel, $codes]) {
            $sort = 10;
            foreach ($codes as $code => $label) {
                DB::statement(
                    'INSERT IGNORE INTO ahg_dropdown (taxonomy, taxonomy_label, taxonomy_section, code, label, sort_order, is_active, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, 1, NOW())',
                    [$taxonomy, $taxonomyLabel, 'labels', $code, $label, $sort]
                );
                $sort += 10;
            }
        }
    }

    public function down(): void
    {
        // Left in place: the rows may have been edited in the Dropdown Manager.
    }
};
