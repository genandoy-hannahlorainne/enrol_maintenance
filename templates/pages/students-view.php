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

// Get all unique programs and years from database for filter dropdowns
$pdo = db()->pdo();
$programsStmt = $pdo->query('
    SELECT DISTINCT p.program_id, p.program_name 
    FROM tblprogram p 
    INNER JOIN tblstudent s ON p.program_id = s.program_id 
    WHERE s.deleted_at IS NULL 
    ORDER BY p.program_name
');
$allPrograms = $programsStmt->fetchAll();

$yearsStmt = $pdo->query('
    SELECT DISTINCT s.year_level 
    FROM tblstudent s 
    WHERE s.deleted_at IS NULL 
    ORDER BY s.year_level
');
$allYears = $yearsStmt->fetchAll();

// Get current filter values
$selectedProgram = $_GET['program_filter'] ?? '';
$selectedYear = $_GET['year_filter'] ?? '';

// Group students by program and year level
$groupedByProgram = [];
foreach ($rows as $row) {
    $programName = $row['program_name'] ?? 'No Program';
    $yearLevel = $row['year_level'] ?? 'N/A';
    
    if (!isset($groupedByProgram[$programName])) {
        $groupedByProgram[$programName] = [];
    }
    
    if (!isset($groupedByProgram[$programName][$yearLevel])) {
        $groupedByProgram[$programName][$yearLevel] = [];
    }
    
    $groupedByProgram[$programName][$yearLevel][] = $row;
}

// Sort by program name
ksort($groupedByProgram);

// Sort years within each program
foreach ($groupedByProgram as &$program) {
    ksort($program);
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
        t
        <div class="search-box">
            <?php echo iconSvg('search', 'icon'); ?>
            <input type="search" 
                   name="q" 
                   placeholder="Search students..." 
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

<!-- Filter Section -->
<div class="filter-section">
    <form method="get" class="filter-form">
        <input type="hidden" name="table" value="<?php echo h($table); ?>">
        <?php if ($searchQuery): ?>
            <input type="hidden" name="q" value="<?php echo h($searchQuery); ?>">
        <?php endif; ?>
        <?php if ($showDeleted): ?>
            <input type="hidden" name="show_deleted" value="1">
        <?php endif; ?>
        
        <div class="filter-group">
            <label for="program_filter">Program</label>
            <select name="program_filter" id="program_filter" onchange="this.form.submit()">
                <option value="">All Programs</option>
                <?php foreach ($allPrograms as $program): ?>
                    <option value="<?php echo h($program['program_id']); ?>" 
                            <?php echo $selectedProgram == $program['program_id'] ? 'selected' : ''; ?>>
                        <?php echo h($program['program_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="filter-group">
            <label for="year_filter">Year Level</label>
            <select name="year_filter" id="year_filter" onchange="this.form.submit()">
                <option value="">All Years</option>
                <?php foreach ($allYears as $year): ?>
                    <option value="<?php echo h($year['year_level']); ?>" 
                            <?php echo $selectedYear == $year['year_level'] ? 'selected' : ''; ?>>
                        Year <?php echo h($year['year_level']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <?php if ($selectedProgram || $selectedYear): ?>
            <a href="<?php echo h(baseUrl() . '?table=' . urlencode($table) . ($searchQuery ? '&q=' . urlencode($searchQuery) : '') . ($showDeleted ? '&show_deleted=1' : '')); ?>" 
               class="btn secondary">
                <?php echo iconSvg('close', 'icon'); ?>
                Clear Filters
            </a>
        <?php endif; ?>
    </form>
</div>

<!-- Students Table View -->
<?php if (empty($rows)): ?>
    <div class="table-container">
        <div class="no-data">
            <?php echo iconSvg('search', 'icon lg'); ?>
            <p>No students found.</p>
        </div>
    </div>
<?php else: ?>
    <div class="table-container">
        <table class="grid">
            <thead>
                <tr>
                    <th>Student No</th>
                    <th>Name</th>
                    <th>Program</th>
                    <th>Year</th>
                    <th>Email</th>
                    <th>Gender</th>
                    <th>Birthdate</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $student): ?>
                    <tr>
                        <td><?php echo h($student['student_no'] ?? ''); ?></td>
                        <td><?php echo h(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')); ?></td>
                        <td><?php echo h($student['program_name'] ?? 'N/A'); ?></td>
                        <td><?php echo h($student['year_level'] ?? 'N/A'); ?></td>
                        <td><?php echo h($student['email'] ?? ''); ?></td>
                        <td><?php echo h($student['gender'] ?? ''); ?></td>
                        <td><?php echo h($student['birthdate'] ? date('M j, Y', strtotime($student['birthdate'])) : ''); ?></td>
                        <td class="actions">
                            <?php if (function_exists('canPerformAction') && canPerformAction($table, 'update')): ?>
                                <button class="btn secondary sm" 
                                        onclick="openEditModal('<?php echo h($table); ?>', '<?php echo h($student[$primaryKey]); ?>')">
                                    <?php echo iconSvg('edit', 'icon'); ?>
                                    Edit
                                </button>
                            <?php endif; ?>
                            
                            <?php if (function_exists('canPerformAction') && canPerformAction($table, 'delete')): ?>
                                <button class="btn danger sm" 
                                        onclick="confirmDelete('<?php echo h($table); ?>', '<?php echo h($student[$primaryKey]); ?>')">
                                    <?php echo iconSvg('trash', 'icon'); ?>
                                    Delete
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
    <?php 
    $paginationUrl = baseUrl() . '?table=' . urlencode($table) . 
                     ($searchQuery ? '&q=' . urlencode($searchQuery) : '') . 
                     ($showDeleted ? '&show_deleted=1' : '') .
                     ($selectedProgram ? '&program_filter=' . urlencode($selectedProgram) : '') .
                     ($selectedYear ? '&year_filter=' . urlencode($selectedYear) : '');
    
    // Pass pagination data to template
    Template::set('table', $table);
    Template::set('searchQuery', $searchQuery);
    Template::set('showDeleted', $showDeleted);
    Template::set('programFilter', $selectedProgram);
    Template::set('yearFilter', $selectedYear);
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

<style>
/* Filter Section */
.filter-section {
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: var(--bento-shadow);
}

.filter-form {
    display: flex;
    align-items: flex-end;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    flex: 1;
    min-width: 200px;
}

.filter-group label {
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--bento-text-primary);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.filter-group select {
    padding: 0.75rem 1rem;
    border: 1.5px solid var(--bento-border);
    border-radius: var(--bento-radius);
    font-size: 0.9375rem;
    font-family: inherit;
    background: var(--bento-bg);
    color: var(--bento-text-primary);
    cursor: pointer;
    transition: all 0.2s ease;
}

.filter-group select:hover {
    border-color: var(--bento-primary);
    background: var(--bento-primary-light);
}

.filter-group select:focus {
    outline: none;
    border-color: var(--bento-primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.filter-form .btn {
    align-self: flex-end;
}

@media (max-width: 768px) {
    .filter-form {
        flex-direction: column;
        gap: 1rem;
    }
    
    .filter-group {
        width: 100%;
        min-width: auto;
    }
    
    .filter-form .btn {
        width: 100%;
    }
}
</style>
