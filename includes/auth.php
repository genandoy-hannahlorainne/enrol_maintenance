<?php
/**
 * Authentication and Authorization System
 */

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user data
 */
function getCurrentUser(bool $refresh = false): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    
    static $user = null;
    
    // Force refresh if requested
    if ($refresh) {
        $user = null;
    }
    
    if ($user === null) {
        try {
            $pdo = db()->pdo();
            $stmt = $pdo->prepare('
                SELECT u.*, r.role_name, r.permissions, r.role_description
                FROM tbluser u 
                JOIN tblrole r ON u.role_id = r.role_id 
                WHERE u.user_id = ? AND u.is_active = 1 AND u.deleted_at IS NULL
            ');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();
            
            if ($user) {
                $user['permissions'] = json_decode($user['permissions'] ?? '[]', true);
            }
        } catch (PDOException $e) {
            // If database connection fails, log error and return null
            logError('Database connection error in getCurrentUser: ' . $e->getMessage());
            return null;
        }
    }
    
    return $user ?: null;
}

/**
 * Check if user has permission
 */
function hasPermission(string $permission): bool {
    $user = getCurrentUser();
    if (!$user) {
        return false;
    }
    
    $permissions = $user['permissions'] ?? [];
    
    // Super admin has all permissions
    if (in_array('*', $permissions)) {
        return true;
    }
    
    return in_array($permission, $permissions);
}

/**
 * Check if user has role
 */
function hasRole(string $roleName): bool {
    $user = getCurrentUser();
    return $user && $user['role_name'] === $roleName;
}

/**
 * Require login - redirect to login if not authenticated
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        redirect(baseUrl() . 'login.php');
    }
}

/**
 * Require permission - show error if not authorized
 */
function requirePermission(string $permission): void {
    requireLogin();
    
    if (!hasPermission($permission)) {
        http_response_code(403);
        renderError('Access Denied', 'You do not have permission to access this resource.');
        exit;
    }
}

/**
 * Login user
 */
