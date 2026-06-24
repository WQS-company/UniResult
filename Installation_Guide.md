# FUD Academic Result SMS Portal — Installation Guide

**Project:** Design and Implementation of a Mobile SMS Platform for Real-Time Academic Results Delivery  
**Institution:** Federal University Dutse (FUD)  
**Technology Stack:** PHP 8+, MySQL 5.7+, Apache (XAMPP), Bootstrap 5, Chart.js, Termii SMS API

---

## Prerequisites

Before installing, ensure the following software is installed and running on your machine:

| Software | Minimum Version | Download Link |
|----------|----------------|---------------|
| XAMPP (Apache + PHP + MySQL) | PHP 8.0, MySQL 5.7 | https://www.apachefriends.org |
| Composer (PHP Dependency Manager) | 2.x | https://getcomposer.org |
| Web Browser | Chrome / Firefox (latest) | — |
| Git (optional) | 2.x | https://git-scm.com |

---

## Step 1: Copy Project Files

1. Download or clone the project into your XAMPP `htdocs` directory:

```bash
# Option A: Clone using Git
git clone <repository-url> C:\xampp\htdocs\dashboard\UniResult

# Option B: Manual copy
# Copy the UniResult/ folder into: C:\xampp\htdocs\dashboard\
```

2. Confirm the final folder structure is:
```
C:\xampp\htdocs\dashboard\UniResult\
├── index.php
├── admin/
├── student/
├── ajax/
├── includes/
├── assets/
├── database/
├── reports/
├── uploads/
└── vendor/
```

---

## Step 2: Install PHP Dependencies (Composer)

Open a terminal/command prompt in the project root and run:

```bash
cd C:\xampp\htdocs\dashboard\UniResult
composer install
```

This will install:
- **dompdf/dompdf** — PDF generation for result sheets and transcripts
- **phpoffice/phpspreadsheet** — Excel `.xlsx` file parsing for bulk result uploads

> **Note:** If `composer.json` has not been set up, run:
> ```bash
> composer require dompdf/dompdf phpoffice/phpspreadsheet
> ```

---

## Step 3: Start XAMPP Services

1. Open the **XAMPP Control Panel**
2. Click **Start** next to **Apache** (Web Server)
3. Click **Start** next to **MySQL** (Database)
4. Verify both show green status indicators

---

## Step 4: Create the Database

### Option A: Via phpMyAdmin (Recommended for beginners)

1. Open your browser and navigate to: `http://localhost/phpmyadmin`
2. Click **New** in the left sidebar to create a new database
3. Enter database name: `fud_sms_portal`
4. Set collation to: `utf8mb4_unicode_ci`
5. Click **Create**
6. Select the `fud_sms_portal` database
7. Click on the **Import** tab
8. Click **Choose File** and select: `C:\xampp\htdocs\dashboard\UniResult\database\schema.sql`
9. Click **Go** to import

### Option B: Via Command Line (MySQL CLI)

```bash
# Open MySQL shell
mysql -u root -p

# Inside MySQL prompt:
source C:\xampp\htdocs\dashboard\UniResult\database\schema.sql;
exit;
```

---

## Step 5: Configure Database Connection

Open the file: `includes/db.php`

Verify or update the connection parameters:

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'fud_sms_portal');
define('DB_USER', 'root');
define('DB_PASS', '');        // Leave empty for default XAMPP
define('DB_PORT', '3306');
```

> **For cPanel/Live Hosting:** Update `DB_HOST` to your hosting server's MySQL hostname (usually `localhost`), and fill in your cPanel MySQL username and password.

---

## Step 6: Configure Upload Directory Permissions

Ensure the uploads directory is writable:

**Windows (XAMPP):** No action needed — XAMPP runs as the current user with full permissions.

**Linux/cPanel (Production):**
```bash
chmod -R 755 /path/to/UniResult/uploads/
chown -R www-data:www-data /path/to/UniResult/uploads/
```

---

## Step 7: Configure Termii SMS API (Optional but Required for SMS)

1. Register at [https://termii.com](https://termii.com) and obtain:
   - **API Key** — from your Termii dashboard
   - **Sender ID** — register a custom sender ID (e.g., `FUD-Alert`) or use the sandbox `N-Alert`
   - **Channel** — `generic` (recommended) or `dnd`

2. Log into the Admin Portal: `http://localhost/dashboard/UniResult/admin/login.php`

3. Navigate to **Settings** → **SMS Configuration**

4. Fill in:
   - Termii API Key
   - Sender ID
   - SMS Channel

5. Click **Save Settings**

6. Use the **Send Test SMS** button to verify the integration

---

## Step 8: Verify Installation

Open your browser and visit:

```
http://localhost/dashboard/UniResult/
```

You should see the FUD Academic Result SMS Portal landing page.

---

## Default Login Credentials

### Admin Portal
| Role | Email | Password |
|------|-------|----------|
| Super Admin | admin@fud.edu.ng | adminpassword |
| Result Officer | officer@fud.edu.ng | officerpassword |

**URL:** `http://localhost/dashboard/UniResult/admin/login.php`

> ⚠️ **IMPORTANT:** Change these default passwords immediately after first login in a production environment.

