<?php

/**
 * ahg_ai_optout - the "No AI processing" flag on a record or repository
 * (heratio#1803). Same definition as packages/ahg-core/database/install.sql;
 * created only when missing.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
CREATE TABLE IF NOT EXISTS `ahg_ai_optout` (
    `object_id` INT NOT NULL PRIMARY KEY,
    `reason` VARCHAR(1000) DEFAULT NULL,
    `set_by` INT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        // Left in place on rollback: it holds editors' decisions.
    }
};
