<?php
/**
 * Login Page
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

// Check for signup success message
if (isset($_SESSION['signup_success'])) {
    $success = $_SESSION['signup_success'];
    unset($_SESSION['signup_success']);
}

// Handle login form submission
if (getRequestMethod() === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $result = loginUser($username, $password);
        
        if ($result['success']) {
            // Redirect to intended page or dashboard
            $redirectTo = $_SESSION['redirect_after_login'] ?? baseUrl();
            unset($_SESSION['redirect_after_login']);
            redirect($redirectTo);
        } else {
            $error = $result['message'];
        }
    }
}

// Set page title
$pageTitle = 'Login - ' . config()['app']['title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($pageTitle); ?></title>
    
    <!-- Google Fonts - Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- No external icon dependencies -->
    
    <!-- Custom Styles -->
    <link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/styles.css?v=<?php echo time(); ?>">
    
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: var(--bento-font-family);
            background: var(--bento-background);
        }
        
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--bento-primary-light) 0%, var(--bento-secondary-light) 100%);
            padding: var(--bento-spacing-2xl);
        }
        
        .login-card {
            background: var(--bento-surface);
            border: 1px solid var(--bento-border);
            border-radius: var(--bento-radius-xl);
            box-shadow: var(--bento-shadow-xl);
            padding: var(--bento-spacing-2xl);
            width: 100%;
            max-width: 400px;
            animation: slideUp 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-header {
            text-align: center;
            margin-bottom: var(--bento-spacing-2xl);
        }
        
        .login-header .logo {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, var(--bento-primary), var(--bento-secondary));
            border-radius: var(--bento-radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto var(--bento-spacing-xl);
            box-shadow: var(--bento-shadow-md);
        }
        
        .login-header .logo i {
            font-size: 1.5rem;
            color: white;
        }
        
        .login-header h1 {
            margin: 0 0 var(--bento-spacing-sm) 0;
            font-size: 2rem;
            font-weight: 700;
            color: var(--bento-text-primary);
        }
        
        .login-header p {
            margin: 0;
            color: var(--bento-text-secondary);
            font-size: 0.875rem;
        }
        
        .login-form {
            margin-bottom: var(--bento-spacing-xl);
        }
        
        .login-form .form-row {
            margin-bottom: var(--bento-spacing-xl);
            position: relative;
        }
        
        .login-form .form-row:last-child {
            margin-bottom: 0;
        }
        
        .login-form label {
            display: block;
            margin-bottom: var(--bento-spacing-sm);
            font-weight: 500;
            color: var(--bento-text-primary);
            font-size: 0.875rem;
        }
        
        .login-form input {
            width: 100%;
            padding: 0.75rem 0.75rem 0.75rem 2.5rem;
            border: 1px solid var(--bento-border);
            border-radius: var(--bento-radius);
            font-size: 0.875rem;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            background: var(--bento-surface);
            color: var(--bento-text-primary);
            box-sizing: border-box;
        }
        
        .login-form input:focus {
            outline: none;
            border-color: var(--bento-primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .login-form input::placeholder {
            color: var(--bento-text-muted);
        }
        
        .input-icon {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--bento-text-secondary);
            pointer-events: none;
            display: flex;
            align-items: center;
        }
        
        .input-icon .icon {
            width: 18px;
            height: 18px;
        }
        
        .input-wrapper {
            position: relative;
        }
        
        .login-actions {
            display: flex;
            flex-direction: column;
            gap: var(--bento-spacing-lg);
            margin-top: var(--bento-spacing-xl);
        }
        
        .login-actions .btn {
            width: 100%;
            padding: 0.75rem 1.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: var(--bento-radius);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--bento-spacing-sm);
        }
        
        .login-actions .btn.primary {
            background: var(--bento-primary);
            color: white;
        }
        
        .login-actions .btn.primary:hover {
            background: var(--bento-primary-hover);
            transform: translateY(-1px);
            box-shadow: var(--bento-shadow-md);
        }
        
        .login-actions .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .forgot-password {
            text-align: center;
            margin-top: var(--bento-spacing-lg);
        }
        
        .forgot-password a {
            color: var(--bento-primary);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: color 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .forgot-password a:hover {
            color: var(--bento-primary-hover);
        }
        
        .signup-link {
            text-align: center;
            margin-top: var(--bento-spacing-lg);
        }
        
        .signup-link a {
            color: var(--bento-primary);
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: color 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .signup-link a:hover {
            color: var(--bento-primary-hover);
        }
        
        .login-footer {
            text-align: center;
            margin-top: var(--bento-spacing-2xl);
            padding-top: var(--bento-spacing-xl);
            border-top: 1px solid var(--bento-border);
        }
        
        .login-footer small {
            color: var(--bento-text-secondary);
            font-size: 0.75rem;
        }
        
        /* Alert Styles */
        .alert {
            padding: 0.75rem;
            border-radius: var(--bento-radius);
            margin-bottom: var(--bento-spacing-lg);
            display: flex;
            align-items: center;
            gap: var(--bento-spacing-sm);
            font-size: 0.875rem;
        }
        
        .alert.alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }
        
        .alert.alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #16a34a;
        }
        
        /* Responsive Design */
        @media (max-width: 480px) {
            .login-container {
                padding: var(--bento-spacing-lg);
            }
            
            .login-card {
                padding: var(--bento-spacing-xl);
            }
            
            .login-header h1 {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo">
                    <?php echo iconSvg('graduation-cap', 'icon xl'); ?>
                </div>
                <h1>Welcome Back</h1>
                <p>Sign in to your account to continue</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo iconSvg('exclamation-circle', 'icon'); ?>
                    <span><?php echo h($error); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo iconSvg('check-circle', 'icon icon-success'); ?>
                    <span><?php echo h($success); ?></span>
                </div>
            <?php endif; ?>
            
            <form method="post" class="login-form">
                <div class="form-row">
                    <label for="username">Username or Email</label>
                    <div class="input-wrapper">
                        <div class="input-icon">
                            <?php echo iconSvg('user', 'icon'); ?>
                        </div>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               value="<?php echo h($_POST['username'] ?? ''); ?>" 
                               placeholder="Enter your username or email"
                               required 
                               autofocus>
                    </div>
                </div>
                
                <div class="form-row">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <div class="input-icon">
                            <?php echo iconSvg('lock', 'icon'); ?>
                        </div>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               placeholder="Enter your password"
                               required>
                    </div>
                </div>
                
                <div class="login-actions">
                    <button type="submit" class="btn primary lg">
                        <?php echo iconSvg('sign-in', 'icon'); ?>
                        Sign In
                    </button>
                </div>
                
                <div class="forgot-password">
                    <a href="#" onclick="alert('Please contact your administrator for password reset.'); return false;">
                        Forgot your password?
                    </a>
                </div>
                
                <div class="signup-link">
                    Don't have an account? <a href="<?php echo baseUrl(); ?>signup.php">Sign up here</a>
                </div>
            </form>
            
            <div class="login-footer">
                <p>
                    <small>
                        &copy; <?php echo date('Y'); ?> <?php echo h(config()['app']['title']); ?>
                    </small>
                </p>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus on username field
            const usernameField = document.getElementById('username');
            if (usernameField && !usernameField.value) {
                usernameField.focus();
            }
            
            // Add loading state to form submission
            const loginForm = document.querySelector('.login-form');
            const submitBtn = loginForm.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            loginForm.addEventListener('submit', function() {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<?php echo iconSvg('spinner', 'icon'); ?> Signing In...';
                
                // Re-enable button after 5 seconds as fallback
                setTimeout(function() {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }, 5000);
            });
            
            // Add floating label effect
            const inputs = document.querySelectorAll('.login-form input');
            inputs.forEach(function(input) {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    if (!this.value) {
                        this.parentElement.classList.remove('focused');
                    }
                });
                
                // Check if input has value on load
                if (input.value) {
                    input.parentElement.classList.add('focused');
                }
            });
            
            // Add enter key support
            document.addEventListener('keypress', function(e) {
                if (e.key === 'Enter' && !submitBtn.disabled) {
                    loginForm.submit();
                }
            });
        });
    </script>
</body>
</html>