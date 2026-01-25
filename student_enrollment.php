<?php
/**
 * Student Enrollment Page
 * Allows students to view and enroll in available courses
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/EnrollmentController.php';

// Require authentication and student role
requireLogin();
$user = getCurrentUser();

if (!$user || !in_array($user['role_name'], ['student', 'super_admin'])) {
    renderError('Access Denied', 'Only students can access the enrollment system.');
    exit;
}

// Initialize controller
$enrollmentController = new EnrollmentController();

$success = '';
$error = '';

// Get student information
$student = $enrollmentController->getStudentInfo($user, $_GET['student_id'] ?? null);

// Handle enrollment actions
if (getRequestMethod() === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $sectionId = $_POST['section_id'] ?? null;

        if (!$student) {
            $error = 'Student record not found. Please contact the registrar.';
        } elseif ($action === 'enroll' && $sectionId) {
            $result = $enrollmentController->enrollStudent($student['student_id'], $sectionId);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        } elseif ($action === 'backup_enrollments') {
            $result = $enrollmentController->backupEnrollments($student['student_id']);
            if ($result['success']) {
                $_SESSION['enrollment_backup'] = $result['backup'];
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        } elseif ($action === 'restore_enrollments') {
            $backup = $_SESSION['enrollment_backup'] ?? null;
            $result = $enrollmentController->restoreEnrollments($student['student_id'], $backup);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        } elseif ($action === 'drop' && $sectionId) {
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $result = $enrollmentController->dropCourse($student['student_id'], $sectionId, $confirmPassword, $user['password_hash']);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Get current term
$currentTerm = $enrollmentController->getCurrentTerm();

// Get available sections and current enrollments
$availableSections = [];
$currentEnrollments = [];
if ($student && $currentTerm) {
    $availableSections = $enrollmentController->getAvailableSections($student['student_id'], $currentTerm['term_id'], $student['year_level']);
    $currentEnrollments = $enrollmentController->getCurrentEnrollments($student['student_id'], $currentTerm['term_id']);
}

// Handle student search for super admin
$searchResults = [];
$searchTerm = '';
if ($user['role_name'] === 'super_admin' && !empty($_GET['student_search'])) {
    $searchTerm = $_GET['student_search'];
    $searchResults = $enrollmentController->searchStudents($searchTerm);
}

// Set template data
Template::set('student', $student);
Template::set('currentTerm', $currentTerm);
Template::set('availableSections', $availableSections);
Template::set('currentEnrollments', $currentEnrollments);
Template::set('user', $user);
Template::set('error', $error);
Template::set('success', $success);
Template::set('baseUrl', baseUrl());
Template::set('searchResults', $searchResults);
Template::set('searchTerm', $searchTerm);

// Render enrollment page
renderHeader('Course Enrollment', true);
?>

<!-- Load enrollment CSS -->
<link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/enrollment.css?v=<?php echo time(); ?>">

<?php
// Display enrollment template
Template::display('pages/enrollment');
renderFooter();
?>
