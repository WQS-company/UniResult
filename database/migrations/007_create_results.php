<?php
// Migration 007 — Create Results Table
return [
    'name'        => '007_create_results',
    'description' => 'Create results table for course-by-course result entries',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `results` (
                `id`           INT AUTO_INCREMENT PRIMARY KEY,
                `student_id`   INT          NOT NULL,
                `course_code`  VARCHAR(10)  NOT NULL,
                `course_title` VARCHAR(150) NOT NULL,
                `credit_unit`  INT          NOT NULL,
                `score`        INT          NOT NULL,
                `grade`        VARCHAR(2)   NOT NULL,
                `grade_point`  DECIMAL(3,2) NOT NULL,
                `semester`     VARCHAR(50)  NOT NULL,
                `session`      VARCHAR(50)  NOT NULL,
                `status`       ENUM('draft','published') DEFAULT 'draft',
                `created_at`   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
                INDEX `idx_student_sem_sess` (`student_id`, `semester`, `session`),
                INDEX `idx_status`           (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `results`;");
    },
];
