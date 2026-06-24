<?php
// /reports/export_pdf.php
// Generates PDF downloads for general filtered reports spooled from reports module

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';
requireStaff(); // Staff authorization

$type = $_GET['type'] ?? 'students';
$faculty_id = isset($_GET['faculty_id']) ? (int)$_GET['faculty_id'] : 0;
$department_id = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;
$session_name = $_GET['session'] ?? '';
$semester_name = $_GET['semester'] ?? '';

// Fetch filters headers
$faculty_name = 'All Faculties';
$department_name = 'All Departments';
if ($faculty_id > 0) {
    $stmt = $pdo->prepare("SELECT faculty_name FROM faculties WHERE id = ?");
    $stmt->execute([$faculty_id]);
    $faculty_name = $stmt->fetchColumn() ?: 'All Faculties';
}
if ($department_id > 0) {
    $stmt = $pdo->prepare("SELECT department_name FROM departments WHERE id = ?");
    $stmt->execute([$department_id]);
    $department_name = $stmt->fetchColumn() ?: 'All Departments';
}

$rows_html = '';
$table_header = '';
$report_title = '';

try {
    // ==========================================
    // 1. STUDENTS REPORT PDF
    // ==========================================
    if ($type === 'students') {
        $report_title = "Students Enrollment Registry";
        $table_header = '
            <tr>
                <th style="width: 20%;">Matric Number</th>
                <th style="width: 30%;">Full Name</th>
                <th style="width: 15%;">Phone Number</th>
                <th style="width: 20%;">Department</th>
                <th style="width: 8%; text-align: center;">Level</th>
                <th style="width: 7%; text-align: center;">Status</th>
            </tr>';
        
        $query = "
            SELECT s.*, d.department_name 
            FROM students s
            LEFT JOIN departments d ON s.department_id = d.id
            WHERE 1=1
        ";
        $params = [];
        if ($faculty_id > 0) { $query .= " AND s.faculty_id = ?"; array_push($params, $faculty_id); }
        if ($department_id > 0) { $query .= " AND s.department_id = ?"; array_push($params, $department_id); }
        $query .= " ORDER BY s.fullname ASC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as $r) {
            $rows_html .= '
            <tr>
                <td style="font-family: monospace; font-weight: bold;">' . htmlspecialchars($r['matric_no']) . '</td>
                <td>' . htmlspecialchars($r['fullname']) . '</td>
                <td>' . htmlspecialchars($r['phone']) . '</td>
                <td>' . htmlspecialchars($r['department_name'] ?? 'N/A') . '</td>
                <td class="text-center">' . $r['level'] . ' L</td>
                <td class="text-center">' . strtoupper($r['status']) . '</td>
            </tr>';
        }
    }
    
    // ==========================================
    // 2. RESULTS REGISTER PDF
    // ==========================================
    elseif ($type === 'results') {
        $report_title = "Student Results Register";
        $term_str = (!empty($semester_name) || !empty($session_name)) ? " [$semester_name - $session_name]" : '';
        $report_title .= $term_str;

        $table_header = '
            <tr>
                <th style="width: 18%;">Matric Number</th>
                <th style="width: 25%;">Student Name</th>
                <th style="width: 12%;">Course</th>
                <th style="width: 25%;">Course Title</th>
                <th style="width: 6%; text-align: center;">Unit</th>
                <th style="width: 7%; text-align: center;">Score</th>
                <th style="width: 7%; text-align: center;">Grade</th>
            </tr>';
        
        $query = "
            SELECT r.*, s.fullname, s.matric_no 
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
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as $r) {
            $rows_html .= '
            <tr>
                <td style="font-family: monospace;">' . htmlspecialchars($r['matric_no']) . '</td>
                <td style="font-weight: bold;">' . htmlspecialchars($r['fullname']) . '</td>
                <td><span style="font-family: monospace;">' . htmlspecialchars($r['course_code']) . '</span></td>
                <td>' . htmlspecialchars($r['course_title']) . '</td>
                <td class="text-center">' . $r['credit_unit'] . '</td>
                <td class="text-center fw-bold">' . $r['score'] . '</td>
                <td class="text-center fw-bold" style="color: #006633;">' . $r['grade'] . '</td>
            </tr>';
        }
    }

    // ==========================================
    // 3. SMS GATEWAY LOGS PDF
    // ==========================================
    elseif ($type === 'sms') {
        $report_title = "SMS Transmission logs Spool";
        $table_header = '
            <tr>
                <th style="width: 15%;">Matric No</th>
                <th style="width: 20%;">Student Name</th>
                <th style="width: 15%;">Phone Number</th>
                <th style="width: 32%;">SMS Message Body</th>
                <th style="width: 8%;">Status</th>
                <th style="width: 10%;">Timestamp</th>
            </tr>';
        
        $query = "
            SELECT s.matric_no, s.fullname, l.phone, l.message, l.status, l.created_at 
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
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as $r) {
            $status_badge = ($r['status'] === 'sent') ? 'DELIVERED' : 'FAILED';
            $rows_html .= '
            <tr>
                <td style="font-family: monospace;">' . htmlspecialchars($r['matric_no']) . '</td>
                <td>' . htmlspecialchars($r['fullname']) . '</td>
                <td>' . htmlspecialchars($r['phone']) . '</td>
                <td><div style="font-size: 10px;">' . htmlspecialchars($r['message']) . '</div></td>
                <td class="text-center">' . $status_badge . '</td>
                <td class="small" style="font-family: monospace;">' . $r['created_at'] . '</td>
            </tr>';
        }
    }

    // ==========================================
    // 4. GPA RECORDS STANDINGS PDF
    // ==========================================
    elseif ($type === 'gpa') {
        $report_title = "GPA & CGPA Standings sheet";
        $term_str = (!empty($semester_name) || !empty($session_name)) ? " [$semester_name - $session_name]" : '';
        $report_title .= $term_str;

        $table_header = '
            <tr>
                <th style="width: 20%;">Matric Number</th>
                <th style="width: 30%;">Student Name</th>
                <th style="width: 20%;">Department</th>
                <th style="width: 10%; text-align: center;">GPA</th>
                <th style="width: 10%; text-align: center;">CGPA</th>
                <th style="width: 10%; text-align: center;">Standing</th>
            </tr>';
        
        $query = "
            SELECT s.matric_no, s.fullname, d.department_name, g.semester, g.session, g.gpa, g.cgpa 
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
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($data as $r) {
            $standing = getAcademicStatus($r['cgpa']);
            $rows_html .= '
            <tr>
                <td style="font-family: monospace; font-weight: bold;">' . htmlspecialchars($r['matric_no']) . '</td>
                <td style="font-weight: bold;">' . htmlspecialchars($r['fullname']) . '</td>
                <td>' . htmlspecialchars($r['department_name'] ?? 'N/A') . '</td>
                <td class="text-center fw-bold" style="color: #006633;">' . number_format($r['gpa'], 2) . '</td>
                <td class="text-center fw-bold" style="color: #006633;">' . number_format($r['cgpa'], 2) . '</td>
                <td class="text-center small text-uppercase fw-bold">' . $standing . '</td>
            </tr>';
        }
    }

} catch (PDOException $e) {
    die("Database access failure: " . $e->getMessage());
}

