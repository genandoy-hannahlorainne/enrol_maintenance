<?php
/**
 * Student Dashboard
 * Shows enrollment summary and quick actions for students
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';

// Require authentication and student role
requireLogin();
$user = getCurrentUser();

if (!$user || !in_array($user['role_name'], ['student', 'super_admin'])) {
    renderError('Access Denied', 'Only students can access this dashboard.');
    exit;
}

$pdo = db()->pdo();

// Get student information
$student = null;
if ($user['student_id']) {
    $stmt = $pdo->prepare('
        SELECT s.*, p.program_name, p.program_code 
        FROM tblstudent s 
        LEFT JOIN tblprogram p ON s.program_id = p.program_id 
        WHERE s.student_id = ? AND s.deleted_at IS NULL
    ');
    $stmt->execute([$user['student_id']]);
    $student = $stmt->fetch();
} elseif ($user['role_name'] === 'student') {
    // Try to find student record by email or name
    $stmt = $pdo->prepare('
        SELECT s.*, p.program_name, p.program_code 
        FROM tblstudent s 
        LEFT JOIN tblprogram p ON s.program_id = p.program_id 
        WHERE (s.email = ? OR (s.first_name = ? AND s.last_name = ?)) 
        AND s.deleted_at IS NULL
        LIMIT 1
    ');
    $stmt->execute([$user['email'], $user['first_name'], $user['last_name']]);
    $student = $stmt->fetch();
    
    // If found, link the student record to the user
    if ($student) {
        $stmt = $pdo->prepare('UPDATE tbluser SET student_id = ? WHERE user_id = ?');
        $stmt->execute([$student['student_id'], $user['user_id']]);
        
        // Refresh user data
        $user = getCurrentUser(true);
    }
}

// Get current term (prioritize terms with sections)
$currentTerm = null;
try {
    // First, try to get a term that has sections
    $stmt = $pdo->query('
        SELECT t.* FROM tblterm t
        INNER JOIN tblsection s ON t.term_id = s.term_id
        WHERE t.deleted_at IS NULL AND s.deleted_at IS NULL
        GROUP BY t.term_id
        HAVING COUNT(s.section_id) > 0
        ORDER BY t.term_id DESC
        LIMIT 1
    ');
    $currentTerm = $stmt->fetch();
    
    // If no term with sections found, fall back to latest term
    if (!$currentTerm) {
        $stmt = $pdo->query('
            SELECT * FROM tblterm 
            WHERE deleted_at IS NULL 
            ORDER BY term_id DESC 
            LIMIT 1
        ');
        $currentTerm = $stmt->fetch();
    }
} catch (Exception $e) {
    logError('Error fetching current term: ' . $e->getMessage());
}

// Get enrollment statistics
$enrollmentStats = [
    'current_enrollments' => 0,
    'total_units' => 0,
    'completed_courses' => 0,
    'gpa' => 0.0
];

if ($student && $currentTerm) {
    // Current enrollments
    $stmt = $pdo->prepare('
        SELECT COUNT(*) as count, SUM(c.units) as total_units
        FROM tblenrollment e
        JOIN tblsection s ON e.section_id = s.section_id
        JOIN tblcourse c ON s.course_id = c.course_id
        WHERE e.student_id = ? AND s.term_id = ? AND e.deleted_at IS NULL
    ');
    $stmt->execute([$student['student_id'], $currentTerm['term_id']]);
    $currentStats = $stmt->fetch();
    
    $enrollmentStats['current_enrollments'] = $currentStats['count'] ?: 0;
    $enrollmentStats['total_units'] = $currentStats['total_units'] ?: 0;
}

// Get recent enrollments
$recentEnrollments = [];
if ($student && $currentTerm) {
    $stmt = $pdo->prepare('
        SELECT 
            e.*,
            s.section_code,
            CONCAT(s.day_pattern, " ", TIME_FORMAT(s.start_time, "%h:%i %p"), " - ", TIME_FORMAT(s.end_time, "%h:%i %p")) as schedule,
            c.course_code,
            c.course_title,
            c.units,
            i.first_name as instructor_first_name,
            i.last_name as instructor_last_name,
            r.room_code as room_name
        FROM tblenrollment e
        JOIN tblsection s ON e.section_id = s.section_id
        JOIN tblcourse c ON s.course_id = c.course_id
        LEFT JOIN tblinstructor i ON s.instructor_id = i.instructor_id
        LEFT JOIN tblroom r ON s.room_id = r.room_id
        WHERE e.student_id = ? 
        AND s.term_id = ?
        AND e.deleted_at IS NULL
        ORDER BY e.date_enrolled DESC
        LIMIT 5
    ');
    $stmt->execute([$student['student_id'], $currentTerm['term_id']]);
    $recentEnrollments = $stmt->fetchAll();
}



renderHeader('Student Dashboard', true);
?>

<div class="student-dashboard">
    <div class="dashboard-header">
        <div class="welcome-section">
            <h1>Welcome back, <?php echo h($_SESSION['full_name'] ?? $user['username']); ?>!</h1>
            <?php if ($student): ?>
                <p>Student ID: <?php echo h($student['student_no']); ?> | <?php echo h($student['program_name']); ?></p>
            <?php endif; ?>
        </div>
        <div class="quick-actions">
            <a href="<?php echo baseUrl(); ?>student_enrollment.php" class="btn primary">
                <?php echo iconSvg('enrollment', 'icon'); ?>
                Enroll in Courses
            </a>
        </div>
    </div>
    
    <?php if (!$student): ?>
        <div class="alert alert-warning">
            <?php echo iconSvg('exclamation-circle', 'icon'); ?>
            <span>No student record found. Please contact the registrar to link your account to a student record.</span>
        </div>
    <?php else: ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon enrollment">
                    <?php echo iconSvg('enrollment', 'icon xl'); ?>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $enrollmentStats['current_enrollments']; ?></div>
                    <div class="stat-label">Current Enrollments</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon units">
                    <?php echo iconSvg('course', 'icon xl'); ?>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $enrollmentStats['total_units']; ?></div>
                    <div class="stat-label">Total Units</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon program">
                    <?php echo iconSvg('program', 'icon xl'); ?>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $student['year_level']; ?></div>
                    <div class="stat-label">Year Level</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon term">
                    <?php echo iconSvg('term', 'icon xl'); ?>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $currentTerm && isset($currentTerm['term_code']) ? h($currentTerm['term_code']) : 'N/A'; ?></div>
                    <div class="stat-label">Current Term</div>
                </div>
            </div>
        </div>
        
        <div class="dashboard-grid">
            <!-- Current Enrollments -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3><?php echo iconSvg('enrollment', 'icon'); ?> Current Enrollments</h3>
                    <a href="<?php echo baseUrl(); ?>student_enrollment.php" class="btn secondary sm">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentEnrollments)): ?>
                        <div class="empty-state">
                            <?php echo iconSvg('enrollment', 'icon lg'); ?>
                            <p>No current enrollments</p>
                            <a href="<?php echo baseUrl(); ?>student_enrollment.php" class="btn primary sm">
                                Enroll in Courses
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="enrollment-list">
                            <?php foreach ($recentEnrollments as $enrollment): ?>
                                <div class="enrollment-item">
                                    <div class="enrollment-info">
                                        <div class="course-code"><?php echo h($enrollment['course_code']); ?></div>
                                        <div class="course-name"><?php echo h($enrollment['course_title']); ?></div>
                                        <div class="course-details">
                                            Section <?php echo h($enrollment['section_code']); ?> • 
                                            <?php echo h($enrollment['units']); ?> units • 
                                            <?php echo h($enrollment['instructor_first_name'] . ' ' . $enrollment['instructor_last_name']); ?>
                                        </div>
                                    </div>
                                    <div class="enrollment-status">
                                        <span class="status-badge success">
                                            <?php echo h(ucfirst($enrollment['status'])); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions-section">
            <h3>Quick Actions</h3>
            <div class="action-cards">
                <a href="<?php echo baseUrl(); ?>student_enrollment.php" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('enrollment', 'icon xl'); ?>
                    </div>
                    <div class="action-content">
                        <h4>Course Enrollment</h4>
                        <p>Enroll in or drop courses for the current term</p>
                    </div>
                </a>
                
                <a href="<?php echo baseUrl(); ?>profile.php" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('user', 'icon xl'); ?>
                    </div>
                    <div class="action-content">
                        <h4>My Profile</h4>
                        <p>Update your personal information and settings</p>
                    </div>
                </a>
                
                <a href="<?php echo baseUrl(); ?>?table=tblcourse" class="action-card">
                    <div class="action-icon">
                        <?php echo iconSvg('course', 'icon xl'); ?>
                    </div>
                    <div class="action-content">
                        <h4>Course Catalog</h4>
                        <p>Browse available courses and requirements</p>
                    </div>
                </a>
            </div>
        </div>
        
    <?php endif; ?>
</div>

<style>
.student-dashboard {
    width: 100%;
    padding: 0 1rem;
}

.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--bento-border);
}

.welcome-section h1 {
    margin: 0 0 0.5rem 0;
    font-size: 2rem;
    font-weight: 700;
    color: var(--bento-text-primary);
}

.welcome-section p {
    margin: 0;
    color: var(--bento-text-secondary);
    font-size: 0.875rem;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    box-shadow: var(--bento-shadow);
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: var(--bento-radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-icon.enrollment {
    background: var(--bento-primary-light);
    color: var(--bento-primary);
}

.stat-icon.units {
    background: var(--bento-success-light);
    color: var(--bento-success);
}

.stat-icon.program {
    background: var(--bento-secondary-light);
    color: var(--bento-secondary);
}

.stat-icon.term {
    background: var(--bento-info-light);
    color: var(--bento-info);
}

.stat-content {
    flex: 1;
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: var(--bento-text-primary);
    line-height: 1;
}

.stat-label {
    font-size: 0.875rem;
    color: var(--bento-text-secondary);
    margin-top: 0.25rem;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 2rem;
    margin-bottom: 2rem;
}

.dashboard-card {
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    box-shadow: var(--bento-shadow);
    overflow: hidden;
}

.card-header {
    padding: 1.5rem;
    background: var(--bento-bg);
    border-bottom: 1px solid var(--bento-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-header h3 {
    margin: 0;
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--bento-text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.card-body {
    padding: 1.5rem;
}

.empty-state {
    text-align: center;
    padding: 2rem;
    color: var(--bento-text-secondary);
}

.empty-state .icon {
    width: 3rem;
    height: 3rem;
    opacity: 0.5;
    margin-bottom: 1rem;
}

.enrollment-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.enrollment-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background: var(--bento-bg);
    border-radius: var(--bento-radius);
    border: 1px solid var(--bento-border);
}

.course-code {
    font-weight: 600;
    color: var(--bento-text-primary);
    font-size: 0.875rem;
}

.course-name {
    font-size: 0.875rem;
    color: var(--bento-text-primary);
    margin: 0.25rem 0;
}

.course-details {
    font-size: 0.75rem;
    color: var(--bento-text-secondary);
}



.quick-actions-section {
    margin-top: 2rem;
}

.quick-actions-section h3 {
    margin: 0 0 1rem 0;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--bento-text-primary);
}

.action-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}

.action-card {
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    box-shadow: var(--bento-shadow);
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    text-decoration: none;
    color: inherit;
    transition: all 0.2s ease;
}

.action-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--bento-shadow-lg);
    border-color: var(--bento-primary);
}

.action-icon {
    width: 60px;
    height: 60px;
    background: var(--bento-primary-light);
    color: var(--bento-primary);
    border-radius: var(--bento-radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.action-content h4 {
    margin: 0 0 0.5rem 0;
    font-size: 1rem;
    font-weight: 600;
    color: var(--bento-text-primary);
}

.action-content p {
    margin: 0;
    font-size: 0.875rem;
    color: var(--bento-text-secondary);
}

@media (max-width: 768px) {
    .dashboard-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
    
    .action-cards {
        grid-template-columns: 1fr;
    }
}
</style>

<?php renderFooter(); ?>