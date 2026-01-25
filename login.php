<?php
/**
 * Login Page
 * Handles user authentication
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/AuthController.php';

// Initialize controller
$authController = new AuthController();

// Redirect if already logged in
if ($authController->isUserLoggedIn()) {
    redirect(baseUrl());
}

$error = '';
$success = '';

// Check for signup success message
$signupSuccess = $authController->getSignupSuccessMessage();
if ($signupSuccess) {
    $success = $signupSuccess;
}

// Handle login form submission
if (getRequestMethod() === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $result = $authController->handleLogin($username, $password);

    if ($result['success']) {
        redirect($result['redirect']);
    } else {
        $error = $result['message'];
    }
}

// Set template data
Template::set('error', $error);
Template::set('success', $success);
Template::set('lastUsername', $authController->getLastUsername());
Template::set('pageTitle', $authController->getPageTitle());
Template::set('appTitle', $authController->getAppConfig()['app']['title']);
Template::set('baseUrl', baseUrl());

// Render login template
Template::display('pages/login');