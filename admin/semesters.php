<?php
// /admin/semesters.php
// Super Admin Semester management portal

require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin(); // Super Admin Access Only

require_once '../includes/db.php';
try {
    $stmt = $pdo->query("SELECT * FROM semesters ORDER BY id ASC");
    $semesters = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "Manage Semesters";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center justify-content-between">
        <div class="col-md-6">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-hourglass-half me-2"></i>Semesters</h3>
            <p class="text-muted mb-0">Create, edit, and configure academic semesters (e.g., First Semester).</p>
        </div>
        <div class="col-md-auto mt-3 mt-md-0">
            <button class="btn btn-fud-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addSemesterModal">
                <i class="fa-solid fa-plus"></i> Add New Semester
            </button>
        </div>
    </div>

    <!-- Semesters Table Card -->
    <div class="card fud-card border-0 shadow-sm">
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 15%;">ID</th>
                        <th style="width: 65%;">Semester Name</th>
                        <th style="width: 20%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($semesters)): ?>
                        <tr>
                            <td colspan="3" class="text-center py-4 text-muted">No semesters registered.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($semesters as $sem): ?>
                            <tr id="semester-row-<?php echo $sem['id']; ?>">
                                <td><?php echo $sem['id']; ?></td>
                                <td class="fw-semibold text-dark"><?php echo htmlspecialchars($sem['semester_name']); ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary me-2 edit-semester-btn" 
                                            data-id="<?php echo $sem['id']; ?>" 
                                            data-name="<?php echo htmlspecialchars($sem['semester_name']); ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editSemesterModal">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSemester(<?php echo $sem['id']; ?>, '<?php echo addslashes($sem['semester_name']); ?>')">
                                        <i class="fa-solid fa-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Semester Modal -->
<div class="modal fade" id="addSemesterModal" tabindex="-1" aria-labelledby="addSemesterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-green-light);">
                <h5 class="modal-title fw-bold text-success" id="addSemesterModalLabel"><i class="fa-solid fa-plus me-2"></i>Create Semester</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addSemesterForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="add_semester">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="semester_name" class="form-label fw-semibold">Semester Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="semester_name" name="semester_name" placeholder="e.g. First Semester" required>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-fud-primary">Save changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Semester Modal -->
<div class="modal fade" id="editSemesterModal" tabindex="-1" aria-labelledby="editSemesterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-gold-light);">
                <h5 class="modal-title fw-bold text-dark" id="editSemesterModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Modify Semester</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editSemesterForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="edit_semester">
                <input type="hidden" id="edit_sem_id" name="id" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_semester_name" class="form-label fw-semibold">Semester Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="edit_semester_name" name="semester_name" required>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-fud-secondary">Update Semester</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$page_scripts = "
<script>
$(document).ready(function() {
    setupAjaxForm('#addSemesterForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#addSemesterModal').modal('hide');
            setTimeout(function() { window.location.reload(); }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });

    $('.edit-semester-btn').on('click', function() {
        $('#edit_sem_id').val($(this).data('id'));
        $('#edit_semester_name').val($(this).data('name'));
    });

    setupAjaxForm('#editSemesterForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#editSemesterModal').modal('hide');
            setTimeout(function() { window.location.reload(); }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });
});

function deleteSemester(id, name) {
    if (confirm('Are you sure you want to delete semester \"' + name + '\"?')) {
        $.ajax({
            url: '../ajax/parameter_handler.php',
            type: 'POST',
            data: { action: 'delete_semester', id: id },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    showNotification(res.message, 'success');
                    $('#semester-row-' + id).fadeOut(500, function() { $(this).remove(); });
                } else {
                    showNotification(res.message, 'error');
                }
            },
            error: function() { showNotification('Connection error.', 'error'); }
        });
    }
}
</script>
";

require_once '../includes/footer.php';
?>
