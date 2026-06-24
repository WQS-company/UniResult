<?php
// /student/change_password.php
// Force student to change default password on first login, or manage credentials later

require_once '../includes/config.php';
require_once '../includes/auth.php';

// Enforce student session, but bypass redirection loop in requireStudent() since we are on the target change_password page
if (!isStudent()) {
    header("Location: login.php");
    exit;
}

$is_first = isset($_SESSION['is_first_login']) && $_SESSION['is_first_login'] == 1;

$page_title = "Change Password";

// If it is NOT their first login, use standard layout headers.
// If it IS their first login, use a simplified header so they can't browse away!
if ($is_first):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>First Login Setup - FUD Result Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/darkmode.js"></script>
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height: 100vh; padding: 20px;">
<div class="w-100" style="max-width: 480px;">
    <div class="card fud-card fud-card-header-gold border-0 shadow-lg p-4 bg-card">
        <div class="text-center mb-4">
            <h4 class="fw-bold mb-1 text-success">Update Default Credentials</h4>
            <p class="text-muted small">As a security policy of FUD, you are required to change your default password before accessing your dashboard.</p>
        </div>
        <hr class="mb-4">
<?php 
else:
    require_once '../includes/student_header.php';
endif;
?>

        <!-- Alerts -->
        <div id="passwordAlertBox" class="alert d-none py-2 rounded-3 text-center mb-3" style="font-size: 0.85rem;"></div>

        <form id="changePasswordForm" action="../ajax/auth_handler.php" method="POST">
            <input type="hidden" name="action" value="change_password_student">
            
            <div class="mb-3">
                <label for="old_password" class="form-label fw-semibold" style="font-size: 0.85rem;">Current Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-muted"></i></span>
                    <input type="password" class="form-control form-control-fud" id="old_password" name="old_password" placeholder="e.g. 12345" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="new_password" class="form-label fw-semibold" style="font-size: 0.85rem;">New Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-shield-lock-fill text-muted"></i></span>
                    <input type="password" class="form-control form-control-fud" id="new_password" name="new_password" placeholder="Minimum 5 characters" required>
                </div>
            </div>

            <div class="mb-4">
                <label for="confirm_password" class="form-label fw-semibold" style="font-size: 0.85rem;">Confirm New Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-shield-lock-fill text-muted"></i></span>
                    <input type="password" class="form-control form-control-fud" id="confirm_password" name="confirm_password" placeholder="Re-type new password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-fud-primary w-100 py-2.5 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-check-circle-fill"></i> Save Secure Password
            </button>
        </form>

<?php if ($is_first): ?>
        <div class="text-center mt-3 pt-3 border-top">
            <a href="login.php?logout=1" class="text-decoration-none text-muted small"><i class="bi bi-box-arrow-left"></i> Cancel and Sign Out</a>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="../assets/js/main.js"></script>
<script>
$(document).ready(function() {
    setupAjaxForm('#changePasswordForm', function(res) {
        var alert = $('#passwordAlertBox');
        if (res.success) {
            alert.removeClass('d-none alert-danger').addClass('alert-success').text(res.message);
            showNotification(res.message, 'success');
            setTimeout(function() {
                window.location.href = 'dashboard.php';
            }, 1500);
        } else {
            alert.removeClass('d-none alert-success').addClass('alert-danger').text(res.message);
            showNotification(res.message, 'error');
        }
    });
});
</script>
</body>
</html>
<?php 
else:
    // Page Scripts hook if using standard layout
    $page_scripts = "
    <script>
    $(document).ready(function() {
        setupAjaxForm('#changePasswordForm', function(res) {
            if (res.success) {
                showNotification(res.message, 'success');
                $('#changePasswordForm')[0].reset();
            } else {
                showNotification(res.message, 'error');
            }
        });
    });
    </script>
    ";
    require_once '../includes/student_footer.php';
endif;
?>
