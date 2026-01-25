<?php
/**
 * User Registration/Sign-up Page
 * Handles user account creation with role-based conditional fields
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/SignupController.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(baseUrl());
}

$error = '';
$success = '';
$controller = new SignupController();

// Handle registration form submission
if (getRequestMethod() === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $result = $controller->register($_POST);
        if ($result['success']) {
            $_SESSION['signup_success'] = $result['message'];
            redirect(baseUrl() . 'login.php');
        } else {
            $error = $result['message'];
        }
    }
}

// Get data for form
$roles = $controller->getRoles();
$programs = $controller->getPrograms();
$departments = $controller->getDepartments();
$students = $controller->getAvailableStudents();
$instructors = $controller->getAvailableInstructors();

// Set template data
Template::set('error', $error);
Template::set('success', $success);
Template::set('roles', $roles);
Template::set('programs', $programs);
Template::set('departments', $departments);
Template::set('students', $students);
Template::set('instructors', $instructors);
Template::set('pageTitle', 'Sign Up - ' . config()['app']['title']);
Template::set('baseUrl', baseUrl());

// Render signup template
Template::display('pages/signup');
