<?php
// /reports/download_transcript.php
// Generates official FUD Student Academic Transcript PDF via DomPDF

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Enforce login (Student OR Staff)
if (!isStudent() && !isStaff()) {
    die("Access Denied: Unauthenticated.");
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

    // 2. Fetch all published results spooled chronologically
    $stmt_res = $pdo->prepare("
        SELECT * FROM results 
        WHERE student_id = ? AND status = 'published'
        ORDER BY session ASC, semester ASC, course_code ASC
    ");
    $stmt_res->execute([$student_id]);
    $results = $stmt_res->fetchAll(PDO::FETCH_ASSOC);

    if (empty($results)) {
        die("No published results available on portal to compile a transcript.");
    }

    // Group results by Session & Semester
    $grouped_results = [];
    foreach ($results as $res) {
        $key = $res['session'] . '|' . $res['semester'];
        $grouped_results[$key][] = $res;
    }

    // Fetch the absolute latest GPA record to get final cumulative details
    $stmt_latest = $pdo->prepare("
        SELECT * FROM gpa_records 
        WHERE student_id = ? 
        ORDER BY session DESC, semester DESC LIMIT 1
    ");
    $stmt_latest->execute([$student_id]);
    $latest_gpa = $stmt_latest->fetch(PDO::FETCH_ASSOC);

    // Sum overall metrics manually in case GPA record is missing
    $total_units_reg = 0;
    $total_units_passed = 0;
    $total_gpa_cgpa = $latest_gpa ? $latest_gpa['cgpa'] : 0.00;

    foreach ($results as $r) {
        $total_units_reg += $r['credit_unit'];
        if ($r['score'] >= 40) {
            $total_units_passed += $r['credit_unit'];
        }
    }

    $degree_class = getAcademicStatus($total_gpa_cgpa);

} catch (PDOException $e) {
    die("Database Spool Failure: " . $e->getMessage());
}

// 3. Compile HTML for DomPDF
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
        body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; color: #333; line-height: 1.35; font-size: 11px; margin: 0; padding: 0; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; border-bottom: 3px solid #006633; padding-bottom: 5px; }
        .header-logo { width: 70px; height: 70px; }
        .header-title { text-align: center; }
        .header-title h1 { color: #006633; font-size: 18px; margin: 0 0 3px 0; font-weight: bold; text-transform: uppercase; }
        .header-title h2 { color: #C9A227; font-size: 12px; margin: 0; font-weight: normal; }
        .slip-title { text-align: center; text-transform: uppercase; font-weight: bold; font-size: 12px; margin-bottom: 15px; color: #006633; background: #f0f7f4; padding: 5px; border: 1px solid #dcdcdc; }
        .profile-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .profile-table td { padding: 4px 6px; border: 1px solid #eaeaea; }
        .profile-table td.label { font-weight: bold; width: 18%; background: #fafafa; color: #555; }
        .profile-table td.value { width: 32%; }
        
        .semester-block { margin-bottom: 25px; page-break-inside: avoid; }
        .semester-title { font-weight: bold; font-size: 11px; color: #006633; border-bottom: 1.5px solid #C9A227; padding-bottom: 3px; margin-bottom: 8px; text-transform: uppercase; }
        
        .results-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .results-table th { background: #006633; color: white; padding: 5px 8px; text-align: left; font-size: 10px; text-transform: uppercase; }
        .results-table td { padding: 5px 8px; border-bottom: 1px solid #eee; }
        .results-table tr:nth-child(even) td { background: #fcfcfc; }
        
        .term-stats-table { width: 100%; border-collapse: collapse; margin-bottom: 5px; background: #fafafa; border: 1px solid #eaeaea; }
        .term-stats-table td { padding: 5px 8px; font-weight: bold; font-size: 10px; color: #555; }
        .text-center { text-align: center; }
        
        .overall-summary { width: 100%; border-collapse: collapse; margin-top: 25px; border: 2.5px double #006633; page-break-inside: avoid; }
        .overall-summary td { padding: 8px; }
        .overall-summary td.label { font-weight: bold; background: #f0f7f4; color: #006633; width: 25%; }
        .overall-summary td.value { text-align: center; font-size: 13px; font-weight: bold; }
        
        .footer-sig { width: 100%; margin-top: 45px; border-collapse: collapse; page-break-inside: avoid; }
        .footer-sig td { text-align: center; width: 50%; vertical-align: top; }
        .footer-sig div.line { border-top: 1px solid #999; margin: 35px auto 5px auto; width: 180px; }
    </style>
</head>
<body>

    <!-- Header Grid -->
    <table class="header-table">
        <tr>
            <td style="width: 12%; text-align: left;">
                <img class="header-logo" src="data:image/svg+xml;utf8,<svg viewBox=\'0 0 100 100\' xmlns=\'http://www.w3.org/2000/svg\'><circle cx=\'50\' cy=\'50\' r=\'48\' fill=\'%23006633\' stroke=\'%23C9A227\' stroke-width=\'4\'/><text x=\'50\' y=\'55\' font-family=\'sans-serif\' font-size=\'20\' font-weight=\'bold\' fill=\'%23C9A227\' text-anchor=\'middle\'>FUD</text><path d=\'M25,65 Q50,80 75,65\' stroke=\'%23C9A227\' stroke-width=\'3\' fill=\'none\'/></svg>" alt="FUD Logo">
            </td>
            <td class="header-title" style="width: 76%;">
                <h1>' . FUD_NAME . '</h1>
                <h2>P.M.B. 7156, Dutse, Jigawa State, Nigeria</h2>
                <div style="font-weight: bold; font-size: 11px; margin-top: 3px; color:#555;">UNOFFICIAL ACADEMIC TRANSCRIPT OF STUDY</div>
            </td>
            <td style="width: 12%;"></td>
        </tr>
    </table>

    <!-- Student Info -->
    <table class="profile-table">
        <tr>
            <td class="label">Student Name</td>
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
            <td class="label">Current Level</td>
            <td class="value">' . $student['level'] . ' Level</td>
            <td class="label">Spool Date</td>
            <td class="value">' . date('d-M-Y H:i A') . '</td>
        </tr>
    </table>';

    // Loop groups chronologically
    foreach ($grouped_results as $term_key => $courses) {
        list($session_val, $semester_val) = explode('|', $term_key);
        
        // Fetch specific GPA record
        try {
            $stmt_term_gpa = $pdo->prepare("
                SELECT * FROM gpa_records 
                WHERE student_id = ? AND semester = ? AND session = ?
            ");
            $stmt_term_gpa->execute([$student_id, $semester_val, $session_val]);
            $term_gpa = $stmt_term_gpa->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $term_gpa = null;
        }

        $html .= '
        <div class="semester-block">
            <div class="semester-title">' . htmlspecialchars($session_val . ' Session - ' . $semester_val) . '</div>
            
            <table class="results-table">
                <thead>
                    <tr>
                        <th style="width: 15%;">Course Code</th>
                        <th style="width: 55%;">Course Title</th>
                        <th style="width: 10%; text-align: center;">Unit</th>
                        <th style="width: 10%; text-align: center;">Grade</th>
                        <th style="width: 10%; text-align: center;">Point</th>
                    </tr>
                </thead>
                <tbody>';

                foreach ($courses as $c) {
                    $html .= '
                    <tr>
                        <td style="font-family: monospace; font-weight: bold;">' . htmlspecialchars($c['course_code']) . '</td>
                        <td>' . htmlspecialchars($c['course_title']) . '</td>
                        <td class="text-center">' . $c['credit_unit'] . '</td>
                        <td class="text-center fw-bold">' . $c['grade'] . '</td>
                        <td class="text-center">' . number_format($c['grade_point'], 2) . '</td>
                    </tr>';
                }

        $html .= '
                </tbody>
            </table>';

            if ($term_gpa) {
                $html .= '
                <table class="term-stats-table">
                    <tr>
                        <td style="width: 25%;">Registered: ' . $term_gpa['units_registered'] . ' Units</td>
                        <td style="width: 25%;">Passed: ' . $term_gpa['units_passed'] . ' Units</td>
                        <td style="width: 25%;">Semester GPA: ' . number_format($term_gpa['gpa'], 2) . '</td>
                        <td style="width: 25%; text-align: right;">Cumulative CGPA: ' . number_format($term_gpa['cgpa'], 2) . '</td>
                    </tr>
                </table>';
            }

        $html .= '</div>';
    }

$html .= '
    <!-- Transcript Summary Card -->
    <table class="overall-summary">
        <tr>
            <td class="label">Total Units Registered:</td>
            <td class="value">' . $total_units_reg . '</td>
            <td class="label">Total Units Passed:</td>
            <td class="value">' . $total_units_passed . '</td>
            <td class="label">Overall CGPA:</td>
            <td class="value" style="color:#006633;">' . number_format($total_gpa_cgpa, 2) . '</td>
            <td class="label">Class of Degree:</td>
            <td class="value" style="color:#006633; border:none; text-transform: uppercase;">' . $degree_class . '</td>
        </tr>
    </table>

    <table class="footer-sig">
        <tr>
            <td>
                <div class="line"></div>
                <small>Head of Department</small>
            </td>
            <td>
                <div class="line"></div>
                <small>Academic Registrar (Exams & Records)</small>
            </td>
        </tr>
    </table>

    <div style="position: fixed; bottom: -20px; left: 0px; right: 0px; text-align: center; font-size: 8px; color: #888; border-top: 1px solid #ddd; padding-top: 5px;">
        WARNING: This document is an UNOFFICIAL academic transcript compiled from the student portals database. It does not bear the seal of FUD registry.
    </div>

</body>
</html>
';

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

header('Content-Type: application/pdf');
$dompdf->stream("transcript_" . str_replace('/', '_', $student['matric_no']) . ".pdf", ["Attachment" => false]);
exit;
