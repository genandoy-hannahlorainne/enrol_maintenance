<?php
/**
 * User Profile Page
 */

session_start();
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/ProfileController.php';

// Require authentication
requireLogin();

$user = getCurrentUser();
$controller = new ProfileController();
$success = '';
$error = '';

// Update last login timestamp
$controller->updateLastLogin($user['user_id']);

// Handle profile update
if (getRequestMethod() === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $result = $controller->updateProfile($user, $_POST);
        if ($result['success']) {
            $success = $result['message'];
            // Refresh user data in session
            $user = getCurrentUser(true);
            $_SESSION['full_name'] = $controller->getUserFullName($user);
        } else {
            $error = $result['message'];
        }
    }
}

// Get profile data
$firstName = $controller->getUserFirstName($user);
$lastName = $controller->getUserLastName($user);
$studentInfo = ($user['role_name'] === 'student' && $user['student_id']) ? $controller->getStudentInfo($user['student_id']) : null;
$instructorInfo = ($user['role_name'] === 'faculty' && $user['instructor_id']) ? $controller->getInstructorInfo($user['instructor_id']) : null;

renderHeader('Profile', true);
require_once __DIR__ . '/templates/pages/profile.php';
renderFooter();
?>
