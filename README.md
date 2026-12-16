# Meal Management System

A comprehensive web-based application for managing meals in hostels, messes, and shared houses. Track expenses, manage members, calculate meal rates, and simplify meal planning with detailed reports.

## 🌟 Features

### Core Features

- **Multi-role Authentication**: Super Admin, Manager, and Member roles with secure login
- **House Management**: Create and manage multiple houses/messes
- **Meal Tracking**: Record and track daily meals for all members
- **Expense Management**: Categorized expense tracking (Rice, Fish, Meat, Vegetables, Gas, Internet, Utility, Others)
- **Deposit Management**: Track member deposits and payments
- **Monthly Reporting**: Generate detailed monthly reports with cost calculations
- **Real-time Statistics**: Live dashboard with system-wide statistics
- **PDF Generation**: Export reports in PDF format

### Manager Features

- Add/remove members
- Promote linked active members to managers and demote managers while keeping another active manager in the house
- To leave a house, appoint another manager, change your own role to Member, then submit a leave request for approval
- Generate member invite links
- Manage meal records
- Handle expenses and deposits
- Generate monthly reports
- House settings management

### Member Features

- View personal meal history
- Track deposits and balance
- View house expenses
- Download personal reports
- Profile management

### Security Features

- Password hashing with bcrypt
- CSRF protection
- Session management
- Security questions for password recovery
- Role-based access control

## 🚀 Getting Started

### Prerequisites

- PHP 8.1 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Bootstrap 5 (included via CDN)
- Font Awesome (included via CDN)

### Installation

1. **Clone or download the project**

   ```bash
   cd /Applications/XAMPP/xamppfiles/htdocs/mealing_online
   ```

2. **Configure `.env`**
   - Copy `.env.example` to `.env` and set your database credentials.
   - Set distinct `INITIAL_SUPERADMIN_PASSWORD` and `INITIAL_MANAGER_PASSWORD` values, each at least 12 characters.
   - For local setup, use `ENVIRONMENT=development` and `WEB_SETUP_ENABLED=true`.

3. **Initialize the database**
   - For local development, start Apache and MySQL and open:

     ```
     http://localhost/mealing_online/setup.php
     ```

   - For production, set `ENVIRONMENT=production` and `WEB_SETUP_ENABLED=false`, then run `php setup.php` from a trusted server shell before making the site public. HTTP access to `setup.php` is disabled in production.
   - On Nginx, deny access to dotfiles or keep `.env` outside the document root; `.htaccess` protection applies only to Apache.
   - The installer only initializes an empty database; it cannot reset or modify an existing database.
   - To upgrade an existing database, select the application database and run `database/database_updates.sql`. It consolidates the applicable legacy migrations and compatibility updates; add future update queries there as idempotent SQL.
   - After setup, remove the initial password values from `.env`.

### Initial Login

There are no default passwords. The initial `superadmin` and `admin` accounts use the distinct passwords configured in `.env` before setup.

## 📁 Project Structure

```
mealing_online/
├── index.php                 # Landing page with system statistics
├── setup.php                 # Database setup and initialization
├── repair_database.php       # Database repair utility
├── README.md                # This file
├── LICENSE                  # License information
│
├── api/
│   └── get_stats.php         # API for fetching real-time statistics
│
├── auth/
│   ├── login.php             # User login page
│   ├── logout.php            # Logout handler
│   ├── register.php          # User registration
│   ├── change_password.php   # Password change
│   ├── forgot_password.php   # Password recovery
│   ├── choose_role.php       # Role selection during registration
│   └── ...
│
├── config/
│   └── database.php          # Database configuration
│
├── database/
│   └── meal_system.sql       # Database schema
│
├── image/
│   └── farhan.png           # Developer profile image
│
├── includes/
│   ├── auth.php             # Authentication class
│   ├── functions.php        # Core functions and helpers
│   ├── header.php           # Common header template
│   ├── footer.php           # Common footer template
│   ├── pdf.php              # PDF generation
│   ├── realtime.php         # Real-time updates
│   ├── generate_monthly_report.php  # Monthly report generator
│   └── generate_member_report.php   # Member report generator
│
├── manager/                  # Manager dashboard and features
│   ├── dashboard.php        # Manager dashboard
│   ├── meals.php            # Meal management
│   ├── add_meal.php         # Add/edit meals
│   ├── expenses.php         # Expense management
│   ├── add_expense.php      # Add expenses
│   ├── deposits.php         # Deposit management
│   ├── members.php          # Member management
│   ├── add_member.php       # Add members
│   ├── monthly_report.php   # Monthly reports
│   ├── member_report.php    # Member-specific reports
│   ├── settings.php         # House settings
│   ├── setup_house.php      # House setup wizard
│   ├── leave_house.php      # Leave house handler
│   ├── generate_link.php    # Generate invite links
│   └── reports.php          # Reports overview
│
└── member/                   # Member dashboard and features
    ├── dashboard.php        # Member dashboard
    ├── report.php           # Personal reports
    ├── profile.php          # Profile management
    ├── settings.php         # Member settings
    ├── register.php         # Member registration via invite
    └── join.php             # Join house via code
```

