<?php
// /admin/manage_results.php
// View, filter, edit, and delete result entries

require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireStaff(); // Staff/Result Officer Access

// 1. Get Filters from request
$search_matric = isset($_GET['search_matric']) ? strtoupper(trim($_GET['search_matric'])) : '';
$search_course = isset($_GET['search_course']) ? strtoupper(trim($_GET['search_course'])) : '';
$session_filter = isset($_GET['session']) ? trim($_GET['session']) : '';
$semester_filter = isset($_GET['semester']) ? trim($_GET['semester']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$faculty_filter = isset($_GET['faculty_id']) ? intval($_GET['faculty_id']) : 0;
$department_filter = isset($_GET['department_id']) ? intval($_GET['department_id']) : 0;

// 2. Fetch parameters for dropdowns
try {
    $sessions = $pdo->query("SELECT * FROM sessions ORDER BY session_name DESC")->fetchAll(PDO::FETCH_ASSOC);
    $semesters = $pdo->query("SELECT * FROM semesters ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $faculties = $pdo->query("SELECT * FROM faculties ORDER BY faculty_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $departments = $pdo->query("SELECT * FROM departments ORDER BY department_name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

// 3. Assemble query for results list
$query = "
    SELECT r.*, s.matric_no, s.fullname 
    FROM results r
    LEFT JOIN students s ON r.student_id = s.id
    WHERE 1=1
";
$params = [];

if (!empty($search_matric)) {
    $query .= " AND s.matric_no LIKE ?";
    array_push($params, "%$search_matric%");
}

if (!empty($search_course)) {
    $query .= " AND r.course_code LIKE ?";
    array_push($params, "%$search_course%");
}

if (!empty($session_filter)) {
    $query .= " AND r.session = ?";
    array_push($params, $session_filter);
}

if (!empty($semester_filter)) {
    $query .= " AND r.semester = ?";
    array_push($params, $semester_filter);
}

if (!empty($status_filter)) {
    $query .= " AND r.status = ?";
    array_push($params, $status_filter);
}

if (!empty($faculty_filter)) {
    $query .= " AND s.faculty_id = ?";
    array_push($params, $faculty_filter);
}

if (!empty($department_filter)) {
    $query .= " AND s.department_id = ?";
    array_push($params, $department_filter);
}

$query .= " ORDER BY r.id DESC LIMIT 100"; // Cap at 100 for performance with pagination filters

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Query Error: " . $e->getMessage());
}

$page_title = "Manage Results";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center">
        <div class="col">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-list-check me-2"></i>Manage Results</h3>
            <p class="text-muted mb-0">Browse through drafts or published results, make corrections, and manage academic registers.</p>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card fud-card border-0 shadow-sm mb-4">
        <form method="GET" action="manage_results.php" class="row g-3">
            <div class="col-lg-2 col-md-4 col-sm-6">
                <label for="search_matric" class="form-label fw-semibold small">Matric Number</label>
                <input type="text" class="form-control form-control-fud" id="search_matric" name="search_matric" value="<?php echo htmlspecialchars($search_matric); ?>" placeholder="e.g. FUD/CSC/21/1001">
            </div>

            <div class="col-lg-2 col-md-4 col-sm-6">
                <label for="search_course" class="form-label fw-semibold small">Course Code</label>
                <input type="text" class="form-control form-control-fud" id="search_course" name="search_course" value="<?php echo htmlspecialchars($search_course); ?>" placeholder="e.g. CSC411">
            </div>

            <div class="col-lg-2 col-md-4">
                <label for="session" class="form-label fw-semibold small">Session</label>
                <select class="form-select form-control-fud" id="session" name="session" onchange="this.form.submit()">
                    <option value="">-- All Sessions --</option>
                    <?php foreach ($sessions as $s): ?>
                        <option value="<?php echo htmlspecialchars($s['session_name']); ?>" <?php echo ($session_filter === $s['session_name']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['session_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2 col-md-6">
                <label for="semester" class="form-label fw-semibold small">Semester</label>
                <select class="form-select form-control-fud" id="semester" name="semester" onchange="this.form.submit()">
                    <option value="">-- All Semesters --</option>
                    <?php foreach ($semesters as $sem): ?>
                        <option value="<?php echo htmlspecialchars($sem['semester_name']); ?>" <?php echo ($semester_filter === $sem['semester_name']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sem['semester_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-lg-2 col-md-6">
                <label for="faculty_id" class="form-label fw-semibold small">Faculty</label>
                <select class="form-select form-control-fud" id="faculty_id" name="faculty_id" onchange="this.form.submit()">
                    <option value="0">-- All Faculties --</option>
                    <?php foreach ($faculties as $fac): ?>
                        <option value="<?php echo $fac['id']; ?>" <?php echo ($faculty_filter === $fac['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($fac['faculty_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2 col-md-6">
                <label for="department_id" class="form-label fw-semibold small">Department</label>
                <select class="form-select form-control-fud" id="department_id" name="department_id" onchange="this.form.submit()">
                    <option value="0">-- All Departments --</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo ($department_filter === $dept['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dept['department_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-2 col-md-4 mt-3">
                <label for="status" class="form-label fw-semibold small">Status</label>
                <select class="form-select form-control-fud" id="status" name="status" onchange="this.form.submit()">
                    <option value="">-- All --</option>
                    <option value="draft" <?php echo ($status_filter === 'draft') ? 'selected' : ''; ?>>Draft</option>
                    <option value="published" <?php echo ($status_filter === 'published') ? 'selected' : ''; ?>>Published</option>
                </select>
            </div>

            <div class="col-lg-1 col-md-2 mt-3 d-flex align-items-end justify-content-end">
                <a href="manage_results.php" class="btn btn-outline-secondary w-100 py-2" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Results Table Card -->
    <div class="card fud-card border-0 shadow-sm">
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 15%;">Matric No</th>
                        <th style="width: 20%;">Student Name</th>
                        <th style="width: 12%;">Course Code</th>
                        <th style="width: 20%;">Course Title</th>
                        <th style="width: 8%;">Unit</th>
                        <th style="width: 8%;">Score</th>
                        <th style="width: 8%;">Grade</th>
                        <th style="width: 10%;">Status</th>
                        <th style="width: 8%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No result records found matching filter criteria.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($results as $res): ?>
                            <tr id="result-row-<?php echo $res['id']; ?>">
                                <td class="fw-semibold text-success"><?php echo htmlspecialchars($res['matric_no']); ?></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($res['fullname']); ?></td>
                                <td><span class="badge bg-light text-dark border font-monospace"><?php echo htmlspecialchars($res['course_code']); ?></span></td>
                                <td class="text-truncate" style="max-width: 150px;" title="<?php echo htmlspecialchars($res['course_title']); ?>"><?php echo htmlspecialchars($res['course_title']); ?></td>
                                <td><?php echo $res['credit_unit']; ?></td>
                                <td class="fw-semibold"><?php echo $res['score']; ?></td>
                                <td><span class="badge bg-success px-2.5"><?php echo $res['grade']; ?></span></td>
                                <td>
                                    <?php if ($res['status'] === 'draft'): ?>
                                        <span class="badge badge-status badge-status-warning">Draft</span>
                                    <?php else: ?>
                                        <span class="badge badge-status badge-status-success">Published</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end border shadow-sm">
                                            <li>
                                                <button class="dropdown-item edit-result-btn" 
                                                        data-id="<?php echo $res['id']; ?>"
                                                        data-code="<?php echo htmlspecialchars($res['course_code']); ?>"
                                                        data-title="<?php echo htmlspecialchars($res['course_title']); ?>"
                                                        data-unit="<?php echo $res['credit_unit']; ?>"
                                                        data-score="<?php echo $res['score']; ?>"
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editResultModal">
                                                    <i class="bi bi-pencil-square me-2 text-primary"></i> Edit Entry
                                                </button>
                                            </li>
                                            <li>
                                                <button class="dropdown-item text-danger" onclick="deleteResult(<?php echo $res['id']; ?>)">
                                                    <i class="bi bi-trash-fill me-2 text-danger"></i> Delete Entry
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==========================================
EDIT RESULT ENTRY MODAL
========================================== -->
<div class="modal fade" id="editResultModal" tabindex="-1" aria-labelledby="editResultModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-gold-light);">
                <h5 class="modal-title fw-bold text-dark" id="editResultModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Modify Grade Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editResultForm" action="../ajax/result_handler.php" method="POST">
                <input type="hidden" name="action" value="edit_result">
                <input type="hidden" id="edit_result_id" name="id" value="">
                <div class="modal-body p-4 row g-3">
                    
                    <div class="col-md-6">
                        <label for="edit_course_code" class="form-label fw-semibold">Course Code</label>
                        <input type="text" class="form-control form-control-fud" id="edit_course_code" name="course_code" required>
                    </div>

                    <div class="col-md-6">
                        <label for="edit_credit_unit" class="form-label fw-semibold">Credit Unit</label>
                        <input type="number" class="form-control form-control-fud" id="edit_credit_unit" name="credit_unit" min="1" max="6" required>
                    </div>

                    <div class="col-12">
                        <label for="edit_course_title" class="form-label fw-semibold">Course Title</label>
                        <input type="text" class="form-control form-control-fud" id="edit_course_title" name="course_title" required>
                    </div>

                    <div class="col-12">
                        <label for="edit_score" class="form-label fw-semibold">Total Raw Score (0 - 100)</label>
                        <input type="number" class="form-control form-control-fud" id="edit_score" name="score" min="0" max="100" required>
                    </div>

                </div>
                <div class="modal-footer border-top p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-fud-secondary">Save Corrections</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$page_scripts = "
<script>
$(document).ready(function() {
    // Populate Edit Modal
    $('.edit-result-btn').on('click', function() {
        $('#edit_result_id').val($(this).data('id'));
        $('#edit_course_code').val($(this).data('code'));
        $('#edit_course_title').val($(this).data('title'));
        $('#edit_credit_unit').val($(this).data('unit'));
        $('#edit_score').val($(this).data('score'));
    });

    // Save Edit Form
    setupAjaxForm('#editResultForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#editResultModal').modal('hide');
            setTimeout(function() { window.location.reload(); }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });
});

// Delete result row
function deleteResult(id) {
    if (confirm('Are you sure you want to permanently delete this result entry?')) {
        $.ajax({
            url: '../ajax/result_handler.php',
            type: 'POST',
            data: { action: 'delete_result', id: id },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    showNotification(res.message, 'success');
                    $('#result-row-' + id).fadeOut(500, function() { $(this).remove(); });
                } else {
                    showNotification(res.message, 'error');
                }
            },
            error: function() { showNotification('Database delete communication issue.', 'error'); }
        });
    }
}
</script>
";

require_once '../includes/footer.php';
?>
