<?php
/**
 * Enrollment Management System - Main Entry Point
 * Clean, organized structure with proper separation of concerns
 */

// Start session and output buffering
session_start();
ob_start();

// Error reporting for development
$config = require __DIR__ . '/includes/config.php';
if ($config['app']['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/TableController.php';

// Initialize database
try {
    $database = db();
} catch (Exception $e) {
    logError('Database connection failed: ' . $e->getMessage());
    die('Database connection failed. Please check your configuration.');
}

// Require authentication
requireLogin();

// Get request parameters
$table = $_GET['table'] ?? '';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? null;

// Check table access
if ($table && !canAccessTable($table)) {
    renderError('Access Denied', 'You do not have permission to access this table.');
    exit;
}

// Check action permissions
if ($table && $action && !canPerformAction($table, $action)) {
    renderError('Access Denied', 'You do not have permission to perform this action.');
    exit;
}

// CSRF Protection for POST requests
if (getRequestMethod() === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        jsonResponse(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }
}

// Initialize controller
$controller = new TableController();

// Handle AJAX requests for student data
if (isAjax() && $table === 'tblstudent' && $action === 'get_students_by_program') {
    $programId = (int)($_GET['program_id'] ?? 0);
    $yearLevel = (int)($_GET['year_level'] ?? 0);
    jsonResponse($controller->getStudentsByProgram($programId, $yearLevel));
    exit;
}

// Get available tables (filtered by user permissions)
$allTables = array_map(function($row) { return $row[0]; }, $database->listTables());
$accessibleTables = getAccessibleTables();
$tables = array_intersect($allTables, array_keys($accessibleTables));

// Validate table parameter
if ($table !== '' && !in_array($table, $tables, true)) {
    $table = '';
}

// Get table metadata if table is selected
$columns = $table ? $database->getColumns($table) : [];
$primaryKey = $table ? $database->getPrimaryKey($table) : null;
$foreignKeys = $table ? $database->getForeignKeys($table) : [];

// Store all columns (including deleted_at) for query purposes
$allColumns = $columns;

// Filter out deleted_at column from UI display
if ($table && !empty($columns)) {
    $columns = array_filter($columns, fn($c) => $c['Field'] !== 'deleted_at' && $c['Field'] !== 'is_deleted');
}

// Handle actions
if ($table && $action) {
    handleTableAction($table, $action, $id, $columns, $primaryKey, $foreignKeys, $controller);
}

// Render appropriate page
if ($table === '') {
    renderDashboard($tables);
} elseif ($table === 'tblstudent') {
    renderStudentsView($table, $columns, $primaryKey, $allColumns);
} else {
    renderTableView($table, $columns, $primaryKey, $allColumns);
}

/**
 * Render dashboard page
 */
function renderDashboard(array $tables): void {
    $user = getCurrentUser();
    
    // Redirect students to their specialized dashboard
    if ($user && $user['role_name'] === 'student') {
        redirect(baseUrl() . 'student_dashboard.php');
        return;
    }
    
    renderHeader('Dashboard', false);
    
    // Get accessible tables for the user
    $accessibleTables = getAccessibleTables();
    
    Template::set('tables', $accessibleTables);
    Template::set('user', $user);
    
    // Use admin dashboard template for faculty and admin users
    Template::display('pages/admin-dashboard');
    
    renderFooter();
}

/**
 * Render students view page with grouping by program and year level
 */
function renderStudentsView(string $table, array $columns, ?string $primaryKey, array $allColumns = []): void {
    $controller = new TableController();
    $search = $_GET['q'] ?? '';
    $showDeleted = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = 15;
    $offset = ($page - 1) * $pageSize;

    $queryColumns = !empty($allColumns) ? $allColumns : $columns;

    $rows = $controller->getStudentRows($table, $queryColumns, $pageSize, $offset, $search, $showDeleted);
    $totalRows = $controller->getTotalStudentCount($search, $showDeleted);
    $totalPages = max(1, ceil($totalRows / $pageSize));

    renderHeader(humanizeTable($table), true);

    if (isset($_SESSION['success_message'])) {
        Template::set('successMessage', $_SESSION['success_message']);
        unset($_SESSION['success_message']);
    }

    if (isset($_SESSION['error_message'])) {
        Template::set('errorMessage', $_SESSION['error_message']);
        unset($_SESSION['error_message']);
    }

    Template::set('table', $table);
    Template::set('columns', $columns);
    Template::set('rows', $rows);
    Template::set('primaryKey', $primaryKey);
    Template::set('totalRecords', $totalRows);
    Template::set('currentPage', $page);
    Template::set('totalPages', $totalPages);
    Template::set('searchQuery', $search);
    Template::set('showDeleted', $showDeleted);

    Template::display('pages/students-view');

    renderFooter();
}

/**
 * Render table view page
 */
function renderTableView(string $table, array $columns, ?string $primaryKey, array $allColumns = []): void {
    $controller = new TableController();
    $search = $_GET['q'] ?? '';
    $showDeleted = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = config()['app']['page_size'];
    $offset = ($page - 1) * $pageSize;

    $queryColumns = !empty($allColumns) ? $allColumns : $columns;

    $rows = $controller->getTableRows($table, $queryColumns, $pageSize, $offset, $search, $showDeleted);
    $totalRows = $controller->getTotalRowCount($table, $queryColumns, $search, $showDeleted);
    $totalPages = max(1, ceil($totalRows / $pageSize));

    renderHeader(humanizeTable($table), true);

    if (isset($_SESSION['success_message'])) {
        Template::set('successMessage', $_SESSION['success_message']);
        unset($_SESSION['success_message']);
    }

    if (isset($_SESSION['error_message'])) {
        Template::set('errorMessage', $_SESSION['error_message']);
        unset($_SESSION['error_message']);
    }

    Template::set('table', $table);
    Template::set('columns', $columns);
    Template::set('rows', $rows);
    Template::set('primaryKey', $primaryKey);
    Template::set('totalRecords', $totalRows);
    Template::set('currentPage', $page);
    Template::set('totalPages', $totalPages);
    Template::set('searchQuery', $search);
    Template::set('showDeleted', $showDeleted);

    Template::display('pages/table-view');

    renderFooter();
}

/**
 * Handle table actions (CRUD operations)
 */
function handleTableAction(string $table, string $action, $id, array $columns, ?string $primaryKey, array $foreignKeys, TableController $controller): void {
    try {
        switch ($action) {
            case 'get_form':
                ob_clean();
                header('Content-Type: text/html; charset=utf-8');
                echo $controller->getForm($table, $id);
                exit;

            case 'create':
                $result = $controller->create($table, $_POST, $columns, $primaryKey);
                jsonResponse($result, $result['success'] ? 200 : 500);
                break;

            case 'update':
                if ($id && $primaryKey) {
                    $result = $controller->update($table, $id, $_POST, $columns, $primaryKey);
                    jsonResponse($result, $result['success'] ? 200 : 500);
                }
                break;

            case 'delete':
                if ($id && $primaryKey) {
                    $result = $controller->delete($table, $id, $primaryKey);
                    jsonResponse($result, $result['success'] ? 200 : 500);
                }
                break;

            case 'restore':
                if ($id && $primaryKey) {
                    $result = $controller->restore($table, $id, $primaryKey);
                    jsonResponse($result, $result['success'] ? 200 : 500);
                }
                break;

            case 'export_csv':
                $controller->exportCsv($table, $columns);
                exit;

            case 'export_pdf':
                $controller->exportPdf($table, $columns);
                exit;
        }
    } catch (Exception $e) {
        logError("Error in {$action} action: " . $e->getMessage());

        if (isAjax()) {
            jsonResponse(['success' => false, 'message' => $e->getMessage()], 500);
        } else {
            Template::set('error', $e->getMessage());
        }
    }
}

/**
 * Check if column is auto-increment
 */
function isAutoIncrementColumn(array $column): bool {
    $extra = strtolower($column['Extra'] ?? '');
    return str_contains($extra, 'auto_increment');
}