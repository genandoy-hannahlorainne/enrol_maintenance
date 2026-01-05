<?php
/**
 * Logout Page
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Logout user - handle database errors gracefully
try {
    logoutUser();
} catch (Exception $e) {
    // If database is unavailable, just clear the session
    session_unset();
    session_destroy();
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Redirect to landing page
redirect(baseUrl() . 'welcome.php');