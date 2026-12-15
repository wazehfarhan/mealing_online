# InfinityFree Deployment Guide

## Overview

This guide covers deploying the Meal Management System to InfinityFree free hosting.

## Prerequisites

- InfinityFree account with active hosting
- phpMyAdmin access (infinityfree.net control panel)
- Your database credentials from InfinityFree

## Step 1: Database Setup

### Option A: Import via phpMyAdmin (Recommended)

1. Log in to your InfinityFree control panel
2. Open phpMyAdmin
3. Select your database from the left sidebar
4. Click the "Import" tab
5. Click "Choose File" and select: `database/infinityfree_meal_system.sql`
6. Click "Go" to import
7. Verify all 15 tables were created

### Option B: Manual Table Creation

If the import fails due to view restrictions:

1. Import `database/infinityfree_meal_system.sql` but skip view creation if errors occur
2. Create views manually in phpMyAdmin SQL tab:
   ```sql
   CREATE OR REPLACE VIEW `v_monthly_report` AS
   SELECT ms.summary_id, ms.house_id, DATE_FORMAT(ms.month_year, '%Y-%m') as month_year,
          ms.total_meals, ms.total_expenses, ms.meal_rate,
          COUNT(DISTINCT mmd.member_id) as total_members,
          SUM(mmd.balance) as total_balance
   FROM monthly_summary ms
   LEFT JOIN monthly_member_details mmd ON ms.summary_id = mmd.summary_id
   GROUP BY ms.summary_id, ms.house_id, ms.month_year, ms.total_meals, ms.total_expenses, ms.meal_rate;

   CREATE OR REPLACE VIEW `v_member_details` AS
   SELECT m.member_id, m.house_id, m.name, m.phone, m.email, m.join_date,
          m.status, m.house_status, h.house_name, h.house_code
   FROM members m JOIN houses h ON m.house_id = h.house_id
   WHERE h.is_active = 1;

   CREATE OR REPLACE VIEW `v_pending_requests` AS
   SELECT m.member_id, m.name, m.email, m.phone, m.house_id as current_house_id,
          h_current.house_name as current_house_name, m.requested_house_id,
          h_requested.house_name as requested_house_name, m.house_status,
          m.leave_request_date, m.join_request_date,
          CASE WHEN m.house_status = 'pending_leave' THEN 'Leave Request'
               WHEN m.house_status = 'pending_join' THEN 'Join Request'
               ELSE 'Unknown' END as request_type
   FROM members m
   LEFT JOIN houses h_current ON m.house_id = h_current.house_id
   LEFT JOIN houses h_requested ON m.requested_house_id = h_requested.house_id
   WHERE m.house_status IN ('pending_leave', 'pending_join');
   ```

### Option C: If Views Are Blocked

If your InfinityFree plan blocks view creation entirely, the application will still function for core features. Views are used for reporting convenience only.

## Step 2: Upload Application Files

1. Upload all project files to your InfinityFree `htdocs` directory via FTP or the file manager
2. **Do NOT upload** the `.env` file (contains local credentials)
3. **Do NOT upload** `database/*.sql` files (not needed on server)
4. Ensure `config/database.php` is included (it is part of the project)

## Step 3: Configure Production Environment

### Create Production .env File

Create `.env` in your InfinityFree `htdocs` root with your InfinityFree credentials:

```
# Database Configuration (InfinityFree)
DB_HOST=sqlxxx.infinityfree.com
DB_PORT=3306
DB_USER=if0_36xxxxx
DB_PASS=your_database_password
DB_NAME=if0_36xxxxx_xxxxxx

# Environment
ENVIRONMENT=production
WEB_SETUP_ENABLED=false

# Initial Admin Passwords (change after first login)
INITIAL_SUPERADMIN_PASSWORD=ChangeThisImmediately123!
INITIAL_MANAGER_PASSWORD=ChangeThisImmediately456!

# Email (optional - configure for notifications)
SMTP_HOST=
SMTP_USER=
SMTP_PASS=
SMTP_FROM=noreply@yourdomain.infinityfreeapp.com
```

