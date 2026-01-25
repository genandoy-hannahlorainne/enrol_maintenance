<?php
/**
 * Admin/Faculty Dashboard Template
 * Displays table management interface for administrators and faculty
 */

$tables = Template::get('tables', []);
$user = getCurrentUser();
$baseUrl = baseUrl();
?>

<div class="admin-dashboard">
    <!-- Welcome Header -->
    <div class="dashboard-header">
        <div class="welcome-section">
            <h1>Welcome back, <?php echo h($user['first_name'] . ' ' . $user['last_name']); ?>!</h1>
            <p><?php echo h(ucfirst($user['role_name'])); ?> Dashboard</p>
        </div>
        <div class="header-actions">
            <a href="<?php echo h($baseUrl); ?>profile.php" class="btn btn-secondary">
                <?php echo iconSvg('user', 'icon'); ?>
                My Profile
            </a>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="stats-section">
        <div class="stat-card">
            <div class="stat-icon">
                <?php echo iconSvg('table', 'icon lg'); ?>
            </div>
            <div class="stat-info">
                <div class="stat-value"><?php echo count($tables); ?></div>
                <div class="stat-label">Available Tables</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <?php echo iconSvg('student', 'icon lg'); ?>
            </div>
            <div class="stat-info">
                <div class="stat-value">
                    <?php
                    // Get student count
                    try {
                        $pdo = db()->pdo();
                        $stmt = $pdo->query('SELECT COUNT(*) FROM tblstudent WHERE deleted_at IS NULL');
                        echo $stmt->fetchColumn();
                    } catch (Exception $e) {
                        echo 'N/A';
                    }
                    ?>
                </div>
                <div class="stat-label">Total Students</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <?php echo iconSvg('course', 'icon lg'); ?>
            </div>
            <div class="stat-info">
                <div class="stat-value">
                    <?php
                    // Get course count
                    try {
                        $pdo = db()->pdo();
                        $stmt = $pdo->query('SELECT COUNT(*) FROM tblcourse WHERE deleted_at IS NULL');
                        echo $stmt->fetchColumn();
                    } catch (Exception $e) {
                        echo 'N/A';
                    }
                    ?>
                </div>
                <div class="stat-label">Total Courses</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">
                <?php echo iconSvg('enrollment', 'icon lg'); ?>
            </div>
            <div class="stat-info">
                <div class="stat-value">
                    <?php
                    // Get enrollment count
                    try {
                        $pdo = db()->pdo();
                        $stmt = $pdo->query('SELECT COUNT(*) FROM tblenrollment WHERE deleted_at IS NULL AND status = "Enrolled"');
                        echo $stmt->fetchColumn();
                    } catch (Exception $e) {
                        echo 'N/A';
                    }
                    ?>
                </div>
                <div class="stat-label">Active Enrollments</div>
            </div>
        </div>
    </div>

    <!-- Table Management Section -->
    <div class="content-section">
        <div class="section-header">
            <h2><?php echo iconSvg('table', 'icon'); ?> Table Management</h2>
            <p>Manage system data and records</p>
        </div>

        <?php if (empty($tables)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <?php echo iconSvg('table', 'icon xl'); ?>
                </div>
                <p>No tables available for your role</p>
            </div>
        <?php else: ?>
            <div class="tables-grid">
                <?php foreach ($tables as $table => $displayName): ?>
                    <a href="<?php echo h($baseUrl); ?>?table=<?php echo urlencode($table); ?>" class="table-card">
                        <div class="table-icon">
                            <?php 
                            // Choose appropriate icon based on table name
                            $icon = 'table';
                            if (str_contains($table, 'student')) $icon = 'student';
                            elseif (str_contains($table, 'course')) $icon = 'course';
                            elseif (str_contains($table, 'enrollment')) $icon = 'enrollment';
                            elseif (str_contains($table, 'instructor')) $icon = 'instructor';
                            elseif (str_contains($table, 'program')) $icon = 'program';
                            elseif (str_contains($table, 'section')) $icon = 'section';
                            elseif (str_contains($table, 'room')) $icon = 'room';
                            elseif (str_contains($table, 'term')) $icon = 'term';
                            elseif (str_contains($table, 'user')) $icon = 'user';
                            elseif (str_contains($table, 'role')) $icon = 'role';
                            elseif (str_contains($table, 'department')) $icon = 'department';
                            
                            echo iconSvg($icon, 'icon lg');
                            ?>
                        </div>
                        <div class="table-info">
                            <h3><?php echo h($displayName); ?></h3>
                            <p>
                                <?php
                                // Get record count for each table
                                try {
                                    $pdo = db()->pdo();
                                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM `' . $table . '`' . 
                                        (in_array('deleted_at', array_column(db()->getColumns($table), 'Field')) ? ' WHERE deleted_at IS NULL' : ''));
                                    $stmt->execute();
                                    $count = $stmt->fetchColumn();
                                    echo number_format($count) . ' record' . ($count !== 1 ? 's' : '');
                                } catch (Exception $e) {
                                    echo 'Manage records';
                                }
                                ?>
                            </p>
                        </div>
                        <div class="table-arrow">
                            <?php echo iconSvg('arrow-right', 'icon'); ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Actions Section -->
    <div class="quick-actions-section">
        <h2>Quick Actions</h2>
        <div class="actions-grid">
            <?php if (array_key_exists('tblstudent', $tables)): ?>
                <a href="<?php echo h($baseUrl); ?>?table=tblstudent" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('student', 'icon lg'); ?>
                    </div>
                    <h3>Manage Students</h3>
                    <p>View and manage student records</p>
                </a>
            <?php endif; ?>

            <?php if (array_key_exists('tblenrollment', $tables)): ?>
                <a href="<?php echo h($baseUrl); ?>?table=tblenrollment" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('enrollment', 'icon lg'); ?>
                    </div>
                    <h3>Manage Enrollments</h3>
                    <p>View and manage course enrollments</p>
                </a>
            <?php endif; ?>

            <?php if (array_key_exists('tblcourse', $tables)): ?>
                <a href="<?php echo h($baseUrl); ?>?table=tblcourse" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('course', 'icon lg'); ?>
                    </div>
                    <h3>Manage Courses</h3>
                    <p>View and manage course catalog</p>
                </a>
            <?php endif; ?>

            <?php if (array_key_exists('tblsection', $tables)): ?>
                <a href="<?php echo h($baseUrl); ?>?table=tblsection" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('section', 'icon lg'); ?>
                    </div>
                    <h3>Manage Sections</h3>
                    <p>View and manage course sections</p>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?php echo h($baseUrl); ?>assets/css/dashboard.css?v=<?php echo time(); ?>">