// Render pdf document
require_once '../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'Helvetica');
$dompdf = new Dompdf($options);

$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; color: #333; line-height: 1.3; font-size: 11px; margin: 0; padding: 0; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; border-bottom: 2px solid #006633; padding-bottom: 5px; }
        .header-logo { width: 60px; height: 60px; }
        .header-title { text-align: center; }
        .header-title h1 { color: #006633; font-size: 16px; margin: 0 0 3px 0; font-weight: bold; text-transform: uppercase; }
        .header-title h2 { color: #C9A227; font-size: 11px; margin: 0; font-weight: normal; }
        .report-header { background: #fafafa; border: 1px solid #ddd; padding: 8px 12px; margin-bottom: 20px; }
        .report-header-title { font-weight: bold; font-size: 12px; color: #006633; text-transform: uppercase; margin-bottom: 5px; }
        .report-header-grid { width: 100%; border-collapse: collapse; }
        .report-header-grid td { padding: 2px 0; font-size: 10px; color: #555; }
        
        .report-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .report-table th { background: #006633; color: white; padding: 6px 8px; font-size: 10px; text-transform: uppercase; text-align: left; }
        .report-table td { padding: 6px 8px; border-bottom: 1px solid #ddd; }
        .report-table tr:nth-child(even) td { background: #fcfcfc; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
    </style>
</head>
<body>

    <!-- Header -->
    <table class="header-table">
        <tr>
            <td style="width: 10%; text-align: left;">
                <img class="header-logo" src="data:image/svg+xml;utf8,<svg viewBox=\'0 0 100 100\' xmlns=\'http://www.w3.org/2000/svg\'><circle cx=\'50\' cy=\'50\' r=\'48\' fill=\'%23006633\' stroke=\'%23C9A227\' stroke-width=\'4\'/><text x=\'50\' y=\'55\' font-family=\'sans-serif\' font-size=\'20\' font-weight=\'bold\' fill=\'%23C9A227\' text-anchor=\'middle\'>FUD</text><path d=\'M25,65 Q50,80 75,65\' stroke=\'%23C9A227\' stroke-width=\'3\' fill=\'none\'/></svg>" alt="FUD Logo">
            </td>
            <td class="header-title" style="width: 80%;">
                <h1>' . FUD_NAME . '</h1>
                <h2>P.M.B. 7156, Dutse, Jigawa State, Nigeria</h2>
                <div style="font-weight: bold; font-size: 10px; margin-top: 2px; color:#555;">Official Administrative Report Spool</div>
            </td>
            <td style="width: 10%;"></td>
        </tr>
    </table>

    <!-- Spool Info block -->
    <div class="report-header">
        <div class="report-header-title">' . $report_title . '</div>
        <table class="report-header-grid">
            <tr>
                <td style="width: 50%;"><strong>Faculty Scope:</strong> ' . htmlspecialchars($faculty_name) . '</td>
                <td style="width: 50%;"><strong>Department Scope:</strong> ' . htmlspecialchars($department_name) . '</td>
            </tr>
            <tr>
                <td><strong>Session / Semester:</strong> ' . htmlspecialchars((empty($session_name) ? 'All Sessions' : $session_name) . ' / ' . (empty($semester_name) ? 'All Semesters' : $semester_name)) . '</td>
                <td><strong>Spool Timestamp:</strong> ' . date('d-M-Y H:i A') . '</td>
            </tr>
        </table>
    </div>

    <!-- Spool Table -->
    <table class="report-table">
        <thead>
            ' . $table_header . '
        </thead>
        <tbody>
            ' . $rows_html . '
        </tbody>
    </table>

    <div style="position: fixed; bottom: -20px; left: 0px; right: 0px; text-align: center; font-size: 8px; color: #888;">
        Federal University Dutse Results SMS Portal. Export Code: FUD_RPT_' . strtoupper($type) . '_' . time() . '
    </div>

</body>
</html>
';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

header('Content-Type: application/pdf');
$dompdf->stream("fud_report_" . $type . "_" . time() . ".pdf", ["Attachment" => false]);
exit;
