<?php
/**
 * User Profile Page
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';

// Require authentication
requireLogin();

$user = getCurrentUser();
$success = '';
$error = '';

// Update last login timestamp when accessing profile
try {
    $pdo = db()->pdo();
    $stmt = $pdo->prepare('UPDATE tbluser SET last_login = NOW() WHERE user_id = ?');
    $stmt->execute([$user['user_id']]);
} catch (Exception $e) {
    // Silently fail - not critical
}

// Handle profile update
if (getRequestMethod() === 'POST') {
    // Verify CSRF token
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $firstName = trim($_POST['first_name'] ?? '');
        $lastName = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($email)) {
            $error = 'Please enter your email address.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
        try {
            $pdo = db()->pdo();
            
            // Check if email is already taken by another user
            $stmt = $pdo->prepare('SELECT user_id FROM tbluser WHERE email = ? AND user_id != ?');
            $stmt->execute([$email, $user['user_id']]);
            if ($stmt->fetch()) {
                $error = 'Email address is already in use.';
            } else {
                // Update email only (name cannot be changed)
                $stmt = $pdo->prepare('
                    UPDATE tbluser 
                    SET email = ?, updated_at = NOW() 
                    WHERE user_id = ?
                ');
                $stmt->execute([$email, $user['user_id']]);
                
                // Handle password change
                if (!empty($newPassword)) {
                    if (empty($currentPassword)) {
                        $error = 'Please enter your current password to change it.';
                    } elseif (!password_verify($currentPassword, $user['password_hash'])) {
                        $error = 'Current password is incorrect.';
                    } elseif (strlen($newPassword) < 6) {
                        $error = 'New password must be at least 6 characters long.';
                    } elseif ($newPassword !== $confirmPassword) {
                        $error = 'New passwords do not match.';
                    } else {
                        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare('UPDATE tbluser SET password_hash = ? WHERE user_id = ?');
                        $stmt->execute([$passwordHash, $user['user_id']]);
                        
                        $success = 'Profile and password updated successfully.';
                    }
                } else {
                    $success = 'Profile updated successfully.';
                }
                
                // Refresh user data in session
                $user = getCurrentUser(true); // Force refresh from database
                
                // Get full name from student record if available
                $fullName = $user['username'];
                if ($user['student_id']) {
                    $stmt = $pdo->prepare('SELECT CONCAT(first_name, " ", last_name) as full_name FROM tblstudent WHERE student_id = ?');
                    $stmt->execute([$user['student_id']]);
                    $student = $stmt->fetch();
                    if ($student && $student['full_name']) {
                        $fullName = $student['full_name'];
                    }
                }
                $_SESSION['full_name'] = $fullName;
                
                // Log the profile update
                logError("Profile updated for user ID: {$user['user_id']} ({$user['username']})");
            }
        } catch (Exception $e) {
            logError("Profile update error for user ID: {$user['user_id']} - " . $e->getMessage());
            $error = 'Error updating profile: ' . $e->getMessage();
        }
    }
    }
}

renderHeader('Profile', true);
?>

<div class="profile-container">
    <div class="page-header">
        <div class="page-title">
            <h1>My Profile</h1>
            <span class="user-role-badge status-badge <?php echo $user['role_name']; ?>">
                <?php echo h(ucwords(str_replace('_', ' ', $user['role_name']))); ?>
            </span>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo iconSvg("check-circle", "icon"); ?>
            <span><?php echo h($success); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo iconSvg("exclamation-triangle", "icon"); ?>
            <span><?php echo h($error); ?></span>
        </div>
    <?php endif; ?>
    
    <div class="profile-grid">
        <!-- Profile Information -->
        <div class="profile-card">
            <div class="form-container">
                <div class="form-header">
                    <h3><?php echo iconSvg("user", "icon"); ?> Profile Information</h3>
                </div>
                
                <form method="post" class="data-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                    
                    <div class="form-row">
                        <label for="first_name">First Name</label>
                        <input type="text" 
                               id="first_name" 
                               value="<?php 
                                   // Get first name from student record if available
                                   $firstName = $user['username'];
                                   if ($user['student_id']) {
                                       $pdo = db()->pdo();
                                       $stmt = $pdo->prepare('SELECT first_name FROM tblstudent WHERE student_id = ?');
                                       $stmt->execute([$user['student_id']]);
                                       $student = $stmt->fetch();
                                       if ($student) $firstName = $student['first_name'];
                                   }
                                   echo h($firstName);
                               ?>" 
                               disabled>
                        <small class="field-help">Name cannot be changed</small>
                    </div>
                    
                    <div class="form-row">
                        <label for="last_name">Last Name</label>
                        <input type="text" 
                               id="last_name" 
                               value="<?php 
                                   // Get last name from student record if available
                                   $lastName = '';
                                   if ($user['student_id']) {
                                       $pdo = db()->pdo();
                                       $stmt = $pdo->prepare('SELECT last_name FROM tblstudent WHERE student_id = ?');
                                       $stmt->execute([$user['student_id']]);
                                       $student = $stmt->fetch();
                                       if ($student) $lastName = $student['last_name'];
                                   }
                                   echo h($lastName);
                               ?>" 
                               disabled>
                    </div>
                    
                    <div class="form-row">
                        <label for="email">
                            Email Address
                            <span class="required">*</span>
                        </label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               value="<?php echo h($user['email']); ?>" 
                               required>
                    </div>
                    
                    <div class="form-row">
                        <label for="username">Username</label>
                        <input type="text" 
                               id="username" 
                               value="<?php echo h($user['username']); ?>" 
                               disabled>
                        <small class="field-help">Username cannot be changed</small>
                    </div>
                    
                    <div class="password-section">
                        <div class="section-header">
                            <?php echo iconSvg('lock', 'icon'); ?>
                            <span>Change Password</span>
                        </div>
                        
                        <div class="password-fields">
                            <div class="form-row">
                                <label for="current_password">Current Password</label>
                                <input type="password" 
                                       id="current_password" 
                                       name="current_password"
                                       placeholder="Enter current password">
                                <small class="field-help">Required only if changing password</small>
                            </div>
                            
                            <div class="form-row-grid">
                                <div class="form-row">
                                    <label for="new_password">New Password</label>
                                    <input type="password" 
                                           id="new_password" 
                                           name="new_password"
                                           placeholder="Enter new password">
                                    <small class="field-help">Minimum 6 characters</small>
                                </div>
                                
                                <div class="form-row">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" 
                                           id="confirm_password" 
                                           name="confirm_password"
                                           placeholder="Confirm new password">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn primary">
                            <?php echo iconSvg("save", "icon"); ?>
                            Update Profile
                        </button>
                        <a href="<?php echo baseUrl(); ?>" class="btn secondary">
                            <?php echo iconSvg('user', 'icon'); ?>
                            Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Account Information -->
        <div class="account-info">
            <div class="info-card">
                <div class="info-header">
                    <h3><?php echo iconSvg("info-cicle", "icon"); ?> Account Information</h3>
                </div>
                <div class="info-content">
                    <div class="info-item">
                        <label>Role</label>
                        <span class="status-badge <?php echo $user['role_name']; ?>">
                            <?php echo h(ucwords(str_replace('_', ' ', $user['role_name']))); ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <label>Member Since</label>
                        <span><?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <label>Last Login</label>
                        <span>
                            <?php if ($user['last_login']): ?>
                                <?php echo date('F j, Y g:i A', strtotime($user['last_login'])); ?>
                            <?php else: ?>
                                Never
                            <?php endif; ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <label>Account Status</label>
                        <span class="status-badge success">Active</span>
                    </div>
                </div>
            </div>
            
            <?php if ($user['role_name'] === 'student' && $user['student_id']): ?>
                <!-- Student Information -->
                <?php
                $pdo = db()->pdo();
                $stmt = $pdo->prepare('
                    SELECT s.*, p.program_name, p.program_code 
                    FROM tblstudent s 
                    LEFT JOIN tblprogram p ON s.program_id = p.program_id 
                    WHERE s.student_id = ?
                ');
                $stmt->execute([$user['student_id']]);
                $student = $stmt->fetch();
                ?>
                
                <?php if ($student): ?>
                    <div class="info-card">
                        <div class="info-header">
                            <h3><?php echo iconSvg("student", "icon"); ?> Student Information</h3>
                        </div>
                        <div class="info-content">
                            <div class="info-item">
                                <label>Student Number</label>
                                <span><?php echo h($student['student_no']); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <label>Program</label>
                                <span><?php echo h($student['program_name'] . ' (' . $student['program_code'] . ')'); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <label>Year Level</label>
                                <span><?php echo h($student['year_level']); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($user['role_name'] === 'faculty' && $user['instructor_id']): ?>
                <!-- Faculty Information -->
                <?php
                $pdo = db()->pdo();
                $stmt = $pdo->prepare('
                    SELECT i.*, d.dept_name, d.dept_code 
                    FROM tblinstructor i 
                    LEFT JOIN tbldepartment d ON i.dept_id = d.dept_id 
                    WHERE i.instructor_id = ?
                ');
                $stmt->execute([$user['instructor_id']]);
                $instructor = $stmt->fetch();
                ?>
                
                <?php if ($instructor): ?>
                    <div class="info-card">
                        <div class="info-header">
                            <h3><?php echo iconSvg("instructor", "icon"); ?> Faculty Information</h3>
                        </div>
                        <div class="info-content">
                            <div class="info-item">
                                <label>Department</label>
                                <span><?php echo h($instructor['dept_name'] . ' (' . $instructor['dept_code'] . ')'); ?></span>
                            </div>
                            
                            <div class="info-item">
                                <label>Faculty Email</label>
                                <span><?php echo h($instructor['email']); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.profile-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1rem;
}

.profile-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 2rem;
    margin-top: 2rem;
}

.profile-card {
    background: var(--bento-surface);
}

.profile-card .form-container {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

.profile-card .form-header {
    padding: 1.25rem 1.5rem;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
}

.profile-card .form-header h3 {
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
    color: #111827;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.profile-card .form-header h3 .icon {
    width: 18px;
    height: 18px;
    min-width: 18px;
    flex-shrink: 0;
    color: #6b7280;
}

.profile-card .data-form {
    padding: 1.5rem;
}

.profile-card .form-row {
    margin-bottom: 1.25rem;
}

.profile-card .form-row label {
    display: block;
    font-size: 0.875rem;
    font-weight: 500;
    color: #374151;
    margin-bottom: 0.5rem;
}

.profile-card .form-row label .required {
    color: #ef4444;
}

.profile-card .form-row input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1.5px solid #e5e7eb;
    border-radius: 8px;
    font-size: 0.9375rem;
    font-family: inherit;
    transition: all 0.2s ease;
    background: #ffffff;
    color: #111827;
    box-sizing: border-box;
}

.profile-card .form-row input:hover:not(:disabled) {
    border-color: #d1d5db;
}

.profile-card .form-row input:focus {
    outline: none;
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.profile-card .form-row input:disabled {
    background: #f3f4f6;
    color: #6b7280;
    cursor: not-allowed;
}

.profile-card .form-row input::placeholder {
    color: #9ca3af;
}

.profile-card .field-help {
    display: block;
    font-size: 0.8125rem;
    color: #6b7280;
    margin-top: 0.375rem;
}

/* Password Section */
.password-section {
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e5e7eb;
}

