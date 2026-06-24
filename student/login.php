<?php
// /student/login.php
// Login page for Students

require_once '../includes/config.php';
require_once '../includes/auth.php';

// Handle Logout
if (isset($_GET['logout'])) {
    require_once '../includes/functions.php';
    if (isset($_SESSION['student_id'])) {
        logActivity('student', $_SESSION['student_id'], 'Logout', 'Student logged out of portal');
    }
    
    // Clear all session variables
    $_SESSION = array();
    
    // Destroy the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
    
    // Restart session for message transport
    session_start();
    $_SESSION['success'] = "You have been logged out of the student portal.";
    header("Location: login.php");
    exit;
}

// If already logged in as student, redirect to student dashboard
if (isStudent()) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - FUD Academic Result Portal</title>
    
    <!-- CSS Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .login-page {
            background: linear-gradient(135deg, #f0f7f4 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-card-container {
            width: 100%;
            max-width: 450px;
        }

        .login-header-logo {
            width: 75px;
            height: 75px;
            margin: 0 auto 15px auto;
            display: block;
        }
    </style>
    <!-- Dark Mode Initializer -->
    <script src="../assets/js/darkmode.js"></script>
</head>
<body class="login-page">

<div class="login-card-container">
    <div class="card fud-card fud-card-header-gold border-0 shadow-lg p-4 bg-card">
        <div class="text-center mb-4">
            <!-- SVG Brand Logo -->
            <svg class="login-header-logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                <circle cx="50" cy="50" r="48" fill="#006633" stroke="#C9A227" stroke-width="4"/>
                <text x="50" y="55" font-family="'Outfit', sans-serif" font-size="20" font-weight="bold" fill="#C9A227" text-anchor="middle">FUD</text>
                <path d="M25,65 Q50,80 75,65" stroke="#C9A227" stroke-width="3" fill="none"/>
            </svg>
            <h4 class="fw-bold mb-1" style="color: var(--fud-green);">Student Login</h4>
            <p class="text-muted" style="font-size: 0.85rem;">Access your academic results & CGPA history</p>
        </div>

        <!-- System Message Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3 py-2" role="alert">
                <small><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></small>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="padding: 0.75rem;"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 py-2" role="alert">
                <small><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></small>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="padding: 0.75rem;"></button>
            </div>
        <?php endif; ?>

        <!-- Form Info alert about default password -->
        <div class="alert alert-warning py-2 rounded-3 text-center mb-3" style="font-size: 0.8rem; background-color: var(--fud-gold-light); border-left: 4px solid var(--fud-gold);">
            <i class="bi bi-info-circle-fill me-1"></i> First time logging in? Use password: <strong>12345</strong>
        </div>

        <!-- Login Form -->
        <form id="studentLoginForm" action="../ajax/auth_handler.php" method="POST">
            <input type="hidden" name="action" value="student_login">
            
            <div class="mb-3">
                <label for="matric_no" class="form-label fw-semibold" style="font-size: 0.85rem;">Matric Number</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-person-badge-fill text-muted"></i></span>
                    <input type="text" class="form-control form-control-fud border-start-0 ps-0" id="matric_no" name="matric_no" placeholder="e.g. FUD/CSC/21/1001" required>
                </div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="password" class="form-label fw-semibold mb-0" style="font-size: 0.85rem;">Password</label>
                    <a href="#" class="text-decoration-none" style="font-size: 0.8rem; color: var(--fud-gold);" onclick="showPasswordRecoveryAlert()">Forgot Password?</a>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock-fill text-muted"></i></span>
                    <input type="password" class="form-control form-control-fud border-start-0 ps-0" id="password" name="password" placeholder="Enter password" required>
                </div>
            </div>

            <div class="mb-4 d-flex justify-content-between align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember" style="accent-color: var(--fud-green);">
                    <label class="form-check-label text-muted" for="remember" style="font-size: 0.8rem;">
                        Remember Session
                    </label>
                </div>
                <button type="button" class="theme-toggle-btn btn border-0 py-0" title="Toggle Theme">
                    <i class="bi bi-moon-fill" style="font-size: 1.1rem;"></i>
                </button>
            </div>

            <button type="submit" class="btn btn-fud-primary w-100 py-2.5 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-in-right"></i> Log In Portal
            </button>
        </form>

        <div class="text-center mt-4 border-top pt-3">
            <a href="../index.php" class="text-decoration-none text-muted" style="font-size: 0.8rem;">
                <i class="bi bi-arrow-left"></i> Back to Main Portal
            </a>
        </div>
    </div>
</div>

<!-- JS Dependencies -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>

<script>
$(document).ready(function() {
    setupAjaxForm('#studentLoginForm', function(res) {
        if (res.success) {
            showNotification(res.message, 'success');
            setTimeout(function() {
                // If it is first login, auth_handler should specify where to go
                if (res.is_first_login) {
                    window.location.href = 'change_password.php';
                } else {
                    window.location.href = 'dashboard.php';
                }
            }, 1000);
        } else {
            showNotification(res.message, 'error');
        }
    });
});

function showPasswordRecoveryAlert() {
    showNotification('Password recovery has been requested. Please visit the Computer Science Department or FUD ICT center to reset your portal password.', 'warning');
}
</script>
</body>
</html>