## 🗃️ Database Schema

### Tables

| Table                    | Description                      |
| ------------------------ | -------------------------------- |
| `houses`                 | Stores house/mess information    |
| `users`                  | User accounts with roles         |
| `members`                | Member profiles linked to houses |
| `meals`                  | Daily meal records               |
| `expenses`               | House expenses with categories   |
| `deposits`               | Member deposits                  |
| `monthly_summary`        | Monthly summary data             |
| `monthly_member_details` | Per-member monthly details       |

### Relationships

```
houses (1) ───> (N) users
houses (1) ───> (N) members
houses (1) ───> (N) meals
houses (1) ───> (N) expenses
houses (1) ───> (N) deposits
houses (1) ───> (N) monthly_summary
members (1) ───> (N) meals
members (1) ───> (N) deposits
```

## 💻 Technology Stack

- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript
- **Backend**: PHP 8.1+
- **Database**: MySQL 5.7+
- **Authentication**: bcrypt, sessions, CSRF tokens
- **Reporting**: TCPDF (for PDF generation)
- **Icons**: Font Awesome 6

## 📊 Key Functions

### Authentication (Auth Class)

- `login($username, $password)` - User login
- `register(...)` - User registration
- `logout()` - User logout
- `requireRole($role)` - Role-based access control
- `createHouse(...)` - Create new house
- `joinHouse($code)` - Join existing house

### Functions Class

- `getDashboardStats($month, $year, $house_id)` - Dashboard statistics
- `getSystemStats()` - System-wide statistics
- `calculateMonthlyReport($month, $year, $house_id)` - Monthly report
- `addMeal(...)` - Add meal entry
- `addExpense(...)` - Add expense
- `addDeposit(...)` - Add deposit
- `getExpenseBreakdown($month, $year, $house_id)` - Expense categories
- `formatCurrency($amount)` - Currency formatting
- `exportToCSV($data, $filename)` - CSV export

## 🔧 Configuration

### Database Configuration

Set these values in `.env` (do not put production credentials in source files):

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USER=meal_app
DB_PASS=replace-with-a-strong-password
DB_NAME=meal_system
```

The application connects directly to the configured database and does not need permission to create databases on normal requests. On Ubuntu, provision the database and a dedicated MySQL/MariaDB user before deploying. The installer can create a missing database, so its database account needs that additional privilege; use an appropriately restricted account for normal application traffic.

### Site Configuration

Database and environment settings are loaded from `.env`; do not edit credentials in PHP source files. Configure Apache with HTTPS for public deployments and keep `.env` outside the document root when possible.

## 📱 User Roles

### Super Admin

- System-wide access
- Manage all houses
- View all reports
- System configuration

### Manager

- Full access to their house
- Manage members
- Managers also have a linked member profile and can switch to Member after appointing another active manager
- Add/edit meals, expenses, deposits
- Generate reports
- Settings management

### Member

- View own dashboard
- View personal reports
- View house expenses
- Update profile
- No write access to system data

## 📈 Features Breakdown

### Dashboard

- Total members count
- Monthly meals summary
- Expense tracking
- Current meal rate calculation
- Recent activity feed

### Meal Management

- Add daily meals per member
- Batch meal entry
- Edit/delete meal records
- View meal history

### Expense Management

- Categorized expenses (8 categories)
- Date-based filtering
- Description support
- Visual breakdown

### Deposit Management

- Track member deposits
- Deposit history
- Balance calculation

### Reporting

- Monthly member-wise reports
- Cost calculation
- Balance/Due tracking
- PDF export

## 🔒 Security Measures

1. **Password Security**
   - bcrypt hashing
   - Password reset with security questions

2. **Session Security**
   - Session regeneration on login
   - Secure session handling
   - Session timeout

3. **Input Validation**
   - SQL injection prevention
   - XSS protection
   - CSRF tokens

4. **Access Control**
   - Role-based permissions
   - House-based data isolation

## Audit Logs

Application requests append plain-text audit entries with a request ID, user and house context, method/path, IP address, user agent, response status, and fatal errors. Authentication outcomes and successful or failed member, meal, expense, deposit, house, transfer, invite, and profile changes are recorded as separate events. Event summaries contain relevant record IDs, dates, amounts, statuses, and changed-field names, but never passwords, CSRF values, invite tokens, or raw request bodies. Query-string values are not recorded. Events are grouped by house, with one readable `YYYY-MM-DD.log` file per date; sanitized house names include the house ID to prevent collisions.

The preferred location is `logs/<house name> (House <id>)/YYYY-MM-DD.log`; requests without a house are stored in `logs/system/`. The `logs/.htaccess` file blocks HTTP access. Keep the directory private (directories `0750`, files `0640`) and grant the PHP worker write access and the intended local user read access. On macOS XAMPP, the worker commonly runs as `daemon`; if `logs/` is not writable, the logger falls back to `xamppfiles/logs/`.

For macOS XAMPP, run from the project directory and replace `YOUR_MACOS_USERNAME` with the account that should read logs:

```sh
chmod 0750 logs
chmod +a 'daemon allow list,search,add_file,add_subdirectory,file_inherit,directory_inherit' logs
chmod +a 'daemon allow write,append,file_inherit,directory_inherit,only_inherit' logs
chmod +a 'YOUR_MACOS_USERNAME allow list,search,file_inherit,directory_inherit' logs
chmod +a 'YOUR_MACOS_USERNAME allow read,file_inherit,directory_inherit,only_inherit' logs
```

## 🚀 API Endpoints

### GET /api/get_stats.php

Returns real-time system statistics:

```json
{
  "success": true,
  "houses": 5,
  "members": 45,
  "meals": 1250.5,
  "money": 150000.5
}
```

### Android app

The Android app opens `https://mealsa.great-site.net/` in an in-app WebView. It uses the website's own login, registration, and PHP session, with JavaScript and cookies enabled for browser-based flows. The WebView start URL is configured in `meal_app/src/main/java/com/mealma/mealapp/ui/web/WebActivity.kt`.

