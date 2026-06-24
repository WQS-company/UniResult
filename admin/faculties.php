<?php
// /admin/faculties.php
// Super Admin Faculty management portal

require_once '../includes/config.php';
require_once '../includes/auth.php';
requireStaff(); // All Staff (Admin and Result Officers) can manage faculties

// Fetch all faculties
require_once '../includes/db.php';
try {
    $stmt = $pdo->query("SELECT * FROM faculties ORDER BY id DESC");
    $faculties = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "Manage Faculties";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center justify-content-between">
        <div class="col-md-6">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-university me-2"></i>Faculties</h3>
            <p class="text-muted mb-0">Add, edit, and configure academic faculties of Federal University Dutse.</p>
        </div>
        <div class="col-md-auto mt-3 mt-md-0">
            <button class="btn btn-fud-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addFacultyModal">
                <i class="fa-solid fa-plus"></i> Add New Faculty
            </button>
        </div>
    </div>

    <!-- Faculties Table Card -->
    <div class="card fud-card border-0 shadow-sm">
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 10%;">ID</th>
                        <th style="width: 70%;">Faculty Name</th>
                        <th style="width: 20%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($faculties)): ?>
                        <tr>
                            <td colspan="3" class="text-center py-4 text-muted">No faculties registered in the system.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($faculties as $fac): ?>
                            <tr id="faculty-row-<?php echo $fac['id']; ?>">
                                <td><?php echo $fac['id']; ?></td>
                                <td class="fw-semibold text-success faculty-name-text"><?php echo htmlspecialchars($fac['faculty_name']); ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary me-2 edit-faculty-btn" 
                                            data-id="<?php echo $fac['id']; ?>" 
                                            data-name="<?php echo htmlspecialchars($fac['faculty_name']); ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editFacultyModal">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteFaculty(<?php echo $fac['id']; ?>, '<?php echo addslashes($fac['faculty_name']); ?>')">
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

<!-- ==========================================
MODALS FOR OPERATIONS
========================================== -->

<!-- Add Faculty Modal -->
<div class="modal fade" id="addFacultyModal" tabindex="-1" aria-labelledby="addFacultyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-green-light);">
                <h5 class="modal-title fw-bold text-success" id="addFacultyModalLabel"><i class="fa-solid fa-plus me-2"></i>Create Faculty</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addFacultyForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="add_faculty">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="faculty_name" class="form-label fw-semibold">Faculty Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="faculty_name" name="faculty_name" placeholder="e.g. Faculty of Computing" required>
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

<!-- Edit Faculty Modal -->
<div class="modal fade" id="editFacultyModal" tabindex="-1" aria-labelledby="editFacultyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-gold-light);">
                <h5 class="modal-title fw-bold text-dark" id="editFacultyModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Modify Faculty</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editFacultyForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="edit_faculty">
                <input type="hidden" id="edit_faculty_id" name="id" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_faculty_name" class="form-label fw-semibold">Faculty Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="edit_faculty_name" name="faculty_name" required>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-fud-secondary">Update Faculty</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Dynamic JAVASCRIPT Hook
$page_scripts = "
<script>
$(document).ready(function() {
    // Add Faculty Form Submission
    setupAjaxForm('#addFacultyForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#addFacultyModal').modal('hide');
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });

    // Populate Edit Modal
    $('.edit-faculty-btn').on('click', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        $('#edit_faculty_id').val(id);
        $('#edit_faculty_name').val(name);
    });

    // Edit Faculty Form Submission
    setupAjaxForm('#editFacultyForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#editFacultyModal').modal('hide');
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });
});

// Delete handler
function deleteFaculty(id, name) {
    if (confirm('Are you absolutely sure you want to delete \"' + name + '\"?\\nWarning: This will permanently delete all departments and student allocations belonging to this faculty.')) {
        $.ajax({
            url: '../ajax/parameter_handler.php',
            type: 'POST',
            data: { action: 'delete_faculty', id: id },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    showNotification(res.message, 'success');
                    $('#faculty-row-' + id).fadeOut(500, function() {
                        $(this).remove();
                    });
                } else {
                    showNotification(res.message, 'error');
                }
            },
            error: function() {
                showNotification('Connection error during deletion.', 'error');
            }
        });
    }
}
</script>
";

require_once '../includes/footer.php';
?>
