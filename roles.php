<?php
/**
 * Role Management Page
 * Simplified role-based access control for enrollment system
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/RolesController.php';

// Require authentication and super admin role
requireLogin();
if (!hasRole('super_admin')) {
    renderError('Access Denied', 'Only super administrators can manage roles.');
    exit;
}

$controller = new RolesController();
$roles = $controller->getAllRoles();
$roleCapabilities = $controller->getRoleCapabilities();

renderHeader('Role Management', true);
Template::display('pages/roles', [
    'roles' => $roles,
    'roleCapabilities' => $roleCapabilities
]);
renderFooter();
