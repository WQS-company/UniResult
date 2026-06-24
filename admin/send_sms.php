<?php
// /admin/send_sms.php
// Dispatch custom bulk SMS notifications to students

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Staff/Result Officer Access

try {
    $faculties = $pdo->query("SELECT * FROM faculties ORDER BY faculty_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $departments = $pdo->query("SELECT * FROM departments ORDER BY department_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $students = $pdo->query("SELECT id, matric_no, fullname FROM students WHERE status = 'active' ORDER BY fullname ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "Dispatch Bulk SMS";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-paper-plane me-2"></i>Send Custom Bulk SMS</h3>
            <p class="text-muted mb-0">Select criteria, compose custom notifications, and dispatch SMS alerts directly to student mobile phone contacts.</p>
        </div>
    </div>

    <div class="row g-4">
        <!-- Compose Panel -->
        <div class="col-lg-7">
            <div class="card fud-card fud-card-header-gradient border-0 shadow-sm">
                <h5 class="fw-bold mb-4" style="color: var(--fud-green);"><i class="fa-solid fa-pen-fancy me-2"></i>Compose SMS Notification</h5>
                
                <form id="fetchTargetsForm" action="../ajax/sms_handler.php" method="POST">
                    <input type="hidden" name="action" value="get_target_students">
                    
                    <div class="row mb-3 g-3">
                        <div class="col-md-6">
                            <label for="faculty" class="form-label fw-semibold small">Filter Faculty</label>
                            <select class="form-select form-control-fud" id="faculty" name="faculty_id">
                                <option value="0">-- All Faculties --</option>
                                <?php foreach ($faculties as $f): ?>
                                    <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['faculty_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="dept" class="form-label fw-semibold small">Filter Department</label>
                            <select class="form-select form-control-fud" id="dept" name="department_id">
                                <option value="0">-- All Departments --</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['department_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3 g-3">
                        <div class="col-md-6">
                            <label for="level" class="form-label fw-semibold small">Academic Level</label>
                            <select class="form-select form-control-fud" id="level" name="level">
                                <option value="0">-- All Levels --</option>
                                <?php for($i=100; $i<=500; $i+=100): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?> Level</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="student" class="form-label fw-semibold small">Or Choose Specific Student</label>
                            <select class="form-select form-control-fud" id="student" name="student_id">
                                <option value="0">-- Single Student --</option>
                                <?php foreach ($students as $s): ?>
                                    <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['fullname'] . ' (' . $s['matric_no'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- SMS text-box with character counter -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="message" class="form-label fw-semibold small mb-0">Message Body</label>
                            <span class="badge bg-light text-dark border fw-normal" id="charCounter" style="font-size: 0.75rem;">0 / 160 Characters (1 Page)</span>
                        </div>
                        <textarea class="form-control form-control-fud" id="message" name="message" rows="5" placeholder="Dear Student, ..." required></textarea>
                        <div class="form-text">Note: Standard SMS limits to 160 characters. Messages exceeding this will consume multiple pages/credits.</div>
                    </div>

                    <button type="submit" class="btn btn-fud-primary py-2.5 px-4"><i class="fa-solid fa-bullhorn me-2"></i>Initiate Bulk Send</button>
                </form>
            </div>
        </div>

        <!-- Processing Monitor Panel -->
        <div class="col-lg-5">
            <div id="smsQueueCard" class="card fud-card fud-card-header-gold border-0 shadow-sm h-100 d-none">
                <h5 class="fw-bold mb-3" style="color: var(--fud-gold);"><i class="fa-solid fa-spinner fa-spin me-2"></i>SMS Queue Dispatcher</h5>
                
                <div class="progress mb-3" style="height: 18px; border-radius: var(--border-radius-sm);">
                    <div id="queueProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-warning text-dark" role="progressbar" style="width: 0%;">0%</div>
                </div>

                <label class="fw-semibold small mb-1">Dispatch Logs:</label>
                <div id="queueProgressLog" class="p-3 bg-dark text-light font-monospace rounded-3 border" style="max-height: 250px; overflow-y: auto; font-size: 0.8rem; line-height: 1.5;"></div>
            </div>

            <!-- Place-holder card when queue is idle -->
            <div id="smsQueuePlaceholder" class="card fud-card border-0 shadow-sm h-100 text-center py-5 d-flex align-items-center justify-content-center text-muted">
                <i class="bi bi-send-check text-muted mb-3" style="font-size: 3rem;"></i>
                <p class="mb-0">Select your parameters and compose a message to launch the live dispatch monitor.</p>
            </div>
        </div>
    </div>
</div>

<?php
$page_scripts = "
<script>
$(document).ready(function() {
    // Real-time character counter
    $('#message').on('input', function() {
        var len = $(this).val().length;
        var pages = Math.ceil(len / 160) || 1;
        $('#charCounter').text(len + ' / ' + (pages * 160) + ' Characters (' + pages + ' Page' + (pages > 1 ? 's' : '') + ')');
    });

    // Intercept target fetch and process queue
    setupAjaxForm('#fetchTargetsForm', function(res) {
        if (res.success) {
            var targetStudents = res.students;
            
            if (targetStudents.length === 0) {
                showNotification('No active students found matching filters.', 'warning');
                return;
            }

            var msg = $('#message').val().trim();
            if (empty(msg)) {
                showNotification('Please enter a message body.', 'error');
                return;
            }

            if (confirm('Verify: Dispatch composed message to ' + targetStudents.length + ' students?')) {
                launchSMSQueue(targetStudents, msg);
            }
        } else {
            showNotification(res.message, 'error');
        }
    });

    function launchSMSQueue(studentsList, msgText) {
        $('#smsQueuePlaceholder').addClass('d-none');
        $('#smsQueueCard').removeClass('d-none');
        
        // Disable compose forms
        $('#fetchTargetsForm find(\"input, select, textarea, button\")').prop('disabled', true);
        
        var logBox = $('#queueProgressLog');
        var bar = $('#queueProgressBar');
        
        logBox.html('Spooling records... Compiled ' + studentsList.length + ' recipient(s).<br>');
        bar.css('width', '0%').text('0%');

        var total = studentsList.length;
        var index = 0;
        var sentCount = 0;
        var failCount = 0;

        function runNext() {
            if (index >= total) {
                logBox.append('<br><span class=\"text-success font-weight-bold\">[COMPLETE] Dispatch sequence terminated. Sent: ' + sentCount + ', Failed: ' + failCount + '</span>');
                showNotification('Bulk custom SMS completed.', 'success');
                $('#fetchTargetsForm find(\"input, select, textarea, button\")').prop('disabled', false);
                return;
            }

            var item = studentsList[index];
            logBox.append('Sending to ' + item.fullname + ' (' + item.phone + ')... ');
            logBox.scrollTop(logBox[0].scrollHeight);

            $.ajax({
                url: '../ajax/sms_handler.php',
                type: 'POST',
                data: {
                    action: 'send_individual_custom_sms',
                    student_id: item.id,
                    message: msgText
                },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        sentCount++;
                        logBox.append('<span class=\"text-success\">[SENT] ID: ' + res.message_id + '</span><br>');
                    } else {
                        failCount++;
                        logBox.append('<span class=\"text-danger\">[FAILED] ' + res.message + '</span><br>');
                    }
                    index++;
                    var pct = Math.round((index / total) * 100);
                    bar.css('width', pct + '%').text(pct + '%');
                    runNext();
                },
                error: function() {
                    failCount++;
                    logBox.append('<span class=\"text-danger\">[SERVER ERROR] Handshake fail</span><br>');
                    index++;
                    var pct = Math.round((index / total) * 100);
                    bar.css('width', pct + '%').text(pct + '%');
                    runNext();
                }
            });
        }

        // Start loop
        runNext();
    }

    function empty(v) {
        return (v === '' || v === null || v === undefined);
    }
});
</script>
";

require_once '../includes/footer.php';
?>