function loginUser(string $username, string $password): array {
    $pdo = db()->pdo();
    
    // Get user with role information
    $stmt = $pdo->prepare('
        SELECT u.*, r.role_name, r.permissions 
        FROM tbluser u 
        JOIN tblrole r ON u.role_id = r.role_id 
        WHERE (u.username = ? OR u.email = ?) 
        AND u.is_active = 1 
        AND u.deleted_at IS NULL
    ');
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if (!$user) {
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
    // Check if account is locked
    if ($user['locked_until'] && new DateTime($user['locked_until']) > new DateTime()) {
        return ['success' => false, 'message' => 'Account is temporarily locked. Please try again later.'];
    }
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        // Increment login attempts
        incrementLoginAttempts($user['user_id']);
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    
    // Reset login attempts on successful login
    resetLoginAttempts($user['user_id']);
    
    // Update last login
    updateLastLogin($user['user_id']);
    
    // Get full name from student record if available
    $fullName = $user['username'];
    if ($user['student_id']) {
        $stmt = $pdo->prepare('
            SELECT CONCAT(first_name, " ", last_name) as full_name 
            FROM tblstudent 
            WHERE student_id = ?
        ');
        $stmt->execute([$user['student_id']]);
        $student = $stmt->fetch();
        if ($student && $student['full_name']) {
            $fullName = $student['full_name'];
        }
    }
    
    // Set session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role_name'] = $user['role_name'];
    $_SESSION['full_name'] = $fullName;
    
    // Create session record
    createUserSession($user['user_id']);
    
    return ['success' => true, 'user' => $user];
}

/**
 * Logout user
 */
function logoutUser(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (isLoggedIn()) {
        // Remove session record
        removeUserSession($_SESSION['user_id']);
    }
    
    // Clear session
    session_unset();
    session_destroy();
    
    // Start new session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Increment login attempts
 */
function incrementLoginAttempts(int $userId): void {
    $pdo = db()->pdo();
    
    $stmt = $pdo->prepare('
        UPDATE tbluser 
        SET login_attempts = login_attempts + 1,
            locked_until = CASE 
                WHEN login_attempts >= 4 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                ELSE locked_until 
            END
        WHERE user_id = ?
    ');
    $stmt->execute([$userId]);
}

/**
 * Reset login attempts
 */
function resetLoginAttempts(int $userId): void {
    $pdo = db()->pdo();
    
    $stmt = $pdo->prepare('
        UPDATE tbluser 
        SET login_attempts = 0, locked_until = NULL 
        WHERE user_id = ?
    ');
    $stmt->execute([$userId]);
}

/**
 * Update last login
 */
function updateLastLogin(int $userId): void {
    $pdo = db()->pdo();
    
    $stmt = $pdo->prepare('UPDATE tbluser SET last_login = NOW() WHERE user_id = ?');
    $stmt->execute([$userId]);
}

/**
 * Create user session record
 */
function createUserSession(int $userId): void {
    $pdo = db()->pdo();
    
    // Clean old sessions first
    $stmt = $pdo->prepare('DELETE FROM tbluser_session WHERE user_id = ? OR expires_at < NOW()');
    $stmt->execute([$userId]);
    
    // Create new session
    $sessionId = session_id();
    $expiresAt = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // 24 hours
    
    $stmt = $pdo->prepare('
        INSERT INTO tbluser_session (session_id, user_id, ip_address, user_agent, expires_at) 
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $sessionId,
        $userId,
        $_SERVER['REMOTE_ADDR'] ?? null,
        $_SERVER['HTTP_USER_AGENT'] ?? null,
        $expiresAt
    ]);
}

/**
 * Remove user session record
 */
function removeUserSession(int $userId): void {
    try {
        $pdo = db()->pdo();
        
        $stmt = $pdo->prepare('DELETE FROM tbluser_session WHERE user_id = ?');
        $stmt->execute([$userId]);
    } catch (Exception $e) {
        // If database is unavailable, just log and continue
        logError('Error removing user session: ' . $e->getMessage());
    }
}

/**
 * Get user permissions for role
 */
function getRolePermissions(string $roleName): array {
    $permissions = [
        'super_admin' => ['*'], // All permissions
        'faculty' => [
            'view_dashboard',
            'view_students',
            'view_courses',
            'view_sections',
            'view_enrollments',
            'manage_grades',
            'view_reports',
            'export_data'
        ],
        'student' => [
            'view_dashboard',
            'view_own_profile',
            'view_own_enrollments',
            'view_courses',
            'view_schedule'
        ]
    ];
    
    return $permissions[$roleName] ?? [];
}

/**
 * Get accessible tables for current user
 */
function getAccessibleTables(): array {
    $user = getCurrentUser();
    if (!$user) {
        return [];
    }
    
    $allTables = [
        'tblstudent' => 'Students',
        'tblenrollment' => 'Enrollments', 
        'tblcourse' => 'Courses',
        'tblprogram' => 'Programs',
        'tblinstructor' => 'Instructors',
        'tbldepartment' => 'Departments',
        'tblsection' => 'Sections',
        'tblroom' => 'Rooms',
        'tblterm' => 'Terms',
        'tblcourse_prerequisite' => 'Course Prerequisites',
        'tbluser' => 'Users',
        'tblrole' => 'Roles'
    ];
    
    // Super admin can access all tables
    if (hasRole('super_admin')) {
        return $allTables;
    }
    
    // Faculty can access most tables but not users/roles
    if (hasRole('faculty')) {
        unset($allTables['tbluser'], $allTables['tblrole']);
        return $allTables;
    }
    
    // Students can only view certain tables
    if (hasRole('student')) {
        return [
            'tblcourse' => 'Courses',
            'tblprogram' => 'Programs',
            'tbldepartment' => 'Departments'
        ];
    }
    
    return [];
}

/**
 * Check if user can access table
 */
function canAccessTable(string $table): bool {
    $accessibleTables = getAccessibleTables();
    return array_key_exists($table, $accessibleTables);
}

/**
 * Check if user can perform action on table
 */
function canPerformAction(string $table, string $action): bool {
    if (!canAccessTable($table)) {
        return false;
    }
    
    $user = getCurrentUser();
    if (!$user) {
        return false;
    }
    
    // Super admin can do everything
    if (hasRole('super_admin')) {
        return true;
    }
    
    // Faculty permissions
    if (hasRole('faculty')) {
        $readOnlyActions = ['view', 'export_csv', 'export_pdf'];
        $writeActions = ['create', 'update', 'delete', 'restore'];
        
        // Faculty can read most tables
        if (in_array($action, $readOnlyActions)) {
            return true;
        }
        
        // Faculty can manage grades (enrollments)
        if ($table === 'tblenrollment' && in_array($action, $writeActions)) {
            return true;
        }
        
        return false;
    }
    
    // Students can only view
    if (hasRole('student')) {
        return in_array($action, ['view', 'export_csv']);
    }
    
    return false;
}

/**
 * Render error page
 */
function renderError(string $title, string $message): void {
    renderHeader($title, false);
    
    echo '<div class="error-container">';
    echo '<div class="error-content">';
    echo '<div class="error-icon">' . iconSvg('exclamation', 'icon xl') . '</div>';
    echo '<h1>' . h($title) . '</h1>';
    echo '<p>' . h($message) . '</p>';
    echo '<div class="error-actions">';
    echo '<a href="' . baseUrl() . '" class="btn primary">Go to Dashboard</a>';
    if (isLoggedIn()) {
        echo '<a href="' . baseUrl() . 'logout.php" class="btn secondary">' . iconSvg('logout', 'icon') . ' Logout</a>';
    } else {
        echo '<a href="' . baseUrl() . 'login.php" class="btn secondary">Login</a>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    renderFooter();
}