<?php
// Migration 006 — Create Students Table
return [
    'name'        => '006_create_students',
    'description' => 'Create students table (FK → faculties, departments)',
    'up'          => function (PDO $pdo) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `students` (
                `id`             INT AUTO_INCREMENT PRIMARY KEY,
                `matric_no`      VARCHAR(50)  NOT NULL UNIQUE,
                `fullname`       VARCHAR(150) NOT NULL,
                `phone`          VARCHAR(20)  NOT NULL,
                `email`          VARCHAR(100) DEFAULT NULL,
                `faculty_id`     INT          DEFAULT NULL,
                `department_id`  INT          DEFAULT NULL,
                `level`          INT          NOT NULL COMMENT '100, 200, 300, 400, 500',
                `password`       VARCHAR(255) NOT NULL,
                `photo`          VARCHAR(255) DEFAULT NULL,
                `status`         ENUM('active','inactive') DEFAULT 'active',
                `is_first_login` TINYINT(1)   DEFAULT 1,
                `created_at`     TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`faculty_id`)    REFERENCES `faculties`(`id`)    ON DELETE SET NULL,
                FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`)  ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    },
    'down' => function (PDO $pdo) {
        $pdo->exec("DROP TABLE IF EXISTS `students`;");
    },
];
