<?php
/**
 * Student Dashboard
 * Shows enrollment summary and quick actions for students
 */

session_start();
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/DashboardController.php';

// Require authentication
requireLogin();
$user = getCurrentUser();

// Redirect non-students to index (admin/faculty dashboard)
if ($user['role_name'] !== 'student') {
    redirect(baseUrl() . 'index.php');
}

$controller = new DashboardController();

// Initialize variables
$student = null;
$currentTerm = null;
$enrollmentStats = [
    'current_enrollments' => 0,
    'total_units' => 0,
    'completed_courses' => 0,
    'gpa' => 0.0
];
$recentEnrollments = [];

// Get student information
$student = $controller->getStudentInfo($user);

// Get current term
$currentTerm = $controller->getCurrentTerm();

// Get enrollment statistics and recent enrollments
if ($student && $currentTerm) {
    $enrollmentStats = $controller->getEnrollmentStats($student['student_id'], $currentTerm['term_id']);
    $recentEnrollments = $controller->getRecentEnrollments($student['student_id'], $currentTerm['term_id']);
}

renderHeader('Student Dashboard', true);
require_once __DIR__ . '/templates/pages/dashboard.php';
renderFooter();
?>
