<?php
/**
 * Admin Logout Handler
 * Akbar Photocopy - Admin Logout
 */

require_once '../includes/auth.php';

// Log the logout activity
if (isAdminLoggedIn()) {
    $admin = getCurrentAdmin();
    logAdminActivity('LOGOUT', 'Admin logged out');
}

// Perform logout
logoutAdmin();

// The logoutAdmin() function will redirect to login.php automatically
?>