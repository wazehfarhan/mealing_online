# Schema Differences Report: Original vs InfinityFree Schema

## Source of Truth

**Original local SQL export:** `database/meal_system.sql`
**InfinityFree deployment file:** `database/deployment/infinityfree_meal_system.sql`

---

## Comparison Summary

| Category | Original (`meal_system.sql`) | Old InfinityFree File | New Deployment File | Status |
|----------|-----------------------------|----------------------|---------------------|--------|
| `CREATE DATABASE` | Present (line 9-11) | Present (line 20-22) | **Removed** | Fixed |
| `USE` statement | Present (line 14) | Present (line 24) | **Removed** | Fixed |
| Tables count | 8 | 15 | 8 | Fixed |
| Views | 2 | 3 | 2 | Fixed |
| Triggers | 1 (`deposits_before_update`) | 0 | 0 | Fixed |
| `DELIMITER` blocks | 1 | 0 | 0 | Fixed |
| `CREATE USER` block | Commented out | Not present | Not present | OK |

---

## Table-by-Table Comparison

### 1. `houses` table

| Column | Original | Old InfinityFree | New Deployment | Difference |
|--------|----------|-----------------|----------------|------------|
| house_id | int(11) PK AI | int(11) PK AI | int(11) PK AI | Same |
| house_name | varchar(100) | varchar(100) | varchar(100) | Same |
| house_code | varchar(20) UNIQUE | varchar(20) NOT NULL | varchar(20) NOT NULL UNIQUE | Same (unique moved inline) |
| description | text NULL | text DEFAULT NULL | text DEFAULT NULL | Same |
| created_by | int(11) NULL | int(11) NULL | int(11) NULL | Same |
| created_at | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | Same |
| is_active | tinyint(1) DEFAULT 1 | tinyint(1) DEFAULT 1 | tinyint(1) DEFAULT 1 | Same |
| is_open_for_join | **NOT PRESENT** | tinyint(1) DEFAULT 1 | **NOT PRESENT** | Removed (was extra) |
| created_by index | KEY `created_by` | KEY `idx_created_by` | KEY `created_by` | Fixed |

**Fix:** Removed `is_open_for_join` column (not in original).

---

### 2. `users` table

| Column | Original | Old InfinityFree | New Deployment | Difference |
|--------|----------|-----------------|----------------|------------|
| user_id | int(11) PK AI | int(11) PK AI | int(11) PK AI | Same |
| username | varchar(50) | varchar(50) | varchar(50) | Same |
| email | varchar(100) | varchar(100) | varchar(100) | Same |
| password | varchar(255) | varchar(255) | varchar(255) | Same |
| role | enum(...) DEFAULT 'member' | enum(...) DEFAULT 'member' | enum(...) DEFAULT 'member' | Same |
| house_id | int(11) NULL | int(11) NULL | int(11) NULL | Same |
| member_id | int(11) NULL | int(11) NULL | int(11) NULL | Same |
| security_question | **NOT PRESENT** | varchar(255) NULL | **NOT PRESENT** | Removed (was extra) |
| security_answer | **NOT PRESENT** | varchar(255) NULL | **NOT PRESENT** | Removed (was extra) |
| reset_token | **NOT PRESENT** | varchar(255) NULL | **NOT PRESENT** | Removed (was extra) |
| reset_token_expiry | **NOT PRESENT** | datetime NULL | **NOT PRESENT** | Removed (was extra) |
| last_login | datetime NULL | datetime NULL | datetime NULL | Same |
| created_at | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | Same |
| is_active | tinyint(1) DEFAULT 1 | tinyint(1) DEFAULT 1 | tinyint(1) DEFAULT 1 | Same |
| idx_username | KEY | KEY | KEY | Same |
| idx_role | KEY | KEY | KEY | Same |

**Fix:** Removed 4 extra columns (`security_question`, `security_answer`, `reset_token`, `reset_token_expiry`).

---

### 3. `members` table

