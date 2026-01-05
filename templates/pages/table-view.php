<?php
$table = Template::get('table');
$columns = Template::get('columns');
$rows = Template::get('rows');
$primaryKey = Template::get('primaryKey');
$totalRecords = Template::get('totalRecords', 0);
$currentPage = Template::get('currentPage', 1);
$totalPages = Template::get('totalPages', 1);
$searchQuery = Template::get('searchQuery', '');
$showDeleted = Template::get('showDeleted', false);

// Check if table has deleted_at column (for soft delete support)
$hasDeletedAt = false;
foreach ($columns as $column) {
    if ($column['Field'] === 'deleted_at') {
        $hasDeletedAt = true;
        break;
    }
}
?>

<?php if (Template::get('successMessage')): ?>
    <?php renderAlert(Template::get('successMessage'), 'success'); ?>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<?php if (Template::get('errorMessage')): ?>
    <?php renderAlert(Template::get('errorMessage'), 'error'); ?>
    <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>

<div class="page-header">
    <div class="page-title">
        <h1><?php echo h(humanizeTable($table)); ?></h1>
        <span class="record-count"><?php echo $totalRecords; ?> records</span>
    </div>
    
    <div class="page-actions">
        <?php if (function_exists('canPerformAction') && canPerformAction($table, 'create')): ?>
            <button class="btn primary" onclick="openCreateModal()">
                <?php echo iconSvg('add', 'icon'); ?>
                Add New
            </button>
        <?php endif; ?>
    </div>
</div>

<!-- Toolbar -->
<div class="toolbar">
    <!-- Search Form -->
    <form method="get" class="search-form">
        <input type="hidden" name="table" value="<?php echo h($table); ?>">
        <?php if ($showDeleted): ?>
            <input type="hidden" name="show_deleted" value="1">
        <?php endif; ?>
        
        <div class="search-box">
            <?php echo iconSvg('search', 'icon'); ?>
            <input type="search" 
                   name="q" 
                   placeholder="Search records..." 
                   value="<?php echo h($searchQuery); ?>">
        </div>
        
        <button type="submit" class="btn secondary">
            <?php echo iconSvg('search', 'icon'); ?>
            Search
        </button>
    </form>
    
    <!-- Action Buttons -->
    <div class="toolbar-actions">
        <!-- Toggle Deleted Records (only show if table has deleted_at column) -->
        <?php if ($hasDeletedAt): ?>
        <a href="<?php echo h(baseUrl() . '?table=' . urlencode($table) . ($showDeleted ? '' : '&show_deleted=1') . ($searchQuery ? '&q=' . urlencode($searchQuery) : '')); ?>" 
           class="btn <?php echo $showDeleted ? 'warning' : 'secondary'; ?>">
            <?php echo iconSvg($showDeleted ? 'eye' : 'eye', 'icon'); ?>
            <?php echo $showDeleted ? 'Show Active' : 'Show Deleted'; ?>
        </a>
        <?php endif; ?>
        
        <!-- Export Options -->
        <?php if (function_exists('canPerformAction') && canPerformAction($table, 'export_csv')): ?>
            <a href="<?php echo h(baseUrl() . '?table=' . urlencode($table) . '&action=export_csv' . ($searchQuery ? '&q=' . urlencode($searchQuery) : '') . ($showDeleted ? '&show_deleted=1' : '')); ?>" 
               class="btn success">
                <?php echo iconSvg('save', 'icon'); ?>
                Export CSV
            </a>
        <?php endif; ?>
        
        <?php if (function_exists('canPerformAction') && canPerformAction($table, 'export_pdf')): ?>
            <a href="<?php echo h(baseUrl() . '?table=' . urlencode($table) . '&action=export_pdf' . ($searchQuery ? '&q=' . urlencode($searchQuery) : '') . ($showDeleted ? '&show_deleted=1' : '')); ?>" 
               class="btn info">
                <?php echo iconSvg('save', 'icon'); ?>
                Export PDF
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Data Table -->
<?php renderTable($table, $columns, $rows, $primaryKey, true); ?>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
    <?php 
    $paginationUrl = baseUrl() . '?table=' . urlencode($table) . 
                     ($searchQuery ? '&q=' . urlencode($searchQuery) : '') . 
                     ($showDeleted ? '&show_deleted=1' : '');
    
    // Pass pagination data to template
    Template::set('table', $table);
    Template::set('searchQuery', $searchQuery);
    Template::set('showDeleted', $showDeleted);
    ?>
    <?php renderPagination($currentPage, $totalPages, $paginationUrl); ?>
<?php endif; ?>

<!-- Create/Edit Modal -->
<div id="dataModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modalTitle">Create Record</h3>
            <button class="modal-close" onclick="closeDataModal()">
                <?php echo iconSvg('close', 'icon'); ?>
            </button>
        </div>
        <div class="modal-body" id="modalBody">
            <!-- Form will be loaded here via AJAX -->
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="modal">
    <div class="modal-content" style="max-width: 400px;">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="modal-close" onclick="Modal.close('deleteConfirmModal')">
                <?php echo iconSvg('close', 'icon'); ?>
            </button>
        </div>
        <div class="modal-body">
            <p id="deleteMessage">Are you sure you want to delete this record?</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn secondary btn-cancel" onclick="Modal.close('deleteConfirmModal')">
                <?php echo iconSvg('close', 'icon'); ?>
                Cancel
            </button>
            <button type="button" class="btn danger btn-confirm">
                <?php echo iconSvg('trash', 'icon'); ?>
                Delete
            </button>
        </div>
    </div>
</div>


<script>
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

// Open create modal
function openCreateModal() {
    const table = '<?php echo h($table); ?>';
    const baseUrl = '<?php echo baseUrl(); ?>';
    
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

// Open edit modal
function openEditModal(table, id) {
    const baseUrl = '<?php echo baseUrl(); ?>';
    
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

// Close data modal
function closeDataModal() {
    Modal.close('dataModal');
    document.getElementById('modalBody').innerHTML = '';
}

// Confirm delete
let deleteData = {};
function confirmDelete(table, id) {
    deleteData = { table: table, id: id };
    document.getElementById('deleteMessage').textContent = 'Are you sure you want to delete this record? This action cannot be undone.';
    Modal.open('deleteConfirmModal');
}

// Handle delete confirmation
document.addEventListener('DOMContentLoaded', function() {
    const deleteConfirmBtn = document.querySelector('#deleteConfirmModal .btn-confirm');
    if (deleteConfirmBtn) {
        deleteConfirmBtn.addEventListener('click', function() {
            if (deleteData.table && deleteData.id) {
                performDelete(deleteData.table, deleteData.id);
            }
        });
    }
});

// Perform delete via AJAX
function performDelete(table, id) {
    const baseUrl = '<?php echo baseUrl(); ?>';
    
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

// Show success modal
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
            <p class="modal-message">${message}</p>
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

// Show error modal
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
            <p class="modal-message">${message}</p>
            <button class="btn danger" onclick="this.closest('.modal-overlay').remove();">OK</button>
        </div>
    `;
    document.body.appendChild(modal);
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', function() {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });
    });
});
</script>

<?php renderFooter(); ?>
