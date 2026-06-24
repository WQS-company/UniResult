<?php
// /reports/download_pdf.php
// Generates official FUD Semester Result Slip PDF via DomPDF

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Enforce login (Student OR Staff)
if (!isStudent() && !isStaff()) {
    die("Access Denied: Unauthenticated.");
}

$session = $_GET['session'] ?? '';
$semester = $_GET['semester'] ?? '';

if (empty($session) || empty($semester)) {
    die("Error: Session and Semester parameters are required.");
}

// Determine target student ID
if (isStaff()) {
    $student_id = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;
    if ($student_id === 0) {
        die("Error: Student ID must be specified for staff inquiries.");
    }
} else {
    $student_id = $_SESSION['student_id'];
}

try {
    // 1. Fetch Student profile details
    $stmt_student = $pdo->prepare("
        SELECT s.*, f.faculty_name, d.department_name 
        FROM students s
        LEFT JOIN faculties f ON s.faculty_id = f.id
        LEFT JOIN departments d ON s.department_id = d.id
        WHERE s.id = ?
    ");
    $stmt_student->execute([$student_id]);
    $student = $stmt_student->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        die("Error: Student record not found.");
    }

    // 2. Fetch results
    $stmt_res = $pdo->prepare("
        SELECT * FROM results 
        WHERE student_id = ? AND semester = ? AND session = ? AND status = 'published'
        ORDER BY course_code ASC
    ");
    $stmt_res->execute([$student_id, $semester, $session]);
    $results = $stmt_res->fetchAll(PDO::FETCH_ASSOC);

    if (empty($results)) {
        die("No published results available for the selected semester.");
    }

    // 3. Fetch GPA record
    $stmt_gpa = $pdo->prepare("
        SELECT * FROM gpa_records 
        WHERE student_id = ? AND semester = ? AND session = ?
    ");
    $stmt_gpa->execute([$student_id, $semester, $session]);
    $gpa_info = $stmt_gpa->fetch(PDO::FETCH_ASSOC);

    if (!$gpa_info) {
        $gpa_info = recalculateStudentGPA($student_id, $semester, $session);
    }
    
    $academic_status = getAcademicStatus($gpa_info['cgpa']);

} catch (PDOException $e) {
    die("Database Spool Failure: " . $e->getMessage());
}

// 4. Generate HTML content for DomPDF
require_once '../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isPhpEnabled', true);
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);