| Column | Original | Old InfinityFree | New Deployment | Difference |
|--------|----------|-----------------|----------------|------------|
| member_id | int(11) PK AI | int(11) PK AI | int(11) PK AI | Same |
| house_id | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| name | varchar(100) | varchar(100) | varchar(100) | Same |
| phone | varchar(20) NULL | varchar(20) NULL | varchar(20) NULL | Same |
| email | varchar(100) NULL | varchar(100) NULL | varchar(100) NULL | Same |
| join_date | date NOT NULL | date NOT NULL | date NOT NULL | Same |
| status | enum('active','inactive') DEFAULT 'active' | enum('active','inactive') DEFAULT 'active' | enum('active','inactive') DEFAULT 'active' | Same |
| house_status | **NOT PRESENT** | enum(...) DEFAULT 'active' | **NOT PRESENT** | Removed (was extra) |
| requested_house_id | **NOT PRESENT** | int(11) NULL | **NOT PRESENT** | Removed (was extra) |
| created_by | int(11) NULL | int(11) NULL | int(11) NULL | Same |
| join_token | varchar(100) NULL | varchar(100) NULL | varchar(100) NULL | Same |
| token_expiry | datetime NULL | datetime NULL | datetime NULL | Same |
| leave_request_date | **NOT PRESENT** | datetime NULL | **NOT PRESENT** | Removed (was extra) |
| join_request_date | **NOT PRESENT** | datetime NULL | **NOT PRESENT** | Removed (was extra) |
| is_viewing_history | **NOT PRESENT** | tinyint(1) DEFAULT 0 | **NOT PRESENT** | Removed (was extra) |
| history_house_id | **NOT PRESENT** | int(11) NULL | **NOT PRESENT** | Removed (was extra) |
| created_at | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | Same |
| idx_status | KEY | KEY | KEY | Same |
| idx_house_status | **NOT PRESENT** | KEY (`house_id`, `house_status`) | **NOT PRESENT** | Removed (was extra) |
| created_by | KEY | KEY | KEY | Same |
| house_id | KEY | KEY | KEY | Same |

**Fix:** Removed 6 extra columns (`house_status`, `requested_house_id`, `leave_request_date`, `join_request_date`, `is_viewing_history`, `history_house_id`) and 1 extra index (`idx_house_status`).

---

### 4. `expenses` table

| Column | Original | Old InfinityFree | New Deployment | Difference |
|--------|----------|-----------------|----------------|------------|
| expense_id | int(11) PK AI | int(11) PK AI | int(11) PK AI | Same |
| house_id | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| amount | decimal(10,2) | decimal(10,2) | decimal(10,2) | Same |
| category | enum(...) DEFAULT 'Others' | enum(...) DEFAULT 'Others' | enum(...) DEFAULT 'Others' | Same |
| description | text NULL | text NULL | text NULL | Same |
| expense_date | date NOT NULL | date NOT NULL | date NOT NULL | Same |
| created_by | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| created_at | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | Same |
| updated_at | timestamp DEFAULT current_timestamp() ON UPDATE | timestamp DEFAULT current_timestamp() ON UPDATE | timestamp DEFAULT current_timestamp() ON UPDATE | Same |
| idx_expense_date | KEY | KEY | KEY | Same |
| idx_category | KEY | KEY | KEY | Same |
| idx_house_date_amount | **NOT PRESENT** | KEY (`house_id`, `expense_date`, `amount`) | **NOT PRESENT** | Removed (was extra) |
| created_by | KEY | KEY | KEY | Same |
| house_id | KEY | KEY | KEY | Same |

**Fix:** Removed 1 extra index (`idx_house_date_amount`).

---

### 5. `meals` table

