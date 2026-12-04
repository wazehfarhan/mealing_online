-- Upgrade the legacy join_tokens table to support house-transfer tokens.
-- Select the application's database before running this migration.

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'house_id') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `house_id` INT(11) DEFAULT NULL AFTER `token_id`',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @member_id_nullable = (
  SELECT is_nullable FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'member_id'
);
SET @migration_sql = IF(
  @member_id_nullable = 'NO',
  'ALTER TABLE `join_tokens` MODIFY COLUMN `member_id` INT(11) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'token_type') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `token_type` ENUM(''member_invite'', ''house_transfer'') NOT NULL DEFAULT ''member_invite''',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'is_used') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `is_used` TINYINT(1) NOT NULL DEFAULT 0',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'used_by') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `used_by` INT(11) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'created_by') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `created_by` INT(11) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Preserve the legacy member-bound token's house and usage state where possible.
UPDATE `join_tokens` AS jt
JOIN `members` AS m ON m.member_id = jt.member_id
SET jt.house_id = m.house_id
WHERE jt.house_id IS NULL;

UPDATE `join_tokens`
SET is_used = 1
WHERE used_at IS NOT NULL;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND index_name = 'idx_house_type_created') = 0,
  'CREATE INDEX `idx_house_type_created` ON `join_tokens` (`house_id`, `token_type`, `created_at`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
