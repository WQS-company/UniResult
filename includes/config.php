<?php
// /includes/config.php
// Session configuration, branding, and system-wide setting constants

require_once __DIR__ . '/db.php';

// Secure Session Configuration
if (session_status() === PHP_SESSION_NONE) {
    // Prevent session hijacking by making cookies HTTP Only
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    
    // In production (HTTPS), secure should be enabled
    $isSecure = false;
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        $isSecure = true;
    }
    ini_set('session.cookie_secure', $isSecure ? 1 : 0);
    
    // Set session lifetime (e.g., 30 minutes of inactivity)
    ini_set('session.gc_maxlifetime', 1800);
    
    session_start();
}

// Session timeout validation (30 minutes)
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > 1800)) {
    session_unset();
    session_destroy();
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['timeout_error'] = "You have been logged out due to inactivity.";
}
$_SESSION['LAST_ACTIVITY'] = time();

// Fetch System Settings from database
$system_settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $system_settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    // Fail silently or log if table settings is missing
    error_log("Settings Table Load Fail: " . $e->getMessage());
}

// Define Constants with fallback defaults
define('TERMII_API_KEY', $system_settings['termii_api_key'] ?? '');
define('TERMII_SENDER_ID', $system_settings['termii_sender_id'] ?? 'FUD-Alert');
define('TERMII_CHANNEL', $system_settings['termii_channel'] ?? 'generic');

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$base_path = '/dashboard/UniResult/'; // Adjust if deployed elsewhere
define('PORTAL_URL', $protocol . "://" . $host . $base_path);

// Branding Configurations
define('FUD_NAME', 'Federal University Dutse');
define('FUD_SHORT_NAME', 'FUD');
define('FUD_PRIMARY_COLOR', '#006633');
define('FUD_SECONDARY_COLOR', '#C9A227');
define('FUD_BACKGROUND_COLOR', '#F8F9FA');
