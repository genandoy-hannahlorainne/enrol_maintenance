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

// Handle AJAX requests for student data
if (isAjax() && $table === 'tblstudent' && $action === 'get_students_by_program') {
    handleStudentsByProgram();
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
    handleTableAction($table, $action, $id, $columns, $primaryKey, $foreignKeys);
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
 * Handle AJAX request for students by program
 */
function handleStudentsByProgram(): void {
    $programId = (int)($_GET['program_id'] ?? 0);
    $yearLevel = (int)($_GET['year_level'] ?? 0);
    
    if (!$programId || !$yearLevel) {
        jsonResponse([
            'success' => false,
            'message' => 'Program ID and Year Level are required',
            'students' => [],
            'count' => 0
        ]);
    }
    
    try {
        $pdo = db()->pdo();
        
        $sql = "SELECT 
                    s.student_id,
                    s.student_no,
                    s.first_name,
                    s.middle_initial,
                    s.last_name,
                    s.year_level,
                    s.email,
                    s.gender,
                    s.birthdate,
                    p.program_code,
                    p.program_id,
                    COALESCE(MAX(CASE WHEN e.is_irregular = 1 THEN 1 ELSE 0 END), 0) AS has_irregular,
                    GROUP_CONCAT(DISTINCT sec.section_code) as section_codes
                FROM tblstudent s
                LEFT JOIN tblprogram p ON s.program_id = p.program_id
                LEFT JOIN tblenrollment e ON s.student_id = e.student_id
                LEFT JOIN tblsection sec ON e.section_id = sec.section_id
                WHERE s.program_id = :program_id 
                AND s.year_level = :year_level
                AND s.deleted_at IS NULL
                GROUP BY s.student_id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':program_id' => $programId,
            ':year_level' => $yearLevel
        ]);
        
        $students = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $sectionCodes = [];
            if (!empty($row['section_codes'])) {
                $sectionCodes = array_values(array_filter(array_map('trim', explode(',', $row['section_codes']))));
            }
            
            $isIrregular = !empty($row['has_irregular']);
            $students[] = [
                'student_id' => $row['student_id'],
                'student_no' => $row['student_no'],
                'first_name' => $row['first_name'],
                'middle_initial' => $row['middle_initial'] ?? '',
                'last_name' => $row['last_name'],
                'email' => $row['email'] ?? '',
                'gender' => $row['gender'] ?? '',
                'birthdate' => $row['birthdate'] ?? null,
                'program_id' => $row['program_id'] ?? null,
                'program_code' => $row['program_code'] ?? '',
                'year_level' => $row['year_level'],
                'section_code' => $sectionCodes[0] ?? null,
                'sections' => $sectionCodes,
                'is_irregular' => $isIrregular,
                'enrollment_type' => $isIrregular ? 'Irregular' : 'Regular'
            ];
        }
        
        jsonResponse([
            'success' => true,
            'students' => $students,
            'count' => count($students),
            'message' => 'Students retrieved successfully',
            'program_id' => $programId,
            'year_level' => $yearLevel
        ]);
        
    } catch (Exception $e) {
        logError('Error in get_students_by_program: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'error' => $e->getMessage(),
            'message' => 'Failed to retrieve students',
            'students' => [],
            'count' => 0
        ], 500);
    }
}

/**
 * Handle table actions (CRUD operations)
 */
