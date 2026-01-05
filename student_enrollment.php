<?php
/**
 * Student Enrollment Page
 * Allows students to view and enroll in available courses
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
    renderError('Access Denied', 'Only students can access the enrollment system.');
    exit;
}

$success = '';
$error = '';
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
} elseif ($user['role_name'] === 'super_admin' && !empty($_GET['student_id'])) {
    // Super admin selecting a student
    $stmt = $pdo->prepare('
        SELECT s.*, p.program_name, p.program_code 
        FROM tblstudent s 
        LEFT JOIN tblprogram p ON s.program_id = p.program_id 
        WHERE s.student_id = ? AND s.deleted_at IS NULL
    ');
    $stmt->execute([$_GET['student_id']]);
    $student = $stmt->fetch();
} else {
    // Try to find student record by email or name (for both students and super_admin)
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
    
    // If found, link the student record to the user (only for students, not super_admin)
    if ($student && $user['role_name'] === 'student') {
        $stmt = $pdo->prepare('UPDATE tbluser SET student_id = ? WHERE user_id = ?');
        $stmt->execute([$student['student_id'], $user['user_id']]);
        
        // Refresh user data
        $user = getCurrentUser(true);
    }
}

// Handle enrollment actions
if (getRequestMethod() === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        $sectionId = $_POST['section_id'] ?? null;
        
        if (!$student) {
            $error = 'Student record not found. Please contact the registrar.';
        } elseif ($action === 'enroll' && $sectionId) {
            try {
                // Check if already enrolled
                $stmt = $pdo->prepare('
                    SELECT enrollment_id FROM tblenrollment 
                    WHERE student_id = ? AND section_id = ? AND deleted_at IS NULL
                ');
                $stmt->execute([$student['student_id'], $sectionId]);
                
                if ($stmt->fetch()) {
                    $error = 'You are already enrolled in this section.';
                } else {
                    // Get course ID for this section
                    $stmt = $pdo->prepare('
                        SELECT course_id FROM tblsection WHERE section_id = ? AND deleted_at IS NULL
                    ');
                    $stmt->execute([$sectionId]);
                    $sectionData = $stmt->fetch();
                    
                    if (!$sectionData) {
                        $error = 'Section not found or not available.';
                    } else {
                        $courseId = $sectionData['course_id'];
                        
                        // Check prerequisites
                        $stmt = $pdo->prepare('
                            SELECT cp.prereq_course_id, c.course_code, c.course_title
                            FROM tblcourse_prerequisite cp
                            JOIN tblcourse c ON cp.prereq_course_id = c.course_id
                            WHERE cp.course_id = ? AND cp.deleted_at IS NULL
                        ');
                        $stmt->execute([$courseId]);
                        $prerequisites = $stmt->fetchAll();
                        
                        $unmetPrerequisites = [];
                        if (!empty($prerequisites)) {
                            foreach ($prerequisites as $prereq) {
                                // Check if student has completed this prerequisite
                                $stmt = $pdo->prepare('
                                    SELECT e.enrollment_id 
                                    FROM tblenrollment e
                                    JOIN tblsection s ON e.section_id = s.section_id
                                    WHERE e.student_id = ? 
                                    AND s.course_id = ? 
                                    AND e.status = "Enrolled"
                                    AND e.deleted_at IS NULL
                                ');
                                $stmt->execute([$student['student_id'], $prereq['prereq_course_id']]);
                                
                                if (!$stmt->fetch()) {
                                    $unmetPrerequisites[] = $prereq['course_code'] . ' - ' . $prereq['course_title'];
                                }
                            }
                        }
                        
                        if (!empty($unmetPrerequisites)) {
                            $error = 'You cannot enroll in this course. Unmet prerequisites: ' . implode(', ', $unmetPrerequisites);
                        } else {
                            // Check section capacity
                            $stmt = $pdo->prepare('
                                SELECT s.max_capacity, COUNT(e.enrollment_id) as current_enrolled
                                FROM tblsection s
                                LEFT JOIN tblenrollment e ON s.section_id = e.section_id AND e.deleted_at IS NULL
                                WHERE s.section_id = ? AND s.deleted_at IS NULL
                                GROUP BY s.section_id
                            ');
                            $stmt->execute([$sectionId]);
                            $sectionInfo = $stmt->fetch();
                            
                            if (!$sectionInfo) {
                                $error = 'Section not found or not available.';
                            } elseif ($sectionInfo['current_enrolled'] >= $sectionInfo['max_capacity']) {
                                $error = 'Section is full. Cannot enroll.';
                            } else {
                                // Enroll student
                                $stmt = $pdo->prepare('
                                    INSERT INTO tblenrollment (student_id, section_id, date_enrolled, status) 
                                    VALUES (?, ?, NOW(), "Enrolled")
                                ');
                                $stmt->execute([$student['student_id'], $sectionId]);
                                $success = 'Successfully enrolled in the course section!';
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                logError('Enrollment error: ' . $e->getMessage());
                $error = 'Error processing enrollment. Please try again.';
            }
        } elseif ($action === 'backup_enrollments') {
            // Backup current enrollments
            try {
                $stmt = $pdo->prepare('
                    SELECT e.enrollment_id, e.section_id, s.course_id, c.course_code, c.course_title
                    FROM tblenrollment e
                    JOIN tblsection s ON e.section_id = s.section_id
                    JOIN tblcourse c ON s.course_id = c.course_id
                    WHERE e.student_id = ? AND e.deleted_at IS NULL AND e.status = "Enrolled"
                    ORDER BY c.course_code
                ');
                $stmt->execute([$student['student_id']]);
                $enrollments = $stmt->fetchAll();
                
                if (empty($enrollments)) {
                    $error = 'No active enrollments to backup.';
                } else {
                    // Store backup in session
                    $_SESSION['enrollment_backup'] = [
                        'timestamp' => date('Y-m-d H:i:s'),
                        'student_id' => $student['student_id'],
                        'enrollments' => $enrollments,
                        'count' => count($enrollments)
                    ];
                    $success = 'Backup created successfully! (' . count($enrollments) . ' course' . (count($enrollments) !== 1 ? 's' : '') . ')';
                }
            } catch (Exception $e) {
                logError('Backup enrollments error: ' . $e->getMessage());
                $error = 'Error creating backup. Please try again.';
            }
        } elseif ($action === 'restore_enrollments') {
            // Restore from backup
            try {
                if (empty($_SESSION['enrollment_backup'])) {
                    $error = 'No backup found. Please create a backup first.';
                } elseif ($_SESSION['enrollment_backup']['student_id'] !== $student['student_id']) {
                    $error = 'Backup is for a different student.';
                } else {
                    $backup = $_SESSION['enrollment_backup'];
                    $restoredCount = 0;
                    $skippedCount = 0;
                    
                    foreach ($backup['enrollments'] as $backupEnrollment) {
                        // Check if already enrolled
                        $stmt = $pdo->prepare('
                            SELECT enrollment_id FROM tblenrollment 
                            WHERE student_id = ? AND section_id = ? AND deleted_at IS NULL
                        ');
                        $stmt->execute([$student['student_id'], $backupEnrollment['section_id']]);
                        
                        if ($stmt->fetch()) {
                            $skippedCount++;
                        } else {
                            // Re-enroll
                            $stmt = $pdo->prepare('
                                INSERT INTO tblenrollment (student_id, section_id, date_enrolled, status)
                                VALUES (?, ?, CURDATE(), "Enrolled")
                            ');
                            $stmt->execute([$student['student_id'], $backupEnrollment['section_id']]);
                            $restoredCount++;
                        }
                    }
                    
                    $message = 'Restored ' . $restoredCount . ' course' . ($restoredCount !== 1 ? 's' : '');
                    if ($skippedCount > 0) {
                        $message .= ' (' . $skippedCount . ' already enrolled)';
                    }
                    $success = $message . '.';
                }
            } catch (Exception $e) {
                logError('Restore enrollments error: ' . $e->getMessage());
                $error = 'Error restoring enrollments. Please try again.';
            }
        } elseif ($action === 'drop' && $sectionId) {
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            // Verify password before dropping
            if (empty($confirmPassword)) {
                $error = 'Please enter your password to confirm dropping the course.';
            } elseif (!password_verify($confirmPassword, $user['password_hash'])) {
                $error = 'Incorrect password. Course drop cancelled.';
            } else {
                try {
                    // Check if enrolled
                    $stmt = $pdo->prepare('
                        SELECT enrollment_id FROM tblenrollment 
                        WHERE student_id = ? AND section_id = ? AND deleted_at IS NULL AND status = "Enrolled"
                    ');
                    $stmt->execute([$student['student_id'], $sectionId]);
                    $enrollment = $stmt->fetch();
                    
                    if (!$enrollment) {
                        $error = 'You are not enrolled in this section.';
                    } else {
                        // Drop enrollment (soft delete - keeps record but marks as dropped)
                        $stmt = $pdo->prepare('
                            UPDATE tblenrollment 
                            SET deleted_at = NOW(), status = "Dropped" 
                            WHERE enrollment_id = ?
                        ');
                        $stmt->execute([$enrollment['enrollment_id']]);
                        $success = 'Successfully dropped from the course section.';
                    }
                } catch (Exception $e) {
                    logError('Drop enrollment error: ' . $e->getMessage());
                    $error = 'Error dropping enrollment. Please try again.';
                }
            }
        }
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

// Get available courses for student from sections matching their year level
// Show sections where section_code matches the student's year level (e.g., "DIT-3" for year 3)
$availableSections = [];
if ($student && $currentTerm) {
    $stmt = $pdo->prepare('
        SELECT 
            s.*,
            c.course_code,
            c.course_title,
            c.units,
            i.first_name as instructor_first_name,
            i.last_name as instructor_last_name,
            r.room_code as room_name,
            CONCAT(s.day_pattern, " ", TIME_FORMAT(s.start_time, "%h:%i %p"), " - ", TIME_FORMAT(s.end_time, "%h:%i %p")) as schedule,
            COUNT(e.enrollment_id) as current_enrolled,
            MAX(CASE WHEN e.student_id = ? THEN e.enrollment_id END) as student_enrollment_id
        FROM tblsection s
        JOIN tblcourse c ON s.course_id = c.course_id
        LEFT JOIN tblinstructor i ON s.instructor_id = i.instructor_id
        LEFT JOIN tblroom r ON s.room_id = r.room_id
        LEFT JOIN tblenrollment e ON s.section_id = e.section_id AND e.deleted_at IS NULL
        WHERE s.term_id = ? 
        AND s.deleted_at IS NULL 
        AND c.deleted_at IS NULL
        AND (
            s.section_code LIKE CONCAT("DIT-", ?, "%")
            OR s.section_code LIKE CONCAT("DIT ", ?, "%")
            OR s.section_code LIKE CONCAT("DIT", ?, "%")
        )
        GROUP BY s.section_id
        ORDER BY c.course_code, s.section_code
    ');
    $stmt->execute([$student['student_id'], $currentTerm['term_id'], $student['year_level'], $student['year_level'], $student['year_level']]);
    $availableSections = $stmt->fetchAll();
    
    // Get prerequisites for each section
    foreach ($availableSections as &$section) {
        $stmt = $pdo->prepare('
            SELECT cp.prereq_course_id, c.course_code, c.course_title
            FROM tblcourse_prerequisite cp
            JOIN tblcourse c ON cp.prereq_course_id = c.course_id
            WHERE cp.course_id = ? AND cp.deleted_at IS NULL
        ');
        $stmt->execute([$section['course_id']]);
        $section['prerequisites'] = $stmt->fetchAll();
        
        // Check which prerequisites are met
        $section['unmet_prerequisites'] = [];
        foreach ($section['prerequisites'] as $prereq) {
            $stmt = $pdo->prepare('
                SELECT e.enrollment_id 
                FROM tblenrollment e
                JOIN tblsection s ON e.section_id = s.section_id
                WHERE e.student_id = ? 
                AND s.course_id = ? 
                AND e.status = "Enrolled"
                AND e.deleted_at IS NULL
            ');
            $stmt->execute([$student['student_id'], $prereq['prereq_course_id']]);
            
            if (!$stmt->fetch()) {
                $section['unmet_prerequisites'][] = $prereq;
            }
        }
    }
}

// Get student's current enrollments
$currentEnrollments = [];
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
        ORDER BY c.course_code
    ');
    $stmt->execute([$student['student_id'], $currentTerm['term_id']]);
    $currentEnrollments = $stmt->fetchAll();
}

renderHeader('Course Enrollment', true);
?>

<div class="enrollment-container">
    <div class="page-header">
        <div class="page-title">
            <h1><?php echo iconSvg('enrollment', 'icon lg'); ?> Course Enrollment</h1>
            <?php if ($currentTerm && isset($currentTerm['term_code'])): ?>
                <p>Enrollment for <?php echo h($currentTerm['term_code']); ?></p>
            <?php elseif ($currentTerm): ?>
                <p>Current enrollment period</p>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo iconSvg('check-circle', 'icon'); ?>
            <span><?php echo h($success); ?></span>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                showSuccessModal('<?php echo addslashes($success); ?>');
            });
        </script>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo iconSvg('exclamation', 'icon'); ?>
            <span><?php echo h($error); ?></span>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                showErrorModal('<?php echo addslashes($error); ?>');
            });
        </script>
    <?php endif; ?>
    
    <?php if (!$student): ?>
        <div class="alert alert-warning">
            <?php echo iconSvg('exclamation-circle', 'icon'); ?>
            <span>No student record found.</span>
        </div>
        
        <?php if ($user['role_name'] === 'super_admin'): ?>
            <!-- Super Admin Student Selector -->
            <div class="student-selector-card">
                <div class="card-header">
                    <h3><?php echo iconSvg('student', 'icon'); ?> Select Student</h3>
                </div>
                <div class="card-body">
                    <form method="get">
                        <div class="form-row">
                            <label for="student_search">Search Student</label>
                            <input type="text" id="student_search" name="student_search" placeholder="Enter student number or name" value="<?php echo h($_GET['student_search'] ?? ''); ?>">
                        </div>
                        <button type="submit" class="btn primary">Search</button>
                    </form>
                    
                    <?php if (!empty($_GET['student_search'])): ?>
                        <?php
                        $searchTerm = '%' . $_GET['student_search'] . '%';
                        $stmt = $pdo->prepare('
                            SELECT s.*, p.program_name, p.program_code
                            FROM tblstudent s
                            LEFT JOIN tblprogram p ON s.program_id = p.program_id
                            WHERE (s.student_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?)
                            AND s.deleted_at IS NULL
                            ORDER BY s.student_no
                            LIMIT 20
                        ');
                        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
                        $searchResults = $stmt->fetchAll();
                        ?>
                        
                        <?php if (empty($searchResults)): ?>
                            <p style="margin-top: 1rem; color: var(--bento-text-secondary);">No students found.</p>
                        <?php else: ?>
                            <div class="student-list" style="margin-top: 1rem;">
                                <?php foreach ($searchResults as $s): ?>
                                    <a href="?student_id=<?php echo $s['student_id']; ?>" class="student-item">
                                        <div class="student-number"><?php echo h($s['student_no']); ?></div>
                                        <div class="student-name"><?php echo h($s['first_name'] . ' ' . $s['last_name']); ?></div>
                                        <div class="student-program"><?php echo h($s['program_code'] . ' - Year ' . $s['year_level']); ?></div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="create-record-card">
                <div class="card-content">
                    <h3><?php echo iconSvg('student', 'icon'); ?> Create Your Student Record</h3>
                    <p>To access enrollment features, you need to create your student record with your program and year level information.</p>
                    <a href="<?php echo baseUrl(); ?>create_student_record.php" class="btn primary">
                        <?php echo iconSvg('add', 'icon'); ?>
                        Create Student Record
                    </a>
                </div>
            </div>
        <?php endif; ?>
    <?php elseif (!$currentTerm): ?>
        <div class="alert alert-info">
            <?php echo iconSvg('info-cicle', 'icon'); ?>
            <span>No active enrollment term found. Please contact the registrar.</span>
        </div>
    <?php else: ?>
        
        <!-- Student Information -->
        <div class="student-info-card">
            <div class="card-header">
                <h3><?php echo iconSvg('student', 'icon'); ?> Student Information</h3>
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <div class="info-item">
                        <label>Student Number</label>
                        <span><?php echo h($student['student_no']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Name</label>
                        <span><?php echo h($student['first_name'] . ' ' . $student['last_name']); ?></span>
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
        </div>
        
        <!-- Current Enrollments -->
        <div class="enrollment-section">
            <div class="section-header">
                <h3><?php echo iconSvg('check-circle', 'icon'); ?> Current Enrollments</h3>
                <span class="enrollment-count"><?php echo count($currentEnrollments); ?> course<?php echo count($currentEnrollments) !== 1 ? 's' : ''; ?></span>
            </div>
            
            <?php if (!empty($currentEnrollments)): ?>
                <div class="backup-restore-actions">
                    <form method="post" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                        <input type="hidden" name="action" value="backup_enrollments">
                        <button type="submit" class="btn secondary sm" title="Save a backup of your current enrollments">
                            <?php echo iconSvg('download', 'icon'); ?>
                            Backup Enrollments
                        </button>
                    </form>
                    
                    <form method="post" style="display: inline;">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                        <input type="hidden" name="action" value="restore_enrollments">
                        <button type="submit" class="btn secondary sm" title="Restore from your last backup" onclick="return confirm('This will restore your enrollments from the last backup. Continue?')">
                            <?php echo iconSvg('upload', 'icon'); ?>
                            Restore Enrollments
                        </button>
                    </form>
                </div>
            <?php endif; ?>
            
            <?php if (empty($currentEnrollments)): ?>
                <div class="no-data">
                    <?php echo iconSvg('enrollment', 'icon lg'); ?>
                    <p>You are not currently enrolled in any courses.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="grid">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Section</th>
                                <th>Units</th>
                                <th>Instructor</th>
                                <th>Schedule</th>
                                <th>Room</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($currentEnrollments as $enrollment): ?>
                                <tr>
                                    <td><?php echo h($enrollment['course_code']); ?></td>
                                    <td><?php echo h($enrollment['course_title']); ?></td>
                                    <td><?php echo h($enrollment['section_code']); ?></td>
                                    <td><?php echo h($enrollment['units']); ?></td>
                                    <td><?php echo h($enrollment['instructor_first_name'] . ' ' . $enrollment['instructor_last_name']); ?></td>
                                    <td><?php echo h($enrollment['schedule'] ?: 'TBA'); ?></td>
                                    <td><?php echo h($enrollment['room_name'] ?: 'TBA'); ?></td>
                                    <td>
                                        <span class="status-badge success">
                                            <?php echo h(ucfirst($enrollment['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="actions">
                                        <button type="button" class="btn danger sm" 
                                                onclick="openDropModal('<?php echo $enrollment['section_id']; ?>', '<?php echo h($enrollment['course_code']); ?>', '<?php echo h($enrollment['course_title']); ?>')">
                                            <?php echo iconSvg('trash', 'icon'); ?>
                                            Drop
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Available Courses -->
        <div class="enrollment-section">
            <div class="section-header">
                <h3><?php echo iconSvg('course', 'icon'); ?> Available Courses</h3>
                <span class="enrollment-count"><?php echo count($availableSections); ?> section<?php echo count($availableSections) !== 1 ? 's' : ''; ?> available</span>
            </div>
            
            <?php if ($student): ?>
                <div class="program-info">
                    <div class="info-badge">
                        <?php echo iconSvg('info', 'icon'); ?>
                        <div class="info-badge-content">
                            <span>Showing courses assigned to: <strong><?php echo h($student['program_name']); ?> - Year <?php echo h($student['year_level']); ?></strong></span>
                            <small>Based on your student record</small>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if (empty($availableSections)): ?>
                <div class="no-data">
                    <?php echo iconSvg('course', 'icon lg'); ?>
                    <?php if ($student): ?>
                        <p>No courses available for <strong><?php echo h($student['program_name']); ?> - Year <?php echo h($student['year_level']); ?></strong> in the current term.</p>
                        <p><small>Courses are assigned based on your program and year level. If you believe this is incorrect, please contact the registrar.</small></p>
                    <?php else: ?>
                        <p>No courses available for enrollment at this time.</p>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table class="grid">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th>Section</th>
                                <th>Units</th>
                                <th>Instructor</th>
                                <th>Schedule</th>
                                <th>Room</th>
                                <th>Capacity</th>
                                <th>Prerequisites</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($availableSections as $section): ?>
                                <?php 
                                $isEnrolled = !empty($section['student_enrollment_id']);
                                $isFull = $section['current_enrolled'] >= $section['max_capacity'];
                                $hasUnmetPrerequisites = !empty($section['unmet_prerequisites']);
                                $canEnroll = !$isEnrolled && !$isFull && !$hasUnmetPrerequisites;
                                ?>
                                <tr class="<?php echo $isEnrolled ? 'enrolled-row' : ''; ?>">
                                    <td><?php echo h($section['course_code']); ?></td>
                                    <td><?php echo h($section['course_title']); ?></td>
                                    <td><?php echo h($section['section_code']); ?></td>
                                    <td><?php echo h($section['units']); ?></td>
                                    <td><?php echo h($section['instructor_first_name'] . ' ' . $section['instructor_last_name']); ?></td>
                                    <td><?php echo h($section['schedule'] ?: 'TBA'); ?></td>
                                    <td><?php echo h($section['room_name'] ?: 'TBA'); ?></td>
                                    <td>
                                        <span class="capacity-info">
                                            <?php echo $section['current_enrolled']; ?>/<?php echo $section['max_capacity']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (empty($section['prerequisites'])): ?>
                                            <span class="prerequisite-badge none">None</span>
                                        <?php else: ?>
                                            <div class="prerequisite-list">
                                                <?php foreach ($section['prerequisites'] as $prereq): ?>
                                                    <?php $isMet = !in_array($prereq['prereq_course_id'], array_column($section['unmet_prerequisites'], 'prereq_course_id')); ?>
                                                    <span class="prerequisite-badge <?php echo $isMet ? 'met' : 'unmet'; ?>" title="<?php echo h($prereq['course_title']); ?>">
                                                        <?php echo h($prereq['course_code']); ?>
                                                        <?php echo $isMet ? '✓' : '✗'; ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($isEnrolled): ?>
                                            <span class="status-badge success">Enrolled</span>
                                        <?php elseif ($isFull): ?>
                                            <span class="status-badge danger">Full</span>
                                        <?php elseif ($hasUnmetPrerequisites): ?>
                                            <span class="status-badge warning">Prerequisites</span>
                                        <?php else: ?>
                                            <span class="status-badge info">Available</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions">
                                        <?php if ($canEnroll): ?>
                                            <form method="post" style="display: inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                                <input type="hidden" name="action" value="enroll">
                                                <input type="hidden" name="section_id" value="<?php echo $section['section_id']; ?>">
                                                <button type="submit" class="btn primary sm">
                                                    <?php echo iconSvg('add', 'icon'); ?>
                                                    Enroll
                                                </button>
                                            </form>
                                        <?php elseif ($isEnrolled): ?>
                                            <span class="text-success">✓ Enrolled</span>
                                        <?php elseif ($hasUnmetPrerequisites): ?>
                                            <button class="btn secondary sm" disabled title="Complete prerequisites first">
                                                <?php echo iconSvg('lock', 'icon'); ?>
                                                Locked
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted">Not Available</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
    <?php endif; ?>
</div>

<style>
.enrollment-container {
    width: 100%;
    padding: 0 1rem;
}

.student-info-card {
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    box-shadow: var(--bento-shadow);
    margin-bottom: 2rem;
    overflow: hidden;
}

.card-header {
    padding: 1.5rem;
    background: var(--bento-bg);
    border-bottom: 1px solid var(--bento-border);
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

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-item label {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--bento-text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.info-item span {
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--bento-text-primary);
}

.enrollment-section {
    margin-bottom: 2rem;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid var(--bento-border);
}

.section-header h3 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--bento-text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.enrollment-count {
    font-size: 0.875rem;
    color: var(--bento-text-secondary);
    background: var(--bento-bg);
    padding: 0.25rem 0.75rem;
    border-radius: var(--bento-radius);
    border: 1px solid var(--bento-border);
}

.backup-restore-actions {
    display: flex;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
    padding: 1rem;
    background: var(--bento-bg);
    border-radius: var(--bento-radius);
    border: 1px solid var(--bento-border);
}

.backup-restore-actions form {
    display: inline;
}

.backup-restore-actions .btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.625rem 1rem;
    font-size: 0.875rem;
    font-weight: 500;
    border-radius: 6px;
    text-decoration: none;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
}

.backup-restore-actions .btn.secondary {
    background: white;
    color: #374151;
    border: 1.5px solid #e5e7eb;
}

.backup-restore-actions .btn.secondary:hover {
    background: #f9fafb;
    border-color: #d1d5db;
    transform: translateY(-1px);
}

.enrolled-row {
    background: rgba(16, 185, 129, 0.05);
}

.capacity-info {
    font-family: monospace;
    font-size: 0.875rem;
    font-weight: 600;
}

.no-data {
    text-align: center;
    padding: 3rem;
    color: var(--bento-text-secondary);
}

.no-data .icon {
    width: 3rem;
    height: 3rem;
    opacity: 0.5;
    margin-bottom: 1rem;
}

.text-success {
    color: var(--bento-success);
    font-weight: 500;
    font-size: 0.875rem;
}

.text-muted {
    color: var(--bento-text-muted);
    font-size: 0.875rem;
}

.prerequisite-list {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
}

.prerequisite-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    border-radius: 4px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.prerequisite-badge.none {
    background: #e5e7eb;
    color: #6b7280;
}

.prerequisite-badge.met {
    background: #d1fae5;
    color: #065f46;
}

.prerequisite-badge.unmet {
    background: #fee2e2;
    color: #7f1d1d;
}

.program-info {
    margin-bottom: 1rem;
}

.info-badge {
    background: #e0f2fe;
    border: 1px solid #7dd3fc;
    border-radius: 8px;
    padding: 0.875rem 1rem;
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    font-size: 0.875rem;
    color: #0369a1;
    line-height: 1.5;
}

.info-badge .icon {
    color: #0ea5e9;
    flex-shrink: 0;
    width: 20px;
    height: 20px;
    margin-top: 1px;
}

.info-badge-content {
    flex: 1;
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    gap: 0.5rem;
}

.info-badge-content span {
    color: #0369a1;
}

.info-badge-content strong {
    color: #0c4a6e;
}

.info-badge-content small {
    color: #64748b;
    font-size: 0.8125rem;
}

.create-record-card {
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    box-shadow: var(--bento-shadow);
    margin: 2rem 0;
    overflow: hidden;
}

.create-record-card .card-content {
    padding: 2rem;
    text-align: center;
}

.create-record-card h3 {
    margin: 0 0 1rem 0;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--bento-text-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.create-record-card p {
    margin: 0 0 1.5rem 0;
    color: var(--bento-text-secondary);
    font-size: 0.875rem;
}

.create-record-card .btn {
    padding: 0.75rem 1.5rem;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: var(--bento-radius);
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.create-record-card .btn.primary {
    background: var(--bento-primary);
    color: white;
}

.create-record-card .btn.primary:hover {
    background: var(--bento-primary-hover);
    transform: translateY(-1px);
    box-shadow: var(--bento-shadow-md);
}

@media (max-width: 768px) {
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .section-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .table-container {
        overflow-x: auto;
    }
}

/* Drop Confirmation Modal */
.drop-modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    justify-content: center;
    align-items: center;
    backdrop-filter: blur(4px);
}

