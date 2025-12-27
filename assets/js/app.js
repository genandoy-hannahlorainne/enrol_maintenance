/**
 * Enrollment Management System - Main JavaScript
 * Clean, modular JavaScript for UI interactions
 */

// Global application object
const App = {
    config: {
        csrfToken: window.csrfToken || '',
        baseUrl: window.location.pathname.split('/').slice(0, -1).join('/') + '/',
        ajaxTimeout: 30000
    },
    
    // Initialize application
    init() {
        this.initializeSidebar();
        this.initializeModals();
        this.initializeForms();
        this.initializeTables();
        this.bindEvents();
        
        console.log('Enrollment Management System initialized');
    },
    
    // Initialize sidebar functionality
    initializeSidebar() {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        
        if (!sidebar || !toggleBtn) return;
        
        const isMobile = window.innerWidth <= 768;
        
        if (isMobile) {
            // Mobile behavior: slide in/out
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('open');
            });
            
            // Close sidebar when clicking outside
            document.addEventListener('click', (e) => {
                if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                    sidebar.classList.remove('open');
                }
            });
        } else {
            // Desktop behavior: collapse/expand
            const layout = document.querySelector('.layout');
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
            
            if (isCollapsed) {
                sidebar.classList.add('collapsed');
                if (layout) layout.classList.add('sidebar-collapsed');
            }
            
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                if (layout) layout.classList.toggle('sidebar-collapsed');
                
                // Save state
                const isNowCollapsed = sidebar.classList.contains('collapsed');
                localStorage.setItem('sidebarCollapsed', isNowCollapsed.toString());
            });
        }
        
        // Handle window resize
        window.addEventListener('resize', () => {
            const isNowMobile = window.innerWidth <= 768;
            if (isNowMobile !== isMobile) {
                location.reload(); // Reload to reinitialize behavior
            }
        });
    },
    
    // Initialize modal functionality
    initializeModals() {
        // Close modals when clicking outside
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                this.closeModal(e.target);
            }
        });
        
        // Close modals with Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const openModal = document.querySelector('.modal.show');
                if (openModal) {
                    this.closeModal(openModal);
                }
            }
        });
    },
    
    // Initialize form functionality
    initializeForms() {
        // Handle form submissions with AJAX
        document.addEventListener('submit', (e) => {
            if (e.target.classList.contains('ajax-form')) {
                e.preventDefault();
                this.submitForm(e.target);
            }
        });
        
        // Auto-resize textareas
        document.querySelectorAll('textarea').forEach(textarea => {
            textarea.addEventListener('input', () => {
                textarea.style.height = 'auto';
                textarea.style.height = textarea.scrollHeight + 'px';
            });
        });
    },
    
    // Initialize table functionality
    initializeTables() {
        // Add sorting functionality to tables
        document.querySelectorAll('table th[data-sortable]').forEach(th => {
            th.style.cursor = 'pointer';
            th.addEventListener('click', () => {
                this.sortTable(th);
            });
        });
        
        // Add row selection functionality
        document.querySelectorAll('table tbody tr').forEach(row => {
            row.addEventListener('click', (e) => {
                if (!e.target.closest('.actions')) {
                    row.classList.toggle('selected');
                }
            });
        });
    },
    
    // Bind global events
    bindEvents() {
        // Search functionality
        const searchInputs = document.querySelectorAll('input[type="search"]');
        searchInputs.forEach(input => {
            let timeout;
            input.addEventListener('input', (e) => {
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    this.performSearch(e.target);
                }, 500);
            });
        });
        
        // Auto-save form data
        document.addEventListener('input', (e) => {
            if (e.target.form && e.target.form.classList.contains('auto-save')) {
                this.autoSaveForm(e.target.form);
            }
        });
    }
};

