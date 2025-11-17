// =============================================
// Utility Functions
// =============================================

/**
 * Get URL parameter by name
 * @param {string} name - Parameter name to get from URL
 * @returns {string|null} Parameter value or null if not found
 */
function getUrlParameter(name) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(name);
}

/**
 * Remove any deleted_at fields from a container (modals or forms)
 * @param {HTMLElement} root - Root element to search within
 */
function removeDeletedAtFields(root) {
    try {
        const container = root || document;
        const inputs = container.querySelectorAll('input[name="deleted_at"], [name="deleted_at"], label:has(+ input[name="deleted_at"])');
        inputs.forEach(el => {
            const row = el.closest('.form-row');
            if (row) {
                row.remove();
            } else {
                el.remove();
            }
        });
    } catch (e) { /* no-op */ }
}

/**
 * Filter students based on search term and status
 * @param {Array} students - Array of student objects
 * @param {string} searchTerm - Search term to filter by
 * @param {string} statusFilter - Status filter ('regular' or 'irregular')
 * @returns {Array} Filtered array of students
 */
function filterStudents(students, searchTerm, statusFilter) {
    searchTerm = searchTerm.toLowerCase();
    return students.filter(student => {
        const matchesSearch = !searchTerm || 
            (student.student_no && student.student_no.toLowerCase().includes(searchTerm)) ||
            (student.first_name && student.first_name.toLowerCase().includes(searchTerm)) ||
            (student.last_name && student.last_name.toLowerCase().includes(searchTerm));
            
        const matchesStatus = !statusFilter || 
            (statusFilter === 'regular' && !student.is_irregular) ||
            (statusFilter === 'irregular' && student.is_irregular);
            
        return matchesSearch && matchesStatus;
    });
}


// Debug: Log that the script is loaded
console.log('app.js loaded - adding event listeners');

// Function to load and display enrollment data
function loadEnrollmentData() {
    const loadingIndicator = document.getElementById('loading-indicator');
    const enrollmentTable = document.getElementById('enrollmentTable');
    
    if (loadingIndicator) loadingIndicator.style.display = 'block';
    if (enrollmentTable) enrollmentTable.style.display = 'none';
    
    fetch('?table=tblenrollment&action=get_enrollment_data')
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success && data.data) {
                updateEnrollmentTable(data.data);
            } else {
                console.error('Error loading enrollment data:', data.message);
                showError('Failed to load enrollment data');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('Error fetching enrollment data: ' + error.message);
        })
        .finally(() => {
            if (loadingIndicator) loadingIndicator.style.display = 'none';
            if (enrollmentTable) enrollmentTable.style.display = 'table';
        });
}

// Function to update the enrollment table
function updateEnrollmentTable(enrollments) {
    const tableBody = document.querySelector('#enrollmentTable tbody');
    if (!tableBody) return;
    
    tableBody.innerHTML = ''; // Clear existing rows
    
    if (enrollments.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="7" class="no-data">No enrollment records found</td></tr>';
        return;
    }
    
    enrollments.forEach(enrollment => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${enrollment.student_no || 'N/A'}</td>
            <td>${enrollment.student_name || 'N/A'}</td>
            <td>${enrollment.program_code || 'N/A'}</td>
            <td>${enrollment.year_level || 'N/A'}</td>
            <td>${enrollment.section_code || 'N/A'}</td>
            <td><span class="status-badge ${enrollment.status?.toLowerCase() || ''}">${enrollment.status || 'N/A'}</span></td>
            <td>${enrollment.is_irregular ? 'Yes' : 'No'}</td>
        `;
        tableBody.appendChild(row);
    });
}

// Function to show error messages
function showError(message) {
    const errorContainer = document.getElementById('error-container');
    if (errorContainer) {
        errorContainer.textContent = message;
        errorContainer.style.display = 'block';
        setTimeout(() => {
            errorContainer.style.display = 'none';
        }, 5000);
    }
}

// Initialize when DOM is fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Initialize any required functions
    if (typeof removeDeletedAtFields === 'function') {
        removeDeletedAtFields(document);
    }
    
    // Load enrollment data if on the enrollment page
    if (document.getElementById('enrollmentTable')) {
        loadEnrollmentData();
        
        // Add refresh button handler if it exists
        const refreshButton = document.getElementById('refresh-enrollments');
        if (refreshButton) {
            refreshButton.addEventListener('click', loadEnrollmentData);
        }
    }
});

// End of file
