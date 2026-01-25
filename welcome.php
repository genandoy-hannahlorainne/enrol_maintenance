<?php
/**
 * Landing Page - Welcome to DBA Enrollment Management System
 * by Hannah Lorainne Genandoy
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/WelcomeController.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(baseUrl() . 'index.php');
}

$controller = new WelcomeController();

// Render template
Template::display('pages/welcome', [
    'pageTitle' => $controller->getPageTitle(),
    'appTitle' => $controller->getAppTitle(),
    'features' => $controller->getFeatures(),
    'developerCredit' => $controller->getDeveloperCredit()
]);
