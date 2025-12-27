<?php
/**
 * Section Management Page for Admins
 * Allows admins to create sections for different programs and year levels
 */

session_start();
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';

// Require admin access
requireLogin();
$user = getCurrentUser();
if (!$user || $user['role_name'] !== 'super_admin') {
    renderError('Access Denied', 'Only administrators can manage sections.');
    exit;
}

$pdo = db()->pdo();
$success = '';
$error = '';

// Handle section creation
if (getRequestMethod() === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'create_sections') {
            $programCode = $_POST['program_code'] ?? '';
            $yearLevel = $_POST['year_level'] ?? '';
            $courseIds = $_POST['course_ids'] ?? [];
            $termId = $_POST['term_id'] ?? '';
            $instructorId = $_POST['instructor_id'] ?? '';
            $roomId = $_POST['room_id'] ?? '';
            $dayPattern = $_POST['day_pattern'] ?? '';
            $startTime = $_POST['start_time'] ?? '';
            $endTime = $_POST['end_time'] ?? '';
            $maxCapacity = $_POST['max_capacity'] ?? 30;
            
            if (empty($programCode) || empty($yearLevel) || empty($courseIds) || empty($termId)) {
                $error = 'Please fill in all required fields.';
            } else {
                try {
                    $pdo->beginTransaction();
                    
                    $sectionCode = $programCode . '-' . $yearLevel;
                    $created = 0;
                    
                    foreach ($courseIds as $courseId) {
                        // Check if section already exists for this course
                        $stmt = $pdo->prepare('
                            SELECT section_id FROM tblsection 
                            WHERE section_code = ? AND course_id = ? AND term_id = ? AND deleted_at IS NULL
                        ');
                        $stmt->execute([$sectionCode, $courseId, $termId]);
                        
                        if (!$stmt->fetch()) {
                            // Create new section
                            $stmt = $pdo->prepare('
                                INSERT INTO tblsection (section_code, course_id, term_id, instructor_id, day_pattern, start_time, end_time, room_id, max_capacity)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ');
                            $stmt->execute([
                                $sectionCode,
                                $courseId,
                                $termId,
                                $instructorId,
                                $dayPattern,
                                $startTime,
                                $endTime,
                                $roomId,
                                $maxCapacity
                            ]);
                            $created++;
                        }
                    }
                    
                    $pdo->commit();
                    $success = "Successfully created {$created} sections for {$sectionCode}.";
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    logError('Section creation error: ' . $e->getMessage());
                    $error = 'Error creating sections. Please try again.';
                }
            }
        }
    }
}

// Get data for form
$programs = $pdo->query('SELECT * FROM tblprogram WHERE deleted_at IS NULL ORDER BY program_name')->fetchAll();
$courses = $pdo->query('SELECT * FROM tblcourse WHERE deleted_at IS NULL ORDER BY course_code')->fetchAll();
$terms = $pdo->query('SELECT * FROM tblterm WHERE deleted_at IS NULL ORDER BY start_date DESC')->fetchAll();
$instructors = $pdo->query('SELECT * FROM tblinstructor WHERE deleted_at IS NULL ORDER BY last_name, first_name')->fetchAll();
$rooms = $pdo->query('SELECT * FROM tblroom WHERE deleted_at IS NULL ORDER BY building, room_code')->fetchAll();