// CSS inline styles for PDF print matching FUD green branding
$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; color: #333; line-height: 1.4; font-size: 12px; margin: 0; padding: 0; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; border-bottom: 3px solid #006633; padding-bottom: 10px; }
        .header-logo { width: 80px; height: 80px; }
        .header-title { text-align: center; }
        .header-title h1 { color: #006633; font-size: 20px; margin: 0 0 5px 0; font-weight: bold; text-transform: uppercase; }
        .header-title h2 { color: #C9A227; font-size: 14px; margin: 0; font-weight: normal; }
        .slip-title { text-align: center; text-transform: uppercase; font-weight: bold; font-size: 14px; margin-bottom: 20px; color: #006633; background: #f0f7f4; padding: 6px; border: 1px solid #dcdcdc; }
        .profile-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        .profile-table td { padding: 5px 8px; border: 1px solid #eaeaea; }
        .profile-table td.label { font-weight: bold; width: 18%; background: #fafafa; color: #555; }
        .profile-table td.value { width: 32%; }
        .results-table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        .results-table th { background: #006633; color: white; padding: 8px 10px; text-align: left; font-size: 11px; text-transform: uppercase; }
        .results-table td { padding: 8px 10px; border-bottom: 1px solid #ddd; }
        .results-table tr:nth-child(even) td { background: #fafafa; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .summary-box { width: 100%; border-collapse: collapse; margin-top: 10px; border: 2px solid #006633; }
        .summary-box td { padding: 10px; }
        .summary-box td.label { font-weight: bold; background: #f0f7f4; color: #006633; width: 25%; border-right: 1px solid #eaeaea; }
        .summary-box td.value { text-align: center; font-size: 14px; font-weight: bold; border-right: 1px solid #eaeaea; }
        .footer-sig { width: 100%; margin-top: 50px; border-collapse: collapse; }
        .footer-sig td { text-align: center; width: 33%; vertical-align: top; }
        .footer-sig div.line { border-top: 1px solid #999; margin: 40px auto 5px auto; width: 180px; }
    </style>
</head>
<body>

    <!-- Header Grid -->
    <table class="header-table">
        <tr>
            <td style="width: 15%; text-align: left;">
                <!-- Fallback to inline SVG if local images fail to load -->
                <img class="header-logo" src="data:image/svg+xml;utf8,<svg viewBox=\'0 0 100 100\' xmlns=\'http://www.w3.org/2000/svg\'><circle cx=\'50\' cy=\'50\' r=\'48\' fill=\'%23006633\' stroke=\'%23C9A227\' stroke-width=\'4\'/><text x=\'50\' y=\'55\' font-family=\'sans-serif\' font-size=\'20\' font-weight=\'bold\' fill=\'%23C9A227\' text-anchor=\'middle\'>FUD</text><path d=\'M25,65 Q50,80 75,65\' stroke=\'%23C9A227\' stroke-width=\'3\' fill=\'none\'/></svg>" alt="FUD Logo">
            </td>
            <td class="header-title" style="width: 70%;">
                <h1>' . FUD_NAME . '</h1>
                <h2>P.M.B. 7156, Dutse, Jigawa State, Nigeria</h2>
                <div style="font-weight: bold; font-size: 12px; margin-top: 5px; color:#555;">Office of the Academic Secretary</div>
            </td>
            <td style="width: 15%;"></td>
        </tr>
    </table>

    <div class="slip-title">Official Semester Result Sheet</div>

    <!-- Student details grid -->
    <table class="profile-table">
        <tr>
            <td class="label">Full Name</td>
            <td class="value">' . htmlspecialchars($student['fullname']) . '</td>
            <td class="label">Matric Number</td>
            <td class="value fw-bold" style="color: #006633;">' . htmlspecialchars($student['matric_no']) . '</td>
        </tr>
        <tr>
            <td class="label">Faculty</td>
            <td class="value">' . htmlspecialchars($student['faculty_name'] ?? 'N/A') . '</td>
            <td class="label">Department</td>
            <td class="value">' . htmlspecialchars($student['department_name'] ?? 'N/A') . '</td>
        </tr>
        <tr>
            <td class="label">Academic Term</td>
            <td class="value">' . htmlspecialchars($semester) . '</td>
            <td class="label">Session / Level</td>
            <td class="value">' . htmlspecialchars($session) . ' / ' . $student['level'] . ' Level</td>
        </tr>
    </table>

    <!-- Results breakdown -->
    <table class="results-table">
        <thead>
            <tr>
                <th style="width: 15%;">Course Code</th>
                <th style="width: 45%;">Course Title</th>
                <th style="width: 10%; text-align: center;">Credit Unit</th>
                <th style="width: 10%; text-align: center;">Raw Score</th>
                <th style="width: 10%; text-align: center;">Grade</th>
                <th style="width: 10%; text-align: center;">Grade Point</th>
            </tr>
        </thead>
        <tbody>';

        foreach ($results as $res) {
            $html .= '
            <tr>
                <td class="fw-bold" style="font-family: monospace;">' . htmlspecialchars($res['course_code']) . '</td>
                <td>' . htmlspecialchars($res['course_title']) . '</td>
                <td class="text-center">' . $res['credit_unit'] . '</td>
                <td class="text-center">' . $res['score'] . '</td>
                <td class="text-center fw-bold">' . $res['grade'] . '</td>
                <td class="text-center">' . number_format($res['grade_point'], 2) . '</td>
            </tr>';
        }

$html .= '
        </tbody>
    </table>

    <!-- Statistics footer -->
    <table class="summary-box">
        <tr>
            <td class="label">Units Registered:</td>
            <td class="value">' . $gpa_info['units_registered'] . '</td>
            <td class="label">Units Passed:</td>
            <td class="value">' . $gpa_info['units_passed'] . '</td>
            <td class="label">Semester GPA:</td>
            <td class="value" style="color: #006633;">' . number_format($gpa_info['gpa'], 2) . '</td>
            <td class="label">Cumulative CGPA:</td>
            <td class="value" style="color: #006633; border-right: none;">' . number_format($gpa_info['cgpa'], 2) . '</td>
        </tr>
    </table>
    
    <div style="margin-top: 15px; font-weight: bold; font-size: 11px;">
        ACADEMIC STANDING STATUS: <span style="color: #006633; text-transform: uppercase;">' . $academic_status . '</span>
    </div>

    <!-- Signatures -->
    <table class="footer-sig">
        <tr>
            <td>
                <div class="line"></div>
                <small>Student Signature</small>
            </td>
            <td>
                <div class="line"></div>
                <small>Head of Department</small>
            </td>
            <td>
                <div class="line"></div>
                <small>Academic Registrar</small>
            </td>
        </tr>
    </table>
    
    <div style="position: fixed; bottom: -20px; left: 0px; right: 0px; text-align: center; font-size: 9px; color: #888;">
        This document is generated by FUD Results Portal. Reference ID: FUD_RES_' . $student_id . '_' . time() . '
    </div>

</body>
</html>
';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Clear headers, output pdf stream
header('Content-Type: application/pdf');
$dompdf->stream("fud_result_" . str_replace('/', '_', $student['matric_no']) . ".pdf", ["Attachment" => false]);
exit;