The PHP endpoints in `api/` remain available for native API clients and must return JSON directly; browser verification pages are not valid API responses. Build the Android app with:

```sh
cd meal_app
./gradlew assembleDebug
```

The debug APK is written to `meal_app/build/outputs/apk/debug/meal_app-debug.apk`.

## 📝 Usage Guide

### Setting Up Your House

1. Login with manager credentials
2. Go to Settings → House Settings
3. Update house name and description
4. Add members using "Add Member" button
5. Generate invite links for members

### Daily Workflow

1. **Morning**: Add meal entries for each member
2. **Throughout day**: Record any expenses
3. **When deposits received**: Add deposit records
4. **End of month**: Generate monthly report

### Generating Reports

1. Navigate to Reports section
2. Select month and year
3. Click "Generate Report"
4. Export as PDF or CSV

## 🐛 Troubleshooting

### Database Connection Issues

- Check MySQL service is running
- Verify database credentials in `config/database.php`
- Run `setup.php` to initialize database

### Session Problems

- Clear browser cache and cookies
- Check PHP session configuration
- Ensure session_start() is called

### Permission Errors

- Check file/folder permissions
- Ensure database user has proper privileges
- Verify .htaccess configuration

## 📄 License

This project is open source and available under the MIT License.

## 👨‍💻 Developer

**Kazi Md. Wazeh Ullah Farhan**

- Computer Science & Engineering Student
- American International University-Bangladesh (AIUB)
- 10th Semester, Student ID: 23-50577-1

**Contact:**

- Email: wzullah.farhan@gmail.com
- Phone: +880 1828-658811
- GitHub: https://github.com/wazehfarhan
- LinkedIn: https://www.linkedin.com/in/w2zfrhn

## 📸 Screenshots

### Landing Page

![Landing Page](screenshots/01-landing-page.png)
_The landing page displays system statistics and developer information_

### Login Page

![Login Page](screenshots/02-login-page.png)
_Secure login page with username/password fields_

### Manager Dashboard

![Manager Dashboard](screenshots/03-manager-dashboard.png)
_Main dashboard for managers with quick actions and statistics_

### Member Dashboard

![Member Dashboard](screenshots/04-member-dashboard.png)
_Personal dashboard for members showing their meal and deposit history_

### Meal Management

![Meal Management](screenshots/05-meal-management.png)
_Add and manage daily meal entries for all house members_

### Expense Management

![Expense Management](screenshots/06-expense-management.png)
_Track categorized expenses (Rice, Fish, Meat, Vegetables, etc.)_

### Deposit Management

![Deposit Management](screenshots/07-deposit-management.png)
_Record and track member deposits_

### Member Management

![Member Management](screenshots/08-member-management.png)
_Add members and generate invite links_

### Monthly Report

![Monthly Report](screenshots/09-monthly-report.png)
_Generate detailed monthly reports with cost calculations_

### House Settings

![House Settings](screenshots/10-house-settings.png)
_Configure house details and manage settings_

### Member Report

![Member Report](screenshots/11-member-report.png)
_Personal report view for individual members_

---

## 🙏 Acknowledgments

- Bootstrap 5 for the responsive UI
- Font Awesome for icons
- TCPDF for PDF generation
- All contributors and testers

---

**Version:** 1.0  
**Last Updated:** 2026  
**Built with ❤️ for shared living communities**
