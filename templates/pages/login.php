<?php
/**
 * Login Page Template
 */

$error = Template::get('error', '');
$success = Template::get('success', '');
$lastUsername = Template::get('lastUsername', '');
$pageTitle = Template::get('pageTitle', 'Login');
$appTitle = Template::get('appTitle', 'Application');
$baseUrl = Template::get('baseUrl', '/');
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
    
    <!-- Custom Styles -->
    <link rel="stylesheet" href="<?php echo h($baseUrl); ?>assets/css/styles.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo h($baseUrl); ?>assets/css/login.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <!-- Login Header -->
            <div class="login-header">
                <div class="logo">
                    <?php echo iconSvg('graduation-cap', 'icon xl'); ?>
                </div>
                <h1>Welcome Back</h1>
                <p>Sign in to your account to continue</p>
            </div>
            
            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo iconSvg('exclamation-circle', 'icon'); ?>
                    <span><?php echo h($error); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Success Alert -->
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo iconSvg('check-circle', 'icon'); ?>
                    <span><?php echo h($success); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form method="post" class="login-form">
                <!-- Username Field -->
                <div class="form-row">
                    <label for="username">Username or Email</label>
                    <div class="input-wrapper">
                        <div class="input-icon">
                            <?php echo iconSvg('user', 'icon'); ?>
                        </div>
                        <input type="text" 
                               id="username" 
                               name="username" 
                               value="<?php echo h($lastUsername); ?>" 
                               placeholder="Enter your username or email"
                               required 
                               autofocus>
                    </div>
                </div>
                
                <!-- Password Field -->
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
                
                <!-- Submit Button -->
                <div class="login-actions">
                    <button type="submit" class="btn primary lg">
                        <?php echo iconSvg('sign-in', 'icon'); ?>
                        Sign In
                    </button>
                </div>
                
                <!-- Forgot Password Link -->
                <div class="forgot-password">
                    <a href="#" onclick="handleForgotPassword(event);">
                        Forgot your password?
                    </a>
                </div>
                
                <!-- Sign Up Link -->
                <div class="signup-link">
                    Don't have an account? <a href="<?php echo h($baseUrl); ?>signup.php">Sign up here</a>
                </div>
            </form>
            
            <!-- Footer -->
            <div class="login-footer">
                <p>
                    <small>
                        &copy; <?php echo date('Y'); ?> <?php echo h($appTitle); ?>
                    </small>
                </p>
            </div>
        </div>
    </div>
    
    <!-- Load login JavaScript -->
    <script src="<?php echo h($baseUrl); ?>assets/js/login.js?v=<?php echo time(); ?>"></script>
</body>
</html>
