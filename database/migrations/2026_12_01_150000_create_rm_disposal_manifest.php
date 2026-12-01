<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Disposal manifests: the list of records sent to the authority that must
 * approve their disposal (a national archives, for example), its decision per
 * record, and the disposal authority number carried to the certificate.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS `rm_disposal_manifest` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `manifest_number` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `action_type` varchar(30) NOT NULL DEFAULT 'destroy',
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `authority_name` varchar(255) DEFAULT NULL,
  `authority_number` varchar(100) DEFAULT NULL,
  `transfer_destination` varchar(255) DEFAULT NULL,
  `content_hash` varchar(64) DEFAULT NULL,
  `letters` json DEFAULT NULL,
  `created_by` int NOT NULL,
  `submitted_by` int DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `decided_by` int DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decision_date` date DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_manifest_number` (`manifest_number`),
  KEY `idx_dm_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rm_disposal_manifest_item` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `manifest_id` bigint unsigned NOT NULL,
  `information_object_id` int NOT NULL,
  `disposal_class_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(255) DEFAULT NULL,
  `title` varchar(1024) DEFAULT NULL,
  `record_dates` varchar(255) DEFAULT NULL,
  `class_ref` varchar(255) DEFAULT NULL,
  `schedule_ref` varchar(255) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `file_count` int unsigned NOT NULL DEFAULT '0',
  `decision` varchar(30) NOT NULL DEFAULT 'pending',
  `decision_reason` text,
  `authority_number` varchar(100) DEFAULT NULL,
  `disposal_action_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_manifest_record` (`manifest_id`,`information_object_id`),
  KEY `idx_dmi_io` (`information_object_id`),
  KEY `idx_dmi_action` (`disposal_action_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

        if (Schema::hasTable('rm_disposal_action')) {
            foreach (['manifest_id' => 'bigint unsigned', 'authority_number' => 'varchar(100)'] as $col => $type) {
                if (! Schema::hasColumn('rm_disposal_action', $col)) {
                    DB::statement("ALTER TABLE `rm_disposal_action` ADD COLUMN `{$col}` {$type} DEFAULT NULL");
                }
            }
        }

        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        foreach ([
            ['rm_manifest_status', 'Disposal manifest status', ['draft' => 'Draft', 'submitted' => 'Sent to the authority', 'decided' => 'Decided', 'completed' => 'Completed', 'cancelled' => 'Cancelled']],
            ['rm_manifest_decision', 'Disposal manifest decision', ['pending' => 'Waiting', 'approved' => 'Approved', 'refused' => 'Refused', 'held' => 'Held back']],
        ] as [$taxonomy, $taxonomyLabel, $values]) {
            $order = 0;
            foreach ($values as $code => $label) {
                $order += 10;
                if (! DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('code', $code)->exists()) {
                    DB::table('ahg_dropdown')->insert([
                        'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomyLabel, 'taxonomy_section' => 'records',
                        'code' => $code, 'label' => $label, 'sort_order' => $order, 'is_default' => 0, 'is_active' => 1,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Additive only.
    }
};