.drop-modal-overlay.active {
    display: flex;
}

.drop-modal {
    background: var(--bento-surface);
    border-radius: var(--bento-radius-lg);
    box-shadow: var(--bento-shadow-xl);
    max-width: 450px;
    width: 90%;
    overflow: hidden;
    animation: modalSlideIn 0.2s ease-out;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-20px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.drop-modal-header {
    padding: 1.5rem;
    background: var(--bento-danger-light);
    border-bottom: 1px solid var(--bento-border);
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.drop-modal-header .modal-icon {
    width: 48px;
    height: 48px;
    background: var(--bento-danger);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.drop-modal-header h3 {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--bento-danger);
}

.drop-modal-body {
    padding: 1.5rem;
}

.drop-modal-body p {
    margin: 0 0 1rem 0;
    color: var(--bento-text-secondary);
    font-size: 0.9375rem;
    line-height: 1.5;
}

.drop-course-info {
    background: var(--bento-bg);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius);
    padding: 1rem;
    margin-bottom: 1rem;
}

.drop-course-info .course-code {
    font-weight: 600;
    color: var(--bento-text-primary);
    font-size: 1rem;
}

.drop-course-info .course-title {
    color: var(--bento-text-secondary);
    font-size: 0.875rem;
    margin-top: 0.25rem;
}

.drop-modal-footer {
    padding: 1rem 1.5rem;
    background: var(--bento-bg);
    border-top: 1px solid var(--bento-border);
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
}

.drop-modal-footer .btn {
    padding: 0.625rem 1.25rem;
    font-size: 0.875rem;
    font-weight: 500;
    border-radius: var(--bento-radius);
    cursor: pointer;
    transition: all 0.2s ease;
    border: none;
}

.drop-modal-footer .btn.secondary {
    background: var(--bento-surface);
    color: var(--bento-text-primary);
    border: 1px solid var(--bento-border);
}

.drop-modal-footer .btn.secondary:hover {
    background: var(--bento-bg);
}

.drop-modal-footer .btn.danger {
    background: var(--bento-danger);
    color: white;
}

.drop-modal-footer .btn.danger:hover {
    background: var(--bento-danger-hover);
}

.password-confirm {
    margin-top: 1rem;
}

.password-confirm label {
    display: block;
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--bento-text-primary);
    margin-bottom: 0.5rem;
}

