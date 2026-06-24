<?php
// /ajax/parameter_handler.php
// AJAX controller for managing system parameter configurations (Faculties, Departments, Sessions, Semesters, Users)

header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Access Control - Staff privilege required (Admin and Result Officers)
if (!isStaff()) {
    echo json_encode(['success' => false, 'message' => 'Access Denied: Staff login required.']);
    exit;
}

$response = ['success' => false, 'message' => 'Invalid Action'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ==========================================
    // 1. FACULTY CRUD OPERATIONS
    // ==========================================
    if ($action === 'add_faculty') {
        $faculty_name = sanitizeInput($_POST['faculty_name'] ?? '');
        if (empty($faculty_name)) {
            $response['message'] = "Faculty name cannot be empty.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO faculties (faculty_name) VALUES (?)");
            $stmt->execute([$faculty_name]);
            logActivity('admin', $_SESSION['user_id'], 'Add Faculty', "Created faculty: $faculty_name");
            $response['success'] = true;
            $response['message'] = "Faculty created successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "A faculty with this name already exists." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'edit_faculty') {
        $id = (int)($_POST['id'] ?? 0);
        $faculty_name = sanitizeInput($_POST['faculty_name'] ?? '');
        if (empty($faculty_name) || $id === 0) {
            $response['message'] = "Faculty name cannot be empty.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("UPDATE faculties SET faculty_name = ? WHERE id = ?");
            $stmt->execute([$faculty_name, $id]);
            logActivity('admin', $_SESSION['user_id'], 'Edit Faculty', "Updated faculty ID $id to $faculty_name");
            $response['success'] = true;
            $response['message'] = "Faculty updated successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "A faculty with this name already exists." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'delete_faculty') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === 0) {
            $response['message'] = "Invalid identifier.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM faculties WHERE id = ?");
            $stmt->execute([$id]);
            logActivity('admin', $_SESSION['user_id'], 'Delete Faculty', "Deleted faculty ID $id");
            $response['success'] = true;
            $response['message'] = "Faculty and all its linked departments deleted successfully.";
        } catch (PDOException $e) {
            $response['message'] = "Delete failed: " . $e->getMessage();
        }
    }

    // ==========================================
    // 2. DEPARTMENT CRUD OPERATIONS
    // ==========================================
    elseif ($action === 'add_department') {
        $faculty_id = (int)($_POST['faculty_id'] ?? 0);
        $department_name = sanitizeInput($_POST['department_name'] ?? '');

        if ($faculty_id === 0 || empty($department_name)) {
            $response['message'] = "Please provide both a parent faculty and department name.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO departments (faculty_id, department_name) VALUES (?, ?)");
            $stmt->execute([$faculty_id, $department_name]);
            logActivity('admin', $_SESSION['user_id'], 'Add Department', "Created department: $department_name");
            $response['success'] = true;
            $response['message'] = "Department created successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "A department with this name already exists." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'edit_department') {
        $id = (int)($_POST['id'] ?? 0);
        $faculty_id = (int)($_POST['faculty_id'] ?? 0);
        $department_name = sanitizeInput($_POST['department_name'] ?? '');

        if ($id === 0 || $faculty_id === 0 || empty($department_name)) {
            $response['message'] = "Please fill in all department inputs.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("UPDATE departments SET faculty_id = ?, department_name = ? WHERE id = ?");
            $stmt->execute([$faculty_id, $department_name, $id]);
            logActivity('admin', $_SESSION['user_id'], 'Edit Department', "Updated department ID $id to $department_name");
            $response['success'] = true;
            $response['message'] = "Department updated successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "A department with this name already exists." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'delete_department') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === 0) {
            $response['message'] = "Invalid identifier.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
            $stmt->execute([$id]);
            logActivity('admin', $_SESSION['user_id'], 'Delete Department', "Deleted department ID $id");
            $response['success'] = true;
            $response['message'] = "Department deleted successfully.";
        } catch (PDOException $e) {
            $response['message'] = "Delete failed: " . $e->getMessage();
        }
    }

    // ==========================================
    // 3. ACADEMIC SESSIONS CRUD OPERATIONS
    // ==========================================
    elseif ($action === 'add_session') {
        $session_name = sanitizeInput($_POST['session_name'] ?? '');
        if (empty($session_name)) {
            $response['message'] = "Session name cannot be empty.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO sessions (session_name) VALUES (?)");
            $stmt->execute([$session_name]);
            logActivity('admin', $_SESSION['user_id'], 'Add Session', "Created Session: $session_name");
            $response['success'] = true;
            $response['message'] = "Academic Session created successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "A session with this name already exists." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'edit_session') {
        $id = (int)($_POST['id'] ?? 0);
        $session_name = sanitizeInput($_POST['session_name'] ?? '');
        if ($id === 0 || empty($session_name)) {
            $response['message'] = "Session inputs cannot be empty.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("UPDATE sessions SET session_name = ? WHERE id = ?");
            $stmt->execute([$session_name, $id]);
            logActivity('admin', $_SESSION['user_id'], 'Edit Session', "Updated session ID $id to $session_name");
            $response['success'] = true;
            $response['message'] = "Academic Session updated successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "A session with this name already exists." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'delete_session') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === 0) {
            $response['message'] = "Invalid identifier.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM sessions WHERE id = ?");
            $stmt->execute([$id]);
            logActivity('admin', $_SESSION['user_id'], 'Delete Session', "Deleted session ID $id");
            $response['success'] = true;
            $response['message'] = "Session deleted successfully.";
        } catch (PDOException $e) {
            $response['message'] = "Delete failed: " . $e->getMessage();
        }
    }

    // ==========================================
    // 4. SEMESTERS CRUD OPERATIONS
    // ==========================================
    elseif ($action === 'add_semester') {
        $semester_name = sanitizeInput($_POST['semester_name'] ?? '');
        if (empty($semester_name)) {
            $response['message'] = "Semester name cannot be empty.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO semesters (semester_name) VALUES (?)");
            $stmt->execute([$semester_name]);
            logActivity('admin', $_SESSION['user_id'], 'Add Semester', "Created Semester: $semester_name");
            $response['success'] = true;
            $response['message'] = "Semester created successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "A semester with this name already exists." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'edit_semester') {
        $id = (int)($_POST['id'] ?? 0);
        $semester_name = sanitizeInput($_POST['semester_name'] ?? '');
        if ($id === 0 || empty($semester_name)) {
            $response['message'] = "Semester inputs cannot be empty.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("UPDATE semesters SET semester_name = ? WHERE id = ?");
            $stmt->execute([$semester_name, $id]);
            logActivity('admin', $_SESSION['user_id'], 'Edit Semester', "Updated semester ID $id to $semester_name");
            $response['success'] = true;
            $response['message'] = "Semester updated successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "A semester with this name already exists." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'delete_semester') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === 0) {
            $response['message'] = "Invalid identifier.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM semesters WHERE id = ?");
            $stmt->execute([$id]);
            logActivity('admin', $_SESSION['user_id'], 'Delete Semester', "Deleted semester ID $id");
            $response['success'] = true;
            $response['message'] = "Semester deleted successfully.";
        } catch (PDOException $e) {
            $response['message'] = "Delete failed: " . $e->getMessage();
        }
    }

    // ==========================================
    // 5. USER MANAGEMENT CRUD (Super Admin / Result Officers)
    // ==========================================
    elseif ($action === 'add_user') {
        $fullname = sanitizeInput($_POST['fullname'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = sanitizeInput($_POST['role'] ?? 'Result Officer');

        if (empty($fullname) || empty($email) || empty($password)) {
            $response['message'] = "Please fill in all staff details.";
            echo json_encode($response);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $response['message'] = "Please enter a valid email address.";
            echo json_encode($response);
            exit;
        }

        if (strlen($password) < 6) {
            $response['message'] = "Password must be at least 6 characters long.";
            echo json_encode($response);
            exit;
        }

        try {
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$fullname, $email, $hashed_pass, $role]);
            logActivity('admin', $_SESSION['user_id'], 'Add Staff User', "Created staff member: $fullname ($role)");
            $response['success'] = true;
            $response['message'] = "Staff account registered successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "This email address is already in use by another staff user." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'edit_user') {
        $id = (int)($_POST['id'] ?? 0);
        $fullname = sanitizeInput($_POST['fullname'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = sanitizeInput($_POST['role'] ?? '');

        if ($id === 0 || empty($fullname) || empty($email) || empty($role)) {
            $response['message'] = "Please fill in all required user fields.";
            echo json_encode($response);
            exit;
        }

        // Prevent self demotion or deletion if editing currently logged in admin user
        if ($id === (int)$_SESSION['user_id'] && $role !== 'Super Admin') {
            $response['message'] = "Error: You cannot revoke your own Super Admin privileges.";
            echo json_encode($response);
            exit;
        }

        try {
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    $response['message'] = "Password must be at least 6 characters.";
                    echo json_encode($response);
                    exit;
                }
                $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET fullname = ?, email = ?, password = ?, role = ? WHERE id = ?");
                $stmt->execute([$fullname, $email, $hashed_pass, $role, $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET fullname = ?, email = ?, role = ? WHERE id = ?");
                $stmt->execute([$fullname, $email, $role, $id]);
            }

            // Update session if editing self
            if ($id === (int)$_SESSION['user_id']) {
                $_SESSION['fullname'] = $fullname;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $role;
            }

            logActivity('admin', $_SESSION['user_id'], 'Edit Staff User', "Updated staff ID $id: $fullname ($role)");
            $response['success'] = true;
            $response['message'] = "Staff user updated successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "This email address is already in use." : "Database error: " . $e->getMessage();
        }
    }

    elseif ($action === 'delete_user') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === 0) {
            $response['message'] = "Invalid user identification.";
            echo json_encode($response);
            exit;
        }

        if ($id === (int)$_SESSION['user_id']) {
            $response['message'] = "Error: You cannot delete your own account.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            logActivity('admin', $_SESSION['user_id'], 'Delete Staff User', "Deleted staff user ID $id");
            $response['success'] = true;
            $response['message'] = "Staff account deleted successfully.";
        } catch (PDOException $e) {
            $response['message'] = "Delete failed: " . $e->getMessage();
        }
    // ==========================================
    // 6. LEVEL PROMOTION OPERATIONS
    // ==========================================
    elseif ($action === 'promote_student') {
        $student_id = (int)($_POST['student_id'] ?? 0);
        $new_level = (int)($_POST['new_level'] ?? 0);

        if ($student_id === 0 || $new_level === 0 || $new_level < 100 || $new_level > 500 || $new_level % 100 !== 0) {
            $response['message'] = "Invalid student or level value. Level must be 100-500 in increments of 100.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("UPDATE students SET level = ? WHERE id = ?");
            $stmt->execute([$new_level, $student_id]);

            // Get student name for log
            $stmt_name = $pdo->prepare("SELECT fullname FROM students WHERE id = ?");
            $stmt_name->execute([$student_id]);
            $student_name = $stmt_name->fetchColumn();

            logActivity('admin', $_SESSION['user_id'], 'Promote Student', "Promoted $student_name (ID $student_id) to $new_level Level");
            $response['success'] = true;
            $response['message'] = "$student_name promoted to $new_level Level successfully.";
        } catch (PDOException $e) {
            $response['message'] = "Promotion failed: " . $e->getMessage();
        }
    }

    elseif ($action === 'bulk_promote') {
        $faculty_id = (int)($_POST['faculty_id'] ?? 0);
        $department_id = (int)($_POST['department_id'] ?? 0);
        $from_level = (int)($_POST['from_level'] ?? 0);

        if ($from_level === 0 || $from_level >= 500) {
            $response['message'] = "Cannot bulk-promote: level must be between 100 and 400.";
            echo json_encode($response);
            exit;
        }

        $to_level = $from_level + 100;

        try {
            $query = "UPDATE students SET level = ? WHERE level = ? AND status = 'active'";
            $params = [$to_level, $from_level];

            if ($faculty_id > 0) {
                $query .= " AND faculty_id = ?";
                $params[] = $faculty_id;
            }
            if ($department_id > 0) {
                $query .= " AND department_id = ?";
                $params[] = $department_id;
            }

            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $affected = $stmt->rowCount();

            logActivity('admin', $_SESSION['user_id'], 'Bulk Level Promotion', "Promoted $affected students from {$from_level}L to {$to_level}L");
            $response['success'] = true;
            $response['promoted_count'] = $affected;
            $response['message'] = "$affected student(s) promoted from {$from_level} Level to {$to_level} Level.";
        } catch (PDOException $e) {
            $response['message'] = "Bulk promotion failed: " . $e->getMessage();
        }
    }

    elseif ($action === 'count_promotable') {
        $faculty_id = (int)($_POST['faculty_id'] ?? 0);
        $department_id = (int)($_POST['department_id'] ?? 0);
        $from_level = (int)($_POST['from_level'] ?? 0);

        if ($from_level === 0 || $from_level >= 500) {
            $response['success'] = true;
            $response['count'] = 0;
            echo json_encode($response);
            exit;
        }

        try {
            $query = "SELECT COUNT(*) FROM students WHERE level = ? AND status = 'active'";
            $params = [$from_level];

            if ($faculty_id > 0) {
                $query .= " AND faculty_id = ?";
                $params[] = $faculty_id;
            }
            if ($department_id > 0) {
                $query .= " AND department_id = ?";
                $params[] = $department_id;
            }

            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $count = $stmt->fetchColumn();

            $response['success'] = true;
            $response['count'] = (int)$count;
        } catch (PDOException $e) {
            $response['message'] = "Count failed: " . $e->getMessage();
        }
    }
}

echo json_encode($response);
exit;
