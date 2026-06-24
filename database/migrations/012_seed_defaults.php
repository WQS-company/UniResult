<?php
// Migration 012 — Seed Default Data
return [
    'name'        => '012_seed_defaults',
    'description' => 'Insert default faculties, departments, sessions, semesters, admin users, sample student, and system settings',
    'up'          => function (PDO $pdo) {

        // ── Faculties ──────────────────────────────────────────────────────
        $pdo->exec("
            INSERT IGNORE INTO `faculties` (`id`, `faculty_name`) VALUES
            (1, 'Faculty of Computing'),
            (2, 'Faculty of Science'),
            (3, 'Faculty of Agriculture'),
            (4, 'Faculty of Management Sciences'),
            (5, 'Faculty of Education'),
            (6, 'Faculty of Social Sciences');
        ");

        // ── Departments ────────────────────────────────────────────────────
        $pdo->exec("
            INSERT IGNORE INTO `departments` (`id`, `faculty_id`, `department_name`) VALUES
            (1,  1, 'Computer Science'),
            (2,  1, 'Software Engineering'),
            (3,  1, 'Cybersecurity'),
            (4,  2, 'Physics'),
            (5,  2, 'Mathematics'),
            (6,  2, 'Chemistry'),
            (7,  2, 'Biology'),
            (8,  3, 'Agricultural Science'),
            (9,  3, 'Animal Science'),
            (10, 4, 'Business Administration'),
            (11, 4, 'Accounting'),
            (12, 5, 'Education / Computer Science'),
            (13, 6, 'Sociology');
        ");

        // ── Academic Sessions ──────────────────────────────────────────────
        $pdo->exec("
            INSERT IGNORE INTO `sessions` (`id`, `session_name`) VALUES
            (1, '2022/2023'),
            (2, '2023/2024'),
            (3, '2024/2025');
        ");

        // ── Semesters ──────────────────────────────────────────────────────
        $pdo->exec("
            INSERT IGNORE INTO `semesters` (`id`, `semester_name`) VALUES
            (1, 'First Semester'),
            (2, 'Second Semester');
        ");

        // ── Admin Users ────────────────────────────────────────────────────
        // Super Admin   : admin@fud.edu.ng    / adminpassword
        // Result Officer: officer@fud.edu.ng  / officerpassword
        // Hashes generated via password_hash(..., PASSWORD_DEFAULT)
        $pdo->exec("
            INSERT IGNORE INTO `users` (`id`, `fullname`, `email`, `password`, `role`) VALUES
            (1, 'FUD Super Admin',    'admin@fud.edu.ng',   '\$2y\$10\$EOcFuJvQMtQ6NeWuS.ie3OAX2sQ9jdI/PmmwsvwIX4ZvHdJfPf9PC', 'Super Admin'),
            (2, 'FUD Result Officer', 'officer@fud.edu.ng', '\$2y\$10\$I5HZk6E4Ok6t0o.xaBfka.6TlPyxXM03SIFaDUszuJpsCwwxAUWgS', 'Result Officer');
        ");

        // ── Sample Student ─────────────────────────────────────────────────
        // Matric: FUD/CSC/21/1001  |  password: 12345
        $pdo->exec("
            INSERT IGNORE INTO `students`
                (`id`, `matric_no`, `fullname`, `phone`, `email`,
                 `faculty_id`, `department_id`, `level`, `password`, `status`, `is_first_login`)
            VALUES
            (1, 'FUD/CSC/21/1001', 'Abdurrashid Sani', '+2348031234567',
             'abdurrashidsani@fud.edu.ng', 1, 1, 400,
             '\$2y\$10\$DNGO8kWw9N.GPF1SyBzoQOQFg10q0vYtG8HlkWXComG00jZLzIv2q',
             'active', 1);
        ");

        // ── System Settings ────────────────────────────────────────────────
        $pdo->exec("
            INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
            ('termii_api_key',    ''),
            ('termii_sender_id',  'FUD-Alert'),
            ('termii_channel',    'generic'),
            ('fud_portal_url',    'http://localhost/dashboard/UniResult/');
        ");
    },

    'down' => function (PDO $pdo) {
        $pdo->exec("DELETE FROM `settings`  WHERE `setting_key` IN ('termii_api_key','termii_sender_id','termii_channel','fud_portal_url');");
        $pdo->exec("DELETE FROM `students`  WHERE `matric_no` = 'FUD/CSC/21/1001';");
        $pdo->exec("DELETE FROM `users`     WHERE `email` IN ('admin@fud.edu.ng','officer@fud.edu.ng');");
        $pdo->exec("DELETE FROM `semesters` WHERE `id` IN (1,2);");
        $pdo->exec("DELETE FROM `sessions`  WHERE `id` IN (1,2,3);");
        $pdo->exec("DELETE FROM `departments` WHERE `id` <= 13;");
        $pdo->exec("DELETE FROM `faculties`   WHERE `id` <= 6;");
    },
];