function handleTableAction(string $table, string $action, $id, array $columns, ?string $primaryKey, array $foreignKeys): void {
    try {
        switch ($action) {
            case 'get_form':
                handleGetForm($table, $id, $columns, $primaryKey, $foreignKeys);
                break;
                
            case 'create':
                handleCreate($table, $columns, $primaryKey);
                break;
                
            case 'update':
                if ($id && $primaryKey) {
                    handleUpdate($table, $id, $columns, $primaryKey);
                }
                break;
                
            case 'delete':
                if ($id && $primaryKey) {
                    handleDelete($table, $id, $primaryKey);
                }
                break;
                
            case 'restore':
                if ($id && $primaryKey) {
                    handleRestore($table, $id, $primaryKey);
                }
                break;
                
            case 'export_csv':
                handleExportCsv($table, $columns);
                break;
                
            case 'export_pdf':
                handleExportPdf($table, $columns);
                break;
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
 * Handle form loading for modals
 */
function handleGetForm(string $table, $id, array $columns, ?string $primaryKey, array $foreignKeys): void {
    // Clear any previous output
    ob_clean();
    
    $row = null;
    
    // If ID is provided, fetch the record for editing
    if ($id && $primaryKey) {
        $pdo = db()->pdo();
        $stmt = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE `' . $primaryKey . '` = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
    }
    
    // Set content type to HTML
    header('Content-Type: text/html; charset=utf-8');
    
    // Render just the form component
    Template::set('table', $table);
    Template::set('columns', $columns);
    Template::set('primaryKey', $primaryKey);
    Template::set('row', $row);
    Template::set('foreignKeys', $foreignKeys);
    Template::set('isEdit', $row !== null);
    Template::set('csrfToken', generateCsrfToken());
    
    try {
        // Output just the form HTML
        echo Template::render('components/form');
    } catch (Exception $e) {
        // Fallback form if template fails
        echo '<div class="form-container">';
        echo '<div class="form-header"><h3>Form Error</h3></div>';
        echo '<div class="form-body"><p>Error loading form: ' . h($e->getMessage()) . '</p></div>';
        echo '</div>';
    }
    
    exit;
}

/**
 * Handle record creation
 */
function handleCreate(string $table, array $columns, ?string $primaryKey): void {
    try {
        $pdo = db()->pdo();
        $data = $_POST;
        
        // Remove CSRF token from data
        unset($data['csrf_token']);
        
        $fields = [];
        $placeholders = [];
        $params = [];
        
        foreach ($columns as $column) {
            $field = $column['Field'];
            
            // Skip auto-increment primary key and system fields
            if (($primaryKey && $field === $primaryKey && isAutoIncrementColumn($column)) ||
                in_array($field, ['deleted_at', 'is_deleted'])) {
                continue;
            }
            
            $fields[] = '`' . $field . '`';
            $placeholders[] = '?';
            
            $value = $data[$field] ?? null;
            
            // Convert empty strings to NULL for numeric/FK fields
            $type = strtolower($column['Type']);
            if ($value === '' && (preg_match('/int|decimal|float|double|numeric/i', $type))) {
                $value = null;
            }
            
            // For time fields, ensure proper format (HH:MM:SS)
            if ($value && preg_match('/time/i', $type) && !preg_match('/date/i', $type)) {
                // If it's in HH:MM format, convert to HH:MM:SS
                if (preg_match('/^\d{2}:\d{2}$/', $value)) {
                    $value = $value . ':00';
                }
            }
            
            $params[] = $value;
        }
        
        $sql = 'INSERT INTO `' . $table . '` (' . implode(',', $fields) . ') VALUES (' . implode(',', $placeholders) . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        if (isAjax()) {
            jsonResponse(['success' => true, 'message' => 'Record created successfully']);
        } else {
            // Set success message in session and render page with modal
            $_SESSION['success_message'] = 'Record created successfully';
            $_SESSION['show_modal'] = true;
            // Don't redirect - let the page render with the modal
            return;
        }
    } catch (PDOException $e) {
        $errorMessage = 'Error creating record: ' . $e->getMessage();
        logError($errorMessage);
        
        if (isAjax()) {
            jsonResponse(['success' => false, 'message' => $errorMessage], 500);
        } else {
            $_SESSION['error_message'] = $errorMessage;
            $_SESSION['show_modal'] = true;
            return;
        }
    }
}

/**
 * Handle record update
 */
function handleUpdate(string $table, $id, array $columns, string $primaryKey): void {
    try {
        $pdo = db()->pdo();
        $data = $_POST;
        
        // Remove CSRF token from data
        unset($data['csrf_token']);
        
        $sets = [];
        $params = [];
        
        foreach ($columns as $column) {
            $field = $column['Field'];
            
            // Skip primary key and system fields
            if ($field === $primaryKey || in_array($field, ['deleted_at', 'is_deleted'])) {
                continue;
            }
            
            $sets[] = '`' . $field . '` = ?';
            
            $value = $data[$field] ?? null;
            
            // Convert empty strings to NULL for numeric fields
            $type = strtolower($column['Type']);
            if ($value === '' && preg_match('/int|decimal|float|double|numeric/i', $type)) {
                $value = null;
            }
            
            // For time fields, ensure proper format (HH:MM:SS)
            if ($value && preg_match('/time/i', $type) && !preg_match('/date/i', $type)) {
                // If it's in HH:MM format, convert to HH:MM:SS
                if (preg_match('/^\d{2}:\d{2}$/', $value)) {
                    $value = $value . ':00';
                }
            }
            
            $params[] = $value;
        }
        
        $params[] = $id;
        $sql = 'UPDATE `' . $table . '` SET ' . implode(',', $sets) . ' WHERE `' . $primaryKey . '` = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        if (isAjax()) {
            jsonResponse(['success' => true, 'message' => 'Record updated successfully']);
        } else {
            // Set success message in session and render page with modal
            $_SESSION['success_message'] = 'Record updated successfully';
            $_SESSION['show_modal'] = true;
            // Don't redirect - let the page render with the modal
            return;
        }
    } catch (PDOException $e) {
        $errorMessage = 'Error updating record: ' . $e->getMessage();
        logError($errorMessage);
        
        if (isAjax()) {
            jsonResponse(['success' => false, 'message' => $errorMessage], 500);
        } else {
            $_SESSION['error_message'] = $errorMessage;
            $_SESSION['show_modal'] = true;
            return;
        }
    }
}

/**
 * Handle record deletion (soft delete)
 */
function handleDelete(string $table, $id, string $primaryKey): void {
    $pdo = db()->pdo();
    
    // Check if table has soft delete column
    $columns = db()->getColumns($table);
    $hasDeletedAt = false;
    
    foreach ($columns as $column) {
        if ($column['Field'] === 'deleted_at') {
            $hasDeletedAt = true;
            break;
        }
    }
    
    if ($hasDeletedAt) {
        // Soft delete
        $sql = 'UPDATE `' . $table . '` SET deleted_at = NOW() WHERE `' . $primaryKey . '` = ?';
    } else {
        // Hard delete
        $sql = 'DELETE FROM `' . $table . '` WHERE `' . $primaryKey . '` = ?';
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    
    if (isAjax()) {
        jsonResponse(['success' => true, 'message' => 'Record deleted successfully']);
    } else {
        // Set success message in session and render page with modal
        $_SESSION['success_message'] = 'Record deleted successfully';
        $_SESSION['show_modal'] = true;
        // Don't redirect - let the page render with the modal
        return;
    }
}

/**
 * Handle record restoration
 */
function handleRestore(string $table, $id, string $primaryKey): void {
    $pdo = db()->pdo();
    
    $sql = 'UPDATE `' . $table . '` SET deleted_at = NULL WHERE `' . $primaryKey . '` = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    
    if (isAjax()) {
        jsonResponse(['success' => true, 'message' => 'Record restored successfully']);
    } else {
        // Set success message in session and render page with modal
        $_SESSION['success_message'] = 'Record restored successfully';
        $_SESSION['show_modal'] = true;
        // Don't redirect - let the page render with the modal
        return;
    }
}

/**
 * Handle CSV export
 */
function handleExportCsv(string $table, array $columns): void {
    // Implementation for CSV export
    $rows = getTableRows($table, $columns);
    
    $filename = humanizeTable($table) . '_Export_' . date('Y-m-d_H-i-s') . '.csv';
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    
    $output = fopen('php://output', 'w');
    
    // Add headers
    $headers = [];
    foreach ($columns as $column) {
        if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
            $headers[] = formatFieldLabel($column['Field']);
        }
    }
    fputcsv($output, $headers);
    
    // Add data
    foreach ($rows as $row) {
        $data = [];
        foreach ($columns as $column) {
            if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
                $data[] = $row[$column['Field']] ?? '';
            }
        }
        fputcsv($output, $data);
    }
    
    fclose($output);
    exit;
}

/**
 * Handle PDF export
 */
function handleExportPdf(string $table, array $columns): void {
    // Basic PDF export (you might want to use a library like TCPDF or FPDF)
    $rows = getTableRows($table, $columns);
    
    header('Content-Type: text/html');
    echo '<!DOCTYPE html><html><head><title>' . humanizeTable($table) . ' Report</title>';
    echo '<style>body{font-family:Arial,sans-serif;margin:40px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #ddd;padding:8px;text-align:left;}th{background-color:#f2f2f2;}</style>';
    echo '</head><body>';
    echo '<h1>' . humanizeTable($table) . ' Report</h1>';
    echo '<p>Generated on: ' . date('Y-m-d H:i:s') . '</p>';
    
    echo '<table><thead><tr>';
    foreach ($columns as $column) {
        if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
            echo '<th>' . h(formatFieldLabel($column['Field'])) . '</th>';
        }
    }
    echo '</tr></thead><tbody>';
    
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($columns as $column) {
            if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
                echo '<td>' . h($row[$column['Field']] ?? '') . '</td>';
            }
        }
        echo '</tr>';
    }
    
    echo '</tbody></table></body></html>';
    exit;
}

