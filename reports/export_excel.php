<?php
// /reports/export_excel.php
// Exports filtered system spools to Excel format using PhpSpreadsheet

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Staff authorization

require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$type = $_GET['type'] ?? 'students';
$faculty_id = isset($_GET['faculty_id']) ? (int)$_GET['faculty_id'] : 0;
$department_id = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;
$session_name = $_GET['session'] ?? '';
$semester_name = $_GET['semester'] ?? '';

// Reset buffer
ob_end_clean();

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle(ucfirst($type) . ' Spool');

try {
    // ==========================================
    // 1. STUDENTS EXCEL EXPORT
    // ==========================================
    if ($type === 'students') {
        $headers = ['Matric Number', 'Full Name', 'Phone Number', 'Email Address', 'Faculty', 'Department', 'Level', 'Status'];
        foreach ($headers as $col_idx => $header) {
            $sheet->setCellValueByColumnAndRow($col_idx + 1, 1, $header);
        }
        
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
        $row_idx = 2;
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            foreach ($row as $col_idx => $val) {
                $sheet->setCellValueByColumnAndRow($col_idx + 1, $row_idx, $val);
            }
            $row_idx++;
        }
    }
    
    // ==========================================
    // 2. RESULTS EXCEL EXPORT
    // ==========================================
    elseif ($type === 'results') {
        $headers = ['Matric Number', 'Student Name', 'Course Code', 'Course Title', 'Credit Unit', 'Score', 'Grade', 'Grade Point', 'Semester', 'Session', 'Status'];
        foreach ($headers as $col_idx => $header) {
            $sheet->setCellValueByColumnAndRow($col_idx + 1, 1, $header);
        }
        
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
        $row_idx = 2;
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            foreach ($row as $col_idx => $val) {
                $sheet->setCellValueByColumnAndRow($col_idx + 1, $row_idx, $val);
            }
            $row_idx++;
        }
    }

    // ==========================================
    // 3. SMS LOGS EXCEL EXPORT
    // ==========================================
    elseif ($type === 'sms') {
        $headers = ['Matric Number', 'Student Name', 'Phone Number', 'SMS Message Content', 'Termii Message ID', 'Status', 'Timestamp'];
        foreach ($headers as $col_idx => $header) {
            $sheet->setCellValueByColumnAndRow($col_idx + 1, 1, $header);
        }
        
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
        $row_idx = 2;
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            foreach ($row as $col_idx => $val) {
                $sheet->setCellValueByColumnAndRow($col_idx + 1, $row_idx, $val);
            }
            $row_idx++;
        }
    }

    // ==========================================
    // 4. GPA RECORDS EXCEL EXPORT
    // ==========================================
    elseif ($type === 'gpa') {
        $headers = ['Matric Number', 'Student Name', 'Department', 'Semester', 'Session', 'GPA', 'CGPA', 'Units Registered', 'Units Passed'];
        foreach ($headers as $col_idx => $header) {
            $sheet->setCellValueByColumnAndRow($col_idx + 1, 1, $header);
        }
        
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
        $row_idx = 2;
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            foreach ($row as $col_idx => $val) {
                $sheet->setCellValueByColumnAndRow($col_idx + 1, $row_idx, $val);
            }
            $row_idx++;
        }
    }

} catch (PDOException $e) {
    $sheet->setCellValue('A1', 'Database Error: ' . $e->getMessage());
}

// Enable Auto Column Width styling for premium look
foreach (range('A', $sheet->getHighestColumn()) as $columnID) {
    $sheet->getColumnDimension($columnID)->setAutoSize(true);
}

// Output headers
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="fud_excel_report_' . $type . '_' . time() . '.xlsx"');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
