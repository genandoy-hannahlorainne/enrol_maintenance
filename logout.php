<?php
/**
 * Logout Page
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Logout user
logoutUser();

// Redirect to landing page
redirect(baseUrl() . 'welcome.php');