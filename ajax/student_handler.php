<?php
// /ajax/student_handler.php
// AJAX controller for Student CRUD operations

header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Access Control
if (!isStaff()) {
    echo json_encode(['success' => false, 'message' => 'Access Denied: Staff authorization required.']);
    exit;
}

$response = ['success' => false, 'message' => 'Invalid Request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ==========================================
    // 1. ADD STUDENT ACTION
    // ==========================================
    if ($action === 'add_student') {
        $matric_no = sanitizeInput($_POST['matric_no'] ?? '');
        $fullname = sanitizeInput($_POST['fullname'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $faculty_id = (int)($_POST['faculty_id'] ?? 0);
        $department_id = (int)($_POST['department_id'] ?? 0);
        $level = (int)($_POST['level'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? 'active');

        if (empty($matric_no) || empty($fullname) || empty($phone) || $faculty_id === 0 || $department_id === 0 || $level === 0) {
            $response['message'] = "Please fill in all required fields (Matric No, Full Name, Phone, Faculty, Department, Level).";
            echo json_encode($response);
            exit;
        }

        // Clean Matric number to upper case
        $matric_no = strtoupper($matric_no);

        // Process profile photo if uploaded
        $photo_name = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['photo']['tmp_name'];
            $fileName = $_FILES['photo']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($fileExtension, $allowedExtensions)) {
                $clean_matric = str_replace('/', '_', $matric_no);
                $photo_name = $clean_matric . '_' . time() . '.' . $fileExtension;
                $uploadFileDir = '../uploads/photos/';
                
                // Create dir if not exist
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                
                $dest_path = $uploadFileDir . $photo_name;
                move_uploaded_file($fileTmpPath, $dest_path);
            }
        }

        try {
            // Hash Default Password "12345"
            $default_hash = password_hash('12345', PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("
                INSERT INTO students (matric_no, fullname, phone, email, faculty_id, department_id, level, password, photo, status, is_first_login)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([
                $matric_no, $fullname, $phone, $email, $faculty_id, $department_id, $level, $default_hash, $photo_name, $status
            ]);

            logActivity('admin', $_SESSION['user_id'], 'Register Student', "Enrolled student: $fullname ($matric_no)");
            $response['success'] = true;
            $response['message'] = "Student registered successfully with default password '12345'.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "The Matric Number '$matric_no' is already registered." : "Database Error: " . $e->getMessage();
        }
    }

    // ==========================================
    // 2. EDIT STUDENT ACTION
    // ==========================================
    elseif ($action === 'edit_student') {
        $id = (int)($_POST['id'] ?? 0);
        $matric_no = sanitizeInput($_POST['matric_no'] ?? '');
        $fullname = sanitizeInput($_POST['fullname'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $faculty_id = (int)($_POST['faculty_id'] ?? 0);
        $department_id = (int)($_POST['department_id'] ?? 0);
        $level = (int)($_POST['level'] ?? 0);
        $status = sanitizeInput($_POST['status'] ?? 'active');

        if ($id === 0 || empty($matric_no) || empty($fullname) || empty($phone) || $faculty_id === 0 || $department_id === 0 || $level === 0) {
            $response['message'] = "Please fill in all required student details.";
            echo json_encode($response);
            exit;
        }

        $matric_no = strtoupper($matric_no);

        try {
            // Fetch current student profile to handle photo updates
            $stmt_old = $pdo->prepare("SELECT photo FROM students WHERE id = ?");
            $stmt_old->execute([$id]);
            $old_photo = $stmt_old->fetchColumn();

            $photo_name = $old_photo;
            
            // If new photo is uploaded
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['photo']['tmp_name'];
                $fileName = $_FILES['photo']['name'];
                $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                
                $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                if (in_array($fileExtension, $allowedExtensions)) {
                    $clean_matric = str_replace('/', '_', $matric_no);
                    $photo_name = $clean_matric . '_' . time() . '.' . $fileExtension;
                    $uploadFileDir = '../uploads/photos/';
                    
                    if (!is_dir($uploadFileDir)) {
                        mkdir($uploadFileDir, 0755, true);
                    }
                    
                    $dest_path = $uploadFileDir . $photo_name;
                    if (move_uploaded_file($fileTmpPath, $dest_path)) {
                        // Delete old photo file if existed
                        if ($old_photo && file_exists($uploadFileDir . $old_photo)) {
                            unlink($uploadFileDir . $old_photo);
                        }
                    }
                }
            }

            $stmt = $pdo->prepare("
                UPDATE students 
                SET matric_no = ?, fullname = ?, phone = ?, email = ?, faculty_id = ?, department_id = ?, level = ?, photo = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $matric_no, $fullname, $phone, $email, $faculty_id, $department_id, $level, $photo_name, $status, $id
            ]);

            logActivity('admin', $_SESSION['user_id'], 'Edit Student', "Updated student details: $fullname ($matric_no)");
            $response['success'] = true;
            $response['message'] = "Student records updated successfully.";
        } catch (PDOException $e) {
            $response['message'] = ($e->getCode() == 23000) ? "The Matric Number '$matric_no' already belongs to another student." : "Database Error: " . $e->getMessage();
        }
    }

    // ==========================================
    // 3. DELETE STUDENT ACTION
    // ==========================================
    elseif ($action === 'delete_student') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === 0) {
            $response['message'] = "Invalid Student ID.";
            echo json_encode($response);
            exit;
        }

        try {
            // Delete photo file if exists
            $stmt_photo = $pdo->prepare("SELECT photo FROM students WHERE id = ?");
            $stmt_photo->execute([$id]);
            $photo = $stmt_photo->fetchColumn();

            if ($photo && file_exists('../uploads/photos/' . $photo)) {
                unlink('../uploads/photos/' . $photo);
            }

            // Database delete triggers cascading deletes on results, gpa_records, and sms_logs
            $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
            $stmt->execute([$id]);

            logActivity('admin', $_SESSION['user_id'], 'Expel Student', "Removed student ID: $id");
            $response['success'] = true;
            $response['message'] = "Student records and all their associated results have been deleted.";
        } catch (PDOException $e) {
            $response['message'] = "Delete operation failed: " . $e->getMessage();
        }
    }
}

elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';

    // ==========================================
    // 4. DYNAMIC DEPARTMENTS CASCADING FETCH
    // ==========================================
    if ($action === 'get_departments') {
        $faculty_id = (int)($_GET['faculty_id'] ?? 0);
        
        if ($faculty_id === 0) {
            echo json_encode([]);
            exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT id, department_name FROM departments WHERE faculty_id = ? ORDER BY department_name ASC");
            $stmt->execute([$faculty_id]);
            $depts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode($depts);
            exit;
        } catch (PDOException $e) {
            echo json_encode([]);
            exit;
        }
    }
}
echo json_encode($response);
exit;
