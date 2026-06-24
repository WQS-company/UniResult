<?php
// /admin/upload_results.php
// Academic results loading dashboard (Excel/CSV Upload & Manual entry)

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Staff/Result Officer Access Allowed

try {
    // Fetch sessions and semesters for forms selection
    $sessions = $pdo->query("SELECT * FROM sessions ORDER BY session_name DESC")->fetchAll(PDO::FETCH_ASSOC);
    $semesters = $pdo->query("SELECT * FROM semesters ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch student lists for manual entry selection
    $students = $pdo->query("SELECT id, matric_no, fullname FROM students WHERE status = 'active' ORDER BY fullname ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "Upload Results";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Title -->
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-cloud-arrow-up me-2"></i>Upload Student Results</h3>
            <p class="text-muted mb-0">Publish raw grade sheets via batch spreadsheet file imports or key them in manually. Uploaded results are saved as <strong>drafts</strong> until published.</p>
        </div>
    </div>

    <!-- Layout grid: Left side upload sheet, Right side manual input -->
    <div class="row g-4">
        
        <!-- Batch Upload Card -->
        <div class="col-lg-7">
            <div class="card fud-card fud-card-header-gradient border-0 shadow-sm mb-4">
                <h5 class="fw-bold mb-3" style="color: var(--fud-green);"><i class="fa-solid fa-file-excel me-2"></i>Spreadsheet Batch Upload</h5>
                <p class="text-muted small">Upload `.xlsx` or `.csv` result files. The spreadsheet MUST follow FUD's template structure: <strong>Matric Number, Level, Course Code, Course Title, Credit Unit, Score</strong>.</p>
                
                <!-- Download sample template alerts -->
                <div class="alert alert-info py-2 px-3 rounded-3 d-flex align-items-center justify-content-between mb-4" style="background-color: var(--fud-green-light); border-left: 4px solid var(--fud-green);">
                    <small class="text-success"><i class="bi bi-info-circle-fill me-1"></i> Get formatted sample spreadsheets here:</small>
                    <div>
                        <a href="?download_template=csv" class="btn btn-sm btn-fud-primary py-1" style="font-size: 0.75rem;"><i class="bi bi-file-earmark-spreadsheet"></i> CSV Template</a>
                        <a href="?download_template=xlsx" class="btn btn-sm btn-fud-secondary py-1" style="font-size: 0.75rem;"><i class="bi bi-file-excel"></i> Excel Template</a>
                    </div>
                </div>

                <form id="bulkUploadForm" action="../ajax/result_handler.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="bulk_upload">
                    
                    <div class="row mb-3 g-3">
                        <div class="col-md-6">
                            <label for="upload_session" class="form-label fw-semibold">Academic Session <span class="text-danger">*</span></label>
                            <select class="form-select form-control-fud" id="upload_session" name="session" required>
                                <option value="" disabled selected>-- Select Session --</option>
                                <?php foreach ($sessions as $s): ?>
                                    <option value="<?php echo htmlspecialchars($s['session_name']); ?>"><?php echo htmlspecialchars($s['session_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="upload_semester" class="form-label fw-semibold">Semester <span class="text-danger">*</span></label>
                            <select class="form-select form-control-fud" id="upload_semester" name="semester" required>
                                <option value="" disabled selected>-- Select Semester --</option>
                                <?php foreach ($semesters as $sem): ?>
                                    <option value="<?php echo htmlspecialchars($sem['semester_name']); ?>"><?php echo htmlspecialchars($sem['semester_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="result_file" class="form-label fw-semibold">Select Result Document (.xlsx, .csv) <span class="text-danger">*</span></label>
                        <input class="form-control form-control-fud" type="file" id="result_file" name="result_file" accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" required>
                    </div>

                    <button type="submit" class="btn btn-fud-primary py-2.5 px-4"><i class="bi bi-cloud-check-fill me-2"></i>Upload & Process Results</button>
                </form>
            </div>
            
            <!-- Dynamic Bulk Progress Output Logs (initially hidden) -->
            <div id="uploadProgressCard" class="card fud-card border-0 shadow-sm d-none">
                <h6 class="fw-bold mb-3 text-success"><i class="fa-solid fa-square-poll-horizontal me-2"></i>Processing Log Output</h6>
                <div id="uploadProgressLog" class="p-3 bg-dark text-light font-monospace rounded-3 border" style="max-height: 250px; overflow-y: auto; font-size: 0.8rem; line-height: 1.5;"></div>
            </div>
        </div>

        <!-- Manual Upload Card -->
        <div class="col-lg-5">
            <div class="card fud-card fud-card-header-gold border-0 shadow-sm">
                <h5 class="fw-bold mb-3" style="color: var(--fud-gold);"><i class="fa-solid fa-keyboard me-2"></i>Manual Results Entry</h5>
                <p class="text-muted small">Type individual student scores directly into the portal database one record at a time.</p>
                <hr class="mb-4">

                <form id="manualResultForm" action="../ajax/result_handler.php" method="POST">
                    <input type="hidden" name="action" value="manual_insert">

                    <div class="mb-3">
                        <label for="manual_student" class="form-label fw-semibold">Select Student <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud select-search-box" id="manual_student" name="student_id" required>
                            <option value="" disabled selected>-- Select Student --</option>
                            <?php foreach ($students as $stud): ?>
                                <option value="<?php echo $stud['id']; ?>"><?php echo htmlspecialchars($stud['fullname'] . ' (' . $stud['matric_no'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row mb-3 g-3">
                        <div class="col-4">
                            <label for="manual_session" class="form-label fw-semibold">Session <span class="text-danger">*</span></label>
                            <select class="form-select form-control-fud" id="manual_session" name="session" required>
                                <option value="" disabled selected>-- Session --</option>
                                <?php foreach ($sessions as $s): ?>
                                    <option value="<?php echo htmlspecialchars($s['session_name']); ?>"><?php echo htmlspecialchars($s['session_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <label for="manual_semester" class="form-label fw-semibold">Semester <span class="text-danger">*</span></label>
                            <select class="form-select form-control-fud" id="manual_semester" name="semester" required>
                                <option value="" disabled selected>-- Semester --</option>
                                <?php foreach ($semesters as $sem): ?>
                                    <option value="<?php echo htmlspecialchars($sem['semester_name']); ?>"><?php echo htmlspecialchars($sem['semester_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <label for="manual_level" class="form-label fw-semibold">Level <span class="text-danger">*</span></label>
                            <select class="form-select form-control-fud" id="manual_level" name="level" required>
                                <option value="" disabled selected>-- Level --</option>
                                <option value="100">100</option>
                                <option value="200">200</option>
                                <option value="300">300</option>
                                <option value="400">400</option>
                                <option value="500">500</option>
                                <option value="600">600</option>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3 g-3">
                        <div class="col-6">
                            <label for="course_code" class="form-label fw-semibold">Course Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-fud" id="course_code" name="course_code" placeholder="e.g. CSC411" required>
                        </div>
                        <div class="col-6">
                            <label for="credit_unit" class="form-label fw-semibold">Credit Unit <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-fud" id="credit_unit" name="credit_unit" min="1" max="6" placeholder="e.g. 3" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="course_title" class="form-label fw-semibold">Course Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="course_title" name="course_title" placeholder="e.g. Systems Programming" required>
                    </div>

                    <div class="mb-4">
                        <label for="score" class="form-label fw-semibold">Total Raw Score (0 - 100) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control form-control-fud" id="score" name="score" min="0" max="100" placeholder="e.g. 75" required>
                    </div>

                    <button type="submit" class="btn btn-fud-secondary w-100 py-2.5"><i class="fa-solid fa-save me-2"></i>Save Result Entry</button>
                </form>
            </div>
        </div>

    </div>
</div>

<?php
// Download templates execution inside PHP logic
if (isset($_GET['download_template'])) {
    $format = $_GET['download_template'];
    ob_end_clean(); // clear outputs
    
    if ($format === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="fud_results_template.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Matric Number', 'Level', 'Course Code', 'Course Title', 'Credit Unit', 'Score']);
        fputcsv($output, ['FUD/CSC/21/1001', '400', 'CSC411', 'Systems Programming', '3', '75']);
        fputcsv($output, ['FUD/CSC/21/1001', '400', 'CSC413', 'Artificial Intelligence', '4', '62']);
        fclose($output);
        exit;
    }
    elseif ($format === 'xlsx') {
        // Build a lightweight Excel template without requiring full memory load or download PhpSpreadsheet files manually
        // If GD is missing, we can compose a simple spreadsheet XML structure or use PhpSpreadsheet safely since ignore-platform-reqs bypassed GD issues
        // Let's use PhpSpreadsheet to create a clean template
        require '../vendor/autoload.php';
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setCellValue('A1', 'Matric Number');
        $sheet->setCellValue('B1', 'Level');
        $sheet->setCellValue('C1', 'Course Code');
        $sheet->setCellValue('D1', 'Course Title');
        $sheet->setCellValue('E1', 'Credit Unit');
        $sheet->setCellValue('F1', 'Score');
        
        $sheet->setCellValue('A2', 'FUD/CSC/21/1001');
        $sheet->setCellValue('B2', '400');
        $sheet->setCellValue('C2', 'CSC411');
        $sheet->setCellValue('D2', 'Systems Programming');
        $sheet->setCellValue('E2', '3');
        $sheet->setCellValue('F2', '75');
        
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="fud_results_template.xlsx"');
        $writer->save('php://output');
        exit;
    }
}

// Page JAVASCRIPT
$page_scripts = "
<script>
$(document).ready(function() {
    // Bulk spreadsheet upload handler
    setupAjaxForm('#bulkUploadForm', function(res) {
        $('#uploadProgressCard').removeClass('d-none');
        var logBox = $('#uploadProgressLog');
        
        var logText = 'File uploaded successfully.\\n';
        logText += 'Processing sheet rows...\\n';
        
        if (res.success) {
            logText += 'Status: SUCCESS\\n';
            logText += 'Total Rows Loaded: ' + res.total_inserted + '\\n';
            if (res.skipped_rows && res.skipped_rows.length > 0) {
                logText += '\\nSkipped Rows Log:\\n';
                $.each(res.skipped_rows, function(i, item) {
                    logText += ' - Row ' + item.row + ': ' + item.reason + '\\n';
                });
            }
            logBox.html('<span class=\"text-success\">' + logText.replace(/\\n/g, '<br>') + '</span>');
            showNotification(res.message, 'success');
            
            // Reset form
            $('#bulkUploadForm')[0].reset();
        } else {
            logText += 'Status: FAILED\\n';
            logText += 'Error Details: ' + res.message + '\\n';
            logBox.html('<span class=\"text-danger\">' + logText.replace(/\\n/g, '<br>') + '</span>');
            showNotification(res.message, 'error');
        }
    });

    // Manual single entry handler
    setupAjaxForm('#manualResultForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            // reset partially
            $('#course_code').val('');
            $('#course_title').val('');
            $('#credit_unit').val('');
            $('#score').val('');
        } else {
            showNotification(res.message, 'error');
        }
    });
});
</script>
";

require_once '../includes/footer.php';
?>
