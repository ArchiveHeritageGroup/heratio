-- =============================================================================
-- 09_exhibition_object_withdrawn.sql - keep exhibition history on removal
-- =============================================================================
-- Mirrors database/migrations/2026_12_07_213000_add_withdrawn_to_exhibition_object.php
-- into the core schema, because a fresh install and the CI test database are
-- built by loading database/core/*.sql and never run migrations.
--
-- Removing an object from an exhibition now stamps withdrawn_at / withdrawn_by
-- instead of deleting the row, so the object's record page keeps its
-- "Exhibited in" history. Exhibition lists show rows where withdrawn_at IS NULL.
--
-- Guarded and idempotent: each ALTER becomes a no-op when the column exists.
-- =============================================================================

SET @stmt := (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.TABLES
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exhibition_object') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exhibition_object' AND COLUMN_NAME = 'withdrawn_at') = 0,
    'ALTER TABLE `exhibition_object` ADD COLUMN `withdrawn_at` TIMESTAMP NULL DEFAULT NULL, ADD KEY `idx_exobj_withdrawn` (`withdrawn_at`)',
    'DO 0'));
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;

SET @stmt := (SELECT IF(
    (SELECT COUNT(*) FROM information_schema.TABLES
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exhibition_object') = 1
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exhibition_object' AND COLUMN_NAME = 'withdrawn_by') = 0,
    'ALTER TABLE `exhibition_object` ADD COLUMN `withdrawn_by` INT NULL DEFAULT NULL',
    'DO 0'));
PREPARE s FROM @stmt; EXECUTE s; DEALLOCATE PREPARE s;
