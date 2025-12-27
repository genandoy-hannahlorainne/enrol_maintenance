<?php
/**
 * Landing Page - Welcome to DBA Enrollment Management System
 * by Hannah Lorainne Genandoy
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(baseUrl() . 'index.php');
}

$pageTitle = 'Welcome - ' . config()['app']['title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($pageTitle); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/styles.css?v=<?php echo time(); ?>">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #e0e7ff 0%, #dbeafe 50%, #e0f2fe 100%);
            min-height: 100vh;
            line-height: 1.5;
        }
        
        .landing-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        /* Header */
        .landing-header {
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(229, 231, 235, 0.8);
        }
        
        .logo-section {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .logo-icon {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .logo-icon .icon {
            color: white;
            width: 24px;
            height: 24px;
        }
        
        .logo-text {
            font-size: 1.25rem;
            font-weight: 700;
            color: #111827;
            letter-spacing: -0.025em;
        }
        
        .header-actions {
            display: flex;
            gap: 0.75rem;
        }

        /* Hero Section */
        .hero-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 2rem;
        }
        
        .hero-content {
            text-align: center;
            max-width: 700px;
            animation: fadeInUp 0.6s ease-out;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(59, 130, 246, 0.1);
            color: #2563eb;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }
        
        .hero-title {
            font-size: 3rem;
            font-weight: 800;
            color: #111827;
            line-height: 1.1;
            letter-spacing: -0.03em;
            margin-bottom: 1.5rem;
        }
        
        .hero-title span {
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero-subtitle {
            font-size: 1.25rem;
            color: #6b7280;
            margin-bottom: 2.5rem;
            line-height: 1.6;
        }
        
        .hero-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.875rem 1.75rem;
            font-size: 0.9375rem;
            font-weight: 600;
            font-family: inherit;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            box-shadow: 0 4px 14px rgba(59, 130, 246, 0.35);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
        }
        
        .btn-secondary {
            background: white;
            color: #374151;
            border: 1.5px solid #e5e7eb;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }
        
        .btn-secondary:hover {
            background: #f9fafb;
            border-color: #d1d5db;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background: transparent;
            color: #374151;
            border: 1.5px solid #e5e7eb;
        }
        
        .btn-outline:hover {
            background: white;
            border-color: #d1d5db;
        }

        /* Features Section */
        .features-section {
            padding: 4rem 2rem;
            background: white;
        }
        
        .features-container {
            max-width: 1100px;
            margin: 0 auto;
        }
        
        .features-title {
            text-align: center;
            font-size: 1.75rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 3rem;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        
        .feature-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            padding: 1.75rem;
            transition: all 0.2s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.06);
            border-color: #d1d5db;
        }
        
        .feature-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #3b82f6, #6366f1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }
        
        .feature-icon .icon {
            color: white;
            width: 24px;
            height: 24px;
        }
        
        .feature-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #111827;
            margin-bottom: 0.5rem;
        }
        
        .feature-desc {
            font-size: 0.9375rem;
            color: #6b7280;
            line-height: 1.6;
        }
        
        /* Footer */
        .landing-footer {
            padding: 2rem;
            text-align: center;
            background: white;
            border-top: 1px solid #e5e7eb;
        }
        
        .footer-text {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .footer-text strong {
            color: #374151;
        }
        
        .footer-credit {
            margin-top: 0.5rem;
            font-size: 0.8125rem;
            color: #9ca3af;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .landing-header {
                padding: 1rem 1.25rem;
            }
            
            .logo-text {
                display: none;
            }
            
            .hero-section {
                padding: 2rem 1.25rem;
            }
            
            .hero-title {
                font-size: 2rem;
            }
            
            .hero-subtitle {
                font-size: 1rem;
            }
            
            .hero-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
            
            .features-section {
                padding: 2.5rem 1.25rem;
            }
        }
    </style>
</head>
<body>
    <div class="landing-container">
        <!-- Header -->
        <header class="landing-header">
            <div class="logo-section">
                <div class="logo-icon">
                    <?php echo iconSvg('graduation-cap', 'icon'); ?>
                </div>
                <span class="logo-text">DBA Enrollment</span>
            </div>
            <div class="header-actions">
                <a href="<?php echo baseUrl(); ?>login.php" class="btn btn-outline">Sign In</a>
                <a href="<?php echo baseUrl(); ?>signup.php" class="btn btn-primary">Get Started</a>
            </div>
        </header>
        
        <!-- Hero Section -->
        <main class="hero-section">
            <div class="hero-content">
                <h1 class="hero-title">
                    Welcome to <span>DBA Enrollment</span> Management System
                </h1>

                <div class="hero-actions">
                    <a href="<?php echo baseUrl(); ?>signup.php" class="btn btn-primary">
                        <?php echo iconSvg('user', 'icon'); ?>
                        Create Account
                    </a>
                    <a href="<?php echo baseUrl(); ?>login.php" class="btn btn-secondary">
                        <?php echo iconSvg('sign-in', 'icon'); ?>
                        Sign In
                    </a>
                </div>
            </div>
        </main>

        <!-- Features Section -->
        <section class="features-section">
            <div class="features-container">
                <h2 class="features-title">System Features</h2>
                <div class="features-grid">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <?php echo iconSvg('student', 'icon'); ?>
                        </div>
                        <h3 class="feature-title">Student Management</h3>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <?php echo iconSvg('enrollment', 'icon'); ?>
                        </div>
                        <h3 class="feature-title">Course Enrollment</h3>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <?php echo iconSvg('course', 'icon'); ?>
                        </div>
                        <h3 class="feature-title">Course Management</h3>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <?php echo iconSvg('program', 'icon'); ?>
                        </div>
                        <h3 class="feature-title">Program Tracking</h3>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <?php echo iconSvg('instructor', 'icon'); ?>
                        </div>
                        <h3 class="feature-title">Faculty Portal</h3>
                    </div>
                    <div class="feature-card">
                        <div class="feature-icon">
                            <img src="<?php echo baseUrl(); ?>assets/icons/report.png" alt="Reports" class="icon" style="width: 24px; height: 24px;">
                        </div>
                        <h3 class="feature-title">Reports & Analytics</h3>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- Footer -->
        <footer class="landing-footer">
            <p class="footer-text">
                <strong>DBA Enrollment Management System</strong>
            </p>
            <p class="footer-credit">
                Developed by Hannah Lorainne Genandoy &copy; <?php echo date('Y'); ?>
            </p>
        </footer>
    </div>
</body>
</html>
