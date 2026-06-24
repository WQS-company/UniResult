<?php
// /includes/auth.php
// Session check functions and authorization gates

require_once __DIR__ . '/config.php';

/**
 * Checks if any user or student is logged in.
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) || isset($_SESSION['student_id']);
}

/**
 * Checks if the current session belongs to a student.
 */
function isStudent() {
    return isset($_SESSION['student_id']);
}

/**
 * Checks if the current session belongs to a staff member (Admin or Result Officer).
 */
function isStaff() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Checks if the current staff member is a Super Admin.
 */
function isAdmin() {
    return isStaff() && $_SESSION['role'] === 'Super Admin';
}

/**
 * Checks if the current staff member is a Result Officer.
 */
function isResultOfficer() {
    return isStaff() && $_SESSION['role'] === 'Result Officer';
}

/**
 * Enforces staff login (both Admins and Result Officers allowed).
 */
function requireStaff() {
    if (!isStaff()) {
        $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'];
        $_SESSION['error'] = "Please log in to access this area.";
        header("Location: " . PORTAL_URL . "admin/login.php");
        exit;
    }
}

/**
 * Enforces Super Admin login.
 */
function requireAdmin() {
    requireStaff();
    if (!isAdmin()) {
        $_SESSION['error'] = "Access denied! Super Admin privileges are required.";
        header("Location: " . PORTAL_URL . "admin/dashboard.php");
        exit;
    }
}

/**
 * Enforces Student login and checks for password change force on first login.
 */
function requireStudent() {
    if (!isStudent()) {
        $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'];
        $_SESSION['error'] = "Please log in to access your portal.";
        header("Location: " . PORTAL_URL . "student/login.php");
        exit;
    }
    
    // Check if password change is forced
    if (isset($_SESSION['is_first_login']) && $_SESSION['is_first_login'] == 1) {
        $currentPage = basename($_SERVER['PHP_SELF']);
        if ($currentPage !== 'change_password.php') {
            $_SESSION['warning'] = "You must change your default password before accessing the dashboard.";
            header("Location: " . PORTAL_URL . "student/change_password.php");
            exit;
        }
    }
}
