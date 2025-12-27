<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Role Permissions Demo</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/styles.css">
    <style>
        .demo-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .role-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin: 2rem 0;
        }
        
        .role-card {
            background: var(--bento-surface);
            border: 1px solid var(--bento-border);
            border-radius: var(--bento-radius-lg);
            box-shadow: var(--bento-shadow);
            overflow: hidden;
        }
        
        .role-header {
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--bento-primary) 0%, var(--bento-secondary) 100%);
            color: white;
            text-align: center;
        }
        
        .role-header.admin {
            background: linear-gradient(135deg, var(--bento-danger) 0%, var(--bento-warning) 100%);
        }
        
        .role-header.faculty {
            background: linear-gradient(135deg, var(--bento-secondary) 0%, var(--bento-primary) 100%);
        }
        
        .role-header.student {
            background: linear-gradient(135deg, var(--bento-info) 0%, var(--bento-success) 100%);
        }
        
        .role-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .role-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 0 0.5rem 0;
        }
        
        .role-subtitle {
            font-size: 0.875rem;
            opacity: 0.9;
            margin: 0;
        }
        
        .role-content {
            padding: 1.5rem;
        }
        
        .permission-section {
            margin-bottom: 1.5rem;
        }
        
        .permission-section:last-child {
            margin-bottom: 0;
        }
        
        .permission-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--bento-text-primary);
            margin: 0 0 0.75rem 0;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .permission-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .permission-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.25rem 0;
            font-size: 0.875rem;
        }
        
        .permission-item.allowed {
            color: var(--bento-success);
        }
        
        .permission-item.denied {
            color: var(--bento-danger);
        }
        
        .login-demo {
            background: var(--bento-elevated);
            border: 1px solid var(--bento-border);
            border-radius: var(--bento-radius);
            padding: 1rem;
            margin: 1rem 0;
            text-align: center;
        }
        
        .credentials {
            font-family: 'Courier New', monospace;
            background: var(--bento-surface);
            border: 1px solid var(--bento-border);
            border-radius: var(--bento-radius-sm);
            padding: 0.5rem;
            margin: 0.5rem 0;
            font-size: 0.875rem;
        }
        
        .demo-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <div class="demo-container">
        <div class="hero" style="margin-bottom: 2rem;">
            <h1>Role Permissions Overview</h1>
            <p>Understanding what each user role can do in the Enrollment Management System</p>
        </div>
        
        <div class="role-grid">
            <!-- Super Admin -->
            <div class="role-card">
                <div class="role-header admin">
                    <div class="role-icon">
                        <?php echo iconSvg('user', 'icon xl'); ?>
                    </div>
                    <h2 class="role-title">Super Administrator</h2>
                    <p class="role-subtitle">Complete System Control</p>
                </div>
                
                <div class="role-content">
                    <div class="login-demo">
                        <strong>Login Credentials:</strong>
                        <div class="credentials">
                            Username: <strong>admin</strong><br>
                            Password: <strong>admin123</strong>
                        </div>
                    </div>
                    
                    <div class="permission-section">
                        <h3 class="permission-title">System Management</h3>
                        <ul class="permission-list">
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Manage all user accounts
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Configure system settings
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Access all database tables
                            </li>
                        </ul>
                    </div>
                    
                    <div class="permission-section">
                        <h3 class="permission-title">Academic Management</h3>
                        <ul class="permission-list">
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Full CRUD on all records
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Manage courses & programs
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Control enrollments
                            </li>
                        </ul>
                    </div>
                    
                    <div class="permission-section">
                        <h3 class="permission-title">Reports & Analytics</h3>
                        <ul class="permission-list">
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Generate all reports
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Export all data formats
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                System analytics
                            </li>
                        </ul>
                    </div>
                    
                    <div class="demo-actions">
                        <a href="login.php" class="btn danger sm">
                            <?php echo iconSvg("sign-in", "icon"); ?>
                            Login as Admin
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Faculty -->
            <div class="role-card">
                <div class="role-header faculty">
                    <div class="role-icon">
                        <?php echo iconSvg("instructors", "icon"); ?>
                    </div>
                    <h2 class="role-title">Faculty Member</h2>
                    <p class="role-subtitle">Academic Management Access</p>
                </div>
                
                <div class="role-content">
                    <div class="login-demo">
                        <strong>Login Credentials:</strong>
                        <div class="credentials">
                            Username: <strong>faculty</strong><br>
                            Password: <strong>faculty123</strong>
                        </div>
                    </div>
                    
                    <div class="permission-section">
                        <h3 class="permission-title">Student Management</h3>
                        <ul class="permission-list">
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                View & edit student records
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Manage student grades
                            </li>
                            <li class="permission-item denied">
                                <?php echo iconSvg("times", "icon"); ?>
                                Cannot delete students
                            </li>
                        </ul>
                    </div>
                    
                    <div class="permission-section">
                        <h3 class="permission-title">Academic Access</h3>
                        <ul class="permission-list">
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                View courses & sections
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Manage enrollments
                            </li>
                            <li class="permission-item denied">
                                <?php echo iconSvg("times", "icon"); ?>
                                No user management
                            </li>
                        </ul>
                    </div>
                    
                    <div class="permission-section">
                        <h3 class="permission-title">Reports</h3>
                        <ul class="permission-list">
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Academic reports
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Grade sheets
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Class rosters
                            </li>
                        </ul>
                    </div>
                    
                    <div class="demo-actions">
                        <a href="login.php" class="btn secondary sm">
                            <?php echo iconSvg("sign-in", "icon"); ?>
                            Login as Faculty
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Student -->
            <div class="role-card">
                <div class="role-header student">
                    <div class="role-icon">
                        <?php echo iconSvg("students", "icon"); ?>
                    </div>
                    <h2 class="role-title">Student</h2>
                    <p class="role-subtitle">Personal Academic Access</p>
                </div>
                
                <div class="role-content">
                    <div class="login-demo">
                        <strong>Login Credentials:</strong>
                        <div class="credentials">
                            Username: <strong>student</strong><br>
                            Password: <strong>student123</strong>
                        </div>
                    </div>
                    
                    <div class="permission-section">
                        <h3 class="permission-title">Personal Access</h3>
                        <ul class="permission-list">
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                View own profile
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Update personal info
                            </li>
                            <li class="permission-item denied">
                                <?php echo iconSvg("times", "icon"); ?>
                                Cannot see other students
                            </li>
                        </ul>
                    </div>
                    
                    <div class="permission-section">
                        <h3 class="permission-title">Academic Information</h3>
                        <ul class="permission-list">
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                View courses & programs
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                View own enrollments
                            </li>
                            <li class="permission-item denied">
                                <?php echo iconSvg("times", "icon"); ?>
                                Cannot modify data
                            </li>
                        </ul>
                    </div>
                    
                    <div class="permission-section">
                        <h3 class="permission-title">Personal Reports</h3>
                        <ul class="permission-list">
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Personal transcript
                            </li>
                            <li class="permission-item allowed">
                                <?php echo iconSvg("check-circle", "icon"); ?>
                                Class schedule
                            </li>
                            <li class="permission-item denied">
                                <?php echo iconSvg("times", "icon"); ?>
                                No system reports
                            </li>
                        </ul>
                    </div>
                    
                    <div class="demo-actions">
                        <a href="login.php" class="btn info sm">
                            <?php echo iconSvg("sign-in", "icon"); ?>
                            Login as Student
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="alert alert-info" style="margin: 2rem 0;">
            <?php echo iconSvg("info-cicle", "icon"); ?>
            <span>
                <strong>Try it out!</strong> Click any "Login as..." button above to test the different user roles. 
                Each role will show different menu options and capabilities based on their permissions.
            </span>
        </div>
        
        <div style="text-align: center; margin: 2rem 0;">
            <a href="verify_system.php" class="btn primary">
                <?php echo iconSvg("settings", "icon"); ?>
                System Verification
            </a>
            <a href="test_auth.php" class="btn secondary">
                <?php echo iconSvg("test", "icon"); ?>
                Test Authentication
            </a>
            <a href="ROLE_PERMISSIONS_GUIDE.md" class="btn info" target="_blank">
                <?php echo iconSvg("courses", "icon"); ?>
                Full Documentation
            </a>
        </div>
    </div>
</body>
</html>