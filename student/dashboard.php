<?php
// /student/dashboard.php
// Main Student performance dashboard

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireStudent(); // Enforce student login guards

$student_id = $_SESSION['student_id'];

// 1. Fetch all unique semesters/sessions that have published results for this student
try {
    $stmt_terms = $pdo->prepare("
        SELECT DISTINCT level, semester, session 
        FROM results 
        WHERE student_id = ? AND status = 'published' 
        ORDER BY session DESC, semester DESC, level DESC
    ");
    $stmt_terms->execute([$student_id]);
    $terms = $stmt_terms->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$selected_level = $_GET['level'] ?? '';
$selected_sem = $_GET['semester'] ?? '';
$selected_sess = $_GET['session'] ?? '';

// If no selection, default to the most recent published term
if (empty($selected_sem) && !empty($terms)) {
    $selected_level = $terms[0]['level'];
    $selected_sem = $terms[0]['semester'];
    $selected_sess = $terms[0]['session'];
}

$results = [];
$gpa_info = null;

if (!empty($selected_sem)) {
    try {
        // Fetch results for selected term
        $stmt_res = $pdo->prepare("
            SELECT * FROM results 
            WHERE student_id = ? AND semester = ? AND session = ? AND status = 'published'
            ORDER BY course_code ASC
        ");
        $stmt_res->execute([$student_id, $selected_sem, $selected_sess]);
        $results = $stmt_res->fetchAll(PDO::FETCH_ASSOC);

        // Fetch GPA/CGPA summary for selected term
        $stmt_gpa = $pdo->prepare("
            SELECT * FROM gpa_records 
            WHERE student_id = ? AND semester = ? AND session = ?
        ");
        $stmt_gpa->execute([$student_id, $selected_sem, $selected_sess]);
        $gpa_info = $stmt_gpa->fetch(PDO::FETCH_ASSOC);

        // Fallback: If results exist but gpa_records was not compiled, calculate now
        if (!$gpa_info && !empty($results)) {
            $gpa_info = recalculateStudentGPA($student_id, $selected_sem, $selected_sess);
        }
    } catch (PDOException $e) {
        die("Query issue: " . $e->getMessage());
    }
}

// Global CGPA (Fetch the absolute latest CGPA record for general stats cards)
$latest_cgpa = 0.00;
$academic_status = 'N/A';
try {
    $stmt_latest = $pdo->prepare("
        SELECT cgpa FROM gpa_records 
        WHERE student_id = ? 
        ORDER BY session DESC, semester DESC LIMIT 1
    ");
    $stmt_latest->execute([$student_id]);
    $latest_cgpa = $stmt_latest->fetchColumn() ?: 0.00;
    $academic_status = getAcademicStatus($latest_cgpa);
} catch (PDOException $e) {
    error_log("Error retrieving latest CGPA: " . $e->getMessage());
}

$page_title = "Student Dashboard";
require_once '../includes/student_header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Summary -->
    <div class="row mb-4 align-items-center justify-content-between">
        <div class="col-md-7">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);">Welcome, <?php echo htmlspecialchars($fullname); ?>!</h3>
            <p class="text-muted mb-0">Check your grades, monitor credit registrations, and audit academic results.</p>
        </div>
        <div class="col-md-auto mt-3 mt-md-0 d-flex gap-2">
            <?php if (!empty($selected_sem)): ?>
                <a href="../reports/download_pdf.php?semester=<?php echo urlencode($selected_sem); ?>&session=<?php echo urlencode($selected_sess); ?>" class="btn btn-outline-success d-flex align-items-center gap-2 py-2 px-3 font-weight-bold" target="_blank">
                    <i class="fa-solid fa-file-pdf"></i> Download Result Sheet
                </a>
            <?php endif; ?>
            <a href="../reports/download_transcript.php" class="btn btn-fud-primary d-flex align-items-center gap-2 py-2 px-3" target="_blank">
                <i class="fa-solid fa-graduation-cap"></i> Print Unofficial Transcript
            </a>
        </div>
    </div>

    <!-- Statistics Overview Cards -->
    <div class="row g-3 mb-4">
        <!-- Semester GPA -->
        <div class="col-xl-3 col-sm-6">
            <div class="card fud-card fud-card-header-gradient border-0 shadow-sm metric-card">
                <div class="metric-info">
                    <h6>Selected Term GPA</h6>
                    <h3><?php echo ($gpa_info) ? number_format($gpa_info['gpa'], 2) : '0.00'; ?></h3>
                </div>
                <div class="metric-icon-box">
                    <i class="fa-solid fa-percent"></i>
                </div>
            </div>
        </div>

        <!-- Cumulative CGPA -->
        <div class="col-xl-3 col-sm-6">
            <div class="card fud-card fud-card-header-gold border-0 shadow-sm metric-card">
                <div class="metric-info">
                    <h6>Cumulative CGPA</h6>
                    <h3><?php echo number_format($latest_cgpa, 2); ?></h3>
                </div>
                <div class="metric-icon-box gold">
                    <i class="fa-solid fa-award"></i>
                </div>
            </div>
        </div>

        <!-- Credit Units Registered -->
        <div class="col-xl-3 col-sm-6">
            <div class="card fud-card border-0 shadow-sm metric-card" style="border-top: 4px solid #3b82f6;">
                <div class="metric-info">
                    <h6>Semester Registered Units</h6>
                    <h3><?php echo ($gpa_info) ? $gpa_info['units_registered'] : '0'; ?> Units</h3>
                </div>
                <div class="metric-icon-box bg-primary bg-opacity-10 text-primary">
                    <i class="fa-solid fa-book-open"></i>
                </div>
            </div>
        </div>

        <!-- Class of Degree status -->
        <div class="col-xl-3 col-sm-6">
            <div class="card fud-card border-0 shadow-sm metric-card" style="border-top: 4px solid #10b981;">
                <div class="metric-info">
                    <h6>Academic Status</h6>
                    <h3 class="fs-5 fw-bold text-success text-uppercase mt-1"><?php echo $academic_status; ?></h3>
                </div>
                <div class="metric-icon-box bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Semester Selector Dropdown -->
    <div class="card fud-card border-0 shadow-sm mb-4">
        <form method="GET" action="dashboard.php" class="row align-items-center g-3">
            <div class="col-md-auto">
                <span class="fw-semibold text-muted"><i class="fa-solid fa-filter me-2"></i>Select Term to View Results:</span>
            </div>
            <div class="col-md-5">
                <select class="form-select form-control-fud" name="term" onchange="switchTerm(this.value)">
                    <?php if (empty($terms)): ?>
                        <option value="">No published terms available</option>
                    <?php else: ?>
                        <?php foreach ($terms as $t): 
                            $val = $t['level'] . '|' . $t['semester'] . '|' . $t['session'];
                            $selected = ($selected_sem === $t['semester'] && $selected_sess === $t['session']) ? 'selected' : '';
                        ?>
                            <option value="<?php echo htmlspecialchars($val); ?>" <?php echo $selected; ?>>
                                <?php echo htmlspecialchars(($t['level'] ? $t['level'].' Level - ' : '') . $t['semester'] . ' (' . $t['session'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Results Table -->
    <div class="card fud-card border-0 shadow-sm">
        <h5 class="fw-bold mb-3" style="color: var(--fud-green);"><i class="fa-solid fa-list-check me-2"></i>Results breakdown for <?php echo !empty($selected_sem) ? htmlspecialchars($selected_sem . ' - ' . $selected_sess) : 'Selected Semester'; ?></h5>
        
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 15%;">Course Code</th>
                        <th style="width: 40%;">Course Title</th>
                        <th style="width: 10%;" class="text-center">Credit Unit</th>
                        <th style="width: 10%;" class="text-center">Raw Score</th>
                        <th style="width: 10%;" class="text-center">Grade</th>
                        <th style="width: 15%;" class="text-center">Remark</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-folder-x display-6 text-muted mb-2 d-block"></i>
                                No published records found for this academic semester.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($results as $res): ?>
                            <tr>
                                <td class="fw-bold text-success font-monospace"><?php echo htmlspecialchars($res['course_code']); ?></td>
                                <td class="fw-semibold"><?php echo htmlspecialchars($res['course_title']); ?></td>
                                <td class="text-center"><?php echo $res['credit_unit']; ?></td>
                                <td class="text-center fw-bold"><?php echo $res['score']; ?></td>
                                <td class="text-center"><span class="badge bg-success px-3 py-1.5"><?php echo $res['grade']; ?></span></td>
                                <td class="text-center">
                                    <?php 
                                        $remark = getGradeRemark($res['grade']);
                                        $badge_class = ($res['score'] >= 40) ? 'badge-status-success' : 'badge-status-danger';
                                    ?>
                                    <span class="badge badge-status <?php echo $badge_class; ?>"><?php echo $remark; ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$page_scripts = "
<script>
function switchTerm(val) {
    if (val) {
        var parts = val.split('|');
        if (parts.length === 3) {
            window.location.href = 'dashboard.php?level=' + encodeURIComponent(parts[0]) + '&semester=' + encodeURIComponent(parts[1]) + '&session=' + encodeURIComponent(parts[2]);
        }
    }
}
</script>
";

require_once '../includes/student_footer.php';
?>
