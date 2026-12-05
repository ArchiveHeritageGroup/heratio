<?php

/**
 * ahg_tenant_settings_override - per-tenant overrides on ahg_settings keys.
 *
 * Defined in packages/ahg-multi-tenant/database/install.sql but never created
 * on databases installed before that definition was added. Same definition,
 * created only when missing; the foreign keys are added only when the tables
 * they point at exist.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ahg_tenant_settings_override')) {
            return;
        }

        $fks = [];
        if (Schema::hasTable('ahg_tenant')) {
            $fks[] = 'CONSTRAINT `fk_ahg_tso_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `ahg_tenant` (`id`) ON DELETE CASCADE';
        }
        if (Schema::hasTable('user')) {
            $fks[] = 'CONSTRAINT `fk_ahg_tso_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user` (`id`) ON DELETE SET NULL';
        }
        $fkSql = $fks ? ",\n    " . implode(",\n    ", $fks) : '';

        DB::statement(<<<SQL
CREATE TABLE IF NOT EXISTS `ahg_tenant_settings_override` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tenant_id` INT UNSIGNED NOT NULL,
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT DEFAULT NULL,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `updated_by` INT DEFAULT NULL,
    UNIQUE KEY `uk_tenant_setting` (`tenant_id`, `setting_key`),
    KEY `idx_tso_key` (`setting_key`){$fkSql}
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        // Left in place on rollback: the table may hold operator data and may
        // predate this migration (created by the package install.sql).
    }
};