.password-section .section-header {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.9375rem;
    font-weight: 600;
    color: #111827;
    margin-bottom: 1.25rem;
}

.password-section .section-header .icon {
    width: 18px;
    height: 18px;
    color: #6b7280;
}

.password-fields {
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 1.25rem;
}

.password-fields .form-row {
    margin-bottom: 1rem;
}

.password-fields .form-row:last-child {
    margin-bottom: 0;
}

.form-row-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

/* Form Actions */
.profile-card .form-actions {
    display: flex;
    gap: 0.75rem;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e5e7eb;
}

.profile-card .form-actions .btn {
    padding: 0.75rem 1.25rem;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
}

.profile-card .form-actions .btn.primary {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    color: white;
}

.profile-card .form-actions .btn.primary:hover {
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    transform: translateY(-1px);
}

.profile-card .form-actions .btn.secondary {
    background: #ffffff;
    color: #374151;
    border: 1.5px solid #e5e7eb;
}

.profile-card .form-actions .btn.secondary:hover {
    background: #f9fafb;
    border-color: #d1d5db;
}

/* Account Info Cards */
.account-info {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.info-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    overflow: hidden;
}

.info-header {
    padding: 1rem 1.25rem;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
}

.info-header h3 {
    margin: 0;
    font-size: 0.9375rem;
    font-weight: 600;
    color: #111827;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-header h3 .icon {
    width: 18px;
    height: 18px;
    min-width: 18px;
    flex-shrink: 0;
    color: #6b7280;
}

