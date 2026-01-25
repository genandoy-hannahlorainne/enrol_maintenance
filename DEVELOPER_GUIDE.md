# Developer Guide: DBA Enrollment Management System

## Quick Start

### Project Structure
```
enrol_maintenance/
├── includes/
│   ├── controllers/          # Business logic
│   ├── auth.php             # Authentication functions
│   ├── config.php           # Configuration
│   ├── database.php         # Database connection
│   ├── functions.php        # Helper functions
│   └── template.php         # Template rendering
├── templates/
│   ├── layout/              # Header/footer templates
│   ├── pages/               # Page templates
│   └── components/          # Reusable components
├── assets/
│   ├── css/                 # Stylesheets
│   ├── js/                  # JavaScript files
│   └── icons/               # Icon assets
├── migrations/              # Database migrations
├── docs/                    # Documentation
└── [page].php              # Entry point files
```

---

## Working with Controllers

### Creating a New Controller

```php
<?php
// includes/controllers/MyController.php

class MyController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db()->pdo();
    }

    /**
     * Get data
     */
    public function getData(): array {
        try {
            $stmt = $this->pdo->query('SELECT * FROM mytable');
            return $stmt->fetchAll() ?: [];
        } catch (Exception $e) {
            logError('Error fetching data: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Create record
     */
    public function create(array $data): array {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO mytable (name) VALUES (?)');
            $stmt->execute([$data['name']]);
            return ['success' => true, 'message' => 'Created successfully'];
        } catch (Exception $e) {
            logError('Error creating record: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error creating record'];
        }
    }
}
```

### Using a Controller in a Page

```php
<?php
// mypage.php

session_start();
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/controllers/MyController.php';

// Require authentication
requireLogin();

$controller = new MyController();
$data = $controller->getData();

// Render template
renderHeader('My Page', true);
Template::display('pages/mypage', ['data' => $data]);
renderFooter();
```

---

## Working with Templates

### Creating a Template

```php
<?php
// templates/pages/mypage.php
?>

<div class="page-container">
    <h1>My Page</h1>
    
    <?php foreach ($data as $item): ?>
        <div class="item">
            <h2><?php echo h($item['name']); ?></h2>
            <p><?php echo h($item['description']); ?></p>
        </div>
    <?php endforeach; ?>
</div>

<link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/mypage.css">
<script src="<?php echo baseUrl(); ?>assets/js/mypage.js"></script>
```

### Using Template Variables

```php
// In your page.php
Template::display('pages/mypage', [
    'title' => 'My Page',
    'data' => $data,
    'user' => $user
]);

// In your template
<?php echo h($title); ?>
<?php echo h($user['name']); ?>
```

---

## Working with CSS

### CSS File Structure

```css
/* assets/css/mypage.css */

/* Layout */
.page-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem;
}

/* Components */
.item {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 1rem;
    margin-bottom: 1rem;
}

.item h2 {
    margin: 0 0 0.5rem 0;
    font-size: 1.125rem;
    font-weight: 600;
}

/* Responsive */
@media (max-width: 768px) {
    .page-container {
        padding: 1rem;
    }
}
```

### Using Bento UI Design System

The project uses a custom Bento UI design system. Key colors and styles:

```css
/* Primary colors */
--bento-primary: #3b82f6;
--bento-secondary: #6366f1;
--bento-success: #10b981;
--bento-warning: #f59e0b;
--bento-danger: #ef4444;

/* Neutral colors */
--bento-background: #f9fafb;
--bento-border: #e5e7eb;
--bento-text: #111827;
--bento-text-secondary: #6b7280;

/* Spacing */
--bento-spacing-xs: 0.25rem;
--bento-spacing-sm: 0.5rem;
--bento-spacing-md: 1rem;
--bento-spacing-lg: 1.5rem;
--bento-spacing-xl: 2rem;
```

---

## Working with JavaScript

### JavaScript File Structure

```javascript
// assets/js/mypage.js

document.addEventListener('DOMContentLoaded', function() {
    // Initialize
    const form = document.getElementById('myForm');
    
    // Event listeners
    form.addEventListener('submit', handleSubmit);
    
    // Functions
    function handleSubmit(e) {
        e.preventDefault();
        // Handle form submission
    }
});
```

### Common Patterns

#### Form Submission
```javascript
const form = document.getElementById('myForm');
form.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(form);
    
    fetch(form.action, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Handle success
        } else {
            // Handle error
        }
    });
});
```

#### AJAX Request
```javascript
fetch('/api/endpoint', {
    method: 'GET',
    headers: {
        'Content-Type': 'application/json'
    }
})
.then(response => response.json())
.then(data => {
    // Handle data
});
```

---

## Common Functions

### Helper Functions

