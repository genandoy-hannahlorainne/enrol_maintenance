/**
 * Section Management Page JavaScript
 * Handles dynamic schedule management and form interactions
 */

let courseScheduleCounters = {};

document.addEventListener('DOMContentLoaded', function() {
    initializeEventListeners();
});

/**
 * Initialize event listeners
 */
function initializeEventListeners() {
    const courseSelect = document.getElementById('course_ids');
    if (courseSelect) {
        courseSelect.addEventListener('change', updateCourseSchedules);
        updateCourseSchedules();
    }

    const form = document.getElementById('sectionForm');
    if (form) {
        form.addEventListener('submit', validateFormSubmission);
    }
}

/**
 * Update course schedules display
 */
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
    courseScheduleCounters = {};

    selectedOptions.forEach(option => {
        const courseId = option.value;
        const courseCode = option.getAttribute('data-code');
        const courseTitle = option.textContent.split(' - ')[1] || '';

        courseScheduleCounters[courseId] = 0;

        const courseSection = document.createElement('div');
        courseSection.className = 'course-schedule-section';
        courseSection.id = 'course-' + courseId;

        courseSection.innerHTML = `
            <div class="course-header">
                <h5>${escapeHtml(courseCode)}</h5>
                <small>${escapeHtml(courseTitle)}</small>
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
                                ${getRoomOptions()}
                            </select>
                        </div>

                        <div class="form-row">
                            <label for="max_capacity_${courseId}_0">Max Capacity</label>
                            <input type="number" id="max_capacity_${courseId}_0" name="course_schedules[${courseId}][0][max_capacity]" value="30" min="1" max="100">
                        </div>
                    </div>
                </div>
            </div>

            <button type="button" class="add-schedule-btn" onclick="addCourseSchedule('${courseId}')">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 16px; height: 16px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Add Another Day for ${escapeHtml(courseCode)}
            </button>
        `;

        wrapper.appendChild(courseSection);
        courseScheduleCounters[courseId] = 1;
    });
}

/**
 * Get room options HTML
 */
function getRoomOptions() {
    const roomSelect = document.querySelector('select[name="room_id"]');
    if (!roomSelect) return '';

    return Array.from(roomSelect.options)
        .slice(1)
        .map(option => `<option value="${option.value}">${escapeHtml(option.textContent)}</option>`)
        .join('');
}

/**
 * Add course schedule
 */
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
                    ${getRoomOptions()}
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

/**
 * Remove course schedule
 */
function removeCourseSchedule(courseId, index) {
    const scheduleItem = document.getElementById('course-' + courseId + '-schedule-' + index);
    if (scheduleItem) {
        scheduleItem.remove();
    }
}

/**
 * Validate form submission
 */
function validateFormSubmission(e) {
    const courseSelect = document.getElementById('course_ids');
    const selectedCourses = Array.from(courseSelect.selectedOptions).map(o => o.value);

    if (selectedCourses.length === 0) {
        e.preventDefault();
        alert('Please select at least one course.');
        return false;
    }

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

    return true;
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}