### Important: .env Security

The `.htaccess` file already denies access to `.env`:
```
<FilesMatch "^\.env">
    Require all denied
</FilesMatch>
```

Verify this works by visiting `yourdomain.com/.env` - it should return 403 Forbidden.

## Step 4: First Login

After database import:

1. Visit `yourdomain.com/auth/login.php`
2. Login with:
   - **Super Admin:** username from `.env` / `INITIAL_SUPERADMIN_PASSWORD`
   - **Manager:** username from `.env` / `INITIAL_MANAGER_PASSWORD`
3. Immediately change both passwords
4. Create a house via Manager Dashboard > Setup House

## Step 5: Verify Deployment

Test the following:

- [ ] Login works for all roles
- [ ] Create a house (Manager)
- [ ] Add members (Manager)
- [ ] Record meals (Manager/Member)
- [ ] Record expenses (Manager)
- [ ] Record deposits (Manager)
- [ ] View dashboard (Manager/Member)
- [ ] Generate monthly reports (Manager)
- [ ] Edit deposits (tests `updated_at` without trigger)
- [ ] Edit expenses (tests `updated_at` without trigger)
- [ ] Edit meals (tests `updated_at` without trigger)

## Key Changes for InfinityFree Compatibility

### Database Triggers Removed

The `deposits_before_update` trigger was removed because InfinityFree free tier does not support TRIGGER privileges (Error #1142).

**PHP Replacement:** The `updated_at` timestamp is now set explicitly in PHP:

| File | Operation | Change |
|------|-----------|--------|
| `manager/add_deposit.php` | INSERT | Added `updated_at = NOW()` to INSERT statement |
| `manager/edit_deposit.php` | UPDATE | Already had `updated_at = NOW()` |
| `manager/edit_meal.php` | UPDATE | Already had `updated_at = NOW()` |
| `manager/edit_expense.php` | UPDATE | Already had `updated_at = NOW()` |
| `manager/add_meal.php` | UPDATE | Already had `updated_at = NOW()` |

### Views

Views (`v_monthly_report`, `v_member_details`, `v_pending_requests`) are included in the SQL file but may need manual creation if your InfinityFree plan restricts view creation.

## Troubleshooting

### Error: "Database connection failed"

- Verify `DB_HOST` matches InfinityFree's SQL host (e.g., `sql304.infinityfree.com`)
- Verify `DB_USER` and `DB_NAME` include the `if0_` prefix
- Verify `DB_PASS` is correct
- Check that your database was created in the InfinityFree control panel

### Error: "Table doesn't exist"

- Re-import `database/infinityfree_meal_system.sql`
- Check for import errors in phpMyAdmin

### Error: "Unknown column 'updated_at'"

- This should not occur with the InfinityFree schema
- If it does, run: `ALTER TABLE deposits ADD COLUMN updated_at timestamp NULL DEFAULT NULL ON UPDATE current_timestamp();`

### Error: TRIGGER command denied

- This is expected on InfinityFree free tier
- The trigger has been removed from the deployment SQL
- PHP code handles `updated_at` explicitly

## File Structure for Deployment

```
htdocs/
├── .htaccess                          (security headers, .env protection)
├── .env                               (CREATE THIS - production credentials)
├── config/
│   └── database.php
├── includes/
│   ├── auth.php
   ├── csrf.php
   ├── functions.php
   ├── logging.php
   ├── rate_limiter.php
   ├── security.php
   ├── security_headers.php
   └── ...
├── auth/
│   ├── login.php
   ├── register.php
   ├── ...
├── manager/
│   ├── dashboard.php
   ├── members.php
   ├── ...
├── member/
│   ├── dashboard.php
   ├── ...
├── api/
│   └── get_stats.php
├── setup.php
├── index.php
└── database/
    └── infinityfree_meal_system.sql  (for reference only - do not upload)
```

## Support

If you encounter issues:
1. Check InfinityFree error logs in the control panel
2. Verify database credentials match your InfinityFree account
3. Ensure `.env` is not publicly accessible
4. Test locally with XAMPP first before deploying