/**
 * Get table rows with pagination and search
 */
function getTableRows(string $table, array $columns, int $limit = 1000, int $offset = 0, string $search = '', bool $showDeleted = false): array {
    $pdo = db()->pdo();
    
    $wheres = [];
    $params = [];
    
    // Check if table has deleted_at column
    $hasDeletedAt = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'deleted_at') {
            $hasDeletedAt = true;
            break;
        }
    }
    
    // Soft delete filter (only if table has deleted_at column)
    if ($hasDeletedAt) {
        if ($showDeleted) {
            $wheres[] = 'deleted_at IS NOT NULL';
        } else {
            $wheres[] = 'deleted_at IS NULL';
        }
    }
    
    // Search filter
    if ($search !== '') {
        $searchConditions = [];
        foreach ($columns as $column) {
            if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
                $searchConditions[] = '`' . $column['Field'] . '` LIKE ?';
                $params[] = '%' . $search . '%';
            }
        }
        if (!empty($searchConditions)) {
            $wheres[] = '(' . implode(' OR ', $searchConditions) . ')';
        }
    }
    
    // Special filtering for students viewing course table
    if ($table === 'tblcourse') {
        $user = getCurrentUser();
        if ($user && $user['role_name'] === 'student') {
            // Get student's ID
            $student_id = $user['student_id'] ?? null;
            
            if (!$student_id) {
                // Try to find student by email or name
                $stmt = $pdo->prepare('
                    SELECT student_id
                    FROM tblstudent s 
                    WHERE (s.email = ? OR (s.first_name = ? AND s.last_name = ?)) 
                    AND s.deleted_at IS NULL
                    LIMIT 1
                ');
                $stmt->execute([$user['email'], $user['first_name'], $user['last_name']]);
                $studentRecord = $stmt->fetch();
                $student_id = $studentRecord['student_id'] ?? null;
            }
            
            if ($student_id) {
                // Filter courses to only those assigned to this student
                $wheres[] = 'course_id IN (
                    SELECT course_id 
                    FROM tblstudent_course 
                    WHERE student_id = ? AND deleted_at IS NULL
                )';
                $params[] = $student_id;
            } else {
                // If no valid student record, show no courses
                $wheres[] = '1 = 0';
            }
        }
    }
    
    $whereSql = !empty($wheres) ? 'WHERE ' . implode(' AND ', $wheres) : '';
    $sql = 'SELECT * FROM `' . $table . '` ' . $whereSql . ' ORDER BY ' . (db()->getPrimaryKey($table) ?: '1') . ' DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