.password-confirm input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1.5px solid var(--bento-border);
    border-radius: var(--bento-radius);
    font-size: 0.9375rem;
    font-family: inherit;
    transition: all 0.2s ease;
    background: var(--bento-surface);
    color: var(--bento-text-primary);
    box-sizing: border-box;
}

.password-confirm input:focus {
    outline: none;
    border-color: var(--bento-danger);
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
}

.password-confirm input::placeholder {
    color: var(--bento-text-muted);
}

/* Student Selector Styles */
.student-selector-card {
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    box-shadow: var(--bento-shadow);
    margin-bottom: 2rem;
    overflow: hidden;
}

.student-selector-card .card-header {
    padding: 1.5rem;
    background: var(--bento-bg);
    border-bottom: 1px solid var(--bento-border);
}

.student-selector-card .card-header h3 {
    margin: 0;
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--bento-text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.student-selector-card .card-body {
    padding: 1.5rem;
}

.student-selector-card .form-row {
    margin-bottom: 1rem;
}

.student-selector-card .form-row label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--bento-text-primary);
    font-size: 0.875rem;
}

.student-selector-card .form-row input {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius);
    font-size: 0.875rem;
    background: var(--bento-surface);
    color: var(--bento-text-primary);
    box-sizing: border-box;
}

