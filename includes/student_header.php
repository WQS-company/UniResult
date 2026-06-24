<?php
// /includes/student_header.php
// Main Layout Header for Students

require_once __DIR__ . '/auth.php';
requireStudent(); // Enforce Student Session Security

$student_id = $_SESSION['student_id'];
$fullname = $_SESSION['fullname'];
$matric_no = $_SESSION['matric_no'];
$photo = $_SESSION['photo'];
$email = $_SESSION['email'] ?? '';
$level = $_SESSION['level'] ?? 'N/A';
$dept_name = $_SESSION['department_name'] ?? 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FUD Academic Result Portal - Student Portal</title>
    
    <!-- CSS Dependencies -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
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

    <!-- Student Navigation Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <svg class="sidebar-logo" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                <circle cx="50" cy="50" r="48" fill="#006633" stroke="#C9A227" stroke-width="4"/>
                <text x="50" y="55" font-family="'Outfit', sans-serif" font-size="20" font-weight="bold" fill="#C9A227" text-anchor="middle">FUD</text>
                <path d="M25,65 Q50,80 75,65" stroke="#C9A227" stroke-width="3" fill="none"/>
            </svg>
            <div>
                <h5 class="mb-0">FUD Portal</h5>
                <small class="text-white-50" style="font-size: 0.75rem;">Student Dashboard</small>
            </div>
        </div>

        <!-- Student Quick Info Profile card in sidebar -->
        <div class="px-4 py-3 border-bottom text-center text-white-50" style="background-color: rgba(255, 255, 255, 0.02);">
            <div class="student-avatar-box mb-2" style="width: 70px; height: 70px; border-width: 2px;">
                <?php if ($photo && file_exists(__DIR__ . '/../uploads/photos/' . $photo)): ?>
                    <img src="<?php echo PORTAL_URL . 'uploads/photos/' . $photo; ?>" alt="Student Photo">
                <?php else: ?>
                    <div class="bg-success text-white w-100 h-100 d-flex align-items-center justify-content-center" style="font-size: 1.5rem; font-weight: 700;">
                        <?php echo strtoupper(substr($fullname, 0, 1)); ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="text-truncate text-white fw-bold" style="font-size: 0.85rem;" title="<?php echo $fullname; ?>"><?php echo $fullname; ?></div>
            <div class="text-truncate" style="font-size: 0.75rem;"><?php echo $matric_no; ?></div>
            <div class="mt-1"><span class="badge bg-warning text-dark px-2" style="font-size: 0.65rem;"><?php echo $level; ?> Level</span></div>
        </div>

        <div class="sidebar-menu">
            <div class="sidebar-header">Core Dashboard</div>
            <a href="<?php echo PORTAL_URL; ?>student/dashboard.php" class="sidebar-link active">
                <i class="fa-solid fa-gauge-high"></i> Dashboard
            </a>
            
            <div class="sidebar-header">My Profile</div>
            <a href="<?php echo PORTAL_URL; ?>student/profile.php" class="sidebar-link">
                <i class="fa-solid fa-user-circle"></i> Student Profile
            </a>
            <a href="<?php echo PORTAL_URL; ?>student/change_password.php" class="sidebar-link">
                <i class="fa-solid fa-key"></i> Change Password
            </a>

            <div class="sidebar-header">Academics</div>
            <a href="<?php echo PORTAL_URL; ?>student/history.php" class="sidebar-link">
                <i class="fa-solid fa-graduation-cap"></i> Academic History
            </a>
        </div>

        <div class="sidebar-footer">
            <a href="<?php echo PORTAL_URL; ?>student/login.php?logout=1" class="sidebar-link text-danger m-0" style="background: transparent; box-shadow: none; border: none;">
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
                    <h5 class="mb-0 text-uppercase text-truncate" style="letter-spacing: 0.5px; font-weight: 700; color: var(--fud-green);">FUD Student Portal</h5>
                </div>
            </div>
            
            <div class="header-actions">
                <button class="theme-toggle-btn btn shadow-sm border" title="Toggle Theme">
                    <i class="bi bi-moon-fill"></i>
                </button>
                
                <!-- Profile Info Dropdown -->
                <div class="dropdown">
                    <button class="btn border bg-card dropdown-toggle d-flex align-items-center gap-2 rounded-3 py-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if ($photo && file_exists(__DIR__ . '/../uploads/photos/' . $photo)): ?>
                            <img src="<?php echo PORTAL_URL . 'uploads/photos/' . $photo; ?>" alt="Avatar" style="width: 28px; height: 28px; border-radius: 50%; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.8rem; font-weight: 700;">
                                <?php echo strtoupper(substr($fullname, 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <span class="d-none d-md-inline" style="font-size: 0.95rem; font-weight: 600;">Hi, <?php echo htmlspecialchars(explode(' ', trim($fullname))[0]); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border shadow-lg mt-2 rounded-3" style="min-width: 220px;">
                        <li class="px-3 py-2 border-bottom">
                            <span class="d-block text-muted" style="font-size: 0.75rem;">Connected Student</span>
                            <span class="d-block text-truncate font-weight-bold" style="font-size: 0.85rem;"><?php echo $fullname; ?></span>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo PORTAL_URL; ?>student/profile.php">
                                <i class="bi bi-person-circle text-primary"></i> My Profile
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="<?php echo PORTAL_URL; ?>student/change_password.php">
                                <i class="bi bi-key-fill text-warning"></i> Change Password
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item py-2 d-flex align-items-center gap-2 text-danger" href="<?php echo PORTAL_URL; ?>student/login.php?logout=1">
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
