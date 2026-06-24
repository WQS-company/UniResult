<?php
// Migration 010 — Create Settings Table
return [
    'name'        => '010_create_settings',
    'description' => 'Create settings table for Termii credentials and system config',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `settings` (
                `id`            INT AUTO_INCREMENT PRIMARY KEY,
                `setting_key`   VARCHAR(50) NOT NULL UNIQUE,
                `setting_value` TEXT        DEFAULT NULL,
                `updated_at`    TIMESTAMP   DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `settings`;");
    },
];
