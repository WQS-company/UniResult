<?php
// Migration 005 — Create Users Table (Admin Accounts)
return [
    'name'        => '005_create_users',
    'description' => 'Create admin users table (Super Admin & Result Officer)',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `users` (
                `id`         INT AUTO_INCREMENT PRIMARY KEY,
                `fullname`   VARCHAR(150) NOT NULL,
                `email`      VARCHAR(100) NOT NULL UNIQUE,
                `password`   VARCHAR(255) NOT NULL,
                `role`       ENUM('Super Admin', 'Result Officer') NOT NULL,
                `status`     ENUM('active', 'inactive') DEFAULT 'active',
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `users`;");
    },
];
