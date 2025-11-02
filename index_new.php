<?php
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/views/base.php';

// Auto-load controllers
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/controllers/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

$cfg = config();
$database = db();

$table = $_GET['table'] ?? '';
$action = $_GET['action'] ?? '';

// Discover tables and map to names
$tables = array_map(function($row) {
    return $row[0];
}, $database->listTables());

// Only allow tables in schema; if none selected, stay on landing
if ($table !== '' && !in_array($table, $tables, true)) {
    $table = '';
}

// Landing page (no table selected)
if ($table === '') {
    render_header('Welcome');
    if (empty($tables)) {
        echo '<p>No tables in database.</p>';
    } else {
        echo '<section class="hero">'
            . '<h2>Welcome</h2>'
            . '<p>Use the menu on the left to choose a dataset to manage.</p>'
            . '</section>';
    }
    render_footer();
    exit;
}

// Get controller for the table
$controllerClass = getControllerClass($table);
if (!class_exists($controllerClass)) {
    die('Controller not found for table: ' . $table);
}

$controller = new $controllerClass();

// Handle CSV export
if ($action === 'export_csv') {
    $rows = $controller->exportCsv($_GET['q'] ?? '');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $table . '_' . date('Ymd_His') . '.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, array_map(fn($c) => $c['Field'], $controller->getColumns()));
    foreach ($rows as $r) { 
        fputcsv($out, array_map(fn($c) => $r[$c['Field']] ?? '', $controller->getColumns())); 
    }
    fclose($out);
    exit;
}

// Handle print view
if ($action === 'print') {
    render_header('Print ' . $table);
    echo '<div class="print-area">';
    list($rows, $total) = $controller->list(100000, $_GET['q'] ?? '');
    echo render_table_html($table, $controller->getColumns(), $rows, $controller->getPrimaryKey(), false);
    echo '</div>';
    echo '<script>window.print();</script>';
    render_footer();
    exit;
}

// Handle CRUD operations
if ($action === 'create' && request_method() === 'POST') {
    $result = $controller->create($_POST);
    if ($result['success']) {
        redirect(base_url() . '?table=' . urlencode($table) . '&success=created');
    } else {
        render_header('Create ' . $table);
        echo '<div class="alert error">' . h(implode(' ', $result['errors'])) . '</div>';
        echo render_form_html($table, $controller->getColumns(), $controller->getPrimaryKey(), $controller->getForeignKeys(), $_POST);
        render_footer();
        exit;
    }
}

if ($action === 'update' && request_method() === 'POST') {
    $id = $_GET['id'] ?? '';
    $controller->update($id, $_POST);
    redirect(base_url() . '?table=' . urlencode($table) . '&success=updated');
}

if ($action === 'delete' && request_method() === 'POST') {
    $id = $_GET['id'] ?? '';
    $result = $controller->delete($id);
    if ($result['success']) {
        redirect(base_url() . '?table=' . urlencode($table) . '&success=deleted');
    } else {
        render_header('Delete ' . $table);
        echo '<div class="alert error">' . h($result['error']) . '</div>';
        echo '<p><a class="button" href="' . h(base_url() . '?table=' . urlencode($table)) . '">Back</a></p>';
        render_footer();
        exit;
    }
}

// Handle edit view
if ($action === 'edit' && $controller->getPrimaryKey()) {
    $pdo = db()->pdo();
    $id = $_GET['id'] ?? '';
    $stmt = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE `' . $controller->getPrimaryKey() . '` = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    render_header('Edit ' . $table);
    echo render_form_html($table, $controller->getColumns(), $controller->getPrimaryKey(), $controller->getForeignKeys(), $row ?: null);
    render_footer();
    exit;
}

// Main list view
render_header(humanize_table($table) . ' - List');
echo '<div class="page-header">'
    . '<div class="title">' . h(humanize_table($table)) . '</div>'
    . '<div class="subtitle">' . h($table) . '</div>'
    . '</div>';

// Success alerts
$success = $_GET['success'] ?? '';
if ($success) {
    $messages = [
        'created' => 'Record created successfully.',
        'updated' => 'Record updated successfully.',
        'deleted' => 'Record deleted successfully.'
    ];
    if (isset($messages[$success])) {
        echo '<div class="alert success">' . h($messages[$success]) . '</div>';
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
list($rows, $total) = $controller->list($page, $q);

echo '<div class="toolbar">';
echo '<form method="get" class="search-form">';
echo '<input type="hidden" name="table" value="' . h($table) . '">';
echo '<input class="input" type="text" name="q" placeholder="Search ' . h(humanize_table($table)) . '" value="' . h($q) . '">';
echo '<button class="btn" type="submit">Search</button>';
echo '<a class="btn secondary" href="' . h(base_url() . '?table=' . urlencode($table) . '&action=export_csv&q=' . urlencode($q)) . '">Export CSV</a>';
echo '<a class="btn secondary" target="_blank" href="' . h(base_url() . '?table=' . urlencode($table) . '&action=print&q=' . urlencode($q)) . '">Print</a>';
echo '</form>';
echo '</div>';

echo render_table_html($table, $controller->getColumns(), $rows, $controller->getPrimaryKey(), true);

// Pagination
$pageSize = (int)$cfg['app']['page_size'];
$pages = $total > 0 ? (int)ceil($total / $pageSize) : 1;
if ($pages > 1) {
    echo '<div class="pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $cls = $i === $page ? ' class="active"' : '';
        $href = base_url() . '?table=' . urlencode($table) . '&page=' . $i . '&q=' . urlencode($q);
        echo '<a' . $cls . ' href="' . h($href) . '">' . $i . '</a>';
    }
    echo '</div>';
}

// Create button and modal
echo render_create_button($table);
echo render_create_modal($table, $controller->getColumns(), $controller->getPrimaryKey(), $controller->getForeignKeys());

render_footer();

function getControllerClass($table) {
    $map = [
        'tbldepartment' => 'DepartmentController',
        'tblcourse' => 'CourseController',
        'tblinstructor' => 'InstructorController',
        'tblprogram' => 'ProgramController',
        'tblstudent' => 'StudentController',
        'tblroom' => 'RoomController',
        'tblterm' => 'TermController',
        'tblsection' => 'SectionController',
        'tblenrollment' => 'EnrollmentController',
        'tblcourseprerequisite' => 'CoursePrerequisiteController'
    ];
    return $map[$table] ?? 'BaseController';
}
