<?php
/**
 * Section Management Template
 * Displays section creation form and existing sections summary
 */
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
                        <select id="course_ids" name="course_ids[]" multiple required style="height: 150px;">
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

<link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/sections.css">
<script src="<?php echo BASE_URL; ?>/assets/js/sections.js"></script>
