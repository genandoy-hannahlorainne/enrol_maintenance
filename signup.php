<?php
/**
 * User Registration/Sign-up Page
 * Improved flow: Account Type first, then conditional fields
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(baseUrl());
}

$error = '';
$success = '';
$pdo = db()->pdo();

// Handle registration form submission
if (getRequestMethod() === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $roleId = $_POST['role_id'] ?? '';
        $studentId = !empty($_POST['student_id']) ? $_POST['student_id'] : null;
        $instructorId = !empty($_POST['instructor_id']) ? $_POST['instructor_id'] : null;
        
        // Student-specific fields
        $studentNo = trim($_POST['student_no'] ?? '');
        $programId = $_POST['program_id'] ?? null;
        $yearLevel = $_POST['year_level'] ?? null;
        $gender = $_POST['gender'] ?? '';
        $birthdate = $_POST['birthdate'] ?? '';
        $middleInitial = trim($_POST['middle_initial'] ?? '');
        
        // Faculty-specific fields
        $deptId = $_POST['dept_id'] ?? null;

        // Get role information for validation
        $stmt = $pdo->prepare('SELECT role_name FROM tblrole WHERE role_id = ? AND deleted_at IS NULL');
        $stmt->execute([$roleId]);
        $roleInfo = $stmt->fetch();
        
        // Validation - different rules based on whether linking to existing record
        if (empty($roleId)) {
            $error = 'Please select an account type.';
        } elseif (empty($username) || empty($password)) {
            $error = 'Please fill in username and password.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } elseif (strlen($username) < 3) {
            $error = 'Username must be at least 3 characters long.';
        } elseif ($roleInfo && $roleInfo['role_name'] === 'student') {
            // Student validation
            if ($studentId) {
                // Linking to existing - email is required for account
                if (empty($email)) {
                    $error = 'Please enter your email address.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address.';
                }
            } else {
                // Creating new student record - all fields required
                if (empty($firstName) || empty($lastName) || empty($email)) {
                    $error = 'Please fill in all personal information fields.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address.';
                } elseif (empty($programId) || empty($yearLevel) || empty($gender) || empty($birthdate)) {
                    $error = 'Please fill in all required student information fields.';
                } elseif (!in_array($yearLevel, ['1', '2', '3', '4'])) {
                    $error = 'Please select a valid year level.';
                } elseif (!in_array($gender, ['Male', 'Female'])) {
                    $error = 'Please select a valid gender.';
                }
            }
        } elseif ($roleInfo && $roleInfo['role_name'] === 'faculty') {
            // Faculty validation
            if ($instructorId) {
                // Linking to existing
                if (empty($email)) {
                    $error = 'Please enter your email address.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address.';
                }
            } else {
                // Creating new instructor record
                if (empty($firstName) || empty($lastName) || empty($email)) {
                    $error = 'Please fill in all personal information fields.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Please enter a valid email address.';
                } elseif (empty($deptId)) {
                    $error = 'Please select a department.';
                }
            }
        } else {
            // Other roles - basic validation
            if (empty($firstName) || empty($lastName) || empty($email)) {
                $error = 'Please fill in all required fields.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            }
        }

        if (!$error) {
            try {
                // Check if username or email already exists
                $stmt = $pdo->prepare('SELECT user_id FROM tbluser WHERE username = ? OR email = ?');
                $stmt->execute([$username, $email]);
                if ($stmt->fetch()) {
                    $error = 'Username or email already exists.';
                } else {
                    // Validate role selection
                    $stmt = $pdo->prepare('SELECT role_id, role_name FROM tblrole WHERE role_id = ? AND deleted_at IS NULL');
                    $stmt->execute([$roleId]);
                    $role = $stmt->fetch();
                    
                    if (!$role) {
                        $error = 'Invalid role selected.';
                    } else {
                        // Additional validation for student/faculty roles
                        if ($role['role_name'] === 'student' && $studentId) {
                            $stmt = $pdo->prepare('SELECT student_id, first_name, last_name, email FROM tblstudent WHERE student_id = ? AND deleted_at IS NULL');
                            $stmt->execute([$studentId]);
                            $existingStudent = $stmt->fetch();
                            if (!$existingStudent) {
                                $error = 'Invalid student record selected.';
                            } else {
                                // Use student record data for user account
                                $firstName = $existingStudent['first_name'];
                                $lastName = $existingStudent['last_name'];
                            }
                        } elseif ($role['role_name'] === 'faculty' && $instructorId) {
                            $stmt = $pdo->prepare('SELECT instructor_id, first_name, last_name, email FROM tblinstructor WHERE instructor_id = ? AND deleted_at IS NULL');
                            $stmt->execute([$instructorId]);
                            $existingInstructor = $stmt->fetch();
                            if (!$existingInstructor) {
                                $error = 'Invalid instructor record selected.';
                            } else {
                                // Use instructor record data for user account
                                $firstName = $existingInstructor['first_name'];
                                $lastName = $existingInstructor['last_name'];
                            }
                        }
                        
                        if (!$error) {
                            // Start transaction
                            $pdo->beginTransaction();
                            
                            try {
                                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                                $finalStudentId = $studentId;
                                $finalInstructorId = $instructorId;
                                
                                // Ensure proper null values based on role
                                if ($role['role_name'] === 'student') {
                                    $finalInstructorId = null;
                                } elseif ($role['role_name'] === 'faculty') {
                                    $finalStudentId = null;
                                }

                                if ($role['role_name'] === 'student' && !$studentId) {
                                    // Auto-create student record
                                    $finalStudentNo = $studentNo ?: (date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT) . '-TG-0');
                                    
                                    $stmt = $pdo->prepare('
                                        INSERT INTO tblstudent (student_no, first_name, last_name, middle_initial, email, gender, birthdate, year_level, program_id) 
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                                    ');
                                    $stmt->execute([
                                        $finalStudentNo, $firstName, $lastName, $middleInitial,
                                        $email, $gender, $birthdate, $yearLevel, $programId
                                    ]);
                                    $finalStudentId = $pdo->lastInsertId();
                                } elseif ($role['role_name'] === 'faculty' && !$instructorId) {
                                    // Auto-create instructor record
                                    $stmt = $pdo->prepare('
                                        INSERT INTO tblinstructor (first_name, last_name, email, dept_id) 
                                        VALUES (?, ?, ?, ?)
                                    ');
                                    $stmt->execute([$firstName, $lastName, $email, $deptId]);
                                    $finalInstructorId = $pdo->lastInsertId();
                                }
                                
                                // Create user account
                                $stmt = $pdo->prepare('
                                    INSERT INTO tbluser (username, email, password_hash, first_name, last_name, role_id, student_id, instructor_id) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                                ');
                                $stmt->execute([
                                    $username, $email, $passwordHash, $firstName, $lastName,
                                    $roleId, $finalStudentId, $finalInstructorId
                                ]);
                                
                                $pdo->commit();
                                
                                // Redirect to login page with success message
                                $_SESSION['signup_success'] = 'Account created successfully! You can now log in.';
                                redirect(baseUrl() . 'login.php');
                                
                            } catch (Exception $e) {
                                $pdo->rollBack();
                                throw $e;
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                logError('Registration error: ' . $e->getMessage());
                $error = config()['app']['debug'] 
                    ? 'Debug Error: ' . $e->getMessage() 
                    : 'Error creating account. Please try again.';
            }
        }
    }
}

// Get available roles (exclude super_admin for public registration)
$stmt = $pdo->query('SELECT * FROM tblrole WHERE role_name != "super_admin" AND deleted_at IS NULL ORDER BY role_name');
$roles = $stmt->fetchAll();

// Get programs for student registration
$programs = [];
try {
    $stmt = $pdo->query('SELECT program_id, program_code, program_name FROM tblprogram WHERE deleted_at IS NULL ORDER BY program_name');
    $programs = $stmt->fetchAll();
} catch (Exception $e) {}

// Get departments for faculty registration
$departments = [];
try {
    $stmt = $pdo->query('SELECT dept_id, dept_code, dept_name FROM tbldepartment WHERE deleted_at IS NULL ORDER BY dept_name');
    $departments = $stmt->fetchAll();
} catch (Exception $e) {}

// Get students and instructors for linking
$students = [];
$instructors = [];
try {
    // Get students that don't have a user account yet
    // Order by: DIT program first, then year level (1 first), then last name
    $stmt = $pdo->query('
        SELECT s.student_id, s.student_no, s.first_name, s.last_name, s.email, p.program_code, s.year_level
        FROM tblstudent s 
        LEFT JOIN tblprogram p ON s.program_id = p.program_id
        LEFT JOIN tbluser u ON s.student_id = u.student_id
        WHERE s.deleted_at IS NULL 
        AND u.user_id IS NULL
        ORDER BY 
            CASE WHEN p.program_code = "DIT" THEN 0 ELSE 1 END,
            s.year_level ASC,
            s.last_name ASC,
            s.first_name ASC
    ');
    $students = $stmt->fetchAll();
    
    // Get instructors that don't have a user account yet
    $stmt = $pdo->query('
        SELECT i.instructor_id, i.first_name, i.last_name, i.email, d.dept_code
        FROM tblinstructor i 
        LEFT JOIN tbldepartment d ON i.dept_id = d.dept_id
        LEFT JOIN tbluser u ON i.instructor_id = u.instructor_id
        WHERE i.deleted_at IS NULL 
        AND u.user_id IS NULL
        ORDER BY i.last_name, i.first_name
    ');
    $instructors = $stmt->fetchAll();
} catch (Exception $e) {}

$pageTitle = 'Sign Up - ' . config()['app']['title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($pageTitle); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/styles.css?v=<?php echo time(); ?>">
    <style>
        * {
            box-sizing: border-box;
        }
        
        body {
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bento-background);
            line-height: 1.5;
        }
        
        .signup-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #e0e7ff 0%, #dbeafe 50%, #e0f2fe 100%);
            padding: 2rem 1rem;
        }
        
        .signup-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            padding: 2.5rem;
            width: 100%;
            max-width: 520px;
            animation: slideUp 0.4s ease-out;
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .signup-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .signup-header .logo {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.25rem;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .signup-header .logo .icon {
            color: white;
        }
        
        .signup-header h1 {
            margin: 0 0 0.5rem 0;
            font-size: 1.75rem;
            font-weight: 700;
            color: #111827;
            letter-spacing: -0.025em;
        }
        
        .signup-header p {
            margin: 0;
            color: #6b7280;
            font-size: 0.9375rem;
        }
        
        .signup-form .form-row {
            margin-bottom: 1.25rem;
        }
        
        .signup-form label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
            font-size: 0.875rem;
        }
        
        .signup-form label .required {
            color: #ef4444;
            margin-left: 2px;
        }
        
        .signup-form input,
        .signup-form select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1.5px solid #e5e7eb;
            border-radius: 10px;
            font-size: 0.9375rem;
            font-family: inherit;
            transition: all 0.2s ease;
            background: #ffffff;
            color: #111827;
        }
        
        .signup-form input:hover,
        .signup-form select:hover {
            border-color: #d1d5db;
        }
        
        .signup-form input:focus,
        .signup-form select:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }
        
        .signup-form input::placeholder {
            color: #9ca3af;
        }
        
        .signup-form select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%236b7280'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1.25rem;
            padding-right: 2.5rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .form-row.full-width {
            grid-column: 1 / -1;
        }
        
        .field-help {
            color: #6b7280;
            font-size: 0.8125rem;
            margin-top: 0.375rem;
            display: block;
        }
        
        /* Conditional Sections */
        .conditional-section {
            display: none;
            animation: fadeIn 0.3s ease;
        }
        
        .conditional-section.show {
            display: block;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .section-divider {
            margin: 1.75rem 0 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
        }
        
        .section-title {
            font-size: 0.9375rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .section-title .icon {
            color: #3b82f6;
            width: 18px;
            height: 18px;
        }
        
        /* Linked Info Card */
        .linked-info {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-radius: 10px;
            padding: 1rem 1.25rem;
            margin-top: 0.75rem;
        }
        
        .linked-info p {
            margin: 0.375rem 0;
            font-size: 0.875rem;
            color: #0369a1;
        }
        
        .linked-info p:first-child {
            margin-top: 0;
        }
        
        .linked-info p:last-child {
            margin-bottom: 0;
        }
        
        .linked-info strong {
            color: #0c4a6e;
            font-weight: 600;
        }
        
        /* Alerts */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            font-size: 0.9375rem;
            line-height: 1.5;
        }
        
        .alert .icon {
            flex-shrink: 0;
            width: 20px;
            height: 20px;
            margin-top: 1px;
        }
        
        .alert.alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }
        
        .alert.alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #15803d;
        }
        
        .alert.alert-info {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
        }
        
        /* Actions */
        .signup-actions {
            margin-top: 2rem;
        }
        
        .signup-actions .btn {
            width: 100%;
            padding: 0.875rem 1.5rem;
            font-size: 0.9375rem;
            font-weight: 600;
            font-family: inherit;
            border-radius: 10px;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .signup-actions .btn.primary {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }
        
        .signup-actions .btn.primary:hover:not(:disabled) {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }
        
        .signup-actions .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        /* Links */
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.9375rem;
            color: #6b7280;
        }
        
        .login-link a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 500;
        }
        
        .login-link a:hover {
            color: #2563eb;
            text-decoration: underline;
        }
        
        .signup-footer {
            text-align: center;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
        }
        
        .signup-footer small {
            color: #9ca3af;
            font-size: 0.8125rem;
        }
        
        /* Responsive */
        @media (max-width: 540px) {
            .signup-container {
                padding: 1rem;
            }
            
            .signup-card {
                padding: 1.75rem 1.5rem;
                border-radius: 12px;
            }
            
            .signup-header h1 {
                font-size: 1.5rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
                gap: 0;
            }
            
            .signup-form input,
            .signup-form select {
                padding: 0.875rem 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="signup-container">
        <div class="signup-card">
            <div class="signup-header">
                <div class="logo"><?php echo iconSvg('graduation-cap', 'icon xl'); ?></div>
                <h1>Create Account</h1>
                <p>Join the enrollment management system</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo iconSvg('exclamation', 'icon'); ?><span><?php echo h($error); ?></span></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo iconSvg('check-circle', 'icon'); ?><span><?php echo h($success); ?></span></div>
            <?php endif; ?>
            
            <form method="post" class="signup-form" id="signupForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                
                <!-- STEP 1: Account Type Selection (FIRST) -->
                <div class="form-row full-width">
                    <label for="role_id">Account Type <span class="required">*</span></label>
                    <select id="role_id" name="role_id" required>
                        <option value="">Select your account type</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?php echo $role['role_id']; ?>" 
                                    data-role="<?php echo h($role['role_name']); ?>"
                                    <?php echo ($_POST['role_id'] ?? '') == $role['role_id'] ? 'selected' : ''; ?>>
                                <?php echo h(ucwords(str_replace('_', ' ', $role['role_name']))); ?>
                                <?php if ($role['role_description']): ?> - <?php echo h($role['role_description']); ?><?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- STUDENT SECTION -->
                <div class="conditional-section" id="student_section">
                    <div class="section-divider">
                        <div class="section-title"><?php echo iconSvg('student', 'icon'); ?> Student Information</div>
                    </div>
                    
                    <!-- Link to existing student record -->
                    <div class="form-row full-width">
                        <label for="student_id">Link to Existing Student Record</label>
                        <select id="student_id" name="student_id">
                            <option value="">-- I don't have an existing record (Create New) --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['student_id']; ?>" 
                                        data-fname="<?php echo h($student['first_name']); ?>"
                                        data-lname="<?php echo h($student['last_name']); ?>"
                                        data-email="<?php echo h($student['email']); ?>"
                                        data-program="<?php echo h($student['program_code']); ?>"
                                        data-year="<?php echo h($student['year_level']); ?>"
                                        <?php echo ($_POST['student_id'] ?? '') == $student['student_id'] ? 'selected' : ''; ?>>
                                    <?php echo h($student['first_name'] . ' ' . $student['last_name']); ?><?php if ($student['program_code']): ?> (<?php echo h($student['program_code']); ?> - Year <?php echo h($student['year_level']); ?>)<?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-help">Select your student record if you're already registered in the system</small>
                    </div>
                    
                    <!-- Info display when existing student is selected -->
                    <div id="linked_student_info" class="linked-info" style="display: none;">
                        <p><strong>Name:</strong> <span id="linked_student_name"></span></p>
                        <p><strong>Program:</strong> <span id="linked_student_program"></span></p>
                        <p><strong>Year Level:</strong> <span id="linked_student_year"></span></p>
                    </div>
                    
                    <!-- New student fields (shown when no existing record selected) -->
                    <div id="new_student_fields">
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="first_name">First Name <span class="required">*</span></label>
                                <input type="text" id="first_name" name="first_name" value="<?php echo h($_POST['first_name'] ?? ''); ?>" placeholder="Enter your first name">
                            </div>
                            <div class="form-row">
                                <label for="last_name">Last Name <span class="required">*</span></label>
                                <input type="text" id="last_name" name="last_name" value="<?php echo h($_POST['last_name'] ?? ''); ?>" placeholder="Enter your last name">
                            </div>
                        </div>
                        
                        <div class="form-row full-width">
                            <label for="middle_initial">Middle Initial (Optional)</label>
                            <input type="text" id="middle_initial" name="middle_initial" value="<?php echo h($_POST['middle_initial'] ?? ''); ?>" placeholder="M" maxlength="5">
                        </div>
                        
                        <div class="form-row full-width">
                            <label for="student_no">Student Number (Optional)</label>
                            <input type="text" id="student_no" name="student_no" value="<?php echo h($_POST['student_no'] ?? ''); ?>" placeholder="e.g., 2024-1234-TG-0">
                            <small class="field-help">Leave blank to auto-generate</small>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="program_id">Program <span class="required">*</span></label>
                                <select id="program_id" name="program_id">
                                    <option value="">Select your program</option>
                                    <?php foreach ($programs as $program): ?>
                                        <option value="<?php echo $program['program_id']; ?>" <?php echo ($_POST['program_id'] ?? '') == $program['program_id'] ? 'selected' : ''; ?>>
                                            <?php echo h($program['program_code'] . ' - ' . $program['program_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-row">
                                <label for="year_level">Year Level <span class="required">*</span></label>
                                <select id="year_level" name="year_level">
                                    <option value="">Select year level</option>
                                    <option value="1" <?php echo ($_POST['year_level'] ?? '') == '1' ? 'selected' : ''; ?>>1st Year</option>
                                    <option value="2" <?php echo ($_POST['year_level'] ?? '') == '2' ? 'selected' : ''; ?>>2nd Year</option>
                                    <option value="3" <?php echo ($_POST['year_level'] ?? '') == '3' ? 'selected' : ''; ?>>3rd Year</option>
                                    <option value="4" <?php echo ($_POST['year_level'] ?? '') == '4' ? 'selected' : ''; ?>>4th Year</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="gender">Gender <span class="required">*</span></label>
                                <select id="gender" name="gender">
                                    <option value="">Select gender</option>
                                    <option value="Male" <?php echo ($_POST['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($_POST['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                            <div class="form-row">
                                <label for="birthdate">Birthdate <span class="required">*</span></label>
                                <input type="date" id="birthdate" name="birthdate" value="<?php echo h($_POST['birthdate'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FACULTY SECTION -->
                <div class="conditional-section" id="faculty_section">
                    <div class="section-divider">
                        <div class="section-title"><?php echo iconSvg('instructor', 'icon'); ?> Faculty Information</div>
                    </div>
                    
                    <!-- Link to existing instructor record -->
                    <div class="form-row full-width">
                        <label for="instructor_id">Link to Existing Instructor Record</label>
                        <select id="instructor_id" name="instructor_id">
                            <option value="">-- I don't have an existing record (Create New) --</option>
                            <?php foreach ($instructors as $instructor): ?>
                                <option value="<?php echo $instructor['instructor_id']; ?>"
                                        data-fname="<?php echo h($instructor['first_name']); ?>"
                                        data-lname="<?php echo h($instructor['last_name']); ?>"
                                        data-email="<?php echo h($instructor['email']); ?>"
                                        data-dept="<?php echo h($instructor['dept_code']); ?>">
                                    <?php echo h($instructor['first_name'] . ' ' . $instructor['last_name']); ?>
                                    <?php if ($instructor['dept_code']): ?> (<?php echo h($instructor['dept_code']); ?>)<?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-help">Select your instructor record if you're already registered in the system</small>
                    </div>
                    
                    <!-- Info display when existing instructor is selected -->
                    <div id="linked_instructor_info" class="linked-info" style="display: none;">
                        <p><strong>Name:</strong> <span id="linked_instructor_name"></span></p>
                        <p><strong>Department:</strong> <span id="linked_instructor_dept"></span></p>
                    </div>
                    
                    <!-- New instructor fields -->
                    <div id="new_faculty_fields">
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="faculty_first_name">First Name <span class="required">*</span></label>
                                <input type="text" id="faculty_first_name" name="first_name" value="<?php echo h($_POST['first_name'] ?? ''); ?>" placeholder="Enter your first name">
                            </div>
                            <div class="form-row">
                                <label for="faculty_last_name">Last Name <span class="required">*</span></label>
                                <input type="text" id="faculty_last_name" name="last_name" value="<?php echo h($_POST['last_name'] ?? ''); ?>" placeholder="Enter your last name">
                            </div>
                        </div>
                        
                        <div class="form-row full-width">
                            <label for="dept_id">Department <span class="required">*</span></label>
                            <select id="dept_id" name="dept_id">
                                <option value="">Select your department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['dept_id']; ?>" <?php echo ($_POST['dept_id'] ?? '') == $dept['dept_id'] ? 'selected' : ''; ?>>
                                        <?php echo h($dept['dept_code'] . ' - ' . $dept['dept_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- OTHER ROLES SECTION (for roles that are not student/faculty) -->
                <div class="conditional-section" id="other_section">
                    <div class="section-divider">
                        <div class="section-title"><?php echo iconSvg('user', 'icon'); ?> Personal Information</div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="other_first_name">First Name <span class="required">*</span></label>
                            <input type="text" id="other_first_name" name="first_name" value="<?php echo h($_POST['first_name'] ?? ''); ?>" placeholder="Enter your first name">
                        </div>
                        <div class="form-row">
                            <label for="other_last_name">Last Name <span class="required">*</span></label>
                            <input type="text" id="other_last_name" name="last_name" value="<?php echo h($_POST['last_name'] ?? ''); ?>" placeholder="Enter your last name">
                        </div>
                    </div>
                </div>
                
                <!-- ACCOUNT CREDENTIALS (shown after role-specific fields) -->
                <div class="conditional-section" id="credentials_section">
                    <div class="section-divider">
                        <div class="section-title"><?php echo iconSvg('lock', 'icon'); ?> Account Credentials</div>
                    </div>
                    
                    <div class="form-row full-width">
                        <label for="email">Email Address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" value="<?php echo h($_POST['email'] ?? ''); ?>" placeholder="Enter your email address" required>
                    </div>
                    
                    <div class="form-row full-width">
                        <label for="username">Username <span class="required">*</span></label>
                        <input type="text" id="username" name="username" value="<?php echo h($_POST['username'] ?? ''); ?>" placeholder="Choose a username" required>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password" placeholder="Create a password" required>
                        </div>
                        <div class="form-row">
                            <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                        </div>
                    </div>
                </div>
                
                <div class="signup-actions">
                    <button type="submit" class="btn primary" id="submitBtn" disabled>
                        <?php echo iconSvg('user', 'icon'); ?> Create Account
                    </button>
                </div>
                
                <div class="login-link">
                    Already have an account? <a href="<?php echo baseUrl(); ?>login.php">Sign in here</a>
                </div>
            </form>
            
            <div class="signup-footer">
                <p><small>&copy; <?php echo date('Y'); ?> <?php echo h(config()['app']['title']); ?></small></p>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const roleSelect = document.getElementById('role_id');
        const studentSection = document.getElementById('student_section');
        const facultySection = document.getElementById('faculty_section');
        const otherSection = document.getElementById('other_section');
        const credentialsSection = document.getElementById('credentials_section');
        const submitBtn = document.getElementById('submitBtn');
        
        // Student-specific elements
        const studentIdSelect = document.getElementById('student_id');
        const newStudentFields = document.getElementById('new_student_fields');
        const linkedStudentInfo = document.getElementById('linked_student_info');
        
        // Faculty-specific elements
        const instructorIdSelect = document.getElementById('instructor_id');
        const newFacultyFields = document.getElementById('new_faculty_fields');
        const linkedInstructorInfo = document.getElementById('linked_instructor_info');
        
        // Handle role selection change
        function updateFormSections() {
            const selectedOption = roleSelect.options[roleSelect.selectedIndex];
            const roleName = selectedOption.dataset.role || '';
            
            // Hide all sections first
            studentSection.classList.remove('show');
            facultySection.classList.remove('show');
            otherSection.classList.remove('show');
            credentialsSection.classList.remove('show');
            submitBtn.disabled = true;
            
            if (!roleName) return;
            
            // Show appropriate section based on role
            if (roleName === 'student') {
                studentSection.classList.add('show');
                updateStudentFields();
            } else if (roleName === 'faculty') {
                facultySection.classList.add('show');
                updateFacultyFields();
            } else {
                otherSection.classList.add('show');
            }
            
            // Always show credentials section when a role is selected
            credentialsSection.classList.add('show');
            submitBtn.disabled = false;
        }
        
        // Handle student record selection
        function updateStudentFields() {
            const selectedOption = studentIdSelect.options[studentIdSelect.selectedIndex];
            const studentId = studentIdSelect.value;
            
            if (studentId) {
                // Existing student selected - hide new fields, show info
                newStudentFields.style.display = 'none';
                linkedStudentInfo.style.display = 'block';
                
                // Display linked student info
                document.getElementById('linked_student_name').textContent = 
                    selectedOption.dataset.fname + ' ' + selectedOption.dataset.lname;
                document.getElementById('linked_student_program').textContent = 
                    selectedOption.dataset.program || 'N/A';
                document.getElementById('linked_student_year').textContent = 
                    selectedOption.dataset.year ? 'Year ' + selectedOption.dataset.year : 'N/A';
                
                // Pre-fill email if available
                const emailField = document.getElementById('email');
                if (selectedOption.dataset.email && !emailField.value) {
                    emailField.value = selectedOption.dataset.email;
                }
            } else {
                // Create new - show fields, hide info
                newStudentFields.style.display = 'block';
                linkedStudentInfo.style.display = 'none';
            }
        }

        // Handle instructor record selection
        function updateFacultyFields() {
            const selectedOption = instructorIdSelect.options[instructorIdSelect.selectedIndex];
            const instructorId = instructorIdSelect.value;
            
            if (instructorId) {
                // Existing instructor selected - hide new fields, show info
                newFacultyFields.style.display = 'none';
                linkedInstructorInfo.style.display = 'block';
                
                // Display linked instructor info
                document.getElementById('linked_instructor_name').textContent = 
                    selectedOption.dataset.fname + ' ' + selectedOption.dataset.lname;
                document.getElementById('linked_instructor_dept').textContent = 
                    selectedOption.dataset.dept || 'N/A';
                
                // Pre-fill email if available
                const emailField = document.getElementById('email');
                if (selectedOption.dataset.email && !emailField.value) {
                    emailField.value = selectedOption.dataset.email;
                }
            } else {
                // Create new - show fields, hide info
                newFacultyFields.style.display = 'block';
                linkedInstructorInfo.style.display = 'none';
            }
        }
        
        // Event listeners
        roleSelect.addEventListener('change', updateFormSections);
        studentIdSelect.addEventListener('change', updateStudentFields);
        instructorIdSelect.addEventListener('change', updateFacultyFields);
        
        // Password validation
        const passwordField = document.getElementById('password');
        const confirmPasswordField = document.getElementById('confirm_password');
        
        confirmPasswordField.addEventListener('input', function() {
            if (this.value && passwordField.value !== this.value) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Form submission loading state
        document.getElementById('signupForm').addEventListener('submit', function() {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<?php echo iconSvg('spinner', 'icon spinner'); ?> Creating Account...';
        });
        
        // Initialize on page load (for form resubmission with errors)
        updateFormSections();
    });
    </script>
</body>
</html>