.info-content {
    padding: 1rem 1.25rem;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.625rem 0;
    border-bottom: 1px solid #f3f4f6;
}

.info-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.info-item:first-child {
    padding-top: 0;
}

.info-item label {
    font-size: 0.8125rem;
    font-weight: 500;
    color: #6b7280;
}

.info-item > span {
    font-size: 0.875rem;
    font-weight: 500;
    color: #111827;
}

/* Role Badges */
.user-role-badge {
    margin-left: 1rem;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.75rem;
    font-size: 0.75rem;
    font-weight: 600;
    border-radius: 50px;
}

.status-badge.super_admin {
    background: #fef2f2;
    color: #dc2626;
}

.status-badge.faculty {
    background: #f0fdf4;
    color: #16a34a;
}

.status-badge.student {
    background: #eff6ff;
    color: #2563eb;
}

.status-badge.success {
    background: #f0fdf4;
    color: #16a34a;
}

/* Password Strength */
.password-strength {
    margin-top: 0.375rem;
    font-size: 0.75rem;
    font-weight: 500;
}

.password-strength.weak {
    color: #dc2626;
}

.password-strength.medium {
    color: #f59e0b;
}

.password-strength.strong {
    color: #16a34a;
}

.form-loading {
    opacity: 0.6;
    pointer-events: none;
}

