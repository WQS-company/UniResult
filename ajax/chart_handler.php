<?php
// /ajax/chart_handler.php
// AJAX controller for pulling dashboard statistics and chart metrics

header('Content-Type: application/json');
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Access Control
if (!isStaff()) {
    echo json_encode(['success' => false, 'message' => 'Access Denied: Unauthenticated']);
    exit;
}

$response = ['success' => false, 'message' => 'Invalid Request'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'get_dashboard_charts';

    if ($action === 'get_dashboard_charts') {
        try {
            // 1. Result Metrics (Published vs Draft)
            $stmt_results = $pdo->query("
                SELECT status, COUNT(*) as count 
                FROM results 
                GROUP BY status
            ");
            $result_stats = ['published' => 0, 'draft' => 0];
            while ($row = $stmt_results->fetch(PDO::FETCH_ASSOC)) {
                $result_stats[$row['status']] = (int)$row['count'];
            }

            // 2. SMS Transmission Stats (Sent vs Failed vs Pending)
            $stmt_sms = $pdo->query("
                SELECT status, COUNT(*) as count 
                FROM sms_logs 
                GROUP BY status
            ");
            $sms_stats = ['sent' => 0, 'failed' => 0, 'pending' => 0];
            while ($row = $stmt_sms->fetch(PDO::FETCH_ASSOC)) {
                $sms_stats[$row['status']] = (int)$row['count'];
            }

            // 3. Department Performance (Average CGPA of Students)
            // Filters out departments with no spooled student GPA records
            $stmt_dept = $pdo->query("
                SELECT d.department_name, COALESCE(AVG(g.cgpa), 0.00) as avg_cgpa 
                FROM departments d
                INNER JOIN students s ON s.department_id = d.id
                INNER JOIN gpa_records g ON g.student_id = s.id
                GROUP BY d.id
                ORDER BY avg_cgpa DESC
                LIMIT 6
            ");
            $dept_labels = [];
            $dept_cgpas = [];
            while ($row = $stmt_dept->fetch(PDO::FETCH_ASSOC)) {
                $dept_labels[] = $row['department_name'];
                $dept_cgpas[] = round((float)$row['avg_cgpa'], 2);
            }

            // 4. Faculty Performance (Average CGPA of Students)
            $stmt_fac = $pdo->query("
                SELECT f.faculty_name, COALESCE(AVG(g.cgpa), 0.00) as avg_cgpa 
                FROM faculties f
                INNER JOIN students s ON s.faculty_id = f.id
                INNER JOIN gpa_records g ON g.student_id = s.id
                GROUP BY f.id
                ORDER BY avg_cgpa DESC
                LIMIT 6
            ");
            $fac_labels = [];
            $fac_cgpas = [];
            while ($row = $stmt_fac->fetch(PDO::FETCH_ASSOC)) {
                $fac_labels[] = $row['faculty_name'];
                $fac_cgpas[] = round((float)$row['avg_cgpa'], 2);
            }

            $response['success'] = true;
            $response['results_chart'] = [
                'labels' => ['Published', 'Drafts'],
                'data' => [$result_stats['published'], $result_stats['draft']]
            ];
            $response['sms_chart'] = [
                'labels' => ['Delivered', 'Failed', 'Pending'],
                'data' => [$sms_stats['sent'], $sms_stats['failed'], $sms_stats['pending']]
            ];
            $response['dept_chart'] = [
                'labels' => $dept_labels,
                'data' => $dept_cgpas
            ];
            $response['fac_chart'] = [
                'labels' => $fac_labels,
                'data' => $fac_cgpas
            ];
            $response['message'] = "Metrics compiled.";

        } catch (PDOException $e) {
            $response['message'] = "Database processing error: " . $e->getMessage();
        }
    }
}

echo json_encode($response);
exit;
