<?php
/**
 * View Students Page
 * Faculty can view students enrolled in their section
 */

session_start();

require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/functions.php';
require_once __DIR__ . '/../core/template.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/FacultyController.php';

// Require authentication and faculty role
requireLogin();
requirePermission('view_students');

$user = getCurrentUser();
if ($user['role_name'] !== 'faculty') {
    renderError('Access Denied', 'This page is only accessible to faculty members.');
    exit;
}

$sectionId = (int)($_GET['section_id'] ?? 0);
if (!$sectionId) {
    renderError('Invalid Section', 'No section specified.');
    exit;
}

$facultyController = new FacultyController();
$pdo = db()->pdo();

// Verify faculty owns this section
$stmt = $pdo->prepare('
    SELECT s.*, c.course_code, c.course_title 
    FROM tblsection s 
    JOIN tblcourse c ON s.course_id = c.course_id 
    WHERE s.section_id = ? AND s.instructor_id = ? AND s.deleted_at IS NULL
');
$stmt->execute([$sectionId, $user['instructor_id']]);
$section = $stmt->fetch();

if (!$section) {
    renderError('Access Denied', 'You do not have permission to view students in this section.');
    exit;
}

// Get students in section
$students = $facultyController->getSectionStudents($sectionId);

renderHeader('View Students', true);
?>

<div class="view-students">
    <div class="page-header">
        <div class="page-title">
            <a href="<?php echo baseUrl(); ?>faculty_dashboard.php" class="back-link">
                <?php echo iconSvg('arrow-left', 'icon'); ?>
            </a>
            <div>
                <h1>View Students</h1>
                <p class="section-info">
                    <?php echo h($section['course_code']); ?> - 
                    <?php echo h($section['course_title']); ?> 
                    (<?php echo h($section['section_code']); ?>)
                </p>
            </div>
        </div>
    </div>
    
    <div class="students-container">
        <div class="table-header">
            <h3><?php echo iconSvg('users', 'icon'); ?> Enrolled Students</h3>
            <span class="badge primary"><?php echo count($students); ?> students</span>
        </div>
        
        <?php if (empty($students)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <?php echo iconSvg('inbox', 'icon xl'); ?>
                </div>
                <h4>No Students Enrolled</h4>
                <p>There are no students enrolled in this section.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>Student Number</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Program</th>
                            <th>Type</th>
                            <th>Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td class="student-no"><?php echo h($student['student_no']); ?></td>
                                <td class="student-name">
                                    <?php echo h($student['first_name'] . ' ' . $student['last_name']); ?>
                                </td>
                                <td class="email">
                                    <a href="mailto:<?php echo h($student['email']); ?>">
                                        <?php echo h($student['email']); ?>
                                    </a>
                                </td>
                                <td class="program"><?php echo h($student['program_code'] ?? 'N/A'); ?></td>
                                <td class="enrollment-type">
                                    <?php if ($student['is_irregular']): ?>
                                        <span class="badge warning">Irregular</span>
                                    <?php else: ?>
                                        <span class="badge info">Regular</span>
                                    <?php endif; ?>
                                </td>
                                <td class="grade">
                                    <span class="grade-badge <?php echo strtolower($student['grade'] ?? 'no-grade'); ?>">
                                        <?php echo h($student['grade'] ?? 'No Grade'); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.view-students {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1rem;
}

.page-header {
    display: flex;
    align-items: center;
    margin-bottom: 2rem;
}

.page-title {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex: 1;
}

.back-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius);
    color: var(--bento-text-primary);
    text-decoration: none;
    transition: all 0.2s ease;
}

.back-link:hover {
    background: var(--bento-background);
    border-color: var(--bento-primary);
}

.back-link .icon {
    width: 20px;
    height: 20px;
}

.page-title h1 {
    margin: 0;
    font-size: 1.75rem;
    font-weight: 700;
    color: var(--bento-text-primary);
}

.section-info {
    margin: 0.5rem 0 0 0;
    font-size: 0.9375rem;
    color: var(--bento-text-secondary);
}

/* Students Container */
.students-container {
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    padding: 1.5rem;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--bento-border);
}

.table-header h3 {
    margin: 0;
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--bento-text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.table-header .icon {
    width: 20px;
    height: 20px;
}

.badge {
    display: inline-block;
    padding: 0.375rem 0.75rem;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 600;
}

.badge.primary {
    background: var(--bento-primary-light);
    color: var(--bento-primary);
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 3rem 1rem;
}

.empty-icon {
    margin-bottom: 1rem;
    color: var(--bento-text-secondary);
}

.empty-icon .icon {
    width: 48px;
    height: 48px;
}

.empty-state h4 {
    margin: 0 0 0.5rem 0;
    font-size: 1rem;
    font-weight: 600;
    color: var(--bento-text-primary);
}

.empty-state p {
    margin: 0;
    color: var(--bento-text-secondary);
    font-size: 0.875rem;
}

/* Table */
.table-wrapper {
    overflow-x: auto;
}

.students-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9375rem;
}

.students-table thead {
    background: #f9fafb;
    border-bottom: 2px solid var(--bento-border);
}

.students-table th {
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    color: var(--bento-text-primary);
}

.students-table td {
    padding: 1rem;
    border-bottom: 1px solid var(--bento-border);
    color: var(--bento-text-primary);
}

.students-table tbody tr:hover {
    background: #f9fafb;
}

.student-no {
    font-weight: 600;
    color: var(--bento-primary);
}

.student-name {
    font-weight: 500;
}

.email {
    font-size: 0.875rem;
}

.email a {
    color: var(--bento-primary);
    text-decoration: none;
}

.email a:hover {
    text-decoration: underline;
}

.program {
    font-size: 0.875rem;
    color: var(--bento-text-secondary);
}

.enrollment-type .badge {
    font-size: 0.75rem;
}

.badge.warning {
    background: #fef3c7;
    color: #d97706;
}

.badge.info {
    background: #e0f2fe;
    color: #0284c7;
}

.grade-badge {
    display: inline-block;
    padding: 0.375rem 0.75rem;
    border-radius: var(--bento-radius);
    font-weight: 600;
    font-size: 0.875rem;
}

.grade-badge.a {
    background: #dcfce7;
    color: #166534;
}

.grade-badge.b {
    background: #dbeafe;
    color: #1e40af;
}

.grade-badge.c {
    background: #fef3c7;
    color: #92400e;
}

.grade-badge.d {
    background: #fed7aa;
    color: #92400e;
}

.grade-badge.f {
    background: #fecaca;
    color: #991b1b;
}

.grade-badge.inc {
    background: #f3e8ff;
    color: #6b21a8;
}

.grade-badge.drp {
    background: #e5e7eb;
    color: #374151;
}

.grade-badge.no-grade {
    background: #f3f4f6;
    color: #6b7280;
}

/* Responsive */
@media (max-width: 768px) {
    .table-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .students-table {
        font-size: 0.8125rem;
    }
    
    .students-table th,
    .students-table td {
        padding: 0.75rem 0.5rem;
    }
}
</style>

<?php renderFooter(); ?>
