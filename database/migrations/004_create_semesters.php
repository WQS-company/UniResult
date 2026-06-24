<?php
// Migration 004 — Create Semesters Table
return [
    'name'        => '004_create_semesters',
    'description' => 'Create semesters table',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `semesters` (
                `id`            INT AUTO_INCREMENT PRIMARY KEY,
                `semester_name` VARCHAR(50) NOT NULL UNIQUE,
                `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `semesters`;");
    },
];
