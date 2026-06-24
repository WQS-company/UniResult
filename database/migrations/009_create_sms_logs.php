<?php
// Migration 009 — Create SMS Logs Table
return [
    'name'        => '009_create_sms_logs',
    'description' => 'Create sms_logs table for Termii SMS delivery records',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `sms_logs` (
                `id`                 INT AUTO_INCREMENT PRIMARY KEY,
                `student_id`         INT         NOT NULL,
                `phone`              VARCHAR(20) NOT NULL,
                `message`            TEXT        NOT NULL,
                `status`             ENUM('sent','failed','pending') DEFAULT 'pending',
                `termii_message_id`  VARCHAR(100) DEFAULT NULL,
                `response_payload`   TEXT         DEFAULT NULL,
                `created_at`         TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
                INDEX `idx_sms_status`     (`status`),
                INDEX `idx_sms_student`    (`student_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `sms_logs`;");
    },
];