// Get existing sections summary
$sectionsSummary = $pdo->query('
    SELECT 
        s.section_code,
        COUNT(*) as course_count,
        GROUP_CONCAT(c.course_code ORDER BY c.course_code) as courses
    FROM tblsection s
    JOIN tblcourse c ON s.course_id = c.course_id
    WHERE s.deleted_at IS NULL
    GROUP BY s.section_code
    ORDER BY s.section_code
')->fetchAll();

renderHeader('Manage Sections', true);
?>

<div class="section-management">
    <div class="page-header">
        <h1><?php echo iconSvg('sections', 'icon'); ?> Section Management</h1>
        <p>Create course sections for different programs and year levels</p>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo iconSvg('check-circle', 'icon'); ?>
            <span><?php echo h($success); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo iconSvg('exclamation', 'icon'); ?>
            <span><?php echo h($error); ?></span>
        </div>
    <?php endif; ?>
    
    <div class="management-grid">
        <!-- Create Sections Form -->
        <div class="management-card">
            <div class="card-header">
                <h3><?php echo iconSvg('add', 'icon'); ?> Create New Sections</h3>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                    <input type="hidden" name="action" value="create_sections">
                    
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="program_code">Program Code *</label>
                            <select id="program_code" name="program_code" required>
                                <option value="">Select Program</option>
                                <?php foreach ($programs as $program): ?>
                                    <option value="<?php echo h($program['program_code']); ?>">
                                        <?php echo h($program['program_code'] . ' - ' . $program['program_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-row">
                            <label for="year_level">Year Level *</label>
                            <select id="year_level" name="year_level" required>
                                <option value="">Select Year</option>
                                <option value="1">1st Year</option>
                                <option value="2">2nd Year</option>
                                <option value="3">3rd Year</option>
                                <option value="4">4th Year</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <label for="course_ids">Courses *</label>
                        <select id="course_ids" name="course_ids[]" multiple required style="height: 150px;">
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['course_id']; ?>">
                                    <?php echo h($course['course_code'] . ' - ' . $course['course_title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Hold Ctrl/Cmd to select multiple courses</small>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="term_id">Term *</label>
                            <select id="term_id" name="term_id" required>
                                <option value="">Select Term</option>
                                <?php foreach ($terms as $term): ?>
                                    <option value="<?php echo $term['term_id']; ?>">
                                        <?php echo h($term['term_code'] ?? 'Term ' . $term['term_id']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-row">
                            <label for="instructor_id">Instructor</label>
                            <select id="instructor_id" name="instructor_id">
                                <option value="">Select Instructor</option>
                                <?php foreach ($instructors as $instructor): ?>
                                    <option value="<?php echo $instructor['instructor_id']; ?>">
                                        <?php echo h($instructor['first_name'] . ' ' . $instructor['last_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="day_pattern">Day Pattern</label>
                            <select id="day_pattern" name="day_pattern">
                                <option value="Monday">Monday</option>
                                <option value="Tuesday">Tuesday</option>
                                <option value="Wednesday">Wednesday</option>
                                <option value="Thursday">Thursday</option>
                                <option value="Friday">Friday</option>
                                <option value="Saturday">Saturday</option>
                                <option value="Sunday">Sunday</option>
                            </select>
                        </div>
                        
                        <div class="form-row">
                            <label for="room_id">Room</label>
                            <select id="room_id" name="room_id">
                                <option value="">Select Room</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?php echo $room['room_id']; ?>">
                                        <?php echo h($room['building'] . ' - ' . $room['room_code']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="start_time">Start Time</label>
                            <input type="time" id="start_time" name="start_time" value="08:00">
                        </div>
                        
                        <div class="form-row">
                            <label for="end_time">End Time</label>
                            <input type="time" id="end_time" name="end_time" value="11:00">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <label for="max_capacity">Max Capacity</label>
                        <input type="number" id="max_capacity" name="max_capacity" value="30" min="1" max="100">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn primary">
                            <?php echo iconSvg('add', 'icon'); ?>
                            Create Sections
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Existing Sections Summary -->
        <div class="management-card">
            <div class="card-header">
                <h3><?php echo iconSvg('list', 'icon'); ?> Existing Sections</h3>
            </div>
            <div class="card-body">
                <?php if (empty($sectionsSummary)): ?>
                    <p>No sections created yet.</p>
                <?php else: ?>
                    <div class="sections-list">
                        <?php foreach ($sectionsSummary as $section): ?>
                            <div class="section-item">
                                <div class="section-code"><?php echo h($section['section_code']); ?></div>
                                <div class="section-info">
                                    <span class="course-count"><?php echo $section['course_count']; ?> courses</span>
                                    <div class="course-list"><?php echo h($section['courses']); ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.section-management {
    width: 100%;
    padding: 0 1rem;
}

.management-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 2rem;
}

.management-card {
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

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.form-row {
    margin-bottom: 1rem;
}

.form-row label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--bento-text-primary);
    font-size: 0.875rem;
}

.form-row input,
.form-row select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius);
    font-size: 0.875rem;
    background: var(--bento-surface);
    color: var(--bento-text-primary);
    box-sizing: border-box;
}

.form-row small {
    display: block;
    margin-top: 0.25rem;
    font-size: 0.75rem;
    color: var(--bento-text-secondary);
}

.form-actions {
    margin-top: 1.5rem;
}

.sections-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.section-item {
    padding: 1rem;
    background: var(--bento-bg);
    border-radius: var(--bento-radius);
    border: 1px solid var(--bento-border);
}

.section-code {
    font-weight: 600;
    color: var(--bento-text-primary);
    font-size: 1rem;
    margin-bottom: 0.5rem;
}

.course-count {
    font-size: 0.875rem;
    color: var(--bento-text-secondary);
}

.course-list {
    font-size: 0.75rem;
    color: var(--bento-text-muted);
    margin-top: 0.25rem;
}

@media (max-width: 768px) {
    .management-grid {
        grid-template-columns: 1fr;
    }
    
    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php renderFooter(); ?>