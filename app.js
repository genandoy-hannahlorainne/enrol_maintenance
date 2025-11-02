document.addEventListener('click', (e) => {
	const link = e.target.closest('a[href="#"]');
	if (link) { e.preventDefault(); }
});

// Modal functions (single source of truth using .show class)
function openCreateModal() {
    const modal = document.getElementById('createModal');
    if (modal) {
        modal.classList.add('show');
        removeDeletedAtFields(modal);
    }
}

function closeCreateModal() {
    document.getElementById('createModal')?.classList.remove('show');
}

function openEditModal(tableOrId, idMaybe) {
    const id = (idMaybe === undefined) ? tableOrId : idMaybe;
    const explicitTable = (idMaybe === undefined) ? null : tableOrId;
    const modal = document.getElementById('editModal');
    const body = document.getElementById('editModalBody');
    if (!modal || !body) return;
    body.innerHTML = 'Loading...';
    modal.classList.add('show');
    const table = explicitTable || getUrlParameter('table');
    fetch(`?table=${encodeURIComponent(table)}&action=edit_form&id=${encodeURIComponent(id)}`, { cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(res => res.text())
      .then(html => {
        body.innerHTML = (html && html.trim().length > 0) ? html : '<div class="alert error">No form content returned.</div>';
        removeDeletedAtFields(body);
      })
      .catch(() => { body.innerHTML = '<div class="alert error">Failed to load form.</div>'; });
}

// Expose functions globally for inline onclick handlers
window.openEditModal = openEditModal;
window.closeEditModal = closeEditModal;
window.openCreateModal = openCreateModal;
window.closeCreateModal = closeCreateModal;

function closeEditModal() {
    document.getElementById('editModal')?.classList.remove('show');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const createModal = document.getElementById('createModal');
    const editModal = document.getElementById('editModal');
    
    if (event.target === createModal) {
        closeCreateModal();
    }
    if (event.target === editModal) {
        closeEditModal();
    }
}

// Utility function to get URL parameters
function getUrlParameter(name) {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get(name);
  }  
  
// Remove any deleted_at fields from a container (modals or forms)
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

// Also run once on load to cover any server-rendered forms
document.addEventListener('DOMContentLoaded', function() {
    removeDeletedAtFields(document);
});
  