/**
 * Get student rows with program and year level information
 */
function getStudentRows(string $table, array $columns, int $limit = 1000, int $offset = 0, string $search = '', bool $showDeleted = false): array {
    $pdo = db()->pdo();
    
    $wheres = [];
    $params = [];
    
    // Check if table has deleted_at column
    $hasDeletedAt = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'deleted_at') {
            $hasDeletedAt = true;
            break;
        }
    }
    
    // Soft delete filter (only if table has deleted_at column)
    if ($hasDeletedAt) {
        if ($showDeleted) {
            $wheres[] = 's.deleted_at IS NOT NULL';
        } else {
            $wheres[] = 's.deleted_at IS NULL';
        }
    }
    
    // Search filter
    if ($search !== '') {
        $searchConditions = [
            's.student_no LIKE ?',
            's.first_name LIKE ?',
            's.last_name LIKE ?',
            's.email LIKE ?',
            'p.program_name LIKE ?'
        ];
        $searchTerm = '%' . $search . '%';
        $params = array_fill(0, count($searchConditions), $searchTerm);
        $wheres[] = '(' . implode(' OR ', $searchConditions) . ')';
    }
    
    // Program filter
    $programFilter = $_GET['program_filter'] ?? '';
    if ($programFilter !== '') {
        $wheres[] = 's.program_id = ?';
        $params[] = (int)$programFilter;
    }
    
    // Year level filter
    $yearFilter = $_GET['year_filter'] ?? '';
    if ($yearFilter !== '') {
        $wheres[] = 's.year_level = ?';
        $params[] = (int)$yearFilter;
    }
    
    $whereSql = !empty($wheres) ? 'WHERE ' . implode(' AND ', $wheres) : '';
    
    // Fetch students with pagination (15 per page)
    $sql = 'SELECT s.*, p.program_name, p.program_code 
            FROM tblstudent s 
            LEFT JOIN tblprogram p ON s.program_id = p.program_id 
            ' . $whereSql . ' 
            ORDER BY p.program_name, s.year_level, s.last_name, s.first_name 
            LIMIT ' . $limit . ' OFFSET ' . $offset;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

