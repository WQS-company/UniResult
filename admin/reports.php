<?php
// /admin/reports.php
// Central reporting and analytics export panel

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Staff/Result Officer Access

// Fetch filters options
try {
    $faculties = $pdo->query("SELECT * FROM faculties ORDER BY faculty_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $departments = $pdo->query("SELECT * FROM departments ORDER BY department_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $sessions = $pdo->query("SELECT * FROM sessions ORDER BY session_name DESC")->fetchAll(PDO::FETCH_ASSOC);
    $semesters = $pdo->query("SELECT * FROM semesters ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

// Get filter states
$type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : 'students';
$faculty_id = isset($_GET['faculty_id']) ? (int)$_GET['faculty_id'] : 0;
$department_id = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;
$session_name = isset($_GET['session']) ? sanitizeInput($_GET['session']) : '';
$semester_name = isset($_GET['semester']) ? sanitizeInput($_GET['semester']) : '';

$preview_data = [];

// Fetch preview entries based on type and filters (limit to 10 for screen preview)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['type'])) {
    try {
        if ($type === 'students') {
            $query = "
                SELECT s.*, f.faculty_name, d.department_name 
                FROM students s
                LEFT JOIN faculties f ON s.faculty_id = f.id
                LEFT JOIN departments d ON s.department_id = d.id
                WHERE 1=1
            ";
            $params = [];
            if ($faculty_id > 0) { $query .= " AND s.faculty_id = ?"; array_push($params, $faculty_id); }
            if ($department_id > 0) { $query .= " AND s.department_id = ?"; array_push($params, $department_id); }
            $query .= " ORDER BY s.fullname ASC LIMIT 10";
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $preview_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        elseif ($type === 'results') {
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
            
            $query .= " ORDER BY r.id DESC LIMIT 10";
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $preview_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        elseif ($type === 'sms') {
            $query = "
                SELECT l.*, s.fullname, s.matric_no 
                FROM sms_logs l
                LEFT JOIN students s ON l.student_id = s.id
                WHERE 1=1
            ";
            $params = [];
            if ($faculty_id > 0) { $query .= " AND s.faculty_id = ?"; array_push($params, $faculty_id); }
            if ($department_id > 0) { $query .= " AND s.department_id = ?"; array_push($params, $department_id); }
            $query .= " ORDER BY l.id DESC LIMIT 10";
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $preview_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        elseif ($type === 'gpa') {
            $query = "
                SELECT g.*, s.fullname, s.matric_no, d.department_name 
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
            
            $query .= " ORDER BY g.gpa DESC LIMIT 10";
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $preview_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        die("Query failed: " . $e->getMessage());
    }
}

$page_title = "Report Analytics Panel";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-file-invoice-dollar me-2"></i>System Reports & Analytics</h3>
            <p class="text-muted mb-0">Generate custom spools of student databases, semester result transcripts, GPA standings, or SMS dispatches. Export records instantly.</p>
        </div>
    </div>

    <!-- Filters Selection Panel -->
    <div class="card fud-card border-0 shadow-sm mb-4">
        <form method="GET" action="reports.php" id="reportFilterForm" class="row g-3">
            
            <div class="col-lg-3 col-md-6">
                <label for="type" class="form-label fw-semibold small">Report Category <span class="text-danger">*</span></label>
                <select class="form-select form-control-fud" id="type" name="type" required onchange="toggleFormFields(this.value)">
                    <option value="students" <?php echo ($type === 'students') ? 'selected' : ''; ?>>Students Directory</option>
                    <option value="results" <?php echo ($type === 'results') ? 'selected' : ''; ?>>Grades Register</option>
                    <option value="sms" <?php echo ($type === 'sms') ? 'selected' : ''; ?>>SMS Gateway logs</option>
                    <option value="gpa" <?php echo ($type === 'gpa') ? 'selected' : ''; ?>>GPA & CGPA Standings</option>
                </select>
            </div>

            <div class="col-lg-3 col-md-6">
                <label for="faculty_id" class="form-label fw-semibold small">Faculty</label>
                <select class="form-select form-control-fud" id="faculty_id" name="faculty_id">
                    <option value="0">-- All Faculties --</option>
                    <?php foreach ($faculties as $f): ?>
                        <option value="<?php echo $f['id']; ?>" <?php echo ($faculty_id == $f['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['faculty_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3 col-md-6">
                <label for="department_id" class="form-label fw-semibold small">Department</label>
                <select class="form-select form-control-fud" id="department_id" name="department_id">
                    <option value="0">-- All Departments --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?php echo $d['id']; ?>" <?php echo ($department_id == $d['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['department_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Session & Semester columns, dynamically disabled if type is 'students' or 'sms' -->
            <div class="col-lg-2 col-md-6 term-filter-fields">
                <label for="session" class="form-label fw-semibold small">Academic Session</label>
                <select class="form-select form-control-fud" id="session" name="session">
                    <option value="">-- All --</option>
                    <?php foreach ($sessions as $s): ?>
                        <option value="<?php echo htmlspecialchars($s['session_name']); ?>" <?php echo ($session_name === $s['session_name']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['session_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-1 col-md-6 term-filter-fields" style="min-width: 150px;">
                <label for="semester" class="form-label fw-semibold small">Semester term</label>
                <select class="form-select form-control-fud" id="semester" name="semester">
                    <option value="">-- All --</option>
                    <?php foreach ($semesters as $sem): ?>
                        <option value="<?php echo htmlspecialchars($sem['semester_name']); ?>" <?php echo ($semester_name === $sem['semester_name']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sem['semester_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 border-top pt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <button type="submit" class="btn btn-fud-primary py-2 px-4"><i class="fa-solid fa-sync me-2"></i>Filter Spool Preview</button>
                
                <?php if (isset($_GET['type'])): ?>
                    <!-- Export operations trigger keys -->
                    <div class="d-flex gap-2">
                        <button type="button" onclick="exportData('pdf')" class="btn btn-danger py-2 px-3 d-flex align-items-center gap-2"><i class="fa-solid fa-file-pdf"></i> Export PDF</button>
                        <button type="button" onclick="exportData('excel')" class="btn btn-success py-2 px-3 d-flex align-items-center gap-2"><i class="fa-solid fa-file-excel"></i> Export Excel</button>
                        <button type="button" onclick="exportData('csv')" class="btn btn-outline-success py-2 px-3 d-flex align-items-center gap-2"><i class="fa-solid fa-file-csv"></i> Export CSV</button>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Preview Spool Table Card -->
    <?php if (isset($_GET['type'])): ?>
        <div class="card fud-card border-0 shadow-sm">
            <h5 class="fw-bold mb-3 text-success"><i class="fa-solid fa-table me-2"></i>Preview Spool Table (Top 10 entries)</h5>
            
            <div class="fud-table-container">
                <table class="fud-table table table-hover mb-0">
                    <?php if ($type === 'students'): ?>
                        <thead>
                            <tr>
                                <th>Matric Number</th>
                                <th>Full Name</th>
                                <th>Phone Number</th>
                                <th>Department</th>
                                <th>Level</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($preview_data)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No matching student entries.</td></tr>
                            <?php else: foreach ($preview_data as $row): ?>
                                <tr>
                                    <td class="fw-bold text-success"><?php echo htmlspecialchars($row['matric_no']); ?></td>
                                    <td><?php echo htmlspecialchars($row['fullname']); ?></td>
                                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($row['department_name'] ?? 'N/A'); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo $row['level']; ?> L</span></td>
                                    <td><span class="badge badge-status badge-status-success"><?php echo $row['status']; ?></span></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    
                    <?php elseif ($type === 'results'): ?>
                        <thead>
                            <tr>
                                <th>Matric Number</th>
                                <th>Student Name</th>
                                <th>Course Code</th>
                                <th>Score</th>
                                <th>Grade</th>
                                <th>Term</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($preview_data)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No matching scores found.</td></tr>
                            <?php else: foreach ($preview_data as $row): ?>
                                <tr>
                                    <td class="fw-semibold text-success"><?php echo htmlspecialchars($row['matric_no']); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['fullname']); ?></td>
                                    <td><span class="badge bg-light text-dark border font-monospace"><?php echo htmlspecialchars($row['course_code']); ?></span></td>
                                    <td class="fw-semibold"><?php echo $row['score']; ?></td>
                                    <td><span class="badge bg-success px-2.5"><?php echo $row['grade']; ?></span></td>
                                    <td class="small text-muted"><?php echo htmlspecialchars($row['semester'] . ' (' . $row['session'] . ')'); ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>

                    <?php elseif ($type === 'sms'): ?>
                        <thead>
                            <tr>
                                <th>Recipient</th>
                                <th>Phone</th>
                                <th>Message</th>
                                <th>Msg ID</th>
                                <th>Status</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($preview_data)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No matching SMS logs found.</td></tr>
                            <?php else: foreach ($preview_data as $row): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($row['fullname']); ?></div>
                                        <small class="text-muted font-monospace"><?php echo htmlspecialchars($row['matric_no']); ?></small>
                                    </td>
                                    <td class="font-monospace"><?php echo htmlspecialchars($row['phone']); ?></td>
                                    <td><div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($row['message']); ?>"><?php echo htmlspecialchars($row['message']); ?></div></td>
                                    <td class="font-monospace text-muted small"><?php echo htmlspecialchars($row['termii_message_id'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php if ($row['status'] === 'sent'): ?>
                                            <span class="badge badge-status badge-status-success">Delivered</span>
                                        <?php else: ?>
                                            <span class="badge badge-status badge-status-danger">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted font-monospace"><?php echo $row['created_at']; ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>

                    <?php elseif ($type === 'gpa'): ?>
                        <thead>
                            <tr>
                                <th>Matric Number</th>
                                <th>Student Name</th>
                                <th>Department</th>
                                <th>GPA</th>
                                <th>CGPA</th>
                                <th>Term</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($preview_data)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No matching GPA sheets found.</td></tr>
                            <?php else: foreach ($preview_data as $row): ?>
                                <tr>
                                    <td class="fw-semibold text-success"><?php echo htmlspecialchars($row['matric_no']); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['fullname']); ?></td>
                                    <td><?php echo htmlspecialchars($row['department_name'] ?? 'N/A'); ?></td>
                                    <td class="fw-bold text-primary"><?php echo number_format($row['gpa'], 2); ?></td>
                                    <td class="fw-bold text-success"><?php echo number_format($row['cgpa'], 2); ?></td>
                                    <td class="small text-muted"><?php echo htmlspecialchars($row['semester'] . ' (' . $row['session'] . ')'); ?></td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$page_scripts = "
<script>
function toggleFormFields(reportType) {
    if (reportType === 'students' || reportType === 'sms') {
        $('.term-filter-fields').find('select').val('').prop('disabled', true);
    } else {
        $('.term-filter-fields').find('select').prop('disabled', false);
    }
}

// Trigger initial toggle state on load
$(document).ready(function() {
    toggleFormFields($('#type').val());
});

// Assembly logic for redirection parameters to spool templates
function exportData(format) {
    var type = $('#type').val();
    var faculty = $('#faculty_id').val();
    var dept = $('#department_id').val();
    var session = $('#session').val();
    var semester = $('#semester').val();
    
    var url = '../reports/';
    if (format === 'pdf') {
        url += 'export_pdf.php';
    } else if (format === 'excel') {
        url += 'export_excel.php';
    } else if (format === 'csv') {
        url += 'export_csv.php';
    }
    
    url += '?type=' + type + '&faculty_id=' + faculty + '&department_id=' + dept + '&session=' + encodeURIComponent(session) + '&semester=' + encodeURIComponent(semester);
    
    // Redirect to export url in new window/tab to prompt download
    window.open(url, '_blank');
}
</script>
";

require_once '../includes/footer.php';
?>
