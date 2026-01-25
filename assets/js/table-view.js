/**
 * Table View JavaScript
 * Handles modal management, CRUD operations, and user interactions
 */

// Modal management
const Modal = {
    open: function(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.add('show');
    },
    close: function(id) {
        const modal = document.getElementById(id);
        if (modal) modal.classList.remove('show');
    }
};

/**
 * Open create modal
 */
function openCreateModal() {
    const table = document.querySelector('[data-table]')?.getAttribute('data-table');
    const baseUrl = document.querySelector('[data-base-url]')?.getAttribute('data-base-url') || '/';
    
    if (!table) {
        showErrorModal('Table information not found');
        return;
    }
    
    fetch(baseUrl + '?table=' + encodeURIComponent(table) + '&action=get_form')
        .then(response => response.text())
        .then(html => {
            document.getElementById('modalBody').innerHTML = html;
            document.getElementById('modalTitle').textContent = 'Create New Record';
            Modal.open('dataModal');
        })
        .catch(error => {
            console.error('Error:', error);
            showErrorModal('Failed to load form');
        });
}

/**
 * Open edit modal
 */
function openEditModal(table, id) {
    const baseUrl = document.querySelector('[data-base-url]')?.getAttribute('data-base-url') || '/';
    
    fetch(baseUrl + '?table=' + encodeURIComponent(table) + '&action=get_form&id=' + encodeURIComponent(id))
        .then(response => response.text())
        .then(html => {
            document.getElementById('modalBody').innerHTML = html;
            document.getElementById('modalTitle').textContent = 'Edit Record';
            Modal.open('dataModal');
        })
        .catch(error => {
            console.error('Error:', error);
            showErrorModal('Failed to load form');
        });
}

/**
 * Close data modal
 */
function closeDataModal() {
    Modal.close('dataModal');
    document.getElementById('modalBody').innerHTML = '';
}

/**
 * Confirm delete
 */
let deleteData = {};
function confirmDelete(table, id) {
    deleteData = { table: table, id: id };
    document.getElementById('deleteMessage').textContent = 'Are you sure you want to delete this record? This action cannot be undone.';
    Modal.open('deleteConfirmModal');
}

/**
 * Perform delete via AJAX
 */
function performDelete(table, id) {
    const baseUrl = document.querySelector('[data-base-url]')?.getAttribute('data-base-url') || '/';
    
    fetch(baseUrl + '?table=' + encodeURIComponent(table) + '&action=delete&id=' + encodeURIComponent(id), {
        method: 'GET'
    })
    .then(response => response.json())
    .then(data => {
        Modal.close('deleteConfirmModal');
        if (data.success) {
            showSuccessModal(data.message || 'Record deleted successfully');
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        } else {
            showErrorModal(data.message || 'Failed to delete record');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Modal.close('deleteConfirmModal');
        showErrorModal('An error occurred while deleting the record');
    });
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

/**
 * Initialize event listeners
 */
document.addEventListener('DOMContentLoaded', function() {
    // Delete confirmation button
    const deleteConfirmBtn = document.querySelector('#deleteConfirmModal .btn-confirm');
    if (deleteConfirmBtn) {
        deleteConfirmBtn.addEventListener('click', function() {
            if (deleteData.table && deleteData.id) {
                performDelete(deleteData.table, deleteData.id);
            }
        });
    }

    // Close modal when clicking outside
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });
    });
});
