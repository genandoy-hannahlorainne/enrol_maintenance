/**
 * Login Page JavaScript
 * Handles form interactions and user experience
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeLoginForm();
    initializeInputInteractions();
    initializeKeyboardSupport();
});

/**
 * Initialize login form submission
 */
function initializeLoginForm() {
    const loginForm = document.querySelector('.login-form');
    if (!loginForm) return;

    const submitBtn = loginForm.querySelector('button[type="submit"]');
    if (!submitBtn) return;

    const originalBtnText = submitBtn.innerHTML;

    loginForm.addEventListener('submit', function(e) {
        // Validate form before submission
        if (!validateLoginForm(loginForm)) {
            e.preventDefault();
            return false;
        }

        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = getSpinnerIcon() + ' Signing In...';

        // Re-enable button after 5 seconds as fallback
        setTimeout(function() {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        }, 5000);
    });
}

/**
 * Validate login form
 */
function validateLoginForm(form) {
    const username = form.querySelector('input[name="username"]');
    const password = form.querySelector('input[name="password"]');

    if (!username || !username.value.trim()) {
        showValidationError('Please enter your username or email.');
        return false;
    }

    if (!password || !password.value) {
        showValidationError('Please enter your password.');
        return false;
    }

    if (username.value.trim().length < 3) {
        showValidationError('Username or email is too short.');
        return false;
    }

    return true;
}

/**
 * Show validation error
 */
function showValidationError(message) {
    // Remove existing error alerts
    const existingAlert = document.querySelector('.alert.alert-error');
    if (existingAlert) {
        existingAlert.remove();
    }

    // Create new error alert
    const alert = document.createElement('div');
    alert.className = 'alert alert-error';
    alert.innerHTML = getExclamationIcon() + '<span>' + escapeHtml(message) + '</span>';

    // Insert after login header
    const loginHeader = document.querySelector('.login-header');
    if (loginHeader) {
        loginHeader.insertAdjacentElement('afterend', alert);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
}

/**
 * Initialize input field interactions
 */
function initializeInputInteractions() {
    const inputs = document.querySelectorAll('.login-form input');

    inputs.forEach(function(input) {
        // Focus event
        input.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });

        // Blur event
        input.addEventListener('blur', function() {
            if (!this.value) {
                this.parentElement.classList.remove('focused');
            }
        });

        // Check if input has value on load
        if (input.value) {
            input.parentElement.classList.add('focused');
        }

        // Add real-time validation feedback
        input.addEventListener('input', function() {
            this.classList.remove('error');
        });
    });

    // Auto-focus on username field if empty
    const usernameField = document.getElementById('username');
    if (usernameField && !usernameField.value) {
        usernameField.focus();
    }
}

/**
 * Initialize keyboard support
 */
function initializeKeyboardSupport() {
    const loginForm = document.querySelector('.login-form');
    const submitBtn = loginForm ? loginForm.querySelector('button[type="submit"]') : null;

    if (!submitBtn) return;

    // Enter key support
    document.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !submitBtn.disabled) {
            const activeElement = document.activeElement;
            
            // Only submit if focus is on form inputs
            if (loginForm.contains(activeElement)) {
                loginForm.submit();
            }
        }
    });
}

/**
 * Handle forgot password link
 */
function handleForgotPassword(e) {
    e.preventDefault();
    showForgotPasswordMessage();
}

/**
 * Show forgot password message
 */
function showForgotPasswordMessage() {
    const message = 'Please contact your administrator for password reset.';
    
    // Create alert
    const alert = document.createElement('div');
    alert.className = 'alert alert-error';
    alert.innerHTML = getExclamationIcon() + '<span>' + escapeHtml(message) + '</span>';

    // Insert after login header
    const loginHeader = document.querySelector('.login-header');
    if (loginHeader) {
        loginHeader.insertAdjacentElement('afterend', alert);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
}

/**
 * Get spinner icon SVG
 */
function getSpinnerIcon() {
    return '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon" style="animation: spin 1s linear infinite;"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.995-1.465" /></svg>';
}

/**
 * Get exclamation icon SVG
 */
function getExclamationIcon() {
    return '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c.866 1.5 2.926 2.875 5.303 2.875s4.437-1.375 5.303-2.875M21 20.75H3" /></svg>';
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

/**
 * Add CSS animation for spinner
 */
const style = document.createElement('style');
style.textContent = `
    @keyframes spin {
        from {
            transform: rotate(0deg);
        }
        to {
            transform: rotate(360deg);
        }
    }
    
    .icon {
        width: 18px;
        height: 18px;
        display: inline-block;
    }
`;
document.head.appendChild(style);
