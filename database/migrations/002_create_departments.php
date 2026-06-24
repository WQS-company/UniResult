<?php
// Migration 002 — Create Departments Table
return [
    'name'        => '002_create_departments',
    'description' => 'Create departments table (FK → faculties)',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `departments` (
                `id`              INT AUTO_INCREMENT PRIMARY KEY,
                `faculty_id`      INT DEFAULT NULL,
                `department_name` VARCHAR(150) NOT NULL UNIQUE,
                `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`faculty_id`) REFERENCES `faculties`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `departments`;");
    },
];
