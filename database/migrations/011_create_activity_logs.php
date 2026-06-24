<?php
// Migration 011 — Create Activity Logs Table (Audit Trail)
return [
    'name'        => '011_create_activity_logs',
    'description' => 'Create activity_logs table for admin audit trail',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `activity_logs` (
                `id`         INT AUTO_INCREMENT PRIMARY KEY,
                `user_type`  ENUM('admin','student') NOT NULL,
                `user_id`    INT          NOT NULL,
                `action`     VARCHAR(255) NOT NULL,
                `details`    TEXT         DEFAULT NULL,
                `ip_address` VARCHAR(45)  DEFAULT NULL,
                `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_log_user`   (`user_type`, `user_id`),
                INDEX `idx_log_action` (`action`(50))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `activity_logs`;");
    },
];
