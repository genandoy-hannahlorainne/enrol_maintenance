/**
 * Profile Page JavaScript
 * Handles password validation, strength indicator, and form interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeFormHandlers();
});

/**
 * Initialize form handlers
 */
function initializeFormHandlers() {
    const form = document.querySelector('.data-form');
    const newPasswordField = document.getElementById('new_password');
    const confirmPasswordField = document.getElementById('confirm_password');
    const currentPasswordField = document.getElementById('current_password');

    // Password strength indicator
    if (newPasswordField) {
        newPasswordField.addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.querySelector('.password-strength') || createStrengthIndicator(this);

            if (password.length === 0) {
                strengthDiv.textContent = '';
                return;
            }

            const strength = calculatePasswordStrength(password);
            strengthDiv.className = `password-strength ${strength.class}`;
            strengthDiv.textContent = strength.text;

            // Require current password if new password is entered
            if (password.length > 0) {
                currentPasswordField.required = true;
                confirmPasswordField.required = true;
            } else {
                currentPasswordField.required = false;
                confirmPasswordField.required = false;
            }
        });
    }

    // Confirm password validation
    if (confirmPasswordField) {
        confirmPasswordField.addEventListener('input', function() {
            const newPassword = newPasswordField.value;
            const confirmPassword = this.value;

            if (confirmPassword.length > 0 && newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    }

    // Form submission with loading state
    if (form) {
        form.addEventListener('submit', function() {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 16px; height: 16px; animation: spin 1s linear infinite;"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.995-1.465" /></svg> Updating...';
                form.classList.add('form-loading');
            }
        });
    }
}

/**
 * Create strength indicator element
 */
function createStrengthIndicator(passwordField) {
    const strengthDiv = document.createElement('div');
    strengthDiv.className = 'password-strength';
    passwordField.parentNode.appendChild(strengthDiv);
    return strengthDiv;
}

/**
 * Calculate password strength
 */
function calculatePasswordStrength(password) {
    let score = 0;

    if (password.length >= 8) score++;
    if (password.match(/[a-z]/)) score++;
    if (password.match(/[A-Z]/)) score++;
    if (password.match(/[0-9]/)) score++;
    if (password.match(/[^a-zA-Z0-9]/)) score++;

    if (score < 3) {
        return { class: 'weak', text: 'Weak password' };
    } else if (score < 4) {
        return { class: 'medium', text: 'Medium strength' };
    } else {
        return { class: 'strong', text: 'Strong password' };
    }
}