// Modal Management
const Modal = {
    // Open modal
    open(modalId, title = '', content = '') {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        
        if (title) {
            const titleElement = modal.querySelector('.modal-header h3, #modalTitle');
            if (titleElement) titleElement.textContent = title;
        }
        
        if (content) {
            const bodyElement = modal.querySelector('.modal-body, #modalBody');
            if (bodyElement) bodyElement.innerHTML = content;
        }
        
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
        
        // Focus first input
        const firstInput = modal.querySelector('input, select, textarea');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
    },
    
    // Close modal
    close(modalId) {
        const modal = typeof modalId === 'string' ? 
            document.getElementById(modalId) : modalId;
        
        if (!modal) return;
        
        modal.classList.remove('show');
        document.body.style.overflow = '';
        
        // Clear form data if present
        const form = modal.querySelector('form');
        if (form) form.reset();
    },
    
    // Show confirmation modal
    confirm(message, onConfirm, onCancel = null) {
        const modal = document.getElementById('deleteConfirmModal') || this.createConfirmModal();
        const messageElement = modal.querySelector('#deleteMessage, .modal-body p');
        
        if (messageElement) messageElement.textContent = message;
        
        // Set up event handlers
        const confirmBtn = modal.querySelector('.btn-confirm');
        const cancelBtn = modal.querySelector('.btn-cancel');
        
        const handleConfirm = () => {
            this.close(modal);
            if (onConfirm) onConfirm();
            cleanup();
        };
        
        const handleCancel = () => {
            this.close(modal);
            if (onCancel) onCancel();
            cleanup();
        };
        
        const cleanup = () => {
            confirmBtn.removeEventListener('click', handleConfirm);
            cancelBtn.removeEventListener('click', handleCancel);
        };
        
        confirmBtn.addEventListener('click', handleConfirm);
        cancelBtn.addEventListener('click', handleCancel);
        
        this.open(modal.id);
    },
    
    // Create confirmation modal if it doesn't exist
    createConfirmModal() {
        const modal = document.createElement('div');
        modal.id = 'confirmModal';
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Confirm Action</h3>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to proceed?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn secondary btn-cancel">Cancel</button>
                    <button type="button" class="btn danger btn-confirm">Confirm</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        return modal;
    }
};

// AJAX Utilities
const Ajax = {
    // Make AJAX request
    request(url, options = {}) {
        const defaults = {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json'
            },
            timeout: App.config.ajaxTimeout
        };
        
        // Add CSRF token for POST requests
        if (options.method === 'POST' && App.config.csrfToken) {
            if (options.body instanceof FormData) {
                options.body.append('csrf_token', App.config.csrfToken);
            } else {
                defaults.headers['X-CSRF-Token'] = App.config.csrfToken;
            }
        }
        
        const config = { ...defaults, ...options };
        
        return fetch(url, config)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                return response.json();
            })
            .catch(error => {
                console.error('AJAX Error:', error);
                this.showError('Network error occurred. Please try again.');
                throw error;
            });
    },
    
    // Submit form via AJAX
    submitForm(form) {
        const formData = new FormData(form);
        const url = form.action || window.location.href;
        
        this.showLoading(true);
        
        return this.request(url, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (response.success) {
                this.showSuccess(response.message || 'Operation completed successfully');
                if (response.redirect) {
                    setTimeout(() => {
                        window.location.href = response.redirect;
                    }, 1000);
                }
            } else {
                this.showError(response.message || 'Operation failed');
            }
            return response;
        })
        .finally(() => {
            this.showLoading(false);
        });
    },
    
    // Show loading indicator
    showLoading(show = true) {
        const indicator = document.getElementById('loading-indicator');
        if (indicator) {
            indicator.style.display = show ? 'block' : 'none';
        }
    },
    
    // Show success message
    showSuccess(message) {
        this.showAlert(message, 'success');
    },
    
    // Show error message
    showError(message) {
        this.showAlert(message, 'error');
    },
    
    // Show alert message
    showAlert(message, type = 'info') {
        // Remove existing alerts
        document.querySelectorAll('.alert').forEach(alert => alert.remove());
        
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        alert.innerHTML = `
            <i class="fas fa-${this.getAlertIcon(type)}"></i>
            <span>${message}</span>
        `;
        
        const container = document.querySelector('.content, .main-content');
        if (container) {
            container.insertBefore(alert, container.firstChild);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.remove();
                }
            }, 5000);
        }
    },
    
    // Get icon for alert type
    getAlertIcon(type) {
        const icons = {
            success: 'check-circle',
            error: 'exclamation-triangle',
            warning: 'exclamation-circle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    }
};

// Table Utilities
const Table = {
    // Sort table by column
    sort(th) {
        const table = th.closest('table');
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const columnIndex = Array.from(th.parentNode.children).indexOf(th);
        const isAscending = !th.classList.contains('sort-asc');
        
        // Remove existing sort classes
        th.parentNode.querySelectorAll('th').forEach(header => {
            header.classList.remove('sort-asc', 'sort-desc');
        });
        
        // Add new sort class
        th.classList.add(isAscending ? 'sort-asc' : 'sort-desc');
        
        // Sort rows
        rows.sort((a, b) => {
            const aValue = a.children[columnIndex].textContent.trim();
            const bValue = b.children[columnIndex].textContent.trim();
            
            // Try to parse as numbers
            const aNum = parseFloat(aValue);
            const bNum = parseFloat(bValue);
            
            if (!isNaN(aNum) && !isNaN(bNum)) {
                return isAscending ? aNum - bNum : bNum - aNum;
            }
            
            // String comparison
            return isAscending ? 
                aValue.localeCompare(bValue) : 
                bValue.localeCompare(aValue);
        });
        
        // Reorder rows in DOM
        rows.forEach(row => tbody.appendChild(row));
    },
    
    // Filter table rows
    filter(searchTerm, table = null) {
        const tables = table ? [table] : document.querySelectorAll('table');
        
        tables.forEach(tbl => {
            const rows = tbl.querySelectorAll('tbody tr');
            let visibleCount = 0;
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                const matches = text.includes(searchTerm.toLowerCase());
                
                row.style.display = matches ? '' : 'none';
                if (matches) visibleCount++;
            });
            
            // Update count if element exists
            const countElement = document.querySelector('.record-count');
            if (countElement) {
                countElement.textContent = `${visibleCount} records`;
            }
        });
    }
};

