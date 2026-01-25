/**
 * Signup Form JavaScript
 * Handles form interactions, conditional sections, and validation
 */

document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role_id');
    const studentSection = document.getElementById('student_section');
    const facultySection = document.getElementById('faculty_section');
    const otherSection = document.getElementById('other_section');
    const credentialsSection = document.getElementById('credentials_section');
    const submitBtn = document.getElementById('submitBtn');
    
    // Student-specific elements
    const studentIdSelect = document.getElementById('student_id');
    const newStudentFields = document.getElementById('new_student_fields');
    const linkedStudentInfo = document.getElementById('linked_student_info');
    
    // Faculty-specific elements
    const instructorIdSelect = document.getElementById('instructor_id');
    const newFacultyFields = document.getElementById('new_faculty_fields');
    const linkedInstructorInfo = document.getElementById('linked_instructor_info');
    
    /**
     * Update form sections based on selected role
     */
    function updateFormSections() {
        const selectedOption = roleSelect.options[roleSelect.selectedIndex];
        const roleName = selectedOption.dataset.role || '';
        
        // Hide all sections first
        studentSection.classList.remove('show');
        facultySection.classList.remove('show');
        otherSection.classList.remove('show');
        credentialsSection.classList.remove('show');
        submitBtn.disabled = true;
        
        if (!roleName) return;
        
        // Show appropriate section based on role
        if (roleName === 'student') {
            studentSection.classList.add('show');
            updateStudentFields();
        } else if (roleName === 'faculty') {
            facultySection.classList.add('show');
            updateFacultyFields();
        } else {
            otherSection.classList.add('show');
        }
        
        // Always show credentials section when a role is selected
        credentialsSection.classList.add('show');
        submitBtn.disabled = false;
    }
    
    /**
     * Update student fields based on record selection
     */
    function updateStudentFields() {
        const selectedOption = studentIdSelect.options[studentIdSelect.selectedIndex];
        const studentId = studentIdSelect.value;
        
        if (studentId) {
            // Existing student selected - hide new fields, show info
            newStudentFields.style.display = 'none';
            linkedStudentInfo.style.display = 'block';
            
            // Display linked student info
            document.getElementById('linked_student_name').textContent = 
                selectedOption.dataset.fname + ' ' + selectedOption.dataset.lname;
            document.getElementById('linked_student_program').textContent = 
                selectedOption.dataset.program || 'N/A';
            document.getElementById('linked_student_year').textContent = 
                selectedOption.dataset.year ? 'Year ' + selectedOption.dataset.year : 'N/A';
            
            // Pre-fill email if available
            const emailField = document.getElementById('email');
            if (selectedOption.dataset.email && !emailField.value) {
                emailField.value = selectedOption.dataset.email;
            }
        } else {
            // Create new - show fields, hide info
            newStudentFields.style.display = 'block';
            linkedStudentInfo.style.display = 'none';
        }
    }

    /**
     * Update faculty fields based on record selection
     */
    function updateFacultyFields() {
        const selectedOption = instructorIdSelect.options[instructorIdSelect.selectedIndex];
        const instructorId = instructorIdSelect.value;
        
        if (instructorId) {
            // Existing instructor selected - hide new fields, show info
            newFacultyFields.style.display = 'none';
            linkedInstructorInfo.style.display = 'block';
            
            // Display linked instructor info
            document.getElementById('linked_instructor_name').textContent = 
                selectedOption.dataset.fname + ' ' + selectedOption.dataset.lname;
            document.getElementById('linked_instructor_dept').textContent = 
                selectedOption.dataset.dept || 'N/A';
            
            // Pre-fill email if available
            const emailField = document.getElementById('email');
            if (selectedOption.dataset.email && !emailField.value) {
                emailField.value = selectedOption.dataset.email;
            }
        } else {
            // Create new - show fields, hide info
            newFacultyFields.style.display = 'block';
            linkedInstructorInfo.style.display = 'none';
        }
    }
    
    /**
     * Validate password match
     */
    function validatePasswordMatch() {
        const passwordField = document.getElementById('password');
        const confirmPasswordField = document.getElementById('confirm_password');
        
        if (confirmPasswordField.value && passwordField.value !== confirmPasswordField.value) {
            confirmPasswordField.setCustomValidity('Passwords do not match');
        } else {
            confirmPasswordField.setCustomValidity('');
        }
    }
    
    /**
     * Handle form submission
     */
    function handleFormSubmit(e) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<svg class="icon spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg> Creating Account...';
    }
    
    // Event listeners
    roleSelect.addEventListener('change', updateFormSections);
    studentIdSelect.addEventListener('change', updateStudentFields);
    instructorIdSelect.addEventListener('change', updateFacultyFields);
    
    const passwordField = document.getElementById('password');
    const confirmPasswordField = document.getElementById('confirm_password');
    
    passwordField.addEventListener('input', validatePasswordMatch);
    confirmPasswordField.addEventListener('input', validatePasswordMatch);
    
    const signupForm = document.getElementById('signupForm');
    signupForm.addEventListener('submit', handleFormSubmit);
    
    // Initialize on page load (for form resubmission with errors)
    updateFormSections();
});
