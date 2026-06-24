-- Federal University Dutse (FUD) Academic Result SMS Portal
-- Database Schema SQL File

CREATE DATABASE IF NOT EXISTS `fud_sms_portal` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `fud_sms_portal`;

-- 1. Faculties Table
CREATE TABLE IF NOT EXISTS `faculties` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `faculty_name` VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Departments Table
CREATE TABLE IF NOT EXISTS `departments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `faculty_id` INT DEFAULT NULL,
    `department_name` VARCHAR(150) NOT NULL UNIQUE,
    FOREIGN KEY (`faculty_id`) REFERENCES `faculties`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Sessions Table
CREATE TABLE IF NOT EXISTS `sessions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `session_name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Semesters Table
CREATE TABLE IF NOT EXISTS `semesters` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `semester_name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Students Table
CREATE TABLE IF NOT EXISTS `students` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `matric_no` VARCHAR(50) NOT NULL UNIQUE,
    `fullname` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `faculty_id` INT DEFAULT NULL,
    `department_id` INT DEFAULT NULL,
    `level` INT NOT NULL, -- e.g., 100, 200, 300, 400, 500
    `password` VARCHAR(255) NOT NULL,
    `photo` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('active', 'inactive') DEFAULT 'active',
    `is_first_login` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`faculty_id`) REFERENCES `faculties`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Results Table
CREATE TABLE IF NOT EXISTS `results` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `course_code` VARCHAR(10) NOT NULL,
    `course_title` VARCHAR(150) NOT NULL,
    `credit_unit` INT NOT NULL,
    `score` INT NOT NULL,
    `grade` VARCHAR(2) NOT NULL,
    `grade_point` DECIMAL(3,2) NOT NULL,
    `semester` VARCHAR(50) NOT NULL,
    `session` VARCHAR(50) NOT NULL,
    `level` INT DEFAULT NULL,
    `status` ENUM('draft', 'published') DEFAULT 'draft',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    INDEX `idx_student_sem_sess` (`student_id`, `semester`, `session`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. GPA Records Table
CREATE TABLE IF NOT EXISTS `gpa_records` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `semester` VARCHAR(50) NOT NULL,
    `session` VARCHAR(50) NOT NULL,
    `level` INT DEFAULT NULL,
    `gpa` DECIMAL(3,2) NOT NULL,
    `cgpa` DECIMAL(3,2) NOT NULL,
    `units_registered` INT DEFAULT 0,
    `units_passed` INT DEFAULT 0,
    `grade_points_earned` DECIMAL(5,2) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `stud_sem_sess` (`student_id`, `semester`, `session`),
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. SMS Logs Table
CREATE TABLE IF NOT EXISTS `sms_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
    `termii_message_id` VARCHAR(100) DEFAULT NULL,
    `response_payload` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Users Table (Administrators and Result Officers)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `fullname` VARCHAR(150) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('Super Admin', 'Result Officer') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(50) NOT NULL UNIQUE,
    `setting_value` TEXT DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. Activity Logs Table (Audit Trail)
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_type` ENUM('admin', 'student') NOT NULL,
    `user_id` INT NOT NULL,
    `action` VARCHAR(255) NOT NULL,
    `details` TEXT DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ==========================================
-- DEFAULT SEED DATA
-- ==========================================

-- Seed Faculties
INSERT INTO `faculties` (`id`, `faculty_name`) VALUES
(1, 'Faculty of Computing'),
(2, 'Faculty of Science'),
(3, 'Faculty of Agriculture'),
(4, 'Faculty of Management Sciences');

-- Seed Departments
INSERT INTO `departments` (`id`, `faculty_id`, `department_name`) VALUES
(1, 1, 'Computer Science'),
(2, 1, 'Software Engineering'),
(3, 1, 'Cybersecurity'),
(4, 2, 'Physics'),
(5, 2, 'Mathematics'),
(6, 2, 'Chemistry');

-- Seed Sessions
INSERT INTO `sessions` (`id`, `session_name`) VALUES
(1, '2023/2024'),
(2, '2024/2025');

-- Seed Semesters
INSERT INTO `semesters` (`id`, `semester_name`) VALUES
(1, 'First Semester'),
(2, 'Second Semester');

-- Seed Users (Passwords are cryptographically hashed using PASSWORD_DEFAULT)
-- Default Super Admin: email = admin@fud.edu.ng, password = adminpassword
-- Default Result Officer: email = officer@fud.edu.ng, password = officerpassword
INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `role`) VALUES
(1, 'FUD Super Admin', 'admin@fud.edu.ng', '$2y$10$EOcFuJvQMtQ6NeWuS.ie3OAX2sQ9jdI/PmmwsvwIX4ZvHdJfPf9PC', 'Super Admin'),
(2, 'FUD Result Officer', 'officer@fud.edu.ng', '$2y$10$I5HZk6E4Ok6t0o.xaBfka.6TlPyxXM03SIFaDUszuJpsCwwxAUWgS', 'Result Officer');

-- Seed Students
-- Default Student: matric_no = FUD/CSC/21/1001, password = 12345
-- password_hash('12345', PASSWORD_DEFAULT) generated on local PHP installation
INSERT INTO `students` (`id`, `matric_no`, `fullname`, `phone`, `email`, `faculty_id`, `department_id`, `level`, `password`, `photo`, `status`, `is_first_login`) VALUES
(1, 'FUD/CSC/21/1001', 'Abdurrashid Sani', '+2348031234567', 'abdurrashidsani@fud.edu.ng', 1, 1, 400, '$2y$10$DNGO8kWw9N.GPF1SyBzoQOQFg10q0vYtG8HlkWXComG00jZLzIv2q', NULL, 'active', 1);

-- Seed Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('termii_api_key', ''),
('termii_sender_id', 'FUD-Alert'),
('termii_channel', 'generic'),
('fud_portal_url', 'http://localhost/UniResult/');
