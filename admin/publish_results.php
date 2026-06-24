<?php
// /admin/publish_results.php
// Interface for reviewing drafts and publishing results with SMS dispatches

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Staff/Result Officer Access

try {
    $sessions = $pdo->query("SELECT * FROM sessions ORDER BY session_name DESC")->fetchAll(PDO::FETCH_ASSOC);
    $semesters = $pdo->query("SELECT * FROM semesters ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $departments = $pdo->query("SELECT * FROM departments ORDER BY department_name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "Publish Semester Results";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-bullhorn me-2"></i>Publish Semester Results</h3>
            <p class="text-muted mb-0">Publish draft academic results to student portals and automatically dispatch SMS performance summaries to their registered phone numbers.</p>
        </div>
    </div>

    <!-- Filters selector card -->
    <div class="card fud-card border-0 shadow-sm mb-4">
        <form id="fetchDraftsForm" action="../ajax/result_handler.php" method="POST" class="row g-3">
            <input type="hidden" name="action" value="get_draft_students">
            
            <div class="col-lg-3 col-md-6">
                <label for="session" class="form-label fw-semibold small">Academic Session <span class="text-danger">*</span></label>
                <select class="form-select form-control-fud" id="session" name="session" required>
                    <option value="" disabled selected>-- Select Session --</option>
                    <?php foreach ($sessions as $s): ?>
                        <option value="<?php echo htmlspecialchars($s['session_name']); ?>"><?php echo htmlspecialchars($s['session_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3 col-md-6">
                <label for="semester" class="form-label fw-semibold small">Semester term <span class="text-danger">*</span></label>
                <select class="form-select form-control-fud" id="semester" name="semester" required>
                    <option value="" disabled selected>-- Select Semester --</option>
                    <?php foreach ($semesters as $sem): ?>
                        <option value="<?php echo htmlspecialchars($sem['semester_name']); ?>"><?php echo htmlspecialchars($sem['semester_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-4 col-md-8">
                <label for="department_id" class="form-label fw-semibold small">Department <span class="text-danger">*</span></label>
                <select class="form-select form-control-fud" id="department_id" name="department_id" required>
                    <option value="" disabled selected>-- Select Department --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['department_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2 col-md-4 d-flex align-items-end justify-content-end">
                <button type="submit" class="btn btn-fud-primary w-100 py-2.5 d-flex align-items-center justify-content-center gap-2">
                    <i class="fa-solid fa-arrows-rotate"></i> Fetch Drafts
                </button>
            </div>
        </form>
    </div>

    <!-- Live progress tracker panel (initially hidden) -->
    <div id="progressTrackerCard" class="card fud-card border-0 shadow-sm mb-4 d-none">
        <h5 class="fw-bold mb-3 text-success"><i class="fa-solid fa-spinner fa-spin me-2"></i>Publishing Queue Progress</h5>
        
        <!-- Progress bar container -->
        <div class="progress mb-3" style="height: 20px; border-radius: var(--border-radius-sm);">
            <div id="publishProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
        </div>
        
        <!-- Real-time terminal output logs -->
        <label class="fw-semibold small mb-1">Queue Audit Console:</label>
        <div id="publishProgressConsole" class="p-3 bg-dark text-light font-monospace rounded-3 border" style="max-height: 250px; overflow-y: auto; font-size: 0.85rem; line-height: 1.6;"></div>
    </div>

    <!-- Students Draft summary table (initially hidden) -->
    <div id="draftResultsCard" class="card fud-card border-0 shadow-sm d-none">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0" style="color: var(--fud-green);"><i class="fa-solid fa-list-check me-2"></i>Draft Summary Lists</h5>
            <button id="publishSelectedBtn" class="btn btn-fud-secondary d-flex align-items-center gap-2 py-2 px-3">
                <i class="bi bi-send-fill"></i> Publish & Dispatch SMS
            </button>
        </div>

        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 5%;"><input type="checkbox" id="selectAllCheckbox" checked style="accent-color: var(--fud-green);"></th>
                        <th style="width: 25%;">Matric Number</th>
                        <th style="width: 45%;">Student Name</th>
                        <th style="width: 25%;" class="text-center">Courses to Load</th>
                    </tr>
                </thead>
                <tbody id="draftStudentsTableBody">
                    <!-- Loaded dynamically via AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$page_scripts = "
<script>
$(document).ready(function() {
    var loadedStudents = [];

    // Intercept Fetch Drafts
    setupAjaxForm('#fetchDraftsForm', function(res) {
        if (res.success) {
            loadedStudents = res.students;
            var tbody = $('#draftStudentsTableBody');
            tbody.empty();
            
            if (loadedStudents.length === 0) {
                $('#draftResultsCard').addClass('d-none');
                showNotification('No draft results found matching the filters.', 'warning');
                return;
            }

            $.each(loadedStudents, function(idx, s) {
                var row = '<tr>' +
                    '<td><input type=\"checkbox\" class=\"student-checkbox\" value=\"' + s.id + '\" checked style=\"accent-color: var(--fud-green);\"></td>' +
                    '<td class=\"fw-bold text-success\">' + s.matric_no + '</td>' +
                    '<td class=\"fw-semibold\">' + s.fullname + '</td>' +
                    '<td class=\"text-center\"><span class=\"badge bg-warning text-dark px-3 py-1.5\">' + s.draft_count + ' draft(s)</span></td>' +
                    '</tr>';
                tbody.append(row);
            });

            $('#draftResultsCard').removeClass('d-none');
            $('#progressTrackerCard').addClass('d-none'); // Hide console if re-filtering
            showNotification(res.message, 'success');
        } else {
            showNotification(res.message, 'error');
        }
    });

    // Toggle Select All
    $('#selectAllCheckbox').on('change', function() {
        $('.student-checkbox').prop('checked', this.checked);
    });

    // Publish Selected students trigger
    $('#publishSelectedBtn').on('click', function() {
        var selectedIds = [];
        $('.student-checkbox:checked').each(function() {
            selectedIds.push($(this).val());
        });

        if (selectedIds.length === 0) {
            showNotification('Please select at least one student to publish.', 'error');
            return;
        }

        if (confirm('You are about to publish results for ' + selectedIds.length + ' students and dispatch SMS summaries. Proceed?')) {
            startPublishingQueue(selectedIds);
        }
    });

    function startPublishingQueue(ids) {
        // Disable forms and button controls
        $('#fetchDraftsForm find(\"input, select, button\")').prop('disabled', true);
        $('#publishSelectedBtn').prop('disabled', true);
        $('.student-checkbox, #selectAllCheckbox').prop('disabled', true);
        
        // Show progress box
        $('#progressTrackerCard').removeClass('d-none');
        var logConsole = $('#publishProgressConsole');
        var progressBar = $('#publishProgressBar');
        
        logConsole.html('Initializing Results Publication Queue...<br>');
        progressBar.css('width', '0%').text('0%').attr('aria-valuenow', 0);
        
        var total = ids.length;
        var index = 0;
        var successCount = 0;
        var failCount = 0;

        var session = $('#session').val();
        var semester = $('#semester').val();

        function processNext() {
            if (index >= total) {
                // Done
                logConsole.append('<br><span class=\"text-success font-weight-bold\">[FINISHED] Queue completed. ' + successCount + ' published, ' + failCount + ' failed.</span>');
                showNotification('Batch publishing sequence completed.', 'success');
                
                // Re-enable settings controls
                $('#fetchDraftsForm find(\"input, select, button\")').prop('disabled', false);
                $('#publishSelectedBtn').prop('disabled', false);
                $('.student-checkbox, #selectAllCheckbox').prop('disabled', false);
                
                // Trigger reload of drafts list
                $('#fetchDraftsForm').submit();
                return;
            }

            var studentId = ids[index];
            
            // Find student details from loaded list
            var studentObj = loadedStudents.find(function(item) { return item.id == studentId; });
            var studentName = studentObj ? studentObj.fullname : 'ID: ' + studentId;
            var studentMatric = studentObj ? studentObj.matric_no : 'Unknown';

            logConsole.append('Processing ' + (index + 1) + '/' + total + ': ' + studentName + ' (' + studentMatric + ')... ');
            
            // Scroll console to bottom
            logConsole.scrollTop(logConsole[0].scrollHeight);

            $.ajax({
                url: '../ajax/result_handler.php',
                type: 'POST',
                data: {
                    action: 'publish_individual',
                    student_id: studentId,
                    session: session,
                    semester: semester
                },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        successCount++;
                        var logText = '<span class=\"text-success\">[SUCCESS] GPA: ' + res.gpa.toFixed(2) + ' | CGPA: ' + res.cgpa.toFixed(2) + ' | SMS: ' + res.sms_status.toUpperCase() + ' (' + res.sms_message_id + ')</span><br>';
                        logConsole.append(logText);
                    } else {
                        failCount++;
                        logConsole.append('<span class=\"text-danger\">[ERROR] ' + res.message + '</span><br>');
                    }
                    
                    // Increment progress bar
                    index++;
                    var pct = Math.round((index / total) * 100);
                    progressBar.css('width', pct + '%').text(pct + '%').attr('aria-valuenow', pct);
                    
                    // Run next row
                    processNext();
                },
                error: function(xhr) {
                    failCount++;
                    logConsole.append('<span class=\"text-danger\">[SERVER ERROR] Failed to communicate with results engine.</span><br>');
                    index++;
                    var pct = Math.round((index / total) * 100);
                    progressBar.css('width', pct + '%').text(pct + '%').attr('aria-valuenow', pct);
                    
                    processNext();
                }
            });
        }

        // Start recursion loop
        processNext();
    }
});
</script>
";

require_once '../includes/footer.php';
?>
