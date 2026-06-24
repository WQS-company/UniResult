<?php
// /ajax/student_profile_handler.php
// AJAX handler for updating student contact info and profile photo

header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

// Access Control
if (!isStudent()) {
    echo json_encode(['success' => false, 'message' => 'Access Denied: Student session required.']);
    exit;
}

$student_id = $_SESSION['student_id'];
$response = ['success' => false, 'message' => 'Invalid Request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = sanitizeInput($_POST['phone'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');

    if (empty($phone)) {
        $response['message'] = "Phone number is required.";
        echo json_encode($response);
        exit;
    }

    try {
        // Fetch current photo
        $stmt_old = $pdo->prepare("SELECT matric_no, photo FROM students WHERE id = ?");
        $stmt_old->execute([$student_id]);
        $student_info = $stmt_old->fetch(PDO::FETCH_ASSOC);
        
        $matric_no = $student_info['matric_no'];
        $photo_name = $student_info['photo'];

        // Process profile photo if uploaded
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['photo']['tmp_name'];
            $fileName = $_FILES['photo']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($fileExtension, $allowedExtensions)) {
                $clean_matric = str_replace('/', '_', $matric_no);
                $new_photo_name = $clean_matric . '_' . time() . '.' . $fileExtension;
                $uploadFileDir = '../uploads/photos/';
                
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                
                $dest_path = $uploadFileDir . $new_photo_name;
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    // Delete old photo if exists
                    if ($photo_name && file_exists($uploadFileDir . $photo_name)) {
                        unlink($uploadFileDir . $photo_name);
                    }
                    $photo_name = $new_photo_name;
                    $_SESSION['photo'] = $photo_name; // Update session
                }
            } else {
                $response['message'] = "Invalid image extension. PNG, JPG, JPEG, and WEBP only.";
                echo json_encode($response);
                exit;
            }
        }

        // Update database
        $stmt = $pdo->prepare("UPDATE students SET phone = ?, email = ?, photo = ? WHERE id = ?");
        $stmt->execute([$phone, $email, $photo_name, $student_id]);

        // Update session info
        $_SESSION['email'] = $email;

        // Log Activity
        logActivity('student', $student_id, 'Update Profile', 'Student modified phone, email, or photo');

        $response['success'] = true;
        $response['message'] = "Profile details updated successfully.";
    } catch (PDOException $e) {
        $response['message'] = "Update failure: " . $e->getMessage();
    }
}

echo json_encode($response);
exit;
