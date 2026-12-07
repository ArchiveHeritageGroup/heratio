-- =============================================================================
-- 09_museum_template_fields.sql - Object Template fields with no column
-- =============================================================================
-- Mirrors database/migrations/2026_12_07_200000_add_object_template_fields_to_museum_metadata.php
-- into the core schema, because a fresh install and the CI test database are
-- built by loading database/core/0*.sql and never run migrations.
--
-- The museum and gallery Object Templates list title type, credit line, marks
-- and exhibition history; museum_metadata had no column for them, so the forms
-- dropped them on save. ALL TEXT (the table is near InnoDB's row-size limit;
-- see 05_museum_cco_fields.sql). title_type holds a cco_title_type dropdown code.
--
-- Guarded and idempotent: each ALTER becomes a no-op when the column exists.
-- =============================================================================

SET @stmt := (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'museum_metadata' AND COLUMN_NAME = 'title_type') = 0,
    'ALTER TABLE `museum_metadata` ADD COLUMN `title_type` TEXT NULL',
    'DO 0'));
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'museum_metadata' AND COLUMN_NAME = 'credit_line') = 0,
    'ALTER TABLE `museum_metadata` ADD COLUMN `credit_line` TEXT NULL',
    'DO 0'));
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'museum_metadata' AND COLUMN_NAME = 'marks') = 0,
    'ALTER TABLE `museum_metadata` ADD COLUMN `marks` TEXT NULL',
    'DO 0'));
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'museum_metadata' AND COLUMN_NAME = 'exhibition_history') = 0,
    'ALTER TABLE `museum_metadata` ADD COLUMN `exhibition_history` TEXT NULL',
    'DO 0'));
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;
