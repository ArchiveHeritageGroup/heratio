<?php

/*
 * heratio#1800 - handover documents. One row per signed (or waived) handover
 * of items, when they go out and when they come back, for a loan or an
 * artwork placement. No ENUM columns: VARCHAR with the valid values in the
 * COMMENT, as elsewhere in the loan module.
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
        if (Schema::hasTable('ahg_loan_handover')) {
            return;
        }
        DB::unprepared(<<<'SQL'
CREATE TABLE `ahg_loan_handover` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `subject_type` VARCHAR(20) NOT NULL COMMENT 'loan, placement',
    `subject_id` BIGINT UNSIGNED NOT NULL,
    `direction` VARCHAR(10) NOT NULL COMMENT 'out, return',
    `status` VARCHAR(20) NOT NULL COMMENT 'signed, waived',
    `items_json` LONGTEXT NULL COMMENT 'items as handed over: id, identifier, title, condition, remarks',
    `place` TEXT NULL,
    `responsible` VARCHAR(255) NULL,
    `period` VARCHAR(100) NULL,
    `conditions` TEXT NULL,
    `handed_by_name` VARCHAR(255) NULL,
    `handed_by_date` DATE NULL,
    `received_by_name` VARCHAR(255) NULL,
    `received_by_date` DATE NULL,
    `file_path` VARCHAR(500) NULL COMMENT 'relative to the loan documents folder',
    `file_name` VARCHAR(255) NULL,
    `mime_type` VARCHAR(100) NULL,
    `waiver_reason` TEXT NULL,
    `recorded_by` INT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_handover_subject` (`subject_type`, `subject_id`, `direction`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_loan_handover');
    }
};
