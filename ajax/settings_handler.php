<?php
// /ajax/settings_handler.php
// AJAX controller for updating SMS gateway settings and triggering tests

header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/sms.php';

// Access Control
if (!isStaff()) {
    echo json_encode(['success' => false, 'message' => 'Access Denied: Unauthenticated']);
    exit;
}

$response = ['success' => false, 'message' => 'Invalid Action'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ==========================================
    // 1. UPDATE SYSTEM SETTINGS (Super Admin Only)
    // ==========================================
    if ($action === 'update_settings') {
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'Access Denied: Super Admin role required']);
            exit;
        }

        $termii_api_key = $_POST['termii_api_key'] ?? '';
        $termii_sender_id = sanitizeInput($_POST['termii_sender_id'] ?? '');
        $termii_channel = sanitizeInput($_POST['termii_channel'] ?? '');
        $fud_portal_url = sanitizeInput($_POST['fud_portal_url'] ?? '');

        if (empty($termii_sender_id) || empty($termii_channel) || empty($fud_portal_url)) {
            $response['message'] = "All fields except the API Key are strictly required.";
            echo json_encode($response);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            
            $stmt->execute(['termii_api_key', $termii_api_key]);
            $stmt->execute(['termii_sender_id', $termii_sender_id]);
            $stmt->execute(['termii_channel', $termii_channel]);
            $stmt->execute(['fud_portal_url', $fud_portal_url]);

            $pdo->commit();

            // Log activity
            logActivity('admin', $_SESSION['user_id'], 'Settings Update', 'Termii SMS parameters updated');

            $response['success'] = true;
            $response['message'] = "Configurations updated successfully. Changes took effect.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $response['message'] = "Settings failed to save: " . $e->getMessage();
        }
    }

    // ==========================================
    // 2. TRIGGER TEST SMS Handshake (Super Admin Only)
    // ==========================================
    elseif ($action === 'test_sms') {
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'Access Denied: Super Admin role required']);
            exit;
        }

        $test_phone = sanitizeInput($_POST['test_phone'] ?? '');
        $test_message = sanitizeInput($_POST['test_message'] ?? '');

        if (empty($test_phone) || empty($test_message)) {
            $response['message'] = "Test number and message body are required.";
            echo json_encode($response);
            exit;
        }

        try {
            // Find a valid student ID to link the SMS log to, avoiding foreign key failure.
            $stmt_student = $pdo->query("SELECT id FROM students LIMIT 1");
            $student_id = $stmt_student->fetchColumn();

            if (!$student_id) {
                $response['message'] = "Error: There must be at least one student in the database to bind the test SMS log.";
                echo json_encode($response);
                exit;
            }

            // Run sending script
            $sms_result = sendSMS($student_id, $test_phone, $test_message, $pdo);

            if ($sms_result['success']) {
                $response['success'] = true;
                $response['message'] = "Handshake Successful! Message dispatched.";
                $response['api_response'] = $sms_result;
            } else {
                $response['message'] = "Handshake failed: " . ($sms_result['message'] ?? 'Unknown Gateway Failure');
                $response['api_response'] = $sms_result;
            }
        } catch (PDOException $e) {
            $response['message'] = "SMS Testing Error: " . $e->getMessage();
        }
    }
}

echo json_encode($response);
exit;
