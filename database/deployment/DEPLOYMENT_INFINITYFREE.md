# InfinityFree Deployment Guide

## Overview

This guide covers deploying the Meal Management System database to InfinityFree free hosting.

## What Was Changed for InfinityFree

InfinityFree free hosting does **not** support MySQL TRIGGER privileges. Attempting to import a schema with `CREATE TRIGGER` results in:

```
#1142 - TRIGGER command denied to user 'if0_xxxxxx'@'192.168.x.x' for table 'if0_xxxxxx_meal_system`.`deposits`
```

The following change was made to the schema:

| Feature | Original | InfinityFree Version | Reason |
|---------|----------|---------------------|--------|
| `deposits_before_update` trigger | BEFORE UPDATE on deposits, sets `NEW.updated_at = CURRENT_TIMESTAMP()` | **Removed** | InfinityFree denies TRIGGER privileges |
| `deposits.updated_at` column | `timestamp NULL DEFAULT NULL` | Unchanged | PHP code sets the value explicitly |
| PHP INSERT on deposits | No `updated_at` value | `updated_at = NOW()` | Replaces trigger on insert |
| PHP UPDATE on deposits | `updated_at = NOW()` | Unchanged | Already handled in PHP |

## Deployment Steps

### Step 1: Create Database in InfinityFree Control Panel

1. Log in to your InfinityFree control panel
2. Go to **Databases** → **MySQL Databases**
3. Create a new database (e.g., `if0_xxxxxx_meal_system`)
4. Note the database name, username, and password

### Step 2: Import the Schema

1. Open **phpMyAdmin** from your InfinityFree control panel
2. Select your newly created database from the left sidebar
3. Click the **Import** tab
4. Click **Choose File** and select: `database/deployment/infinityfree_meal_system.sql`
5. Click **Go** to import

### Step 3: Handle Views (If Needed)

Some InfinityFree plans restrict VIEW creation. If view creation fails:

- `v_monthly_report` and `v_member_details` may fail to import
- The application does **not** strictly depend on views for core functionality
- You can create them manually later via phpMyAdmin SQL tab if needed

### Step 4: Configure Application

Create a `.env` file in your InfinityFree `htdocs` root:

```
DB_HOST=sqlxxx.infinityfree.com
DB_PORT=3306
DB_USER=if0_xxxxxx
DB_PASS=your_database_password
DB_NAME=if0_xxxxxx_meal_system

ENVIRONMENT=production
WEB_SETUP_ENABLED=false
```

**Important:** The `.htaccess` file already denies access to `.env`:
```
<FilesMatch "^\.env">
    Require all denied
</FilesMatch>
```

Verify this works by visiting `yourdomain.com/.env` — it should return 403 Forbidden.

### Step 5: First Login

After database import:

1. Visit `yourdomain.com/auth/login.php`
2. Login with your configured credentials
3. Create a house via Manager Dashboard

## PHP Trigger Replacement

The `deposits_before_update` trigger has been removed. Its functionality is reproduced in PHP:

| File | Operation | PHP Code |
|------|-----------|----------|
| `manager/add_deposit.php` | INSERT | `updated_at = NOW()` added to INSERT statement |
| `manager/edit_deposit.php` | UPDATE | `updated_at = NOW()` already in UPDATE statement |
| `manager/edit_meal.php` | UPDATE | `updated_at = NOW()` already in UPDATE statement |
| `manager/edit_expense.php` | UPDATE | `updated_at = NOW()` already in UPDATE statement |
| `manager/add_meal.php` | UPDATE | `updated_at = NOW()` already in UPDATE statement |

## Troubleshooting

### Error: #1142 TRIGGER command denied

This means you imported the wrong SQL file (the one with triggers). Use only:
`database/deployment/infinityfree_meal_system.sql`

### Error: CREATE DATABASE denied

InfinityFree creates databases via the control panel. Do not import SQL files containing `CREATE DATABASE` or `USE` statements. The deployment SQL file at `database/deployment/infinityfree_meal_system.sql` does not contain these.

### Views not created

If `CREATE VIEW` fails, your InfinityFree plan restricts view creation. Views are optional — core application functionality works without them.

## File Structure

```
database/
├── meal_system.sql                    (original local export - source of truth)
├── deployment/
│   ├── infinityfree_meal_system.sql   (InfinityFree-compatible, trigger-free)
│   └── DEPLOYMENT_INFINITYFREE.md     (this file)
```

## Validation Checklist

Before going live on InfinityFree, verify:

- [ ] All 8 core tables imported (houses, users, members, expenses, meals, deposits, monthly_summary, monthly_member_details)
- [ ] Foreign key constraints present
- [ ] Deposit `updated_at` updates on edit (tests PHP trigger replacement)
- [ ] Views created (or manually created if blocked)
- [ ] Login works for all roles
- [ ] `.env` file is not publicly accessible (403 Forbidden)
