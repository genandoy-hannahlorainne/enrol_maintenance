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
            $instructorId = $_POST['instructor_id'] ?? null;
            
            // Get course-specific schedules
            $courseSchedules = $_POST['course_schedules'] ?? [];
            
            if (empty($programCode) || empty($yearLevel) || empty($courseIds) || empty($termId)) {
                $error = 'Please fill in all required fields.';
            } elseif (empty($courseSchedules)) {
                $error = 'Please add at least one schedule for each course. (No schedule data received)';
                // Debug: log what we received
                logError('No course_schedules in POST. POST keys: ' . implode(', ', array_keys($_POST)));
            } else {
                // Validate that each course has at least one complete schedule
                $validationError = '';
                foreach ($courseIds as $courseId) {
                    if (empty($courseSchedules[$courseId])) {
                        $validationError = "Please configure at least one schedule for each selected course.";
                        break;
                    }
                    
                    $hasValidSchedule = false;
                    foreach ($courseSchedules[$courseId] as $schedule) {
                        if (!empty($schedule['day_pattern']) && !empty($schedule['start_time']) && !empty($schedule['end_time'])) {
                            $hasValidSchedule = true;
                            break;
                        }
                    }
                    
                    if (!$hasValidSchedule) {
                        $validationError = "All schedules must have day pattern, start time, and end time.";
                        break;
                    }
                }
                
                if (!empty($validationError)) {
                    $error = $validationError;
                } else {
                try {
                    $pdo->beginTransaction();
                    
                    $sectionCode = $programCode . '-' . $yearLevel;
                    $created = 0;
                    
                    foreach ($courseIds as $courseId) {
                        // Get schedules for this course
                        $schedules = [];
                        
                        // ONLY use course-specific schedules if they exist
                        if (!empty($courseSchedules[$courseId])) {
                            $schedules = $courseSchedules[$courseId];
                        }
                        
                        // Skip this course if no schedules are defined for it
                        if (empty($schedules)) {
                            continue;
                        }
                        
                        // Create sections for each schedule
                        foreach ($schedules as $schedule) {
                            $dayPattern = $schedule['day_pattern'] ?? '';
                            $startTime = $schedule['start_time'] ?? '';
                            $endTime = $schedule['end_time'] ?? '';
                            $roomId = $schedule['room_id'] ?? null;
                            $maxCapacity = $schedule['max_capacity'] ?? 30;
                            
                            // Skip if required fields are empty
                            if (empty($dayPattern) || empty($startTime) || empty($endTime)) {
                                continue;
                            }
                            
                            // Check if section already exists
                            $stmt = $pdo->prepare('
                                SELECT section_id FROM tblsection 
                                WHERE section_code = ? AND course_id = ? AND term_id = ? 
                                AND day_pattern = ? AND start_time = ? AND end_time = ? AND deleted_at IS NULL
                            ');
                            $stmt->execute([$sectionCode, $courseId, $termId, $dayPattern, $startTime, $endTime]);
                            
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
                                    $instructorId ?: null,
                                    $dayPattern,
                                    $startTime,
                                    $endTime,
                                    $roomId,
                                    $maxCapacity
                                ]);
                                $created++;
                            }
                        }
                    }
                    
                    $pdo->commit();
                    
                    if ($created > 0) {
                        $success = "Successfully created {$created} section(s) for {$sectionCode}.";
                    } else {
                        $error = 'No new sections were created. All sections may already exist.';
                    }
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    logError('Section creation error: ' . $e->getMessage());
                    $error = 'Error creating sections: ' . $e->getMessage();
                }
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
                <form method="post" id="sectionForm">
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
                        <select id="course_ids" name="course_ids[]" multiple required style="height: 150px;" onchange="updateCourseSchedules()">
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['course_id']; ?>" data-code="<?php echo h($course['course_code']); ?>">
                                    <?php echo h($course['course_code'] . ' - ' . $course['course_title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Hold Ctrl/Cmd to select multiple courses. Configure schedules for each course below.</small>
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
                    
                    <!-- Course Schedules Section -->
                    <div id="courseSchedulesContainer" style="display: none; margin-top: 2rem;">
                        <div class="schedule-section">
                            <div class="schedule-header">
                                <h4>Configure Schedules for Each Course</h4>
                                <small>Add one or more day/time combinations for each course</small>
                            </div>
                            
                            <div id="courseSchedulesWrapper"></div>
                        </div>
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

.schedule-section {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 2px solid var(--bento-border);
}

.schedule-header {
    margin-bottom: 1.5rem;
}

.schedule-header h4 {
    margin: 0 0 0.5rem 0;
    font-size: 1rem;
    font-weight: 600;
    color: var(--bento-text-primary);
}

.schedule-header small {
    color: var(--bento-text-secondary);
    font-size: 0.875rem;
}

#scheduleContainer {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.schedule-item {
    padding: 1.5rem;
    background: var(--bento-bg);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius);
    position: relative;
}