.student-selector-card .btn {
    padding: 0.75rem 1.5rem;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: var(--bento-radius);
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}

.student-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.student-item {
    display: block;
    padding: 1rem;
    background: var(--bento-bg);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius);
    text-decoration: none;
    color: inherit;
    transition: all 0.2s ease;
    cursor: pointer;
}

.student-item:hover {
    background: var(--bento-surface);
    border-color: var(--bento-primary);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.student-number {
    font-weight: 600;
    color: var(--bento-text-primary);
    font-size: 0.9375rem;
}

.student-name {
    color: var(--bento-text-secondary);
    font-size: 0.875rem;
    margin-top: 0.25rem;
}

.student-program {
    color: var(--bento-text-muted);
    font-size: 0.8125rem;
    margin-top: 0.25rem;
}
</style>

<!-- Drop Confirmation Modal -->
<div id="dropModal" class="drop-modal-overlay">
    <div class="drop-modal">
        <div class="drop-modal-header">
            <div class="modal-icon">
                <?php echo iconSvg('exclamation', 'icon'); ?>
            </div>
            <h3>Drop Course</h3>
        </div>
        <form id="dropForm" method="post">
            <div class="drop-modal-body">
                <p>Are you sure you want to drop this course? This action will remove you from the class.</p>
                <div class="drop-course-info">
                    <div class="course-code" id="dropCourseCode"></div>
                    <div class="course-title" id="dropCourseTitle"></div>
                </div>
                <div class="password-confirm">
                    <label for="confirm_password">Enter your password to confirm:</label>
                    <input type="password" 
                           id="confirm_password" 
                           name="confirm_password" 
                           placeholder="Enter your password"
                           required
                           autocomplete="current-password">
                </div>
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                <input type="hidden" name="action" value="drop">
                <input type="hidden" name="section_id" id="dropSectionId" value="">
            </div>
            <div class="drop-modal-footer">
                <button type="button" class="btn secondary" onclick="closeDropModal()">Cancel</button>
                <button type="submit" class="btn danger">
                    <?php echo iconSvg('trash', 'icon'); ?>
                    Confirm Drop
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openDropModal(sectionId, courseCode, courseTitle) {
    document.getElementById('dropSectionId').value = sectionId;
    document.getElementById('dropCourseCode').textContent = courseCode;
    document.getElementById('dropCourseTitle').textContent = courseTitle;
    document.getElementById('confirm_password').value = '';
    document.getElementById('dropModal').classList.add('active');
    document.body.style.overflow = 'hidden';
    
    // Focus on password field
    setTimeout(function() {
        document.getElementById('confirm_password').focus();
    }, 100);
}

function closeDropModal() {
    document.getElementById('dropModal').classList.remove('active');
    document.getElementById('confirm_password').value = '';
    document.body.style.overflow = '';
}

// Close modal when clicking outside
document.getElementById('dropModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeDropModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDropModal();
    }
});
</script>

<?php renderFooter(); ?>

<!-- Modal Functions for Success/Error Messages -->
<script>
function showSuccessModal(message) {
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.style.display = 'flex';
    modal.innerHTML = `
        <div class="modal-popup modal-success">
            <div class="modal-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="modal-title">Success!</h3>
            <p class="modal-message">${message}</p>
            <button class="btn primary" onclick="this.closest('.modal-overlay').remove();">OK</button>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Auto-close after 3 seconds
    setTimeout(() => {
        if (modal.parentNode) {
            modal.remove();
        }
    }, 3000);
}

function showErrorModal(message) {
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.style.display = 'flex';
    modal.innerHTML = `
        <div class="modal-popup modal-error">
            <div class="modal-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c.866 1.5 2.926 2.875 5.303 2.875s4.437-1.375 5.303-2.875M21 20.75H3" />
                </svg>
            </div>
            <h3 class="modal-title">Error</h3>
            <p class="modal-message">${message}</p>
            <button class="btn danger" onclick="this.closest('.modal-overlay').remove();">OK</button>
        </div>
    `;
    document.body.appendChild(modal);
}
</script>

<?php renderFooter(); ?>
