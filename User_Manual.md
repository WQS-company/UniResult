# FUD Academic Result SMS Portal — User Manual

**Project:** Design and Implementation of a Mobile SMS Platform for Real-Time Academic Results Delivery  
**Institution:** Federal University Dutse (FUD)  
**Version:** 1.0.0

---

## Table of Contents

1. [System Overview](#1-system-overview)
2. [User Roles](#2-user-roles)
3. [Admin Portal Guide](#3-admin-portal-guide)
   - 3.1 [Logging In (Admin)](#31-logging-in-admin)
   - 3.2 [Admin Dashboard](#32-admin-dashboard)
   - 3.3 [Managing Faculties & Departments](#33-managing-faculties--departments)
   - 3.4 [Managing Sessions & Semesters](#34-managing-sessions--semesters)
   - 3.5 [Managing Students](#35-managing-students)
   - 3.6 [Uploading Results](#36-uploading-results)
   - 3.7 [Managing Draft Results](#37-managing-draft-results)
   - 3.8 [Publishing Results & Triggering SMS](#38-publishing-results--triggering-sms)
   - 3.9 [SMS Logs & Retry](#39-sms-logs--retry)
   - 3.10 [Manual Bulk SMS](#310-manual-bulk-sms)
   - 3.11 [Reports & Exports](#311-reports--exports)
   - 3.12 [User Management (Super Admin)](#312-user-management-super-admin)
   - 3.13 [System Settings & SMS Configuration](#313-system-settings--sms-configuration)
4. [Student Portal Guide](#4-student-portal-guide)
   - 4.1 [Logging In (Student)](#41-logging-in-student)
   - 4.2 [First Login — Changing Your Password](#42-first-login--changing-your-password)
   - 4.3 [Student Dashboard](#43-student-dashboard)
   - 4.4 [Viewing Academic History](#44-viewing-academic-history)
   - 4.5 [Updating Your Profile](#45-updating-your-profile)
   - 4.6 [Downloading Result PDF](#46-downloading-result-pdf)
   - 4.7 [Downloading Academic Transcript](#47-downloading-academic-transcript)
5. [SMS Notifications](#5-sms-notifications)
6. [GPA & CGPA Calculation Reference](#6-gpa--cgpa-calculation-reference)
7. [Security Features](#7-security-features)
8. [Frequently Asked Questions](#8-frequently-asked-questions)

---

## 1. System Overview

The **FUD Academic Result SMS Portal** is a secure, web-based platform that enables Federal University Dutse administrators and result officers to:

- Manage and publish students' semester academic results
- Automatically calculate GPA and CGPA using FUD's 5-point grading scale
- Send real-time result notifications to students via SMS (Termii API)
- Allow students to view their full result history through a secure portal
- Generate downloadable PDF result sheets and academic transcripts
- Export data to Excel and CSV for institutional reporting

---

## 2. User Roles

| Role | Access Level | Capabilities |
|------|-------------|--------------|
| **Super Admin** | Full system access | Manages everything including user accounts, settings, and all data |
| **Result Officer** | Limited admin access | Can manage students, upload results, publish results, and view logs; cannot access user management or settings |
| **Student** | Self-service portal | Can view own results, download PDFs, update profile, and view GPA history |

---

## 3. Admin Portal Guide

### 3.1 Logging In (Admin)

1. Navigate to: `http://localhost/dashboard/UniResult/admin/login.php`
2. Enter your **Email** and **Password**
3. Click **Login**
4. You will be redirected to the Admin Dashboard

> **Default Credentials:**
> - Super Admin: `admin@fud.edu.ng` / `adminpassword`
> - Result Officer: `officer@fud.edu.ng` / `officerpassword`

**Note:** Sessions expire after **30 minutes of inactivity** for security.

---

### 3.2 Admin Dashboard

The Admin Dashboard displays:

- **Quick Statistics Cards:** Total students, published results, SMS sent, and pending results
- **Results Trend Chart:** Line graph showing result publication activity over time
- **SMS Delivery Chart:** Pie chart showing SMS sent vs. failed vs. pending
- **Recent Activity Feed:** Latest actions performed in the system

Use the **dark mode toggle** (moon icon in the top navigation) to switch between light and dark themes.

---

### 3.3 Managing Faculties & Departments

#### Faculties
1. Navigate to **Parameters → Faculties**
2. To **Add** a faculty: Enter the faculty name and click **Add Faculty**
3. To **Edit** a faculty: Click the pencil (✏️) icon next to the faculty name
4. To **Delete** a faculty: Click the trash (🗑️) icon — note that deleting a faculty will also delete all associated departments

#### Departments
1. Navigate to **Parameters → Departments**
2. To **Add** a department: Select the parent faculty, enter the department name, and click **Add Department**
3. To **Edit** or **Delete**: Use the action buttons in the table

> **Important:** Faculties and departments must be created **before** adding students.

---

### 3.4 Managing Sessions & Semesters

#### Academic Sessions
1. Navigate to **Parameters → Sessions**
2. Add sessions in the format: `2024/2025` (academic year format)
3. Each session represents one full academic year

#### Semesters
1. Navigate to **Parameters → Semesters**
2. Default semesters: `First Semester`, `Second Semester`
3. You may add additional semesters if needed (e.g., `Supplementary Semester`)

---

### 3.5 Managing Students

Navigate to **Students** in the sidebar.

#### Adding a Student (Single)
1. Click **Add Student**
2. Fill in all required fields:
   - **Matric Number** (e.g., `FUD/CSC/21/1001`)
   - **Full Name**
   - **Phone Number** (in international format, e.g., `+2348031234567`)
   - **Email Address**
   - **Faculty & Department**
   - **Level** (100, 200, 300, 400, 500)
3. Click **Save Student**
4. The default password is automatically set to `12345` and the student is flagged for a forced password change on first login.

#### Searching Students
- Use the **Live Search** box to search by name, matric number, or department in real time

#### Editing a Student
- Click the **Edit** button on the student's row to update their information

#### Deactivating/Activating a Student
- Click the **Toggle Status** button to switch a student between `Active` and `Inactive`
- Inactive students cannot log in to the student portal

---

### 3.6 Uploading Results

Navigate to **Results → Upload Results**.

#### Option A: Excel / CSV Bulk Upload
1. Click **Download Template** to get the official Excel upload template
2. Fill in the template with student result data:
   - Columns: `Matric No`, `Course Code`, `Course Title`, `Credit Units`, `Score`
   - Do not modify the column headers
3. Select the **Session** and **Semester** for the results
4. Click **Choose File** and select your filled Excel/CSV file
5. Click **Upload Results**
6. The system will parse the file, calculate grades and grade points automatically, and save results as **Draft**

#### Option B: Manual Entry
1. Select **Session** and **Semester**
2. Enter the **Matric Number** (auto-fills student name)
3. Enter each course: **Course Code**, **Course Title**, **Credit Units**, **Score**
4. Click **Add Course Row** to add more courses
5. Click **Save as Draft** when done

> **Note:** Results are saved as **Draft** after upload. They must be reviewed and **Published** to become visible to students.

---

### 3.7 Managing Draft Results

Navigate to **Results → Manage Results**.

- Filter by **Session**, **Semester**, **Faculty**, or **Department**
- View all draft and published results in a searchable table
- **Edit** individual course scores before publishing
- **Delete** individual result entries if incorrectly uploaded

---

### 3.8 Publishing Results & Triggering SMS

Navigate to **Results → Publish Results**.

1. Filter by **Session** and **Semester**
2. Review the list of draft results with calculated GPA previews
3. Select individual students or use **Select All** for batch publishing
4. Click **Publish Selected Results**
5. The system will:
   - Set result status from `Draft` → `Published`
   - Recalculate GPA and CGPA for each student
   - Update the `gpa_records` table
   - **Queue and send SMS notifications** to each published student's phone number
6. A confirmation toast notification will display the number of results published and SMS messages queued

> **SMS Format Example:**  
> *"FUD Result Alert - [Name], [Session] [Semester]: GPA=4.50/5.00, CGPA=4.32/5.00, Status=Second Class Upper. Login: http://portal-url/ for full result."*

---

### 3.9 SMS Logs & Retry

Navigate to **SMS → SMS Logs**.

The SMS Logs table displays:
- Student name and phone number
- SMS message content preview
- Delivery status: **Sent** ✅, **Failed** ❌, or **Pending** 🕐
- Termii Message ID (for tracking)
- Timestamp

#### Retrying Failed SMS
- Click the **Resend** button on any failed SMS entry
- The system will attempt to re-send the message via Termii API
- Status will update in real time

#### Filtering Logs
- Filter by date range, status, or student name using the filter controls

---

### 3.10 Manual Bulk SMS

Navigate to **SMS → Send SMS**.

1. **Select Recipients:**
   - All students in a faculty/department, OR
   - Students in a specific semester/session, OR
   - Individual students by matric number search
2. **Compose Message:** Type your custom SMS message (max 160 characters for single SMS)
3. **Preview** the character count and estimated recipients
4. Click **Send SMS**
5. The system sends via Termii and logs each dispatch

> **Use Cases:** Announcements, reminders, emergency notifications.

---

### 3.11 Reports & Exports

Navigate to **Reports**.

#### Filtering Reports
Use the filter panel to narrow results by:
- Faculty
- Department
- Academic Session
- Semester
- Academic Status (First Class, Second Class, etc.)
- GPA range

#### Export Options
| Format | Description | Button |
|--------|-------------|--------|
| **PDF** | Formatted result report for printing | Export to PDF |
| **Excel** | Full dataset in `.xlsx` format | Export to Excel |
| **CSV** | Comma-separated values | Export to CSV |

#### Individual PDF Actions
- From the student list, click **View Result** to generate a single semester result PDF
- Click **View Transcript** to generate a full academic transcript PDF

---

### 3.12 User Management (Super Admin)

Navigate to **Users** (visible only to Super Admin).

#### Adding a User
1. Click **Add User**
2. Fill in: Full Name, Email, Password, Role (Super Admin or Result Officer)
3. Click **Save User**

#### Editing / Deactivating Users
- Use the action buttons in the users table
- Super Admins cannot deactivate themselves

---

### 3.13 System Settings & SMS Configuration

Navigate to **Settings** (visible only to Super Admin).

#### SMS Configuration
| Setting | Description |
|---------|-------------|
| **Termii API Key** | Your Termii account API key |
| **Sender ID** | The name displayed on SMS (e.g., `FUD-Alert`) |
| **SMS Channel** | `generic` (recommended) or `dnd` |
| **Portal URL** | The public-facing portal URL sent in SMS messages |

1. Fill in all settings
2. Click **Save Settings**
3. Click **Send Test SMS** to verify connectivity with the Termii API

---

## 4. Student Portal Guide

### 4.1 Logging In (Student)

1. Navigate to: `http://localhost/dashboard/UniResult/student/login.php`
2. Enter your **Matric Number** and **Password**
3. Click **Login**

> **Default Password:** `12345` (must be changed on first login)

---

### 4.2 First Login — Changing Your Password

On your **very first login**, you will be automatically redirected to the **Change Password** page.

1. Enter your **Current Password** (`12345`)
2. Enter your **New Password** (minimum 6 characters)
3. **Confirm New Password**
4. Click **Update Password**
5. You will be redirected to your dashboard after successfully changing your password

> **Security Note:** You cannot access any other page until you complete this step.

---

### 4.3 Student Dashboard

Your dashboard displays:
- **Current CGPA** and **Academic Status** (e.g., Second Class Upper)
- **Latest Semester GPA** and total credit units
- **Result Cards** for each published semester — showing course-by-course breakdown, grades, and scores
- **Performance Bar Chart** — visual GPA trend over all semesters

#### Downloading a Result Sheet
On any result card, click **Download PDF** to generate a printable PDF of that semester's result.

---

### 4.4 Viewing Academic History

Navigate to **Academic History** in the student sidebar.

- Full table of all semesters with GPA, CGPA, units registered, units passed
- **Line Chart** showing your GPA trend across semesters
- **Download Transcript** button to generate your full academic transcript PDF

---

### 4.5 Updating Your Profile

Navigate to **My Profile**.

You can update:
- **Profile Photo** — Click on your photo or the upload button (JPG/PNG, max 2MB)
- **Phone Number** — Your primary contact for SMS delivery
- **Email Address** — For institutional communication
- **Password** — Change your password at any time

Click **Save Changes** after making any updates.

---

### 4.6 Downloading Result PDF

From your **Dashboard**, on each semester result card:
1. Click **Download PDF**
2. A PDF result sheet will be generated with:
   - FUD header and logo area
   - Student information (Name, Matric No., Department, Level)
   - Course-by-course results table
   - GPA summary
   - Official institutional footer

---

### 4.7 Downloading Academic Transcript

From your **Academic History** page:
1. Click **Download Transcript**
2. A comprehensive PDF transcript will be generated showing:
   - All semesters from first to current
   - Complete result tables per semester
   - GPA per semester and cumulative CGPA
   - Final academic classification
   - Registrar signature block area

---

## 5. SMS Notifications

When your results are published by the university, you will receive an **automatic SMS** to your registered phone number.

### Sample SMS Format

```
FUD Result Alert
Dear [Student Name],
Session: 2024/2025 | First Semester
GPA: 4.20/5.00 | CGPA: 4.05/5.00
Status: Second Class Upper
View full result: http://portal-url/
- Federal University Dutse
```

> **Note:** The SMS contains only a summary. Log in to the student portal to view the complete course-by-course result.

### Ensuring SMS Delivery
- Keep your phone number updated in your profile
- Ensure your number is in international format (e.g., `+2348031234567`)
- Contact the result office if you do not receive your SMS within 24 hours of result publication

---

## 6. GPA & CGPA Calculation Reference

### FUD 5-Point Grading Scale

| Score Range | Grade | Grade Point |
|-------------|-------|-------------|
| 70 – 100 | A | 5.00 |
| 60 – 69 | B | 4.00 |
| 50 – 59 | C | 3.00 |
| 45 – 49 | D | 2.00 |
| 40 – 44 | E | 1.00 |
| 0 – 39 | F | 0.00 |

### GPA Calculation Formula

$$GPA = \frac{\sum (Credit\ Units \times Grade\ Point)}{Total\ Credit\ Units\ Registered}$$

**Example:**

| Course | Credit Units | Score | Grade | GP | CU × GP |
|--------|-------------|-------|-------|----|---------|
| CSC 401 | 3 | 72 | A | 5.00 | 15.00 |
| CSC 403 | 2 | 65 | B | 4.00 | 8.00 |
| MTH 401 | 3 | 55 | C | 3.00 | 9.00 |
| CSC 405 | 2 | 42 | E | 1.00 | 2.00 |
| **Total** | **10** | — | — | — | **34.00** |

> **GPA = 34.00 / 10 = 3.40**

### CGPA Calculation
CGPA is calculated using the cumulative sum of all published results across all semesters:

$$CGPA = \frac{\sum_{all\ semesters} (Credit\ Units \times Grade\ Point)}{\sum_{all\ semesters} Total\ Credit\ Units}$$

### Academic Classification

| CGPA Range | Classification |
|-----------|----------------|
| 4.50 – 5.00 | First Class |
| 3.50 – 4.49 | Second Class Upper |
| 2.40 – 3.49 | Second Class Lower |
| 1.50 – 2.39 | Third Class |
| Below 1.50 | Probation |

---

## 7. Security Features

The portal implements multiple layers of security:

| Feature | Description |
|---------|-------------|
| **Password Hashing** | All passwords stored using PHP `password_hash()` (bcrypt) |
| **Session Management** | Sessions expire after 30 minutes of inactivity |
| **Role-Based Access** | Strict checks on every page for correct user role |
| **CSRF Protection** | Sensitive operations are validated via AJAX handlers |
| **Input Sanitization** | All user inputs sanitized with `htmlspecialchars` and parameterized PDO queries |
| **Forced Password Change** | Students must change default password on first login |
| **Audit Trail** | All admin actions logged in `activity_logs` table |
| **SQL Injection Prevention** | Exclusively uses PDO prepared statements |
| **File Upload Validation** | Photo uploads validated for file type and size |

---

## 8. Frequently Asked Questions

**Q: I forgot my password. How do I reset it?**  
A: Contact your university's ICT department or the Result Officer to reset your password to the default `12345`, then log in and change it.

**Q: My result is not showing on my dashboard.**  
A: Results only appear after they are **Published** by the Result Officer. Contact your department's result coordinator if you believe your results have been uploaded but not published.

**Q: I received an SMS but the numbers seem wrong.**  
A: Log in to your student portal for the official full result. If discrepancies exist, contact the Result Office immediately.

**Q: Can I update my phone number?**  
A: Yes. Log in to the student portal, go to **My Profile**, update your phone number, and click **Save Changes**.

**Q: The PDF download isn't working.**  
A: Ensure the `vendor/` directory is present (composer packages installed). Contact the system administrator if the issue persists.

**Q: What browsers are supported?**  
A: The portal is optimized for Google Chrome (recommended), Mozilla Firefox, Microsoft Edge, and Safari (latest versions).

**Q: Is the portal mobile-friendly?**  
A: Yes. The portal uses Bootstrap 5 and is fully responsive on smartphones and tablets.

**Q: Who do I contact for technical issues?**  
A: Contact the FUD ICT Department or system administrator at: `admin@fud.edu.ng`

---

*User Manual — FUD Academic Result SMS Portal*  
*Federal University Dutse, Jigawa State, Nigeria*  
*Document Version 1.0.0*
