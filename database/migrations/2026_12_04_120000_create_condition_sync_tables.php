<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Condition sync (ConAss to Heratio, version 1). The condition data itself
 * lives in the configurable condition-template tables (spectrum_condition_*);
 * these tables hold only what the interface needs on top: which ConAss id
 * became which Heratio row, the template versions ConAss published, the site
 * profiles and their repository link, the match queue, the site surveys and
 * the final reports.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE IF NOT EXISTS `condition_sync_template` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `version` int unsigned NOT NULL,
  `template_id` int NOT NULL,
  `dictionary_hash` char(64) NOT NULL,
  `app_version` varchar(50) DEFAULT NULL,
  `dictionary` json NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cst_code_version` (`code`, `version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `condition_sync_profile` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `external_id` varchar(191) NOT NULL,
  `name` varchar(255) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `repository_id` int DEFAULT NULL,
  `physical_object_id` int DEFAULT NULL,
  `payload` json DEFAULT NULL,
  `api_key_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_csp_external` (`external_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `condition_sync_link` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kind` varchar(20) NOT NULL,
  `external_id` varchar(191) NOT NULL,
  `local_id` int NOT NULL,
  `object_id` int DEFAULT NULL,
  `sha256` char(64) DEFAULT NULL,
  `template_version_id` int unsigned DEFAULT NULL,
  `payload` json DEFAULT NULL,
  `api_key_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_csl_kind_external` (`kind`, `external_id`),
  KEY `idx_csl_object` (`object_id`),
  KEY `idx_csl_updated` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `condition_sync_queue` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `external_id` varchar(191) NOT NULL,
  `profile_external_id` varchar(191) DEFAULT NULL,
  `reason` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'queued',
  `payload` json NOT NULL,
  `object_id` int DEFAULT NULL,
  `resolved_by` int DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `api_key_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_csq_external` (`external_id`),
  KEY `idx_csq_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `condition_sync_survey` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `external_id` varchar(191) NOT NULL,
  `profile_external_id` varchar(191) NOT NULL,
  `dictionary_version` varchar(50) NOT NULL,
  `questions` json DEFAULT NULL,
  `answers` json NOT NULL,
  `answers_hash` char(64) NOT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `api_key_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_css_external` (`external_id`),
  KEY `idx_css_profile` (`profile_external_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `condition_sync_report` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `external_id` varchar(191) NOT NULL,
  `profile_external_id` varchar(191) NOT NULL,
  `report_type` varchar(50) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `file_path` varchar(1000) NOT NULL,
  `original_filename` varchar(255) DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `file_size` int DEFAULT NULL,
  `sha256` char(64) NOT NULL,
  `covers` json DEFAULT NULL,
  `generated_at` datetime DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `api_key_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_csr_external` (`external_id`),
  KEY `idx_csr_profile_type` (`profile_external_id`, `report_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `condition_sync_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `api_key_id` int DEFAULT NULL,
  `endpoint` varchar(40) NOT NULL,
  `external_id` varchar(191) DEFAULT NULL,
  `result` varchar(20) NOT NULL,
  `message` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_csg_key_time` (`api_key_id`, `created_at`),
  KEY `idx_csg_result` (`result`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);
    }

    public function down(): void
    {
        foreach (['condition_sync_log', 'condition_sync_report', 'condition_sync_survey', 'condition_sync_queue', 'condition_sync_link', 'condition_sync_profile', 'condition_sync_template'] as $t) {
            DB::statement("DROP TABLE IF EXISTS `$t`");
        }
    }
};