.schedule-number {
    font-weight: 600;
    color: var(--bento-text-primary);
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid var(--bento-border);
}

.schedule-item .remove-schedule {
    position: absolute;
    top: 1rem;
    right: 1rem;
    background: var(--bento-danger);
    color: white;
    border: none;
    border-radius: 50%;
    width: 32px;
    height: 32px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    transition: all 0.2s ease;
    padding: 0;
    line-height: 1;
}

.schedule-item .remove-schedule:hover {
    background: var(--bento-danger-hover);
    transform: scale(1.1);
}

.schedule-item:first-child .remove-schedule {
    display: none;
}

.course-schedule-section {
    padding: 1.5rem;
    background: var(--bento-surface);
    border: 2px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    margin-bottom: 1.5rem;
}

.course-header {
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid var(--bento-border);
}

.course-header h5 {
    margin: 0 0 0.25rem 0;
    font-size: 1rem;
    font-weight: 700;
    color: var(--bento-primary);
}

.course-header small {
    color: var(--bento-text-secondary);
    font-size: 0.875rem;
}

.course-schedules-container {
    display: flex;
    flex-direction: column;
    gap: 1rem;
    margin-bottom: 1rem;
}

</style>

<script>
let scheduleCount = 1;
let courseScheduleCounters = {};

function updateCourseSchedules() {
    const courseSelect = document.getElementById('course_ids');
    const selectedOptions = Array.from(courseSelect.selectedOptions);
    const container = document.getElementById('courseSchedulesContainer');
    const wrapper = document.getElementById('courseSchedulesWrapper');
    
    if (selectedOptions.length === 0) {
        container.style.display = 'none';
        return;
    }
    
    container.style.display = 'block';
    wrapper.innerHTML = '';
    
    selectedOptions.forEach(option => {
        const courseId = option.value;
        const courseCode = option.getAttribute('data-code');
        const courseTitle = option.textContent.split(' - ')[1] || '';
        
        if (!courseScheduleCounters[courseId]) {
            courseScheduleCounters[courseId] = 0;
        }
        
        const courseSection = document.createElement('div');
        courseSection.className = 'course-schedule-section';
        courseSection.id = 'course-' + courseId;
        
        courseSection.innerHTML = `
            <div class="course-header">
                <h5>${courseCode}</h5>
                <small>${courseTitle}</small>
            </div>
            
            <div class="course-schedules-container" id="schedules-${courseId}">
                <div class="schedule-item" id="course-${courseId}-schedule-0">
                    <div class="schedule-number">Schedule 1</div>
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="day_pattern_${courseId}_0">Day Pattern</label>
                            <select id="day_pattern_${courseId}_0" name="course_schedules[${courseId}][0][day_pattern]">
                                <option value="">Select Day</option>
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
                            <label for="start_time_${courseId}_0">Start Time</label>
                            <input type="time" id="start_time_${courseId}_0" name="course_schedules[${courseId}][0][start_time]" value="08:00">
                        </div>
                        
                        <div class="form-row">
                            <label for="end_time_${courseId}_0">End Time</label>
                            <input type="time" id="end_time_${courseId}_0" name="course_schedules[${courseId}][0][end_time]" value="11:00">
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="room_id_${courseId}_0">Room</label>
                            <select id="room_id_${courseId}_0" name="course_schedules[${courseId}][0][room_id]">
                                <option value="">Select Room</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?php echo $room['room_id']; ?>">
                                        <?php echo h($room['building'] . ' - ' . $room['room_code']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-row">
                            <label for="max_capacity_${courseId}_0">Max Capacity</label>
                            <input type="number" id="max_capacity_${courseId}_0" name="course_schedules[${courseId}][0][max_capacity]" value="30" min="1" max="100">
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="button" class="btn secondary" onclick="addCourseSchedule('${courseId}')" style="width: 100%; margin-top: 1rem;">
                <?php echo iconSvg('add', 'icon'); ?>
                Add Another Day for ${courseCode}
            </button>
        `;
        
        wrapper.appendChild(courseSection);
        courseScheduleCounters[courseId] = 1;
    });
}