// Global Functions (for backward compatibility and template usage)
window.initializeSidebar = () => App.initializeSidebar();
window.initializeModals = () => App.initializeModals();

window.openCreateModal = () => {
    // Get current table from URL
    const urlParams = new URLSearchParams(window.location.search);
    const table = urlParams.get('table');
    
    if (!table) {
        alert('No table selected');
        return;
    }
    
    // Create form content immediately with fallback
    const modalBody = document.querySelector('#dataModal .modal-body');
    if (modalBody) {
        modalBody.innerHTML = createSimpleForm(table);
    }
    
    Modal.open('dataModal', 'Create New Record');
    
    // Try to load the proper form in the background
    fetch(`?table=${table}&action=get_form`, {
        method: 'GET',
        headers: {
            'Accept': 'text/html'
        }
    })
    .then(response => {
        if (response.ok) {
            return response.text();
        }
        throw new Error('Failed to load form');
    })
    .then(html => {
        if (modalBody && html.trim()) {
            // Check if we got a proper form
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const form = doc.querySelector('form, .form-container');
            
            if (form) {
                modalBody.innerHTML = html;
            }
            // If no proper form found, keep the fallback
        }
    })
    .catch(error => {
        console.error('Error loading form:', error);
        // Keep the fallback form that's already loaded
    });
};

window.openEditModal = (table, id) => {
    const modalBody = document.querySelector('#dataModal .modal-body');
    if (modalBody) {
        modalBody.innerHTML = `
            <div class="loading-content">
                <img src="${App.config.baseUrl}assets/icons/spinner.png" alt="Loading" class="icon spinner">
                <span>Loading record...</span>
            </div>
        `;
    }
    
    Modal.open('dataModal', 'Edit Record');
    
    // Load edit form
    fetch(`?table=${table}&action=get_form&id=${id}`, {
        method: 'GET',
        headers: {
            'Accept': 'text/html'
        }
    })
    .then(response => {
        if (response.ok) {
            return response.text();
        }
        throw new Error('Failed to load form');
    })
    .then(html => {
        if (modalBody && html.trim()) {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const form = doc.querySelector('form, .form-container');
            
            if (form) {
                modalBody.innerHTML = html;
            } else {
                modalBody.innerHTML = `
                    <div class="alert alert-error">
                        <span>Could not load edit form. Please try refreshing the page.</span>
                    </div>
                `;
            }
        }
    })
    .catch(error => {
        console.error('Error loading form:', error);
        if (modalBody) {
            modalBody.innerHTML = `
                <div class="alert alert-error">
                    <span>Error loading form: ${error.message}</span>
                </div>
            `;
        }
    });
};

