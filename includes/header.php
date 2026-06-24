<?php
// /includes/header.php
// Main Layout Header for Administrators and Result Officers

require_once __DIR__ . '/auth.php';
requireStaff(); // Secure all files utilizing this header

$user_role = $_SESSION['role'] ?? 'Result Officer';
$user_name = $_SESSION['fullname'] ?? 'Staff Member';
$user_email = $_SESSION['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FUD Academic Result SMS Portal - Admin Dashboard</title>
    
    <!-- CSS Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Custom Style System -->
    <link rel="stylesheet" href="<?php echo PORTAL_URL; ?>assets/css/style.css">
    
    <!-- Dark Mode Initializer -->
    <script src="<?php echo PORTAL_URL; ?>assets/js/darkmode.js"></script>
</head>
<body>

<div class="app-container">
    <!-- Overlay for mobile hamburger drawer -->
    <div class="sidebar-overlay"></div>

    <!-- Navigation Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <!-- Emulated FUD Logo using SVG with brand colors -->
            <svg class="sidebar-logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                <circle cx="50" cy="50" r="48" fill="#006633" stroke="#C9A227" stroke-width="4"/>
                <text x="50" y="55" font-family="'Outfit', sans-serif" font-size="20" font-weight="bold" fill="#C9A227" text-anchor="middle">FUD</text>
                <path d="M25,65 Q50,80 75,65" stroke="#C9A227" stroke-width="3" fill="none"/>
            </svg>
            <div>
                <h5 class="mb-0">FUD Results</h5>
                <small class="text-white-50" style="font-size: 0.75rem;">SMS Gateway Portal</small>
            </div>
        </div>

        <div class="sidebar-menu">
            <div class="sidebar-header">Core Dashboard</div>
            <a href="<?php echo PORTAL_URL; ?>admin/dashboard.php" class="sidebar-link active">
                <i class="fa-solid fa-chart-line"></i> Dashboard
            </a>
            
            <div class="sidebar-header">Operations</div>
            <a href="<?php echo PORTAL_URL; ?>admin/students.php" class="sidebar-link">
                <i class="fa-solid fa-user-graduate"></i> Manage Students
            </a>
            <a href="<?php echo PORTAL_URL; ?>admin/upload_results.php" class="sidebar-link">
                <i class="fa-solid fa-cloud-arrow-up"></i> Upload Results
            </a>
            <a href="<?php echo PORTAL_URL; ?>admin/manage_results.php" class="sidebar-link">
                <i class="fa-solid fa-list-check"></i> Manage Results
            </a>
            <a href="<?php echo PORTAL_URL; ?>admin/publish_results.php" class="sidebar-link">
                <i class="fa-solid fa-bullhorn"></i> Publish Results
            </a>
            <a href="<?php echo PORTAL_URL; ?>admin/level_promotion.php" class="sidebar-link">
                <i class="fa-solid fa-arrow-up-right-dots"></i> Level Promotion
            </a>

            <div class="sidebar-header">Academic Structure</div>
            <a href="<?php echo PORTAL_URL; ?>admin/faculties.php" class="sidebar-link">
                <i class="fa-solid fa-university"></i> Faculties
            </a>
            <a href="<?php echo PORTAL_URL; ?>admin/departments.php" class="sidebar-link">
                <i class="fa-solid fa-network-wired"></i> Departments
            </a>

            <div class="sidebar-header">SMS Gateway</div>
            <a href="<?php echo PORTAL_URL; ?>admin/send_sms.php" class="sidebar-link">
                <i class="fa-solid fa-paper-plane"></i> Send Bulk SMS
            </a>
            <a href="<?php echo PORTAL_URL; ?>admin/sms_logs.php" class="sidebar-link">
                <i class="fa-solid fa-envelope-open-text"></i> SMS Delivery Logs
            </a>

            <?php if ($user_role === 'Super Admin'): ?>
                <div class="sidebar-header">System Settings</div>
                <a href="<?php echo PORTAL_URL; ?>admin/sessions.php" class="sidebar-link">
                    <i class="fa-solid fa-calendar-check"></i> Academic Sessions
                </a>
                <a href="<?php echo PORTAL_URL; ?>admin/semesters.php" class="sidebar-link">
                    <i class="fa-solid fa-hourglass-half"></i> Semesters
                </a>
                <a href="<?php echo PORTAL_URL; ?>admin/users.php" class="sidebar-link">
                    <i class="fa-solid fa-user-gear"></i> Portal Users
                </a>
                <a href="<?php echo PORTAL_URL; ?>admin/settings.php" class="sidebar-link">
                    <i class="fa-solid fa-gears"></i> SMS Configuration
                </a>
            <?php endif; ?>

            <div class="sidebar-header">Reports</div>
            <a href="<?php echo PORTAL_URL; ?>admin/reports.php" class="sidebar-link">
                <i class="fa-solid fa-file-invoice-dollar"></i> Report Analytics
            </a>
        </div>

        <div class="sidebar-footer">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="avatar-circle bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; font-weight: 700;">
                    <?php echo strtoupper(substr($user_name, 0, 2)); ?>
                </div>
                <div class="overflow-hidden">
                    <div class="text-truncate" style="font-size: 0.85rem; font-weight: 600;"><?php echo $user_name; ?></div>
                    <div class="text-white-50 text-truncate" style="font-size: 0.7rem;"><?php echo $user_role; ?></div>
                </div>
            </div>
            <a href="<?php echo PORTAL_URL; ?>admin/login.php?logout=1" class="sidebar-link text-danger m-0" style="background: transparent; box-shadow: none; border: none; padding-left: 0;">
                <i class="fa-solid fa-sign-out-alt"></i> Logout Portal
            </a>
        </div>
    </aside>

    <!-- Main Content wrapper -->
    <main class="main-content">
        <!-- Sticky Main Content Header -->
        <header class="main-header">
            <div class="d-flex align-items-center gap-3">
                <button class="menu-toggle-hamburger btn">
                    <i class="bi bi-list"></i>
                </button>
                <div class="header-title">
                    <h5 class="mb-0 text-uppercase text-truncate" style="letter-spacing: 0.5px; font-weight: 700; color: var(--fud-green);">FUD SMS Result System</h5>
                </div>
            </div>
            
            <div class="header-actions">
                <!-- Dark Mode Toggle Button -->
                <button class="theme-toggle-btn btn shadow-sm border" title="Toggle Theme">
                    <i class="bi bi-moon-fill"></i>
                </button>
                
                <!-- Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn border bg-card dropdown-toggle d-flex align-items-center gap-2 rounded-3 py-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="avatar-circle bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.8rem; font-weight: 700;">
                            <?php echo strtoupper(substr($user_name, 0, 2)); ?>
                        </div>
                        <span class="d-none d-md-inline" style="font-size: 0.95rem; font-weight: 600;">Hi, <?php echo htmlspecialchars(explode(' ', trim($user_name))[0]); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border shadow-lg mt-2 rounded-3" style="min-width: 200px;">
                        <li class="px-3 py-2 border-bottom">
                            <span class="d-block text-muted" style="font-size: 0.75rem;">Connected as</span>
                            <span class="d-block text-truncate font-weight-bold" style="font-size: 0.85rem;"><?php echo $user_email; ?></span>
                        </li>
                        <li>
                            <a class="dropdown-value dropdown-item py-2 d-flex align-items-center gap-2 text-danger" href="<?php echo PORTAL_URL; ?>admin/login.php?logout=1">
                                <i class="bi bi-box-arrow-right"></i> Sign Out
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Branded Accent Gradient Strip -->
            <div class="header-accent"></div>
        </header>

        <!-- System Message Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert" style="border-left: 5px solid var(--fud-green);">
                <i class="bi bi-check-circle-fill me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert" style="border-left: 5px solid #dc2626;">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['warning'])): ?>
            <div class="alert alert-warning alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert" style="border-left: 5px solid var(--fud-gold);">
                <i class="bi bi-exclamation-circle-fill me-2"></i> <?php echo $_SESSION['warning']; unset($_SESSION['warning']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
