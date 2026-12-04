-- Central, idempotent upgrades for existing application databases.
-- Select the application's database before running this file.
-- For a new installation, use complete_schema.sql instead.
--
-- This file consolidates the applicable legacy migrations and database fixes.
-- It intentionally does not copy alternative fresh-install schemas, destructive
-- status resets, unused manager_id/member user_id columns, or invalid catalog edits.

-- Support tables used by the application and its migrations.
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `attempt_id` int(11) NOT NULL AUTO_INCREMENT,
  `identifier` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `attempts` int(11) DEFAULT 1,
  `last_attempt` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `locked_until` timestamp NULL DEFAULT NULL,
  `is_blocked` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`attempt_id`),
  KEY `idx_identifier` (`identifier`),
  KEY `idx_ip_address` (`ip_address`),
  KEY `idx_locked` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dashboard_cache` (
  `cache_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `cache_data` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`cache_id`),
  UNIQUE KEY `unique_house_month_year` (`house_id`, `month`, `year`),
  KEY `idx_house_expires` (`house_id`, `expires_at`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `member_archive` (
  `archive_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `original_house_id` int(11) NOT NULL,
  `total_deposits` decimal(10,2) DEFAULT 0.00,
  `total_meals` decimal(10,2) DEFAULT 0.00,
  `total_expenses` decimal(10,2) DEFAULT 0.00,
  `final_balance` decimal(10,2) DEFAULT 0.00,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `archived_by` int(11) DEFAULT NULL,
  `archive_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`archive_id`),
  KEY `idx_original_house` (`original_house_id`),
  KEY `idx_member` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `house_transfers_log` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `from_house_id` int(11) DEFAULT NULL,
  `to_house_id` int(11) DEFAULT NULL,
  `action` enum('join','transfer','leave_requested','leave_approved','leave_rejected',
                'leave_cancelled','join_requested','join_approved','join_rejected',
                'transferred','archived','deleted','deactivated') NOT NULL,
  `performed_by` int(11) DEFAULT NULL,
  `performed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`log_id`),
  KEY `idx_member` (`member_id`),
  KEY `idx_from_house` (`from_house_id`),
  KEY `idx_to_house` (`to_house_id`),
  KEY `idx_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `previous_houses` (
  `history_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `house_id` int(11) NOT NULL,
  `joined_at` datetime NOT NULL,
  `left_at` datetime DEFAULT NULL,
  `total_deposits` decimal(10,2) DEFAULT 0.00,
  `total_meals` decimal(10,2) DEFAULT 0.00,
  `total_expenses` decimal(10,2) DEFAULT 0.00,
  `final_balance` decimal(10,2) DEFAULT 0.00,
  `is_active` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`history_id`),
  KEY `idx_member` (`member_id`),
  KEY `idx_house` (`house_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `join_tokens` (
  `token_id` int(11) NOT NULL AUTO_INCREMENT,
  `token` varchar(100) NOT NULL,
  `house_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `token_type` enum('member_invite','house_transfer') NOT NULL DEFAULT 'member_invite',
  `expires_at` datetime NOT NULL,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `used_by` int(11) DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`token_id`),
  UNIQUE KEY `unique_token` (`token`),
  KEY `idx_house` (`house_id`),
  KEY `idx_member` (`member_id`),
  KEY `idx_token_expires` (`token`, `expires_at`),
  KEY `idx_house_type_created` (`house_id`, `token_type`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- House and member columns required by current application workflows.
SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'houses' AND column_name = 'is_open_for_join') = 0,
  'ALTER TABLE `houses` ADD COLUMN `is_open_for_join` TINYINT(1) DEFAULT 1',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'join_token') = 0,
  'ALTER TABLE `members` ADD COLUMN `join_token` VARCHAR(100) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'token_expiry') = 0,
  'ALTER TABLE `members` ADD COLUMN `token_expiry` DATETIME DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'house_status') = 0,
  'ALTER TABLE `members` ADD COLUMN `house_status` ENUM(''active'', ''pending_leave'', ''pending_join'', ''left'', ''house_inactive'') DEFAULT ''active''',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

ALTER TABLE `members`
  MODIFY COLUMN `house_status` ENUM('active', 'pending_leave', 'pending_join', 'left', 'house_inactive') DEFAULT 'active';

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'requested_house_id') = 0,
  'ALTER TABLE `members` ADD COLUMN `requested_house_id` INT(11) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'leave_request_date') = 0,
  'ALTER TABLE `members` ADD COLUMN `leave_request_date` DATETIME DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'join_request_date') = 0,
  'ALTER TABLE `members` ADD COLUMN `join_request_date` DATETIME DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'is_viewing_history') = 0,
  'ALTER TABLE `members` ADD COLUMN `is_viewing_history` TINYINT(1) DEFAULT 0',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'members' AND column_name = 'history_house_id') = 0,
  'ALTER TABLE `members` ADD COLUMN `history_house_id` INT(11) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Preserve member archive house IDs when upgrading the legacy column name.
SET @has_legacy_house_id = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'house_id'
);
SET @has_original_house_id = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND column_name = 'original_house_id'
);
SET @migration_sql = IF(
  @has_original_house_id = 0 AND @has_legacy_house_id = 0,
  'ALTER TABLE `member_archive` ADD COLUMN `original_house_id` INT(11) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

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
  'ALTER TABLE `member_archive` ADD COLUMN `total_expenses` DECIMAL(10,2) DEFAULT 0.00',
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
   WHERE table_schema = DATABASE() AND table_name = 'member_archive' AND index_name = 'idx_original_house') = 0,
  'CREATE INDEX `idx_original_house` ON `member_archive` (`original_house_id`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Upgrade legacy join tokens while retaining their house and used state.
SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'house_id') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `house_id` INT(11) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'member_id') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `member_id` INT(11) DEFAULT NULL',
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
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'expires_at') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `expires_at` DATETIME DEFAULT NULL',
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

ALTER TABLE `join_tokens`
  MODIFY COLUMN `token_type` ENUM('member_invite', 'house_transfer') NOT NULL DEFAULT 'member_invite';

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
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'used_at') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `used_at` DATETIME DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND column_name = 'created_at') = 0,
  'ALTER TABLE `join_tokens` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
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

UPDATE `join_tokens` AS jt
JOIN `members` AS m ON m.member_id = jt.member_id
SET jt.house_id = m.house_id
WHERE jt.house_id IS NULL;

UPDATE `join_tokens`
SET `is_used` = 1
WHERE `used_at` IS NOT NULL;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'join_tokens' AND index_name = 'idx_house_type_created') = 0,
  'CREATE INDEX `idx_house_type_created` ON `join_tokens` (`house_id`, `token_type`, `created_at`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'house_transfers_log' AND column_name = 'performed_at') = 0,
  'ALTER TABLE `house_transfers_log` ADD COLUMN `performed_at` TIMESTAMP NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @has_created_at = (
  SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'house_transfers_log' AND column_name = 'created_at'
);
SET @migration_sql = IF(
  @has_created_at > 0,
  'UPDATE `house_transfers_log` SET `performed_at` = `created_at` WHERE `performed_at` IS NULL',
  'UPDATE `house_transfers_log` SET `performed_at` = CURRENT_TIMESTAMP WHERE `performed_at` IS NULL'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

UPDATE `house_transfers_log`
SET `performed_at` = CURRENT_TIMESTAMP
WHERE `performed_at` IS NULL;

ALTER TABLE `house_transfers_log`
  MODIFY COLUMN `performed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  MODIFY COLUMN `action` ENUM('join', 'transfer', 'leave_requested', 'leave_approved', 'leave_rejected',
                              'leave_cancelled', 'join_requested', 'join_approved', 'join_rejected',
                              'transferred', 'archived', 'deleted', 'deactivated') NOT NULL;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'previous_houses' AND column_name = 'total_expenses') = 0,
  'ALTER TABLE `previous_houses` ADD COLUMN `total_expenses` DECIMAL(10,2) DEFAULT 0.00',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'activity_logs' AND column_name = 'user_agent') = 0,
  'ALTER TABLE `activity_logs` ADD COLUMN `user_agent` VARCHAR(255) DEFAULT NULL',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

ALTER TABLE `expenses`
  MODIFY COLUMN `category` ENUM('Rice', 'Fish', 'Meat', 'Vegetables', 'Gas', 'Internet', 'Utility', 'Spices', 'Oil', 'Food', 'Others') NOT NULL DEFAULT 'Others';

-- Safe performance indexes from the legacy migration scripts. Invalid old
-- indexes on members.user_id and houses.manager_id are intentionally omitted.
SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'meals' AND index_name = 'idx_house_date') = 0,
  'ALTER TABLE `meals` ADD INDEX `idx_house_date` (`house_id`, `meal_date`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'expenses' AND index_name = 'idx_date') = 0,
  'ALTER TABLE `expenses` ADD INDEX `idx_date` (`expense_date`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'deposits' AND index_name = 'idx_house_member') = 0,
  'ALTER TABLE `deposits` ADD INDEX `idx_house_member` (`house_id`, `member_id`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'members' AND index_name = 'idx_status_house') = 0,
  'ALTER TABLE `members` ADD INDEX `idx_status_house` (`status`, `house_id`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'houses' AND index_name = 'idx_active') = 0,
  'ALTER TABLE `houses` ADD INDEX `idx_active` (`is_active`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'monthly_summary' AND index_name = 'idx_house_month_year') = 0
  AND
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = DATABASE() AND table_name = 'monthly_summary' AND column_name = 'month_year') > 0,
  'ALTER TABLE `monthly_summary` ADD INDEX `idx_house_month_year` (`house_id`, `month_year`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'activity_logs' AND index_name = 'idx_date') = 0,
  'ALTER TABLE `activity_logs` ADD INDEX `idx_date` (`created_at`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'login_attempts' AND index_name = 'idx_ip_date') = 0,
  'ALTER TABLE `login_attempts` ADD INDEX `idx_ip_date` (`ip_address`, `last_attempt`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = DATABASE() AND table_name = 'login_attempts' AND index_name = 'idx_locked') = 0,
  'ALTER TABLE `login_attempts` ADD INDEX `idx_locked` (`locked_until`)',
  'SELECT 1'
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Confirm the key columns required by application queries are available.
SELECT table_name, column_name
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND (
    (table_name = 'houses' AND column_name = 'is_open_for_join')
    OR (table_name = 'members' AND column_name IN (
      'house_status', 'requested_house_id', 'leave_request_date', 'join_request_date',
      'is_viewing_history', 'history_house_id', 'join_token', 'token_expiry'
    ))
    OR (table_name = 'expenses' AND column_name = 'category')
    OR (table_name = 'house_transfers_log' AND column_name IN ('action', 'performed_at'))
    OR (table_name = 'previous_houses' AND column_name = 'total_expenses')
    OR (table_name = 'activity_logs' AND column_name = 'user_agent')
  )
ORDER BY table_name, column_name;
