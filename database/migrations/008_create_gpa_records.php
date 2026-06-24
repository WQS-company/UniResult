<?php
// Migration 008 — Create GPA Records Table
return [
    'name'        => '008_create_gpa_records',
    'description' => 'Create gpa_records table for computed GPA/CGPA per student per semester',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `gpa_records` (
                `id`                  INT AUTO_INCREMENT PRIMARY KEY,
                `student_id`          INT          NOT NULL,
                `semester`            VARCHAR(50)  NOT NULL,
                `session`             VARCHAR(50)  NOT NULL,
                `gpa`                 DECIMAL(3,2) NOT NULL,
                `cgpa`                DECIMAL(3,2) NOT NULL,
                `units_registered`    INT          DEFAULT 0,
                `units_passed`        INT          DEFAULT 0,
                `grade_points_earned` DECIMAL(5,2) DEFAULT 0,
                `created_at`          TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `uniq_stud_sem_sess` (`student_id`, `semester`, `session`),
                FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `gpa_records`;");
    },
];