```php
// Authentication
requireLogin();                    // Require user to be logged in
hasRole('admin');                 // Check if user has role
getCurrentUser();                 // Get current user data
isLoggedIn();                     // Check if user is logged in

// Utilities
h($string);                       // HTML escape string
baseUrl();                        // Get base URL
redirect($url);                   // Redirect to URL
config();                         // Get configuration

// Database
db();                             // Get database instance
db()->pdo();                      // Get PDO connection
db()->listTables();               // List all tables

// CSRF
generateCsrfToken();              // Generate CSRF token
verifyCsrfToken($token);          // Verify CSRF token

// Logging
logError($message);               // Log error message
```

### Template Functions

```php
// Rendering
renderHeader($title, $showSidebar);    // Render page header
renderFooter();                        // Render page footer
renderAlert($message, $type);          // Render alert
renderTable($table, $columns, $rows);  // Render table
renderForm($table, $columns);          // Render form

// Template class
Template::set($key, $value);           // Set template variable
Template::get($key);                   // Get template variable
Template::display($template, $data);   // Display template
Template::render($template, $data);    // Render template to string
```

---

## Database Operations

### Using PDO

```php
$pdo = db()->pdo();

// SELECT
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

// INSERT
$stmt = $pdo->prepare('INSERT INTO users (name, email) VALUES (?, ?)');
$stmt->execute([$name, $email]);
$id = $pdo->lastInsertId();

// UPDATE
$stmt = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
$stmt->execute([$name, $id]);

// DELETE (soft delete)
$stmt = $pdo->prepare('UPDATE users SET deleted_at = NOW() WHERE id = ?');
$stmt->execute([$id]);
```

### Error Handling

```php
try {
    $stmt = $pdo->prepare('SELECT * FROM users');
    $stmt->execute();
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    logError('Database error: ' . $e->getMessage());
    return ['success' => false, 'message' => 'Database error'];
}
```

---

## Security Best Practices

### Input Validation

```php
// Always validate and sanitize input
$email = trim($_POST['email'] ?? '');
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    return ['success' => false, 'message' => 'Invalid email'];
}

// Use prepared statements to prevent SQL injection
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
$stmt->execute([$email]);
```

### CSRF Protection

```php
// Generate token in form
<input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

// Verify token in controller
$token = $_POST['csrf_token'] ?? '';
if (!verifyCsrfToken($token)) {
    return ['success' => false, 'message' => 'Invalid security token'];
}
```

### XSS Prevention

```php
// Always escape output
<?php echo h($user['name']); ?>

// Never output unescaped user input
<?php echo $user['name']; ?>  // ❌ WRONG
<?php echo h($user['name']); ?> // ✅ CORRECT
```

### Authorization

```php
// Check user role
if (!hasRole('admin')) {
    renderError('Access Denied', 'Only admins can access this page');
    exit;
}

// Check specific permission
if ($user['role_name'] !== 'student') {
    redirect(baseUrl() . 'index.php');
}
```

---

## Debugging

### Enable Debug Mode

```php
// In includes/config.php
'debug' => true,  // Set to true for development
```

### Logging

```php
// Log errors
logError('Something went wrong: ' . $e->getMessage());

// Check logs in your error log file
```

### Browser DevTools

1. Open DevTools (F12)
2. Check Console for JavaScript errors
3. Check Network tab for failed requests
4. Check Application tab for stored data

---

## Common Issues & Solutions

### Issue: Template not found
**Solution:** Check template path in `Template::display()`
```php
// ❌ WRONG
Template::display('mypage', $data);

// ✅ CORRECT
Template::display('pages/mypage', $data);
```

### Issue: Variable not available in template
**Solution:** Pass variable in data array
```php
// ❌ WRONG
$myVar = 'value';
Template::display('pages/mypage');

// ✅ CORRECT
Template::display('pages/mypage', ['myVar' => 'value']);
```

### Issue: CSS/JS not loading
**Solution:** Check file paths
```php
// ✅ CORRECT
<link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/mypage.css">
<script src="<?php echo baseUrl(); ?>assets/js/mypage.js"></script>
```

### Issue: CSRF token error
**Solution:** Include token in form
```php
// ✅ CORRECT
<form method="post">
    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
    <!-- form fields -->
</form>
```

---

## Testing

### Manual Testing Checklist

- [ ] Page loads without errors
- [ ] All forms submit correctly
- [ ] All links work
- [ ] CSS loads and displays correctly
- [ ] JavaScript interactions work
- [ ] Authorization checks work
- [ ] Error messages display correctly
- [ ] Success messages display correctly

### Automated Testing

```php
// Example unit test for controller
class MyControllerTest {
    public function testGetData() {
        $controller = new MyController();
        $data = $controller->getData();
        
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);
    }
}
```

---

## Resources

- **Documentation:** See `docs/` folder
- **Code Review:** See `CODE_REVIEW.md`
- **Refactoring Progress:** See `REFACTORING_PROGRESS.md`
- **Refactoring Complete:** See `REFACTORING_COMPLETE.md`

---

## Support

For questions or issues:
1. Check the relevant documentation
2. Review similar implementations in the codebase
3. Check the error logs
4. Review the CODE_REVIEW.md for best practices

---

**Last Updated:** January 7, 2026  
**Version:** 1.0
