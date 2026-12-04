-- Upgrade the legacy member_archive table to the current archive schema.
-- Select the application's database before running this migration.

SET @has_legacy_house_id = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'house_id'
);
SET @has_original_house_id = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'original_house_id'
);
SET @migration_sql = IF(
  @has_original_house_id = 0 AND @has_legacy_house_id > 0,
  'ALTER TABLE `member_archive` CHANGE COLUMN `house_id` `original_house_id` INT(11) NOT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Support installs where both names exist from a partially applied upgrade.
SET @has_legacy_house_id = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'house_id'
);
SET @has_original_house_id = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'original_house_id'
);
SET @migration_sql = IF(
  @has_legacy_house_id > 0 AND @has_original_house_id > 0,
  'UPDATE `member_archive` SET `original_house_id` = `house_id` WHERE `original_house_id` IS NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @legacy_house_nullable = (
  SELECT is_nullable FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'house_id'
);
SET @migration_sql = IF(
  @legacy_house_nullable = 'NO',
  'ALTER TABLE `member_archive` MODIFY COLUMN `house_id` INT(11) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @join_date_nullable = (
  SELECT is_nullable FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'join_date'
);
SET @migration_sql = IF(
  @join_date_nullable = 'NO',
  'ALTER TABLE `member_archive` MODIFY COLUMN `join_date` DATE DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'total_expenses') = 0,
  'ALTER TABLE `member_archive` ADD COLUMN `total_expenses` DECIMAL(10,2) DEFAULT 0.00 AFTER `total_meals`',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'archive_reason') = 0,
  'ALTER TABLE `member_archive` ADD COLUMN `archive_reason` VARCHAR(255) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'original_house_id') = 0,
  'CREATE INDEX `idx_original_house` ON `member_archive` (`original_house_id`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
