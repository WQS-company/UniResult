<?php
// /admin/users.php
// Super Admin Staff User management portal

require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin(); // Super Admin Access Only

require_once '../includes/db.php';
try {
    $stmt = $pdo->query("SELECT id, fullname, email, role, created_at FROM users ORDER BY id DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "Manage Portal Users";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center justify-content-between">
        <div class="col-md-6">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-user-gear me-2"></i>Portal Users</h3>
            <p class="text-muted mb-0">Add, edit, and configure system access permissions for administrative staff and result officers.</p>
        </div>
        <div class="col-md-auto mt-3 mt-md-0">
            <button class="btn btn-fud-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fa-solid fa-user-plus"></i> Register Staff Member
            </button>
        </div>
    </div>

    <!-- Staff Users Table Card -->
    <div class="card fud-card border-0 shadow-sm">
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 10%;">ID</th>
                        <th style="width: 30%;">Full Name</th>
                        <th style="width: 30%;">Email Address</th>
                        <th style="width: 15%;">Role</th>
                        <th style="width: 15%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr id="user-row-<?php echo $user['id']; ?>">
                            <td><?php echo $user['id']; ?></td>
                            <td class="fw-bold"><?php echo htmlspecialchars($user['fullname']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td>
                                <?php if ($user['role'] === 'Super Admin'): ?>
                                    <span class="badge badge-status badge-status-success"><i class="fa-solid fa-shield-halved me-1"></i>Super Admin</span>
                                <?php else: ?>
                                    <span class="badge badge-status badge-status-warning"><i class="fa-solid fa-pen-nib me-1"></i>Result Officer</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary me-2 edit-user-btn" 
                                        data-id="<?php echo $user['id']; ?>" 
                                        data-name="<?php echo htmlspecialchars($user['fullname']); ?>"
                                        data-email="<?php echo htmlspecialchars($user['email']); ?>"
                                        data-role="<?php echo htmlspecialchars($user['role']); ?>"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editUserModal">
                                    <i class="fa-solid fa-user-pen"></i> Edit
                                </button>
                                <?php if ($user['id'] !== (int)$_SESSION['user_id']): ?>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['fullname']); ?>')">
                                        <i class="fa-solid fa-user-xmark"></i> Delete
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted small">Active User</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==========================================
MODALS FOR OPERATIONS
========================================== -->

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-green-light);">
                <h5 class="modal-title fw-bold text-success" id="addUserModalLabel"><i class="fa-solid fa-user-plus me-2"></i>Register Staff User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addUserForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="add_user">
                <div class="modal-body p-4">
                    
                    <div class="mb-3">
                        <label for="fullname" class="form-label fw-semibold">Staff Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="fullname" name="fullname" placeholder="e.g. Abdullahi Bello" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control form-control-fud" id="email" name="email" placeholder="e.g. bellom@fud.edu.ng" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Default Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control form-control-fud" id="password" name="password" placeholder="Minimum 6 characters" required>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label fw-semibold">System Authorization Role <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud" id="role" name="role" required>
                            <option value="Result Officer">Result Officer (Access to Results & SMS logs)</option>
                            <option value="Super Admin">Super Admin (Access to System settings & Parameters)</option>
                        </select>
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

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-gold-light);">
                <h5 class="modal-title fw-bold text-dark" id="editUserModalLabel"><i class="fa-solid fa-user-pen me-2"></i>Modify Staff User Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editUserForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" id="edit_user_id" name="id" value="">
                <div class="modal-body p-4">
                    
                    <div class="mb-3">
                        <label for="edit_fullname" class="form-label fw-semibold">Staff Full Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="edit_fullname" name="fullname" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control form-control-fud" id="edit_email" name="email" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit_password" class="form-label fw-semibold">New Password (Optional)</label>
                        <input type="password" class="form-control form-control-fud" id="edit_password" name="password" placeholder="Leave empty to keep existing password">
                    </div>

                    <div class="mb-3">
                        <label for="edit_role" class="form-label fw-semibold">System Authorization Role <span class="text-danger">*</span></label>
                        <select class="form-select form-control-fud" id="edit_role" name="role" required>
                            <option value="Result Officer">Result Officer</option>
                            <option value="Super Admin">Super Admin</option>
                        </select>
                    </div>

                </div>
                <div class="modal-footer border-top p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-fud-secondary">Update User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$page_scripts = "
<script>
$(document).ready(function() {
    setupAjaxForm('#addUserForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#addUserModal').modal('hide');
            setTimeout(function() { window.location.reload(); }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });

    $('.edit-user-btn').on('click', function() {
        $('#edit_user_id').val($(this).data('id'));
        $('#edit_fullname').val($(this).data('name'));
        $('#edit_email').val($(this).data('email'));
        $('#edit_role').val($(this).data('role'));
        $('#edit_password').val('');
    });

    setupAjaxForm('#editUserForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#editUserModal').modal('hide');
            setTimeout(function() { window.location.reload(); }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });
});

function deleteUser(id, name) {
    if (confirm('Are you sure you want to delete staff account for \"' + name + '\"?')) {
        $.ajax({
            url: '../ajax/parameter_handler.php',
            type: 'POST',
            data: { action: 'delete_user', id: id },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    showNotification(res.message, 'success');
                    $('#user-row-' + id).fadeOut(500, function() { $(this).remove(); });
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
