<?php
/**
 * Global Helper Functions
 */

/**
 * Get application configuration
 */
function config(): array {
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    return $config;
}

/**
 * Get database instance
 */
function db(): Database {
    static $db = null;
    if ($db === null) {
        $config = config();
        $db = Database::getInstance($config['db']);
    }
    return $db;
}

/**
 * HTML escape function
 */
function h(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Get request method
 */
function getRequestMethod(): string {
    return $_SERVER['REQUEST_METHOD'] ?? 'GET';
}

/**
 * Get base URL
 */
function baseUrl(): string {
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return $dir === '' ? '/' : $dir . '/';
}

/**
 * Redirect to URL
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/**
 * Check if array is associative
 */
function isAssoc(array $array): bool {
    return array_keys($array) !== range(0, count($array) - 1);
}

/**
 * Parse integer or return null
 */
function parseIntOrNull($value): ?int {
    if ($value === '' || $value === null) return null;
    return is_numeric($value) ? (int)$value : null;
}

/**
 * Parse float or return null
 */
function parseFloatOrNull($value): ?float {
    if ($value === '' || $value === null) return null;
    return is_numeric($value) ? (float)$value : null;
}

/**
 * Check if column is date type
 */
function isDateColumn(string $type): bool {
    $type = strtolower($type);
    return str_contains($type, 'date') || str_contains($type, 'time');
}

/**
 * Humanize table name
 */
function humanizeTable(string $table): string {
    // Remove common prefixes
    if (stripos($table, 'tbl') === 0) {
        $name = substr($table, 3);
    } elseif (stripos($table, 'tb') === 0) {
        $name = substr($table, 2);
    } elseif (stripos($table, 't_') === 0) {
        $name = substr($table, 2);
    } else {
        $name = $table;
    }
    
    // Replace underscores and capitalize
    $name = str_replace('_', ' ', $name);
    return ucwords($name);
}

/**
 * Format field label for forms
 */
function formatFieldLabel(string $field): string {
    $label = str_replace('_', ' ', $field);
    return ucwords($label);
}

/**
 * Check if request is AJAX
 */
function isAjax(): bool {
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
              strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    
    $acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
    $wantsJson = strpos($acceptHeader, 'application/json') !== false;
    
    return $isAjax || $wantsJson;
}

/**
 * Send JSON response
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Log error message
 */
function logError(string $message, array $context = []): void {
    $config = config();
    if ($config['app']['debug']) {
        error_log($message . (!empty($context) ? ' Context: ' . json_encode($context) : ''));
    }
}

/**
 * Generate CSRF token
 */
function generateCsrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken(string $token): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get icon HTML
 */
function icon(string $name, string $class = 'icon', string $alt = ''): string {
    $altText = $alt ?: ucfirst(str_replace('-', ' ', $name));
    $baseUrl = baseUrl();
    $basePath = $_SERVER['DOCUMENT_ROOT'] . rtrim($baseUrl, '/') . '/assets/icons/';
    
    // Check for PNG first, then SVG
    $extensions = ['png', 'svg'];
    foreach ($extensions as $ext) {
        $iconPath = $baseUrl . 'assets/icons/' . $name . '.' . $ext;
        $fullPath = $basePath . $name . '.' . $ext;
        
        if (file_exists($fullPath)) {
            return '<img src="' . h($iconPath) . '" alt="' . h($altText) . '" class="' . h($class) . '">';
        }
    }
    
    // Fallback to text if icon doesn't exist
    return '<span class="' . h($class) . ' icon-fallback">' . h($altText) . '</span>';
}

/**
 * Get inline SVG icon or PNG image
 */
function iconSvg(string $name, string $class = 'icon'): string {
    $baseUrl = baseUrl();
    $basePath = $_SERVER['DOCUMENT_ROOT'] . rtrim($baseUrl, '/') . '/assets/icons/';
    
    // Check for PNG first
    $pngPath = $basePath . $name . '.png';
    if (file_exists($pngPath)) {
        $iconUrl = $baseUrl . 'assets/icons/' . $name . '.png';
        $altText = ucfirst(str_replace('-', ' ', $name));
        return '<img src="' . h($iconUrl) . '" alt="' . h($altText) . '" class="' . h($class) . '">';
    }
    
    // Then check for SVG
    $svgPath = $basePath . $name . '.svg';
    if (file_exists($svgPath)) {
        $svg = file_get_contents($svgPath);
        // Add class to SVG
        if ($class && strpos($svg, 'class=') === false) {
            $svg = str_replace('<svg', '<svg class="' . h($class) . '"', $svg);
        }
        return $svg;
    }
    
    // Fallback
    return '<span class="' . h($class) . ' icon-fallback">' . h(ucfirst(str_replace('-', ' ', $name))) . '</span>';
}