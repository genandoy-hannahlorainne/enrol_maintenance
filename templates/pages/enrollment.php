<?php
/**
 * Student Enrollment Page Template
 */

$student = Template::get('student');
$currentTerm = Template::get('currentTerm');
$availableSections = Template::get('availableSections', []);
$currentEnrollments = Template::get('currentEnrollments', []);
$user = Template::get('user');
$error = Template::get('error', '');
$success = Template::get('success', '');
$baseUrl = Template::get('baseUrl', '/');
$searchResults = Template::get('searchResults', []);
$searchTerm = Template::get('searchTerm', '');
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
                            <input type="text" id="student_search" name="student_search" placeholder="Enter student number or name" value="<?php echo h($searchTerm); ?>">
                        </div>
                        <button type="submit" class="btn primary">Search</button>
                    </form>

                    <?php if (!empty($searchTerm)): ?>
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
                    <a href="<?php echo h($baseUrl); ?>create_student_record.php" class="btn primary">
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
                        <button type="submit" class="btn secondary sm" title="Restore from your last backup">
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

<!-- Load enrollment JavaScript -->
<script src="<?php echo h($baseUrl); ?>assets/js/enrollment.js?v=<?php echo time(); ?>"></script>