/**
 * Check if column is auto-increment
 */
function isAutoIncrementColumn(array $column): bool {
    $extra = strtolower($column['Extra'] ?? '');
    return str_contains($extra, 'auto_increment');
}

/**
 * Render dashboard page
 */
function renderDashboard(array $tables): void {
    // Redirect students to their specialized dashboard
    $user = getCurrentUser();
    if ($user && $user['role_name'] === 'student') {
        redirect(baseUrl() . 'student_dashboard.php');
        return;
    }
    
    renderHeader('Dashboard', false);
    
    Template::set('tables', $tables);
    Template::display('pages/dashboard');
    
    renderFooter();
}

/**
 * Render students view page with grouping by program and year level
 */
function renderStudentsView(string $table, array $columns, ?string $primaryKey, array $allColumns = []): void {
    $search = $_GET['q'] ?? '';
    $showDeleted = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = 15; // 15 students per page
    $offset = ($page - 1) * $pageSize;
    
    // Use allColumns for queries (includes deleted_at), fallback to columns if not provided
    $queryColumns = !empty($allColumns) ? $allColumns : $columns;
    
    // Get rows and total count with program and year level info
    $rows = getStudentRows($table, $queryColumns, $pageSize, $offset, $search, $showDeleted);
    $totalRows = getTotalStudentCount($search, $showDeleted);
    $totalPages = max(1, ceil($totalRows / $pageSize));
    
    renderHeader(humanizeTable($table), true);
    
    // Show success message if exists
    if (isset($_SESSION['success_message'])) {
        Template::set('successMessage', $_SESSION['success_message']);
        unset($_SESSION['success_message']);
    }
    
    // Show error message if exists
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
    $search = $_GET['q'] ?? '';
    $showDeleted = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = config()['app']['page_size'];
    $offset = ($page - 1) * $pageSize;
    
    // Use allColumns for queries (includes deleted_at), fallback to columns if not provided
    $queryColumns = !empty($allColumns) ? $allColumns : $columns;
    
    // Get rows and total count
    $rows = getTableRows($table, $queryColumns, $pageSize, $offset, $search, $showDeleted);
    $totalRows = getTotalRowCount($table, $queryColumns, $search, $showDeleted);
    $totalPages = max(1, ceil($totalRows / $pageSize));
    
    renderHeader(humanizeTable($table), true);
    
    // Show success message if exists
    if (isset($_SESSION['success_message'])) {
        Template::set('successMessage', $_SESSION['success_message']);
        unset($_SESSION['success_message']);
    }
    
    // Show error message if exists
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
 * Get total row count for pagination
 */
function getTotalRowCount(string $table, array $columns, string $search = '', bool $showDeleted = false): int {
    $pdo = db()->pdo();
    
    $wheres = [];
    $params = [];
    
    // Check if table has deleted_at column
    $hasDeletedAt = false;
    foreach ($columns as $column) {
        if ($column['Field'] === 'deleted_at') {
            $hasDeletedAt = true;
            break;
        }
    }
    
    // Soft delete filter (only if table has deleted_at column)
    if ($hasDeletedAt) {
        if ($showDeleted) {
            $wheres[] = 'deleted_at IS NOT NULL';
        } else {
            $wheres[] = 'deleted_at IS NULL';
        }
    }
    
    // Search filter
    if ($search !== '') {
        $searchConditions = [];
        foreach ($columns as $column) {
            if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
                $searchConditions[] = '`' . $column['Field'] . '` LIKE ?';
                $params[] = '%' . $search . '%';
            }
        }
        if (!empty($searchConditions)) {
            $wheres[] = '(' . implode(' OR ', $searchConditions) . ')';
        }
    }
    
    // Special filtering for students viewing course table
    if ($table === 'tblcourse') {
        $user = getCurrentUser();
        if ($user && $user['role_name'] === 'student') {
            // Get student's ID
            $student_id = $user['student_id'] ?? null;
            
            if (!$student_id) {
                // Try to find student by email or name
                $stmt = $pdo->prepare('
                    SELECT student_id
                    FROM tblstudent s 
                    WHERE (s.email = ? OR (s.first_name = ? AND s.last_name = ?)) 
                    AND s.deleted_at IS NULL
                    LIMIT 1
                ');
                $stmt->execute([$user['email'], $user['first_name'], $user['last_name']]);
                $studentRecord = $stmt->fetch();
                $student_id = $studentRecord['student_id'] ?? null;
            }
            
            if ($student_id) {
                // Filter courses to only those assigned to this student
                $wheres[] = 'course_id IN (
                    SELECT course_id 
                    FROM tblstudent_course 
                    WHERE student_id = ? AND deleted_at IS NULL
                )';
                $params[] = $student_id;
            } else {
                // If no valid student record, show no courses
                $wheres[] = '1 = 0';
            }
        }
    }
    
    $whereSql = !empty($wheres) ? 'WHERE ' . implode(' AND ', $wheres) : '';
    $sql = 'SELECT COUNT(*) FROM `' . $table . '` ' . $whereSql;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return (int)$stmt->fetchColumn();
}

