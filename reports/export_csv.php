<?php
// /reports/export_csv.php
// Exports system spools to CSV format

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Staff authorization

$type = $_GET['type'] ?? 'students';
$faculty_id = isset($_GET['faculty_id']) ? (int)$_GET['faculty_id'] : 0;
$department_id = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;
$session_name = $_GET['session'] ?? '';
$semester_name = $_GET['semester'] ?? '';

// Reset buffer
ob_end_clean();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="fud_report_' . $type . '_' . time() . '.csv"');

$output = fopen('php://output', 'w');

try {
    // ==========================================
    // 1. STUDENTS CSV EXPORT
    // ==========================================
    if ($type === 'students') {
        fputcsv($output, ['Matric Number', 'Full Name', 'Phone Number', 'Email Address', 'Faculty', 'Department', 'Level', 'Status']);
        
        $query = "
            SELECT s.matric_no, s.fullname, s.phone, s.email, f.faculty_name, d.department_name, s.level, s.status 
            FROM students s
            LEFT JOIN faculties f ON s.faculty_id = f.id
            LEFT JOIN departments d ON s.department_id = d.id
            WHERE 1=1
        ";
        $params = [];
        if ($faculty_id > 0) { $query .= " AND s.faculty_id = ?"; array_push($params, $faculty_id); }
        if ($department_id > 0) { $query .= " AND s.department_id = ?"; array_push($params, $department_id); }
        $query .= " ORDER BY s.fullname ASC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    }
    
    // ==========================================
    // 2. RESULTS CSV EXPORT
    // ==========================================
    elseif ($type === 'results') {
        fputcsv($output, ['Matric Number', 'Student Name', 'Course Code', 'Course Title', 'Credit Unit', 'Score', 'Grade', 'Grade Point', 'Semester', 'Session', 'Status']);
        
        $query = "
            SELECT s.matric_no, s.fullname, r.course_code, r.course_title, r.credit_unit, r.score, r.grade, r.grade_point, r.semester, r.session, r.status 
            FROM results r
            LEFT JOIN students s ON r.student_id = s.id
            WHERE 1=1
        ";
        $params = [];
        if ($faculty_id > 0) { $query .= " AND s.faculty_id = ?"; array_push($params, $faculty_id); }
        if ($department_id > 0) { $query .= " AND s.department_id = ?"; array_push($params, $department_id); }
        if (!empty($session_name)) { $query .= " AND r.session = ?"; array_push($params, $session_name); }
        if (!empty($semester_name)) { $query .= " AND r.semester = ?"; array_push($params, $semester_name); }
        $query .= " ORDER BY r.id DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    }

    // ==========================================
    // 3. SMS LOGS CSV EXPORT
    // ==========================================
    elseif ($type === 'sms') {
        fputcsv($output, ['Matric Number', 'Student Name', 'Phone Number', 'SMS Message Content', 'Termii Message ID', 'Status', 'Timestamp']);
        
        $query = "
            SELECT s.matric_no, s.fullname, l.phone, l.message, l.termii_message_id, l.status, l.created_at 
            FROM sms_logs l
            LEFT JOIN students s ON l.student_id = s.id
            WHERE 1=1
        ";
        $params = [];
        if ($faculty_id > 0) { $query .= " AND s.faculty_id = ?"; array_push($params, $faculty_id); }
        if ($department_id > 0) { $query .= " AND s.department_id = ?"; array_push($params, $department_id); }
        $query .= " ORDER BY l.id DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    }

    // ==========================================
    // 4. GPA RECORDS CSV EXPORT
    // ==========================================
    elseif ($type === 'gpa') {
        fputcsv($output, ['Matric Number', 'Student Name', 'Department', 'Semester', 'Session', 'GPA', 'CGPA', 'Units Registered', 'Units Passed']);
        
        $query = "
            SELECT s.matric_no, s.fullname, d.department_name, g.semester, g.session, g.gpa, g.cgpa, g.units_registered, g.units_passed 
            FROM gpa_records g
            LEFT JOIN students s ON g.student_id = s.id
            LEFT JOIN departments d ON s.department_id = d.id
            WHERE 1=1
        ";
        $params = [];
        if ($faculty_id > 0) { $query .= " AND s.faculty_id = ?"; array_push($params, $faculty_id); }
        if ($department_id > 0) { $query .= " AND s.department_id = ?"; array_push($params, $department_id); }
        if (!empty($session_name)) { $query .= " AND g.session = ?"; array_push($params, $session_name); }
        if (!empty($semester_name)) { $query .= " AND g.semester = ?"; array_push($params, $semester_name); }
        $query .= " ORDER BY g.gpa DESC";

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, $row);
        }
    }

} catch (PDOException $e) {
    fputcsv($output, ['Database Error: ' . $e->getMessage()]);
}

fclose($output);
exit;