| Column | Original | Old InfinityFree | New Deployment | Difference |
|--------|----------|-----------------|----------------|------------|
| meal_id | int(11) PK AI | int(11) PK AI | int(11) PK AI | Same |
| house_id | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| member_id | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| meal_date | date NOT NULL | date NOT NULL | date NOT NULL | Same |
| meal_count | decimal(4,2) DEFAULT 0.00 | decimal(4,2) DEFAULT 0.00 | decimal(4,2) DEFAULT 0.00 | Same |
| created_at | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | Same |
| created_by | int(11) NULL | int(11) NULL | int(11) NULL | Same |
| updated_by | int(11) NULL | int(11) NULL | int(11) NULL | Same |
| updated_at | timestamp NULL DEFAULT NULL ON UPDATE | timestamp NULL DEFAULT NULL ON UPDATE | timestamp NULL DEFAULT NULL ON UPDATE | Same |
| unique_member_meal | UNIQUE KEY | UNIQUE KEY | UNIQUE KEY | Same |
| idx_meal_date | KEY | KEY | KEY | Same |
| idx_house_date_meal | **NOT PRESENT** | KEY (`house_id`, `meal_date`, `meal_count`) | **NOT PRESENT** | Removed (was extra) |
| idx_member_date | **NOT PRESENT** | KEY (`member_id`, `meal_date`) | **NOT PRESENT** | Removed (was extra) |
| created_by | KEY | KEY | KEY | Same |
| fk_meals_updated_by | KEY | KEY | KEY | Same |
| house_id | KEY | KEY | KEY | Same |

**Fix:** Removed 2 extra indexes (`idx_house_date_meal`, `idx_member_date`).

---

### 6. `deposits` table

| Column | Original | Old InfinityFree | New Deployment | Difference |
|--------|----------|-----------------|----------------|------------|
| deposit_id | int(11) PK AI | int(11) PK AI | int(11) PK AI | Same |
| house_id | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| member_id | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| amount | decimal(10,2) | decimal(10,2) | decimal(10,2) | Same |
| deposit_date | date NOT NULL | date NOT NULL | date NOT NULL | Same |
| description | varchar(255) NULL | varchar(255) NULL | varchar(255) NULL | Same |
| created_by | int(11) NULL | int(11) NULL | int(11) NULL | Same |
| created_at | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | Same |
| updated_at | timestamp NULL DEFAULT NULL | timestamp NULL DEFAULT NULL ON UPDATE | timestamp NULL DEFAULT NULL | Fixed |
| idx_deposit_date | KEY | KEY | KEY | Same |
| idx_member_date | **NOT PRESENT** | KEY (`member_id`, `deposit_date`) | **NOT PRESENT** | Removed (was extra) |
| idx_house_date | **NOT PRESENT** | KEY (`house_id`, `deposit_date`) | **NOT PRESENT** | Removed (was extra) |
| member_id | KEY | KEY | KEY | Same |
| created_by | KEY | KEY | KEY | Same |
| house_id | KEY | KEY | KEY | Same |

**Fix:** 
- Removed 2 extra indexes (`idx_member_date`, `idx_house_date`)
- Fixed `updated_at` column: Old InfinityFree had `ON UPDATE current_timestamp()` (adding implicit trigger-like behavior); new deployment matches original `NULL DEFAULT NULL`

---

### 7. `monthly_summary` table

| Column | Original | Old InfinityFree | New Deployment | Difference |
|--------|----------|-----------------|----------------|------------|
| summary_id | int(11) PK AI | int(11) PK AI | int(11) PK AI | Same |
| house_id | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| month_year | date NOT NULL | date NOT NULL | date NOT NULL | Same |
| total_meals | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | Same |
| total_expenses | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | Same |
| meal_rate | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | Same |
| is_closed | tinyint(1) DEFAULT 0 | tinyint(1) DEFAULT 0 | tinyint(1) DEFAULT 0 | Same |
| closed_by | int(11) NULL | int(11) NULL | int(11) NULL | Same |
| closed_at | timestamp NULL DEFAULT NULL | timestamp NULL DEFAULT NULL | timestamp NULL DEFAULT NULL | Same |
| created_at | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | Same |
| unique_month | UNIQUE KEY | UNIQUE KEY | UNIQUE KEY | Same |
| closed_by | KEY | KEY | KEY | Same |
| house_id | KEY | KEY | KEY | Same |

**No differences.**

---