window.closeDataModal = () => Modal.close('dataModal');

window.showDeleteModal = (url, message) => {
    Modal.confirm(message, () => {
        window.location.href = url;
    });
};

window.closeDeleteModal = () => Modal.close('deleteConfirmModal');
window.confirmDelete = (table, id) => {
    Modal.confirm('Are you sure you want to delete this record? This action cannot be undone.', () => {
        // Perform delete via AJAX
        fetch(`?table=${table}&action=delete&id=${id}`, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Reload page to show updated data
                window.location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed to delete record'));
            }
        })
        .catch(error => {
            console.error('Delete error:', error);
            // Fallback: redirect to delete URL
            window.location.href = `?table=${table}&action=delete&id=${id}`;
        });
    });
};

// Helper function to create a simple form
function createSimpleForm(table) {
    // Basic form fields for common tables
    const commonFields = {
        'tblstudent': [
            { name: 'student_no', label: 'Student Number', type: 'text', required: true },
            { name: 'first_name', label: 'First Name', type: 'text', required: true },
            { name: 'last_name', label: 'Last Name', type: 'text', required: true },
            { name: 'middle_initial', label: 'Middle Initial', type: 'text', required: false },
            { name: 'email', label: 'Email', type: 'email', required: true },
            { name: 'gender', label: 'Gender', type: 'select', options: ['Male', 'Female'], required: true },
            { name: 'birthdate', label: 'Birth Date', type: 'date', required: true },
            { name: 'year_level', label: 'Year Level', type: 'number', required: true },
            { name: 'program_id', label: 'Program ID', type: 'number', required: true }
        ],
        'tblcourse': [
            { name: 'course_code', label: 'Course Code', type: 'text', required: true },
            { name: 'course_title', label: 'Course Title', type: 'text', required: true },
            { name: 'units', label: 'Units', type: 'number', required: true },
            { name: 'lecture_hours', label: 'Lecture Hours', type: 'number', required: true },
            { name: 'lab_hours', label: 'Lab Hours', type: 'number', required: true },
            { name: 'dept_id', label: 'Department ID', type: 'number', required: true }
        ],
        'tblinstructor': [
            { name: 'first_name', label: 'First Name', type: 'text', required: true },
            { name: 'last_name', label: 'Last Name', type: 'text', required: true },
            { name: 'email', label: 'Email', type: 'email', required: true },
            { name: 'dept_id', label: 'Department ID', type: 'number', required: true }
        ]
    };
    
    const fields = commonFields[table] || [
        { name: 'name', label: 'Name', type: 'text', required: true }
    ];
    
    let formFields = '';
    fields.forEach(field => {
        formFields += `
            <div class="form-row">
                <label for="${field.name}">
                    ${field.label}
                    ${field.required ? '<span class="required">*</span>' : ''}
                </label>
        `;
        
        if (field.type === 'select' && field.options) {
            formFields += `<select name="${field.name}" id="${field.name}" ${field.required ? 'required' : ''}>`;
            formFields += `<option value="">-- Select ${field.label} --</option>`;
            field.options.forEach(option => {
                formFields += `<option value="${option}">${option}</option>`;
            });
            formFields += `</select>`;
        } else {
            formFields += `<input type="${field.type}" name="${field.name}" id="${field.name}" ${field.required ? 'required' : ''}>`;
        }
        
        formFields += `</div>`;
    });
    
    return `
        <div class="form-container">
            <form method="post" action="?table=${table}&action=create" class="data-form">
                <input type="hidden" name="csrf_token" value="${window.csrfToken || ''}">
                ${formFields}
                <div class="form-actions">
                    <button type="submit" class="btn primary">
                        <i class="fas fa-save"></i>
                        Create
                    </button>
                    <button type="button" class="btn secondary" onclick="closeDataModal()">
                        <i class="fas fa-times"></i>
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    `;
}

// Utility Functions
const Utils = {
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    App.init();
    
    // Debug: Log that initialization is complete
    console.log('App initialized successfully');
    
    // Test modal functionality
    const addButton = document.querySelector('button[onclick*="openCreateModal"]');
    if (addButton) {
        console.log('Add New button found');
    } else {
        console.log('Add New button not found');
    }
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { App, Modal, Ajax, Table, Utils };
}