/* Responsive */
@media (max-width: 900px) {
    .profile-grid {
        grid-template-columns: 1fr;
        gap: 1.5rem;
    }
    
    .form-row-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .profile-card .form-actions {
        flex-direction: column;
    }
    
    .profile-card .form-actions .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.data-form');
    const newPasswordField = document.getElementById('new_password');
    const confirmPasswordField = document.getElementById('confirm_password');
    const currentPasswordField = document.getElementById('current_password');
    
    // Password strength indicator
    if (newPasswordField) {
        newPasswordField.addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.querySelector('.password-strength') || createStrengthIndicator(this);
            
            if (password.length === 0) {
                strengthDiv.textContent = '';
                return;
            }
            
            const strength = calculatePasswordStrength(password);
            strengthDiv.className = `password-strength ${strength.class}`;
            strengthDiv.textContent = strength.text;
            
            // Require current password if new password is entered
            if (password.length > 0) {
                currentPasswordField.required = true;
                confirmPasswordField.required = true;
            } else {
                currentPasswordField.required = false;
                confirmPasswordField.required = false;
            }
        });
    }
    
    // Confirm password validation
    if (confirmPasswordField) {
        confirmPasswordField.addEventListener('input', function() {
            const newPassword = newPasswordField.value;
            const confirmPassword = this.value;
            
            if (confirmPassword.length > 0 && newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    }
    
    // Form submission with loading state
    if (form) {
        form.addEventListener('submit', function() {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<img src="<?php echo baseUrl(); ?>assets/icons/spinner.png" alt="Loading" class="icon spinner"> Updating...';
                form.classList.add('form-loading');
            }
        });
    }
    
    function createStrengthIndicator(passwordField) {
        const strengthDiv = document.createElement('div');
        strengthDiv.className = 'password-strength';
        passwordField.parentNode.appendChild(strengthDiv);
        return strengthDiv;
    }
    
    function calculatePasswordStrength(password) {
        let score = 0;
        
        if (password.length >= 8) score++;
        if (password.match(/[a-z]/)) score++;
        if (password.match(/[A-Z]/)) score++;
        if (password.match(/[0-9]/)) score++;
        if (password.match(/[^a-zA-Z0-9]/)) score++;
        
        if (score < 3) {
            return { class: 'weak', text: 'Weak password' };
        } else if (score < 4) {
            return { class: 'medium', text: 'Medium strength' };
        } else {
            return { class: 'strong', text: 'Strong password' };
        }
    }
});
</script>

<?php renderFooter(); ?>