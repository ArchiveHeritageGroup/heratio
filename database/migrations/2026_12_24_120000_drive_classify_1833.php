<?php

/**
 * heratio#1833 item 3: classification proposals for a shared drive crawl.
 *
 * Adds the proposal fields the classifier writes beside the existing
 * proposed_* columns (record type, file plan entry, retention class, a
 * confidence and the classify state), and the Dropdown Manager list
 * drive_classify_status. Record types come from page_document_type, the
 * list the page classifier (heratio#1584) already uses, so there is one
 * list of document types. VARCHAR columns, never ENUM.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = ['proposed_record_type', 'proposed_fileplan_node_id', 'proposed_disposal_class_id', 'proposed_confidence', 'classify_status', 'classified_at'];

    public function up(): void
    {
        if (Schema::hasTable('ahg_drive_inventory') && ! Schema::hasColumn('ahg_drive_inventory', 'classify_status')) {
            Schema::table('ahg_drive_inventory', function (Blueprint $t) {
                $t->string('proposed_record_type', 60)->nullable()->after('proposed_access');
                $t->unsignedInteger('proposed_fileplan_node_id')->nullable()->after('proposed_record_type');
                $t->unsignedInteger('proposed_disposal_class_id')->nullable()->after('proposed_fileplan_node_id');
                $t->decimal('proposed_confidence', 4, 3)->nullable()->after('proposed_disposal_class_id');
                $t->string('classify_status', 30)->nullable()->after('proposal_reason');
                $t->dateTime('classified_at')->nullable()->after('classify_status');
                $t->index(['crawl_id', 'classify_status'], 'drive_inv_crawl_classify');
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            $add = function (string $tax, string $label, array $codes) use (&$rows) {
                $i = 10;
                foreach ($codes as $code => [$name, $color, $icon]) {
                    $rows[] = ['taxonomy' => $tax, 'taxonomy_label' => $label, 'taxonomy_section' => 'ingest', 'code' => $code,
                        'label' => $name, 'color' => $color, 'icon' => $icon, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                    $i += 10;
                }
            };
            $add('drive_classify_status', 'Drive Classify Status', [
                'rule' => ['Decided by a rule', '#6f42c1', 'filter'],
                'classified' => ['Proposed by the classifier', '#20c997', 'robot'],
                'skipped' => ['Skipped (AI switched off)', '#6c757d', 'ban'],
                'failed' => ['Classifier failed', '#dc3545', 'exclamation-triangle'],
            ]);
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ahg_drive_inventory') && Schema::hasColumn('ahg_drive_inventory', 'classify_status')) {
            Schema::table('ahg_drive_inventory', function (Blueprint $t) {
                $t->dropIndex('drive_inv_crawl_classify');
                $t->dropColumn(self::COLUMNS);
            });
        }
        DB::table('ahg_dropdown')->where('taxonomy', 'drive_classify_status')->delete();
    }
};
