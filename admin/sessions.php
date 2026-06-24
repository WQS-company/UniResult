<?php
// /admin/sessions.php
// Super Admin Session management portal

require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin(); // Super Admin Access Only

require_once '../includes/db.php';
try {
    $stmt = $pdo->query("SELECT * FROM sessions ORDER BY session_name DESC");
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database access issue: " . $e->getMessage());
}

$page_title = "Manage Sessions";
require_once '../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="row mb-4 align-items-center justify-content-between">
        <div class="col-md-6">
            <h3 class="fw-bold mb-1" style="color: var(--fud-green);"><i class="fa-solid fa-calendar-check me-2"></i>Academic Sessions</h3>
            <p class="text-muted mb-0">Add, edit, and configure academic years/sessions (e.g., 2024/2025).</p>
        </div>
        <div class="col-md-auto mt-3 mt-md-0">
            <button class="btn btn-fud-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#addSessionModal">
                <i class="fa-solid fa-plus"></i> Add New Session
            </button>
        </div>
    </div>

    <!-- Sessions Table Card -->
    <div class="card fud-card border-0 shadow-sm">
        <div class="fud-table-container">
            <table class="fud-table table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 15%;">ID</th>
                        <th style="width: 65%;">Session Name</th>
                        <th style="width: 20%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sessions)): ?>
                        <tr>
                            <td colspan="3" class="text-center py-4 text-muted">No academic sessions registered.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sessions as $sess): ?>
                            <tr id="session-row-<?php echo $sess['id']; ?>">
                                <td><?php echo $sess['id']; ?></td>
                                <td class="fw-semibold text-dark"><?php echo htmlspecialchars($sess['session_name']); ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-primary me-2 edit-session-btn" 
                                            data-id="<?php echo $sess['id']; ?>" 
                                            data-name="<?php echo htmlspecialchars($sess['session_name']); ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editSessionModal">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSession(<?php echo $sess['id']; ?>, '<?php echo addslashes($sess['session_name']); ?>')">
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

<!-- Add Session Modal -->
<div class="modal fade" id="addSessionModal" tabindex="-1" aria-labelledby="addSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-green-light);">
                <h5 class="modal-title fw-bold text-success" id="addSessionModalLabel"><i class="fa-solid fa-plus me-2"></i>Create Academic Session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addSessionForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="add_session">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="session_name" class="form-label fw-semibold">Session Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="session_name" name="session_name" placeholder="e.g. 2024/2025" required>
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

<!-- Edit Session Modal -->
<div class="modal fade" id="editSessionModal" tabindex="-1" aria-labelledby="editSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--border-radius-md);">
            <div class="modal-header border-bottom py-3" style="background-color: var(--fud-gold-light);">
                <h5 class="modal-title fw-bold text-dark" id="editSessionModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Modify Session</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editSessionForm" action="../ajax/parameter_handler.php" method="POST">
                <input type="hidden" name="action" value="edit_session">
                <input type="hidden" id="edit_sess_id" name="id" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_session_name" class="form-label fw-semibold">Session Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-fud" id="edit_session_name" name="session_name" required>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-fud-secondary">Update Session</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$page_scripts = "
<script>
$(document).ready(function() {
    setupAjaxForm('#addSessionForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#addSessionModal').modal('hide');
            setTimeout(function() { window.location.reload(); }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });

    $('.edit-session-btn').on('click', function() {
        $('#edit_sess_id').val($(this).data('id'));
        $('#edit_session_name').val($(this).data('name'));
    });

    setupAjaxForm('#editSessionForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            $('#editSessionModal').modal('hide');
            setTimeout(function() { window.location.reload(); }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });
});

function deleteSession(id, name) {
    if (confirm('Are you sure you want to delete session \"' + name + '\"?')) {
        $.ajax({
            url: '../ajax/parameter_handler.php',
            type: 'POST',
            data: { action: 'delete_session', id: id },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    showNotification(res.message, 'success');
                    $('#session-row-' + id).fadeOut(500, function() { $(this).remove(); });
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