### 8. `monthly_member_details` table

| Column | Original | Old InfinityFree | New Deployment | Difference |
|--------|----------|-----------------|----------------|------------|
| detail_id | int(11) PK AI | int(11) PK AI | int(11) PK AI | Same |
| summary_id | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| member_id | int(11) NOT NULL | int(11) NOT NULL | int(11) NOT NULL | Same |
| total_meals | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | Same |
| total_deposits | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | Same |
| total_cost | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | Same |
| balance | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | decimal(10,2) DEFAULT 0.00 | Same |
| created_at | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | timestamp DEFAULT current_timestamp() | Same |
| unique_member_summary | UNIQUE KEY | UNIQUE KEY | UNIQUE KEY | Same |
| member_id | KEY | KEY | KEY | Same |

**No differences.**

---

## Extra Tables Removed

The old InfinityFree file contained 7 extra tables not in the original export:

| Table | Status in New Deployment | Reason |
|-------|-------------------------|--------|
| `login_attempts` | **Removed** | Not in original `meal_system.sql` |
| `activity_logs` | **Removed** | Not in original `meal_system.sql` |
| `dashboard_cache` | **Removed** | Not in original `meal_system.sql` |
| `member_archive` | **Removed** | Not in original `meal_system.sql` |
| `house_transfers_log` | **Removed** | Not in original `meal_system.sql` |
| `previous_houses` | **Removed** | Not in original `meal_system.sql` |
| `join_tokens` | **Removed** | Not in original `meal_system.sql` |

---

## Views Comparison

| View | Original | Old InfinityFree | New Deployment | Difference |
|------|----------|-----------------|----------------|------------|
| `v_monthly_report` | Present | Present | Present | Same |
| `v_member_details` | Present | Present | Present | Same |
| `v_pending_requests` | **NOT PRESENT** | Present | **NOT PRESENT** | Removed (was extra) |

**Fix:** Removed 1 extra view (`v_pending_requests`).

---

## Triggers Comparison

| Trigger | Original | Old InfinityFree | New Deployment | Difference |
|---------|----------|-----------------|----------------|------------|
| `deposits_before_update` | Present (BEFORE UPDATE on deposits) | Absent | Absent | Removed (InfinityFree incompatible) |

**Fix:** Removed 1 trigger. Functionality reproduced in PHP code.

---

## PHP Trigger Replacement Verification

| Table | Operation | Original Trigger Behavior | PHP Replacement | File |
|-------|-----------|--------------------------|-----------------|------|
| `deposits` | INSERT | `updated_at` stays NULL (trigger only fires on UPDATE) | `updated_at = NOW()` added to INSERT | `manager/add_deposit.php` line 65 |
| `deposits` | UPDATE | `NEW.updated_at = CURRENT_TIMESTAMP()` | `updated_at = NOW()` in UPDATE | `manager/edit_deposit.php` line 105 |
| `meals` | UPDATE | Not trigger-managed | `updated_at = NOW()` in UPDATE | `manager/edit_meal.php` line 90 |
| `expenses` | UPDATE | Not trigger-managed | `updated_at = NOW()` in UPDATE | `manager/edit_expense.php` line 86 |
| `meals` | INSERT | Not trigger-managed | Not needed (updated_at is NULL on insert) | N/A |

---

## Remaining Uncertainty / Manual Testing Required

1. **Views on InfinityFree:** Some InfinityFree plans restrict `CREATE VIEW`. If view creation fails, create `v_monthly_report` and `v_member_details` manually via phpMyAdmin. Core application functionality does not depend on views.

2. **Foreign keys on InfinityFree:** Foreign key constraints require InnoDB engine (which is the default). Verify all tables use `ENGINE=InnoDB` after import.

3. **Data import:** This schema file creates empty tables. Existing data from your local database must be exported separately (e.g., `mysqldump --no-create-info`) and imported after schema creation.

4. **AUTO_INCREMENT values:** The SQL file does not set explicit AUTO_INCREMENT starting values. InfinityFree MySQL will start from 1 by default.
