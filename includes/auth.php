<?php
/**
 * Authentication Helper Functions
 * Akbar Photocopy - Admin Authentication System
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if admin is logged in
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Require admin login - redirect to login if not logged in
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Get current admin info
 */
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['admin_id'] ?? null,
        'username' => $_SESSION['admin_username'] ?? null,
        'email' => $_SESSION['admin_email'] ?? null,
        'login_time' => $_SESSION['login_time'] ?? null
    ];
}

/**
 * Logout admin
 */
function logoutAdmin() {
    // Clear all session variables
    $_SESSION = array();
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Remove remember me cookie
    if (isset($_COOKIE['admin_remember'])) {
        setcookie('admin_remember', '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    // Redirect to login
    header('Location: login.php');
    exit();
}

/**
 * Check session timeout (optional - 24 hours)
 */
function checkSessionTimeout($timeout_hours = 24) {
    if (isAdminLoggedIn()) {
        $login_time = $_SESSION['login_time'] ?? 0;
        $current_time = time();
        $timeout_seconds = $timeout_hours * 3600;
        
        if (($current_time - $login_time) > $timeout_seconds) {
            logoutAdmin();
        }
    }
}

/**
 * Generate CSRF Token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get admin display name
 */
function getAdminDisplayName() {
    $admin = getCurrentAdmin();
    if ($admin) {
        return $admin['username'] ?: 'Admin';
    }
    return 'Guest';
}

/**
 * Get time since login
 */
function getTimeSinceLogin() {
    $admin = getCurrentAdmin();
    if ($admin && $admin['login_time']) {
        $diff = time() - $admin['login_time'];
        
        if ($diff < 60) {
            return $diff . ' detik yang lalu';
        } elseif ($diff < 3600) {
            return floor($diff / 60) . ' menit yang lalu';
        } elseif ($diff < 86400) {
            return floor($diff / 3600) . ' jam yang lalu';
        } else {
            return floor($diff / 86400) . ' hari yang lalu';
        }
    }
    return 'Tidak diketahui';
}

/**
 * Log admin activity (optional)
 */
function logAdminActivity($action, $description = '') {
    $admin = getCurrentAdmin();
    if ($admin) {
        error_log("ADMIN ACTIVITY - User: {$admin['username']} (ID: {$admin['id']}) | Action: $action | Description: $description | Time: " . date('Y-m-d H:i:s'));
    }
}
?>