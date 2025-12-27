<?php
/**
 * Template and View Helper Functions
 */

class Template {
    private static array $data = [];
    
    /**
     * Set template data
     */
    public static function set(string $key, $value): void {
        self::$data[$key] = $value;
    }
    
    /**
     * Get template data
     */
    public static function get(string $key, $default = null) {
        return self::$data[$key] ?? $default;
    }
    
    /**
     * Render template file
     */
    public static function render(string $template, array $data = []): string {
        // Merge with global template data
        $templateData = array_merge(self::$data, $data);
        
        // Extract variables for template
        extract($templateData);
        
        // Start output buffering
        ob_start();
        
        // Include template file
        $templatePath = __DIR__ . '/../templates/' . $template . '.php';
        if (file_exists($templatePath)) {
            include $templatePath;
        } else {
            throw new Exception("Template not found: {$template}");
        }
        
        // Return buffered content
        return ob_get_clean();
    }
    
    /**
     * Render and output template
     */
    public static function display(string $template, array $data = []): void {
        echo self::render($template, $data);
    }
}

/**
 * Render page header
 */
function renderHeader(string $title, bool $showSidebar = true): void {
    Template::set('pageTitle', $title);
    Template::set('showSidebar', $showSidebar);
    Template::set('csrfToken', generateCsrfToken());
    Template::display('layout/header');
}

/**
 * Render page footer
 */
function renderFooter(): void {
    Template::display('layout/footer');
}

/**
 * Render sidebar navigation
 */
function renderSidebar(): void {
    $tables = array_map(function($row) { return $row[0]; }, db()->listTables());
    Template::set('tables', $tables);
    Template::set('currentTable', $_GET['table'] ?? '');
    Template::display('layout/sidebar');
}

/**
 * Render data table
 */
function renderTable(string $table, array $columns, array $rows, ?string $primaryKey, bool $withActions = true): void {
    // Filter out deleted_at column from display
    $visibleColumns = array_filter($columns, fn($c) => $c['Field'] !== 'deleted_at' && $c['Field'] !== 'is_deleted');
    
    Template::display('components/table', [
        'table' => $table,
        'columns' => $visibleColumns,
        'rows' => $rows,
        'primaryKey' => $primaryKey,
        'withActions' => $withActions
    ]);
}

/**
 * Render form
 */
function renderForm(string $table, array $columns, ?string $primaryKey, ?array $row = null): void {
    $foreignKeys = db()->getForeignKeys($table);
    
    Template::display('components/form', [
        'table' => $table,
        'columns' => $columns,
        'primaryKey' => $primaryKey,
        'row' => $row,
        'foreignKeys' => $foreignKeys,
        'isEdit' => $row !== null
    ]);
}

/**
 * Render pagination
 */
function renderPagination(int $currentPage, int $totalPages, string $baseUrl): void {
    Template::display('components/pagination', [
        'currentPage' => $currentPage,
        'totalPages' => $totalPages,
        'baseUrl' => $baseUrl
    ]);
}

/**
 * Render alert message
 */
function renderAlert(string $message, string $type = 'info'): void {
    Template::display('components/alert', [
        'message' => $message,
        'type' => $type
    ]);
}