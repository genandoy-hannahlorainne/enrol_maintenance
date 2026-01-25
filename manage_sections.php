<?php
/**
 * Section Management Page for Admins
 * Allows admins to create sections for different programs and year levels
 */

session_start();
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/SectionController.php';

// Require admin access
requireLogin();
$user = getCurrentUser();
if (!$user || $user['role_name'] !== 'super_admin') {
    renderError('Access Denied', 'Only administrators can manage sections.');
    exit;
}

$controller = new SectionController();
$success = '';
$error = '';

// Handle section creation
if (getRequestMethod() === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create_sections') {
            $result = $controller->createSections($_POST);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Get data for form
$programs = $controller->getPrograms();
$courses = $controller->getCourses();
$terms = $controller->getTerms();
$instructors = $controller->getInstructors();
$rooms = $controller->getRooms();
$sectionsSummary = $controller->getSectionsSummary();

renderHeader('Manage Sections', true);
require_once __DIR__ . '/templates/pages/sections.php';
renderFooter();
?>
