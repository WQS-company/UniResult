<div align="center">
  <img src="assets/images/fud_logo.png" alt="FUD Logo" width="120"/>
  <h1>FUD Academic Result SMS Portal</h1>
  <p><strong>Federal University Dutse — Real-Time Academic Results Delivery System</strong></p>

  ![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
  ![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
  ![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
  ![Chart.js](https://img.shields.io/badge/Chart.js-4.x-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)
  ![Apache](https://img.shields.io/badge/Apache-XAMPP-D22128?style=for-the-badge&logo=apache&logoColor=white)
  ![License](https://img.shields.io/badge/License-Academic-green?style=for-the-badge)
</div>

---

## 📖 Overview

The **FUD Academic Result SMS Portal** is a comprehensive web-based system designed and implemented for **Federal University Dutse (FUD)**, Jigawa State, Nigeria. It enables academic administrators to publish semester results seamlessly while automatically calculating GPA/CGPA and dispatching instant SMS notifications directly to students' mobile phones via the **Termii SMS API**.

---

## 📸 Screenshots

### 🏠 Landing Page
![Landing Page](assets/images/screenshot.png)

### 🛡️ Admin Dashboard
![Admin Dashboard](assets/images/admin_dashboard.png)

### 🎓 Student Portal
![Student Portal](assets/images/student_portal.png)

---

## ✨ Features

### 👨‍💼 Admin Portal
| Feature | Description |
|---------|-------------|
| 📊 **Analytics Dashboard** | Real-time statistics with Chart.js visualizations for results and SMS delivery trends |
| 👥 **Student Management** | Full CRUD operations for student records with profile photo support |
| 📤 **Bulk Result Upload** | Import results via Excel (`.xlsx`) or manual entry forms |
| ✏️ **Result Editor** | Draft, review, and correct results before publishing |
| 📢 **Result Publishing** | One-click publish with automatic GPA/CGPA computation and SMS dispatch |
| 📱 **Manual SMS Blast** | Send targeted SMS to filtered groups of students |
| 📋 **SMS Delivery Logs** | Full delivery tracking with retry support for failed messages |
| 📁 **Export & Reports** | Export data as PDF, Excel (`.xlsx`), or CSV |
| 🏛️ **Parameter Management** | Manage Faculties, Departments, Sessions, and Semesters |
| ⚙️ **System Settings** | Configure Termii API key, Sender ID, and system parameters |
| 🔐 **Role-Based Access** | Super Admin and Result Officer role separation |

### 🎓 Student Portal
| Feature | Description |
|---------|-------------|
| 📈 **GPA Dashboard** | Visual GPA progress ring and CGPA summary per semester |
| 📜 **Academic History** | Full semester-by-semester result history with trend graphs |
| 📄 **PDF Result Sheet** | Download official printable result statements |
| 📋 **Transcript Download** | Generate full academic transcript records |
| 👤 **Profile Management** | Update personal details and upload profile photo |
| 🔑 **Secure Login** | Forced password change on first login for security |

---

## 🛠️ Technology Stack

```
┌─────────────────────────────────────────────────────────────┐
│                     TECHNOLOGY STACK                         │
├──────────────────────┬──────────────────────────────────────┤
│  Backend             │  PHP 8.0+                            │
│  Database            │  MySQL 5.7+                          │
│  Web Server          │  Apache (XAMPP)                      │
│  Frontend Framework  │  Bootstrap 5.3                       │
│  Charts              │  Chart.js 4.x                        │
│  PDF Generation      │  DomPDF (via Composer)               │
│  Excel Parsing       │  PHPSpreadsheet (via Composer)        │
│  SMS Gateway         │  Termii SMS API                      │
│  Typography          │  Google Fonts – Outfit               │
│  Icons               │  Bootstrap Icons 1.11                │
└──────────────────────┴──────────────────────────────────────┘
```

---

## 📁 Project Structure

```
UniResult/
├── 📄 index.php                    # Landing page (portal entry point)
├── 📄 composer.json                # PHP dependency definitions
├── 📄 composer.lock                # Locked dependency versions
├── 📖 README.md                    # This file
├── 📖 Installation_Guide.md        # Full installation walkthrough
├── 📖 User_Manual.md               # User documentation
│
├── 📂 admin/                       # Administrator portal pages
│   ├── login.php                   # Admin authentication
│   ├── dashboard.php               # Stats & charts overview
│   ├── students.php                # Student management
│   ├── upload_results.php          # Bulk result upload (Excel/Manual)
│   ├── manage_results.php          # Draft result editor
│   ├── publish_results.php         # Publish & trigger SMS
│   ├── send_sms.php                # Manual SMS dispatch
│   ├── sms_logs.php                # Delivery logs & retry
│   ├── reports.php                 # Reporting & export module
│   ├── faculties.php               # Faculty management
│   ├── departments.php             # Department management
│   ├── sessions.php                # Academic session management
│   ├── semesters.php               # Semester management
│   ├── users.php                   # Admin user management
│   └── settings.php                # SMS & system settings
│
├── 📂 student/                     # Student portal pages
│   ├── login.php                   # Student authentication
│   ├── change_password.php         # Forced first-login change
│   ├── dashboard.php               # GPA overview & results
│   ├── profile.php                 # Profile & photo upload
│   └── history.php                 # Full academic history
│
├── 📂 ajax/                        # Async PHP handlers (AJAX endpoints)
│   ├── auth_handler.php            # Login & password logic
│   ├── student_handler.php         # Student CRUD
│   ├── result_handler.php          # Result upload, publish, GPA calc
│   ├── sms_handler.php             # SMS dispatch & retry
│   ├── settings_handler.php        # Settings save/update
│   ├── chart_handler.php           # Chart.js data API
│   └── parameter_handler.php       # Faculties/Depts/Sessions CRUD
│
├── 📂 includes/                    # Core PHP library
│   ├── config.php                  # System configuration constants
│   ├── db.php                      # PDO database connection
│   ├── auth.php                    # Session auth & role guards
│   ├── functions.php               # GPA engine, audit trail, utilities
│   ├── sms.php                     # Termii SMS API integration
│   ├── header.php / footer.php     # Admin layout templates
│   └── student_header.php / ...    # Student layout templates
│
├── 📂 reports/                     # Export & PDF generation
│   ├── download_pdf.php            # Single semester result PDF
│   ├── download_transcript.php     # Full transcript PDF
│   ├── export_excel.php            # Excel data export
│   └── export_csv.php              # CSV data export
│
├── 📂 assets/
│   ├── css/style.css               # FUD branding, dark mode theme
│   ├── js/main.js                  # AJAX helpers, toast notifications
│   └── js/darkmode.js              # Dark mode toggle with persistence
│
├── 📂 database/
│   └── schema.sql                  # Full DB schema + seed data
│
├── 📂 uploads/
│   ├── photos/                     # Student profile photos
│   └── templates/                  # Excel result upload templates
│
└── 📂 vendor/                      # Composer auto-generated dependencies
```

---

## 🚀 Quick Start Installation

### Prerequisites

| Software | Version | Download |
|----------|---------|----------|
| XAMPP (Apache + PHP + MySQL) | PHP 8.0+, MySQL 5.7+ | [apachefriends.org](https://www.apachefriends.org) |
| Composer | 2.x | [getcomposer.org](https://getcomposer.org) |
| Web Browser | Chrome / Firefox (latest) | — |

### Installation Steps

**1. Clone the repository:**
```bash
git clone https://github.com/WQS-company/UniResult.git C:\xampp\htdocs\dashboard\UniResult
```

**2. Install PHP dependencies:**
```bash
cd C:\xampp\htdocs\dashboard\UniResult
composer install
```

**3. Create the database:**
- Open `http://localhost/phpmyadmin`
- Create a new database: `fud_sms_portal` (collation: `utf8mb4_unicode_ci`)
- Import: `database/schema.sql`

**4. Configure the connection** in `includes/db.php`:
```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'fud_sms_portal');
define('DB_USER', 'root');
define('DB_PASS', '');       // Default XAMPP is empty
define('DB_PORT', '3306');
```

**5. Start XAMPP** (Apache + MySQL) and visit:
```
http://localhost/dashboard/UniResult/
```

> 📖 For full step-by-step instructions, refer to the [Installation Guide](Installation_Guide.md).

---

## 🔐 Default Login Credentials

### Admin Portal
> URL: `http://localhost/dashboard/UniResult/admin/login.php`

| Role | Email | Password |
|------|-------|----------|
| Super Admin | admin@fud.edu.ng | adminpassword |
| Result Officer | officer@fud.edu.ng | officerpassword |

### Student Portal
> URL: `http://localhost/dashboard/UniResult/student/login.php`

| Field | Value |
|-------|-------|
| Matric Number | FUD/CSC/21/1001 |
| Password | 12345 |

> ⚠️ **Security Notice:** Change all default passwords immediately after first login in any production environment.

---

## 📱 SMS Integration (Termii API)

1. Register at [termii.com](https://termii.com) and obtain your **API Key** and **Sender ID**
2. Log into the Admin Portal → **Settings** → **SMS Configuration**
3. Enter your Termii API Key, Sender ID, and Channel
4. Click **Send Test SMS** to verify

---

## 🌙 Dark Mode

The portal supports a built-in **dark mode** toggle. The preference is persisted in `localStorage` across sessions for both the admin and student portals.

---

## 🐛 Troubleshooting

| Problem | Solution |
|---------|----------|
| Blank page / PHP errors | Enable `display_errors` in `includes/db.php`; check `C:\xampp\logs\error.log` |
| Database connection failed | Verify MySQL is running; check credentials in `includes/db.php` |
| SMS not sending | Verify Termii API Key in Settings; check phone numbers are in international format (`+2348...`) |
| File uploads failing | Ensure `uploads/photos/` is writable; check `upload_max_filesize` in `php.ini` |
| PDF not downloading | Run `composer install`; verify `vendor/dompdf/` exists |

---

## 📄 Documentation

- 📖 [Installation Guide](Installation_Guide.md) — Step-by-step setup and configuration
- 📖 [User Manual](User_Manual.md) — Complete guide for Admins and Students

---

## 🏛️ About

This system was designed and implemented as part of a final-year research project titled:

> **"Design and Implementation of a Mobile SMS Platform for Real-Time Academic Results Delivery"**

**Institution:** Federal University Dutse (FUD), Jigawa State, Nigeria  
**Repository:** [github.com/WQS-company/UniResult](https://github.com/WQS-company/UniResult)

---

<div align="center">
  <sub>© 2025 Federal University Dutse. All Rights Reserved.</sub><br>
  <sub><em>Knowledge, Excellence & Service</em></sub>
</div>