function addCourseSchedule(courseId) {
    const container = document.getElementById('schedules-' + courseId);
    const newIndex = courseScheduleCounters[courseId]++;
    
    const scheduleItem = document.createElement('div');
    scheduleItem.className = 'schedule-item';
    scheduleItem.id = 'course-' + courseId + '-schedule-' + newIndex;
    scheduleItem.innerHTML = `
        <div class="schedule-number">Schedule ${newIndex + 1}</div>
        <button type="button" class="remove-schedule" onclick="removeCourseSchedule('${courseId}', ${newIndex})" title="Remove this schedule">
            ×
        </button>
        
        <div class="form-grid">
            <div class="form-row">
                <label for="day_pattern_${courseId}_${newIndex}">Day Pattern</label>
                <select id="day_pattern_${courseId}_${newIndex}" name="course_schedules[${courseId}][${newIndex}][day_pattern]">
                    <option value="">Select Day</option>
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
                <label for="start_time_${courseId}_${newIndex}">Start Time</label>
                <input type="time" id="start_time_${courseId}_${newIndex}" name="course_schedules[${courseId}][${newIndex}][start_time]" value="08:00">
            </div>
            
            <div class="form-row">
                <label for="end_time_${courseId}_${newIndex}">End Time</label>
                <input type="time" id="end_time_${courseId}_${newIndex}" name="course_schedules[${courseId}][${newIndex}][end_time]" value="11:00">
            </div>
        </div>
        
        <div class="form-grid">
            <div class="form-row">
                <label for="room_id_${courseId}_${newIndex}">Room</label>
                <select id="room_id_${courseId}_${newIndex}" name="course_schedules[${courseId}][${newIndex}][room_id]">
                    <option value="">Select Room</option>
                    <?php foreach ($rooms as $room): ?>
                        <option value="<?php echo $room['room_id']; ?>">
                            <?php echo h($room['building'] . ' - ' . $room['room_code']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-row">
                <label for="max_capacity_${courseId}_${newIndex}">Max Capacity</label>
                <input type="number" id="max_capacity_${courseId}_${newIndex}" name="course_schedules[${courseId}][${newIndex}][max_capacity]" value="30" min="1" max="100">
            </div>
        </div>
    `;
    
    container.appendChild(scheduleItem);
}

function removeCourseSchedule(courseId, index) {
    const scheduleItem = document.getElementById('course-' + courseId + '-schedule-' + index);
    if (scheduleItem) {
        scheduleItem.remove();
    }
}

// Initialize event listeners when page loads
document.addEventListener('DOMContentLoaded', function() {
    const courseSelect = document.getElementById('course_ids');
    
    // Attach change event listener to course selection
    courseSelect.addEventListener('change', updateCourseSchedules);
    
    // Initialize on page load in case courses are pre-selected
    updateCourseSchedules();
    
    // Add form validation
    const form = document.getElementById('sectionForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const courseSelect = document.getElementById('course_ids');
            const selectedCourses = Array.from(courseSelect.selectedOptions).map(o => o.value);
            
            if (selectedCourses.length === 0) {
                e.preventDefault();
                alert('Please select at least one course.');
                return false;
            }
            
            // Validate that each course has at least one complete schedule
            for (let courseId of selectedCourses) {
                const dayPatternSelects = document.querySelectorAll(`select[id^="day_pattern_${courseId}_"]`);
                
                if (dayPatternSelects.length === 0) {
                    e.preventDefault();
                    alert('Please configure schedules for all selected courses.');
                    return false;
                }
                
                let hasValidSchedule = false;
                
                for (let daySelect of dayPatternSelects) {
                    const scheduleIndex = daySelect.id.split('_').pop();
                    const dayPattern = daySelect.value;
                    const startTime = document.getElementById(`start_time_${courseId}_${scheduleIndex}`).value;
                    const endTime = document.getElementById(`end_time_${courseId}_${scheduleIndex}`).value;
                    
                    if (dayPattern && startTime && endTime) {
                        hasValidSchedule = true;
                        break;
                    }
                }
                
                if (!hasValidSchedule) {
                    e.preventDefault();
                    alert(`Please configure at least one complete schedule (day, start time, end time) for each course.`);
                    return false;
                }
            }
        });
    }
});
</script>

<?php renderFooter(); ?>