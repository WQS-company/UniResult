<?php
// /ajax/auth_handler.php
// AJAX authentication controller for admin and student logins

header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

$response = ['success' => false, 'message' => 'Invalid Request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ==========================================
    // 1. ADMIN / STAFF LOGIN ACTION
    // ==========================================
    if ($action === 'admin_login') {
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($email) || empty($password)) {
            $response['message'] = "Please fill in all fields.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // Instanstiate Admin Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['LAST_ACTIVITY'] = time();

                // If "Remember Me" is checked, extend session cookie lifetime
                if ($remember) {
                    $cookie_lifetime = 3600 * 24 * 30; // 30 Days
                    setcookie(session_name(), session_id(), time() + $cookie_lifetime, "/", "", isset($_SERVER['HTTPS']), true);
                }

                // Log Activity Audit Trail
                logActivity('admin', $user['id'], 'Login', 'Admin session authenticated');

                $response['success'] = true;
                $response['message'] = "Authentication successful. Entering portal...";
            } else {
                $response['message'] = "Invalid email or password. Please try again.";
            }
        } catch (PDOException $e) {
            $response['message'] = "Database error: " . $e->getMessage();
        }
    }

    // ==========================================
    // 2. STUDENT LOGIN ACTION
    // ==========================================
    elseif ($action === 'student_login') {
        $matric_no = sanitizeInput($_POST['matric_no'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($matric_no) || empty($password)) {
            $response['message'] = "Please fill in all fields.";
            echo json_encode($response);
            exit;
        }

        try {
            // Fetch student information along with department & faculty names
            $stmt = $pdo->prepare("
                SELECT s.*, f.faculty_name, d.department_name 
                FROM students s
                LEFT JOIN faculties f ON s.faculty_id = f.id
                LEFT JOIN departments d ON s.department_id = d.id
                WHERE s.matric_no = ?
            ");
            $stmt->execute([$matric_no]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student) {
                if ($student['status'] !== 'active') {
                    $response['message'] = "This student account is currently deactivated. Contact academic affairs.";
                    echo json_encode($response);
                    exit;
                }

                // Verify bcrypt password
                if (password_verify($password, $student['password'])) {
                    // Instantiate Student Session
                    $_SESSION['student_id'] = $student['id'];
                    $_SESSION['fullname'] = $student['fullname'];
                    $_SESSION['matric_no'] = $student['matric_no'];
                    $_SESSION['photo'] = $student['photo'];
                    $_SESSION['email'] = $student['email'];
                    $_SESSION['level'] = $student['level'];
                    $_SESSION['department_name'] = $student['department_name'] ?? 'N/A';
                    $_SESSION['faculty_name'] = $student['faculty_name'] ?? 'N/A';
                    $_SESSION['is_first_login'] = (int)$student['is_first_login'];
                    $_SESSION['LAST_ACTIVITY'] = time();

                    if ($remember) {
                        $cookie_lifetime = 3600 * 24 * 30; // 30 Days
                        setcookie(session_name(), session_id(), time() + $cookie_lifetime, "/", "", isset($_SERVER['HTTPS']), true);
                    }

                    // Log Activity Audit Trail
                    logActivity('student', $student['id'], 'Login', 'Student portal session authenticated');

                    $response['success'] = true;
                    $response['is_first_login'] = (int)$student['is_first_login'];
                    $response['message'] = "Credentials confirmed. Entering portal...";
                } else {
                    $response['message'] = "Incorrect Matric Number or Password.";
                }
            } else {
                $response['message'] = "Account not found for the specified Matric Number.";
            }
        } catch (PDOException $e) {
            $response['message'] = "System failure: " . $e->getMessage();
        }
    }

    // ==========================================
    // 3. STUDENT CHANGE PASSWORD (FORCED OR MANUAL)
    // ==========================================
    elseif ($action === 'change_password_student') {
        if (!isset($_SESSION['student_id'])) {
            $response['message'] = "Unauthorized request. Access denied.";
            echo json_encode($response);
            exit;
        }

        $student_id = $_SESSION['student_id'];
        $old_password = $_POST['old_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
            $response['message'] = "All password fields are required.";
            echo json_encode($response);
            exit;
        }

        if ($new_password !== $confirm_password) {
            $response['message'] = "The new passwords do not match.";
            echo json_encode($response);
            exit;
        }

        if (strlen($new_password) < 5) {
            $response['message'] = "New password must be at least 5 characters long.";
            echo json_encode($response);
            exit;
        }

        try {
            // Verify old password
            $stmt = $pdo->prepare("SELECT password FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            $hash = $stmt->fetchColumn();

            if ($hash && password_verify($old_password, $hash)) {
                // Hash new password
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);

                // Update database: Clear is_first_login to 0
                $stmt_update = $pdo->prepare("UPDATE students SET password = ?, is_first_login = 0 WHERE id = ?");
                $stmt_update->execute([$new_hash, $student_id]);

                // Update Session variables
                $_SESSION['is_first_login'] = 0;

                // Log Activity
                logActivity('student', $student_id, 'Password Change', 'Student updated credentials');

                $response['success'] = true;
                $response['message'] = "Your password has been successfully updated. Welcome to FUD Portal!";
            } else {
                $response['message'] = "The current password you entered is incorrect.";
            }
        } catch (PDOException $e) {
            $response['message'] = "Credential update error: " . $e->getMessage();
        }
    }
}

echo json_encode($response);
exit;