/**
 * Get total student count for pagination with filters
 */
function getTotalStudentCount(string $search = '', bool $showDeleted = false): int {
    $pdo = db()->pdo();
    
    $wheres = [];
    $params = [];
    
    // Soft delete filter
    if ($showDeleted) {
        $wheres[] = 's.deleted_at IS NOT NULL';
    } else {
        $wheres[] = 's.deleted_at IS NULL';
    }
    
    // Search filter
    if ($search !== '') {
        $searchConditions = [
            's.student_no LIKE ?',
            's.first_name LIKE ?',
            's.last_name LIKE ?',
            's.email LIKE ?',
            'p.program_name LIKE ?'
        ];
        $searchTerm = '%' . $search . '%';
        $params = array_fill(0, count($searchConditions), $searchTerm);
        $wheres[] = '(' . implode(' OR ', $searchConditions) . ')';
    }
    
    // Program filter
    $programFilter = $_GET['program_filter'] ?? '';
    if ($programFilter !== '') {
        $wheres[] = 's.program_id = ?';
        $params[] = (int)$programFilter;
    }
    
    // Year level filter
    $yearFilter = $_GET['year_filter'] ?? '';
    if ($yearFilter !== '') {
        $wheres[] = 's.year_level = ?';
        $params[] = (int)$yearFilter;
    }
    
    $whereSql = !empty($wheres) ? 'WHERE ' . implode(' AND ', $wheres) : '';
    
    $sql = 'SELECT COUNT(*) FROM tblstudent s 
            LEFT JOIN tblprogram p ON s.program_id = p.program_id 
            ' . $whereSql;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return (int)$stmt->fetchColumn();
}