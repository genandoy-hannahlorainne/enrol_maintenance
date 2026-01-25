<?php
/**
 * Student Dashboard Template
 * Displays enrollment summary and quick actions for students
 */
?>

<div class="student-dashboard">
    <!-- Welcome Header -->
    <div class="dashboard-header">
        <div class="welcome-section">
            <h1>Welcome back, <?php echo h($_SESSION['full_name'] ?? $user['username']); ?>!</h1>
            <?php if (isset($student) && $student): ?>
                <p>Student ID: <?php echo h($student['student_no']); ?> | <?php echo h($student['program_name']); ?></p>
            <?php endif; ?>
        </div>
        <div class="header-actions">
            <a href="<?php echo baseUrl(); ?>student_enrollment.php" class="btn btn-primary">
                <?php echo iconSvg('enrollment', 'icon'); ?>
                Enroll in Courses
            </a>
        </div>
    </div>

    <?php if (!isset($student) || !$student): ?>
        <div class="alert alert-warning">
            <?php echo iconSvg('exclamation-circle', 'icon'); ?>
            <span>No student record found. Please contact the registrar to link your account to a student record.</span>
        </div>
    <?php else: ?>

        <!-- Statistics Grid -->
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-icon">
                    <?php echo iconSvg('enrollment', 'icon lg'); ?>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $enrollmentStats['current_enrollments']; ?></div>
                    <div class="stat-label">Current Enrollments</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <?php echo iconSvg('course', 'icon lg'); ?>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $enrollmentStats['total_units']; ?></div>
                    <div class="stat-label">Total Units</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <?php echo iconSvg('program', 'icon lg'); ?>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $student['year_level']; ?></div>
                    <div class="stat-label">Year Level</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <?php echo iconSvg('term', 'icon lg'); ?>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?php echo $currentTerm && isset($currentTerm['term_code']) ? h($currentTerm['term_code']) : 'N/A'; ?></div>
                    <div class="stat-label">Current Term</div>
                </div>
            </div>
        </div>

        <!-- Current Enrollments Section -->
        <div class="content-section">
            <div class="section-header">
                <h2><?php echo iconSvg('enrollment', 'icon'); ?> Current Enrollments</h2>
                <a href="<?php echo baseUrl(); ?>student_enrollment.php" class="btn btn-secondary">View All</a>
            </div>

            <?php if (empty($recentEnrollments)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <?php echo iconSvg('enrollment', 'icon xl'); ?>
                    </div>
                    <p>No current enrollments</p>
                    <a href="<?php echo baseUrl(); ?>student_enrollment.php" class="btn btn-primary">
                        Enroll in Courses
                    </a>
                </div>
            <?php else: ?>
                <div class="enrollments-table-wrapper">
                    <table class="enrollments-table">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Title</th>
                                <th>Section</th>
                                <th>Units</th>
                                <th>Instructor</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentEnrollments as $enrollment): ?>
                                <tr>
                                    <td><?php echo h($enrollment['course_code']); ?></td>
                                    <td><?php echo h($enrollment['course_title']); ?></td>
                                    <td><?php echo h($enrollment['section_code']); ?></td>
                                    <td><?php echo h($enrollment['units']); ?></td>
                                    <td><?php echo h($enrollment['instructor_first_name'] . ' ' . $enrollment['instructor_last_name']); ?></td>
                                    <td>
                                        <span class="status-badge">
                                            <?php echo h(ucfirst($enrollment['status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions Section -->
        <div class="quick-actions-section">
            <h2>Quick Actions</h2>
            <div class="actions-grid">
                <a href="<?php echo baseUrl(); ?>student_enrollment.php" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('enrollment', 'icon lg'); ?>
                    </div>
                    <h3>Course Enrollment</h3>
                    <p>Enroll in or drop courses for the current term</p>
                </a>

                <a href="<?php echo baseUrl(); ?>profile.php" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('user', 'icon lg'); ?>
                    </div>
                    <h3>My Profile</h3>
                    <p>Update your personal information and settings</p>
                </a>

                <a href="<?php echo baseUrl(); ?>?table=tblcourse" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('course', 'icon lg'); ?>
                    </div>
                    <h3>Course Catalog</h3>
                    <p>Browse available courses and requirements</p>
                </a>
            </div>
        </div>

    <?php endif; ?>
</div>



<link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/dashboard.css?v=<?php echo time(); ?>">
