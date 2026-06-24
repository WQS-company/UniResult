<?php
// Migration 003 — Create Sessions Table
return [
    'name'        => '003_create_sessions',
    'description' => 'Create academic sessions table',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sessions` (
                `id`           INT AUTO_INCREMENT PRIMARY KEY,
                `session_name` VARCHAR(50) NOT NULL UNIQUE,
                `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `sessions`;");
    },
];
