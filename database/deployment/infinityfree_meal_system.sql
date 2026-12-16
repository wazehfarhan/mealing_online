-- =====================================================================
-- Meal Management System - InfinityFree Deployment Schema
-- =====================================================================
-- Source: Local XAMPP database `meal_system` (working production schema)
-- All tables, columns, indexes, foreign keys, and views preserved exactly.
-- Only change: TRIGGER removed (InfinityFree free tier denies TRIGGER privileges).
-- Trigger functionality is reproduced in PHP code in manager/ files.
-- =====================================================================

-- --------------------------------------------------------
-- Table structure for table `activity_logs`
-- --------------------------------------------------------

CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `house_id` (`house_id`),
  KEY `user_id` (`user_id`),
  KEY `action` (`action`),
  KEY `idx_date` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `dashboard_cache`
-- --------------------------------------------------------

CREATE TABLE `dashboard_cache` (
  `cache_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `cache_data` longtext NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`cache_id`),
  UNIQUE KEY `unique_cache` (`house_id`,`month`,`year`),
  KEY `expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `deposits`
-- --------------------------------------------------------

CREATE TABLE `deposits` (
  `deposit_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `deposit_date` date NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`deposit_id`),
  KEY `idx_deposit_date` (`deposit_date`),
  KEY `member_id` (`member_id`),
  KEY `created_by` (`created_by`),
  KEY `house_id` (`house_id`),
  KEY `idx_house_member` (`house_id`,`member_id`),
  CONSTRAINT `deposits_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `deposits_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `deposits_ibfk_3` FOREIGN KEY (`house_id`) REFERENCES `houses` (`house_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `expenses`
-- --------------------------------------------------------

CREATE TABLE `expenses` (
  `expense_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `category` enum('Rice','Fish','Meat','Vegetables','Gas','Internet','Utility','Spices','Oil','Food','Others') NOT NULL DEFAULT 'Others',
  `description` text DEFAULT NULL,
  `expense_date` date NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`expense_id`),
  KEY `idx_expense_date` (`expense_date`),
  KEY `idx_category` (`category`),
  KEY `created_by` (`created_by`),
  KEY `house_id` (`house_id`),
  KEY `idx_date` (`expense_date`),
  CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `expenses_ibfk_2` FOREIGN KEY (`house_id`) REFERENCES `houses` (`house_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `house_transfers_log`
-- --------------------------------------------------------

CREATE TABLE `house_transfers_log` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `from_house_id` int(11) DEFAULT NULL,
  `to_house_id` int(11) DEFAULT NULL,
  `action` enum('join','transfer','leave_requested','leave_approved','leave_rejected','leave_cancelled','join_requested','join_approved','join_rejected','transferred','archived','deleted','deactivated') NOT NULL,
  `performed_by` int(11) DEFAULT NULL,
  `performed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`log_id`),
  KEY `member_id` (`member_id`),
  KEY `from_house_id` (`from_house_id`),
  KEY `to_house_id` (`to_house_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `houses`
-- --------------------------------------------------------

CREATE TABLE `houses` (
  `house_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_name` varchar(100) NOT NULL,
  `house_code` varchar(20) NOT NULL,
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `is_open_for_join` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`house_id`),
  UNIQUE KEY `house_code` (`house_code`),
  UNIQUE KEY `unique_house_code` (`house_code`),
  KEY `created_by` (`created_by`),
  KEY `idx_active` (`is_active`),
  CONSTRAINT `houses_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `join_tokens`
-- --------------------------------------------------------

CREATE TABLE `join_tokens` (
  `token_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `token` varchar(100) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `token_type` enum('member_invite','house_transfer') NOT NULL DEFAULT 'member_invite',
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `used_by` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`token_id`),
  UNIQUE KEY `token` (`token`),
  KEY `member_id` (`member_id`),
  KEY `idx_house_type_created` (`house_id`,`token_type`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `login_attempts`
-- --------------------------------------------------------

CREATE TABLE `login_attempts` (
  `attempt_id` int(11) NOT NULL AUTO_INCREMENT,
  `identifier` varchar(255) DEFAULT NULL,
  `attempts` int(11) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `is_blocked` tinyint(1) DEFAULT 0,
  `last_attempt` datetime DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `success` tinyint(1) DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`attempt_id`),
  KEY `ip_address` (`ip_address`),
  KEY `username` (`username`),
  KEY `idx_ip_date` (`ip_address`,`last_attempt`),
  KEY `idx_locked` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `meals`
-- --------------------------------------------------------

CREATE TABLE `meals` (
  `meal_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `meal_date` date NOT NULL,
  `meal_count` decimal(4,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`meal_id`),
  UNIQUE KEY `unique_member_meal` (`house_id`,`member_id`,`meal_date`),
  KEY `idx_meal_date` (`meal_date`),
  KEY `created_by` (`created_by`),
  KEY `fk_meals_updated_by` (`updated_by`),
  KEY `house_id` (`house_id`),
  KEY `meals_ibfk_1` (`member_id`),
  KEY `idx_house_date` (`house_id`,`meal_date`),
  CONSTRAINT `fk_meals_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `meals_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE,
  CONSTRAINT `meals_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `meals_ibfk_3` FOREIGN KEY (`house_id`) REFERENCES `houses` (`house_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `member_archive`
-- --------------------------------------------------------

CREATE TABLE `member_archive` (
  `archive_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `original_house_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `join_date` date DEFAULT NULL,
  `left_date` date DEFAULT NULL,
  `total_meals` decimal(10,2) DEFAULT 0.00,
  `total_expenses` decimal(10,2) DEFAULT 0.00,
  `total_deposits` decimal(10,2) DEFAULT 0.00,
  `final_balance` decimal(10,2) DEFAULT 0.00,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `archived_by` int(11) DEFAULT NULL,
  `archive_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`archive_id`),
  KEY `member_id` (`member_id`),
  KEY `house_id` (`original_house_id`),
  KEY `idx_original_house` (`original_house_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `members`
-- --------------------------------------------------------

CREATE TABLE `members` (
  `member_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `join_date` date NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `house_status` enum('active','pending_leave','pending_join','left','house_inactive') DEFAULT 'active',
  `leave_request_date` datetime DEFAULT NULL,
  `requested_house_id` int(11) DEFAULT NULL,
  `join_request_date` datetime DEFAULT NULL,
  `is_viewing_history` tinyint(1) DEFAULT 0,
  `history_house_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `join_token` varchar(100) DEFAULT NULL,
  `token_expiry` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`member_id`),
  UNIQUE KEY `join_token` (`join_token`),
  KEY `idx_status` (`status`),
  KEY `created_by` (`created_by`),
  KEY `house_id` (`house_id`),
  KEY `idx_status_house` (`status`,`house_id`),
  CONSTRAINT `members_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `members_ibfk_2` FOREIGN KEY (`house_id`) REFERENCES `houses` (`house_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `monthly_member_details`
-- --------------------------------------------------------

CREATE TABLE `monthly_member_details` (
  `detail_id` int(11) NOT NULL AUTO_INCREMENT,
  `summary_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `total_meals` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_deposits` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`detail_id`),
  UNIQUE KEY `unique_member_summary` (`summary_id`,`member_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `monthly_member_details_ibfk_1` FOREIGN KEY (`summary_id`) REFERENCES `monthly_summary` (`summary_id`) ON DELETE CASCADE,
  CONSTRAINT `monthly_member_details_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`member_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `monthly_summary`
-- --------------------------------------------------------

CREATE TABLE `monthly_summary` (
  `summary_id` int(11) NOT NULL AUTO_INCREMENT,
  `house_id` int(11) NOT NULL,
  `month_year` date NOT NULL,
  `total_meals` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_expenses` decimal(10,2) NOT NULL DEFAULT 0.00,
  `meal_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_closed` tinyint(1) DEFAULT 0,
  `closed_by` int(11) DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`summary_id`),
  UNIQUE KEY `unique_month` (`house_id`,`month_year`),
  KEY `closed_by` (`closed_by`),
  KEY `house_id` (`house_id`),
  KEY `idx_house_month_year` (`house_id`,`month_year`),
  CONSTRAINT `monthly_summary_ibfk_1` FOREIGN KEY (`closed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `monthly_summary_ibfk_2` FOREIGN KEY (`house_id`) REFERENCES `houses` (`house_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `previous_houses`
-- --------------------------------------------------------

CREATE TABLE `previous_houses` (
  `prev_id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `house_id` int(11) NOT NULL,
  `joined_at` date NOT NULL,
  `left_at` datetime DEFAULT NULL,
  `total_deposits` decimal(10,2) DEFAULT 0.00,
  `total_meals` decimal(10,2) DEFAULT 0.00,
  `total_expenses` decimal(10,2) DEFAULT 0.00,
  `final_balance` decimal(10,2) DEFAULT 0.00,
  `is_active` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`prev_id`),
  KEY `member_id` (`member_id`),
  KEY `house_id` (`house_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `security_question` varchar(255) DEFAULT NULL,
  `security_answer` varchar(255) DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `role` enum('super_admin','manager','member') NOT NULL DEFAULT 'member',
  `house_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_username` (`username`),
  KEY `idx_role` (`role`),
  KEY `house_id` (`house_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`house_id`) REFERENCES `houses` (`house_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Views (NOT included for InfinityFree)
-- --------------------------------------------------------
-- InfinityFree free tier denies CREATE VIEW privileges.
-- Views are not required for core application functionality.
-- If your InfinityFree plan supports views, create them manually via phpMyAdmin:
--
--   CREATE VIEW `v_member_details` AS
--   SELECT m.member_id, m.house_id, m.name, m.phone, m.email, m.join_date,
--          m.status, h.house_name, h.house_code
--   FROM members m JOIN houses h ON m.house_id = h.house_id
--   WHERE h.is_active = 1;
--
--   CREATE VIEW `v_monthly_report` AS
--   SELECT ms.summary_id, ms.house_id, DATE_FORMAT(ms.month_year, '%Y-%m') as month_year,
--          ms.total_meals, ms.total_expenses, ms.meal_rate,
--          COUNT(DISTINCT mmd.member_id) as total_members,
--          SUM(mmd.balance) as total_balance
--   FROM monthly_summary ms
--   LEFT JOIN monthly_member_details mmd ON ms.summary_id = mmd.summary_id
--   GROUP BY ms.summary_id, ms.house_id, ms.month_year, ms.total_meals, ms.total_expenses, ms.meal_rate;
