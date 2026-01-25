/**
 * Student Enrollment Page JavaScript
 * Handles modals, form interactions, and user experience
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeDropModal();
    initializeFormHandlers();
});

/**
 * Initialize drop modal functionality
 */
function initializeDropModal() {
    const dropModal = document.getElementById('dropModal');
    if (!dropModal) return;

    // Close modal when clicking outside
    dropModal.addEventListener('click', function(e) {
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
}

/**
 * Initialize form handlers
 */
function initializeFormHandlers() {
    // Handle backup/restore form submissions
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const action = this.querySelector('input[name="action"]');
            if (action && action.value === 'restore_enrollments') {
                return confirm('This will restore your enrollments from the last backup. Continue?');
            }
        });
    });
}

/**
 * Open drop course modal
 */
function openDropModal(sectionId, courseCode, courseTitle) {
    const dropModal = document.getElementById('dropModal');
    if (!dropModal) return;

    document.getElementById('dropSectionId').value = sectionId;
    document.getElementById('dropCourseCode').textContent = courseCode;
    document.getElementById('dropCourseTitle').textContent = courseTitle;
    document.getElementById('confirm_password').value = '';
    dropModal.classList.add('active');
    document.body.style.overflow = 'hidden';

    // Focus on password field
    setTimeout(function() {
        document.getElementById('confirm_password').focus();
    }, 100);
}

/**
 * Close drop course modal
 */
function closeDropModal() {
    const dropModal = document.getElementById('dropModal');
    if (!dropModal) return;

    dropModal.classList.remove('active');
    document.getElementById('confirm_password').value = '';
    document.body.style.overflow = '';
}

/**
 * Show success modal
 */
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
            <p class="modal-message">${escapeHtml(message)}</p>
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

/**
 * Show error modal
 */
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
            <p class="modal-message">${escapeHtml(message)}</p>
            <button class="btn danger" onclick="this.closest('.modal-overlay').remove();">OK</button>
        </div>
    `;
    document.body.appendChild(modal);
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
