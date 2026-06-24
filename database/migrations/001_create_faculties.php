<?php
// Migration 001 — Create Faculties Table
return [
    'name'        => '001_create_faculties',
    'description' => 'Create faculties table',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `faculties` (
                `id`           INT AUTO_INCREMENT PRIMARY KEY,
                `faculty_name` VARCHAR(150) NOT NULL UNIQUE,
                `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `faculties`;");
    },
];
