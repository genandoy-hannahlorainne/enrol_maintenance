<?php
/**
 * Welcome/Landing Page Template
 * Landing page for DBA Enrollment Management System
 */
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
    <link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/welcome.css?v=<?php echo time(); ?>">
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
                    Welcome to <span><?php echo h($appTitle); ?></span> Management System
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
                    <?php foreach ($features as $feature): ?>
                        <div class="feature-card">
                            <div class="feature-icon">
                                <?php echo iconSvg($feature['icon'], 'icon'); ?>
                            </div>
                            <h3 class="feature-title"><?php echo h($feature['title']); ?></h3>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        
        <!-- Footer -->
        <footer class="landing-footer">
            <p class="footer-text">
                <strong><?php echo h($appTitle); ?></strong>
            </p>
            <p class="footer-credit">
                Developed by <?php echo h($developerCredit); ?> &copy; <?php echo date('Y'); ?>
            </p>
        </footer>
    </div>
</body>
</html>
