<?php
// /admin/departments.php
// Super Admin Department management portal

require_once '../includes/config.php';
require_once '../includes/auth.php';
requireStaff(); // All Staff (Admin and Result Officers) can manage departments

require_once '../includes/db.php';
try {
    // Fetch all departments with their parent faculty names
    $stmt = $pdo->query("
        SELECT d.*, f.faculty_name 
        FROM departments d 
        LEFT JOIN faculties f ON d.faculty_id = f.id 
        ORDER BY d.id DESC
    ");
    $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch faculties list for dropdown selectors
    $stmt_fac = $pdo->query("SELECT * FROM faculties ORDER BY faculty_name ASC");
    $faculties = $stmt_fac->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "Manage Departments";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center justify-content-between">
        <div class="col-md-6">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-network-wired me-2"></i>Departments</h3>
            <p class="text-muted mb-0">Create, edit, and manage departments and assign them to respective faculties.</p>
        </div>
        <div class="col-md-auto mt-3 mt-md-0">
            <button class="btn btn-fud-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addDeptModal">
                <i class="fa-solid fa-plus"></i> Add New Department
            </button>
        </div>
    </div>

    <!-- Departments Table Card -->
    <div class="card fud-card border-0 shadow-sm">
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 10%;">ID</th>
                        <th style="width: 45%;">Department Name</th>
                        <th style="width: 25%;">Faculty</th>
                        <th style="width: 20%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($departments)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">No departments registered. Add one using the button above.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($departments as $dept): ?>
                            <tr id="dept-row-<?php echo $dept['id']; ?>">
                                <td><?php echo $dept['id']; ?></td>
                                <td class="fw-semibold text-dark"><?php echo htmlspecialchars($dept['department_name']); ?></td>
                                <td>
                                    <span class="badge badge-status badge-status-info">
                                        <i class="fa-solid fa-building-columns text-primary me-1"></i>
                                        <?php echo htmlspecialchars($dept['faculty_name'] ?? 'Unassigned'); ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary me-2 edit-dept-btn" 
                                            data-id="<?php echo $dept['id']; ?>" 
                                            data-name="<?php echo htmlspecialchars($dept['department_name']); ?>"
                                            data-faculty="<?php echo $dept['faculty_id']; ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editDeptModal">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteDepartment(<?php echo $dept['id']; ?>, '<?php echo addslashes($dept['department_name']); ?>')">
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
MODALS FOR CRUD OPERATIONS
========================================== -->

<!-- Add Department Modal -->
<div class="modal fade" id="addDeptModal" tabindex="-1" aria-labelledby="addDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-green-light);">
                <h5 class="modal-title fw-bold text-success" id="addDeptModalLabel"><i class="fa-solid fa-plus me-2"></i>Create Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addDeptForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="add_department">
                <div class="modal-body p-4">
                    
                    <div class="mb-3">
                        <label for="faculty_id" class="form-label fw-semibold">Faculty Allocation <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud" id="faculty_id" name="faculty_id" required>
                            <option value="" disabled selected>-- Select Faculty --</option>
                            <?php foreach ($faculties as $f): ?>
                                <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['faculty_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="department_name" class="form-label fw-semibold">Department Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="department_name" name="department_name" placeholder="e.g. Computer Science" required>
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

<!-- Edit Department Modal -->
<div class="modal fade" id="editDeptModal" tabindex="-1" aria-labelledby="editDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-gold-light);">
                <h5 class="modal-title fw-bold text-dark" id="editDeptModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Modify Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editDeptForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="edit_department">
                <input type="hidden" id="edit_dept_id" name="id" value="">
                <div class="modal-body p-4">
                    
                    <div class="mb-3">
                        <label for="edit_faculty_id" class="form-label fw-semibold">Faculty Allocation <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud" id="edit_faculty_id" name="faculty_id" required>
                            <?php foreach ($faculties as $f): ?>
                                <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['faculty_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit_department_name" class="form-label fw-semibold">Department Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="edit_department_name" name="department_name" required>
                    </div>

                </div>
                <div class="modal-footer border-top p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-fud-secondary">Update Department</button>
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
    // Add Department
    setupAjaxForm('#addDeptForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#addDeptModal').modal('hide');
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });

    // Populate Edit Modal
    $('.edit-dept-btn').on('click', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        var faculty = $(this).data('faculty');
        
        $('#edit_dept_id').val(id);
        $('#edit_department_name').val(name);
        $('#edit_faculty_id').val(faculty);
    });

    // Edit Department
    setupAjaxForm('#editDeptForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#editDeptModal').modal('hide');
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });
});

// Delete Department
function deleteDepartment(id, name) {
    if (confirm('Are you sure you want to delete the department \"' + name + '\"?\\nWarning: This will delete student profile mappings mapped to this department.')) {
        $.ajax({
            url: '../ajax/parameter_handler.php',
            type: 'POST',
            data: { action: 'delete_department', id: id },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    showNotification(res.message, 'success');
                    $('#dept-row-' + id).fadeOut(500, function() {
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