### Student Portal
| Field | Value |
|-------|-------|
| Matric Number | FUD/CSC/21/1001 |
| Password | 12345 |

**URL:** `http://localhost/dashboard/UniResult/student/login.php`

> ℹ️ Students are **forced to change their password** on first login.

---

## Directory Structure Overview

```
UniResult/
├── index.php                  # Portal landing page
├── composer.json              # PHP dependency definitions
├── composer.lock              # Dependency lock file
├── Installation_Guide.md      # This file
├── User_Manual.md             # User documentation
│
├── database/
│   └── schema.sql             # Full database schema and seed data
│
├── includes/                  # Core PHP library files
│   ├── config.php             # System configuration constants
│   ├── db.php                 # PDO database connection
│   ├── auth.php               # Session authentication & role guards
│   ├── functions.php          # GPA engine, audit trail, utilities
│   ├── sms.php                # Termii SMS API integration
│   ├── header.php             # Admin page layout header
│   ├── footer.php             # Admin page layout footer
│   ├── student_header.php     # Student page layout header
│   └── student_footer.php     # Student page layout footer
│
├── assets/
│   ├── css/style.css          # FUD branding, theme, dark mode
│   └── js/
│       ├── main.js            # AJAX helpers, notifications, forms
│       └── darkmode.js        # Dark mode toggle persistence
│
├── ajax/                      # Asynchronous PHP handlers
│   ├── auth_handler.php       # Login & password change logic
│   ├── student_handler.php    # Student CRUD operations
│   ├── result_handler.php     # Result upload, publish, GPA calc
│   ├── sms_handler.php        # SMS dispatch and retry
│   ├── settings_handler.php   # System settings save/update
│   ├── chart_handler.php      # Chart.js data endpoint
│   └── parameter_handler.php  # Faculties, depts, sessions CRUD
│
├── admin/                     # Admin portal pages
│   ├── login.php              # Admin authentication page
│   ├── dashboard.php          # Admin statistics & charts
│   ├── students.php           # Student management
│   ├── upload_results.php     # Bulk result upload (Excel/Manual)
│   ├── manage_results.php     # Result draft editor
│   ├── publish_results.php    # Publish results & trigger SMS
│   ├── send_sms.php           # Manual bulk SMS dispatch
│   ├── sms_logs.php           # SMS delivery logs & retry
│   ├── reports.php            # Reporting & export module
│   ├── faculties.php          # Faculty management
│   ├── departments.php        # Department management
│   ├── sessions.php           # Academic session management
│   ├── semesters.php          # Semester management
│   ├── users.php              # Admin user management
│   └── settings.php           # SMS & system settings
│
├── student/                   # Student portal pages
│   ├── login.php              # Student authentication page
│   ├── change_password.php    # Forced first-login password change
│   ├── dashboard.php          # Student result overview & GPA
│   ├── profile.php            # Student profile & photo upload
│   └── history.php            # Full academic history & trends
│
├── reports/                   # Export & PDF generation
│   ├── download_pdf.php       # Single semester result PDF
│   ├── download_transcript.php # Full academic transcript PDF
│   ├── export_excel.php       # Excel data export
│   └── export_csv.php         # CSV data export
│
├── uploads/                   # File upload storage
│   ├── photos/                # Student profile photos
│   └── templates/             # Excel result upload templates
│
└── vendor/                    # Composer dependencies (auto-generated)
```

---

## Troubleshooting

### Problem: Blank page or PHP errors
- Enable PHP error reporting temporarily by adding to `includes/db.php`:
  ```php
  ini_set('display_errors', 1);
  error_reporting(E_ALL);
  ```
- Check Apache error log: `C:\xampp\logs\error.log`

### Problem: Database connection failed
- Ensure MySQL is running in XAMPP Control Panel
- Verify credentials in `includes/db.php`
- Check that the `fud_sms_portal` database was created

### Problem: SMS not sending
- Verify Termii API Key is correct in admin Settings
- Ensure the student's phone number is in international format (e.g., `+2348031234567`)
- Check SMS logs page for error messages from Termii

### Problem: File uploads failing
- Ensure `uploads/photos/` directory is writable
- Check PHP `upload_max_filesize` in `php.ini` (recommended: `10M`)
- Check `post_max_size` in `php.ini` (recommended: `20M`)

### Problem: PDF download not working
- Ensure `vendor/` directory exists (run `composer install`)
- Verify DomPDF was installed: `ls vendor/dompdf/`

---

## Production Deployment (cPanel)

1. Upload all files to your cPanel `public_html` or subdirectory via FTP
2. Create a MySQL database via cPanel's **MySQL Databases** tool
3. Import `database/schema.sql` via phpMyAdmin
4. Update `includes/db.php` with production database credentials
5. Run `composer install --no-dev` on the server (via SSH) or upload a pre-built `vendor/` folder
6. Set `session.cookie_secure = 1` in production (HTTPS only)
7. Remove or protect `database/schema.sql` from public web access:
   ```apache
   # Add to .htaccess in /database/ directory
   Deny from all
   ```

---

*Installation Guide — FUD Academic Result SMS Portal*  
*Federal University Dutse, Jigawa State, Nigeria*
