<?php
// /ajax/sms_handler.php
// AJAX controller for sending custom bulk SMS, checking logs, and retrying failures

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

$response = ['success' => false, 'message' => 'Invalid Request'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ==========================================
    // 1. FETCH TARGET STUDENTS FOR CUSTOM SMS
    // ==========================================
    if ($action === 'get_target_students') {
        $faculty_id = (int)($_POST['faculty_id'] ?? 0);
        $department_id = (int)($_POST['department_id'] ?? 0);
        $level = (int)($_POST['level'] ?? 0);
        $student_id = (int)($_POST['student_id'] ?? 0);

        try {
            if ($student_id > 0) {
                $stmt = $pdo->prepare("SELECT id, fullname, matric_no, phone FROM students WHERE id = ? AND status = 'active'");
                $stmt->execute([$student_id]);
                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $query = "SELECT id, fullname, matric_no, phone FROM students WHERE status = 'active'";
                $params = [];

                if ($faculty_id > 0) {
                    $query .= " AND faculty_id = ?";
                    array_push($params, $faculty_id);
                }
                if ($department_id > 0) {
                    $query .= " AND department_id = ?";
                    array_push($params, $department_id);
                }
                if ($level > 0) {
                    $query .= " AND level = ?";
                    array_push($params, $level);
                }

                $query .= " ORDER BY fullname ASC";
                $stmt = $pdo->prepare($query);
                $stmt->execute($params);
                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            $response['success'] = true;
            $response['students'] = $students;
            $response['message'] = "Found " . count($students) . " active students matching filters.";
        } catch (PDOException $e) {
            $response['message'] = "Query Error: " . $e->getMessage();
        }
    }

    // ==========================================
    // 2. DISPATCH CUSTOM INDIVIDUAL SMS
    // ==========================================
    elseif ($action === 'send_individual_custom_sms') {
        $student_id = (int)($_POST['student_id'] ?? 0);
        $message = sanitizeInput($_POST['message'] ?? '');

        if ($student_id === 0 || empty($message)) {
            $response['message'] = "Invalid parameters. Recipient ID and message required.";
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT fullname, phone FROM students WHERE id = ?");
            $stmt->execute([$student_id]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student) {
                $sms_result = sendSMS($student_id, $student['phone'], $message, $pdo);
                
                if ($sms_result['success']) {
                    $response['success'] = true;
                    $response['status'] = $sms_result['status'];
                    $response['message_id'] = $sms_result['message_id'];
                    $response['student_name'] = $student['fullname'];
                    $response['message'] = "SMS dispatched to " . $student['fullname'];
                } else {
                    $response['message'] = "Gateway dispatch failure: " . ($sms_result['message'] ?? 'Unknown');
                    $response['status'] = 'failed';
                }
            } else {
                $response['message'] = "Student profile not found.";
            }
        } catch (PDOException $e) {
            $response['message'] = "Database error: " . $e->getMessage();
        }
    }

    // ==========================================
    // 3. RETRY FAILED SMS DISPATCH
    // ==========================================
    elseif ($action === 'retry_failed_sms') {
        $log_id = (int)($_POST['log_id'] ?? 0);

        if ($log_id === 0) {
            $response['message'] = "Invalid SMS Log ID.";
            echo json_encode($response);
            exit;
        }

        try {
            // Retrieve failed log details
            $stmt_log = $pdo->prepare("SELECT * FROM sms_logs WHERE id = ?");
            $stmt_log->execute([$log_id]);
            $sms_log = $stmt_log->fetch(PDO::FETCH_ASSOC);

            if ($sms_log) {
                // Re-send using existing message and phone
                $sms_result = sendSMS($sms_log['student_id'], $sms_log['phone'], $sms_log['message'], $pdo);

                if ($sms_result['success']) {
                    // Delete the old failed record to prevent cluttering the logs,
                    // or keep it and update current log.
                    // Since it's better to log the retry as a successful replacement, we update the old record!
                    $stmt_del = $pdo->prepare("DELETE FROM sms_logs WHERE id = ?");
                    $stmt_del->execute([$log_id]);

                    $response['success'] = true;
                    $response['message'] = "Retry successful! New message ID: " . $sms_result['message_id'];
                } else {
                    $response['message'] = "Retry failed again: " . ($sms_result['message'] ?? 'Gateway issue');
                }
            } else {
                $response['message'] = "SMS log record not found.";
            }
        } catch (PDOException $e) {
            $response['message'] = "Retry database error: " . $e->getMessage();
        }
    }
}

echo json_encode($response);
exit;
