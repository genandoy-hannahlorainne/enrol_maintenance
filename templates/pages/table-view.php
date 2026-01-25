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

<div class="page-header" data-table="<?php echo h($table); ?>" data-base-url="<?php echo baseUrl(); ?>">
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

<!-- Load table view JavaScript -->
<script src="<?php echo baseUrl(); ?>assets/js/table-view.js?v=<?php echo time(); ?>"></script>

<?php renderFooter(); ?>
