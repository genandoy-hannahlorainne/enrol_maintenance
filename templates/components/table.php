<?php
/**
 * Table Component Template
 */

$table = Template::get('table');
$columns = Template::get('columns', []);
$rows = Template::get('rows', []);
$primaryKey = Template::get('primaryKey');
$withActions = Template::get('withActions', true);
$baseUrl = baseUrl();

// Check user permissions
$canEdit = function_exists('canPerformAction') ? canPerformAction($table, 'update') : true;
$canDelete = function_exists('canPerformAction') ? canPerformAction($table, 'delete') : true;
$showActions = $withActions && ($canEdit || $canDelete);

// Columns to hide for specific tables (less important columns)
$hiddenColumns = [
    'tbluser' => [
        'password_hash', 
        'login_attempts', 
        'locked_until', 
        'created_at', 
        'updated_at', 
        'deleted_at',
        'password_reset_token',
        'password_reset_expires',
        'student_id',
        'instructor_id'
    ],
    'tblstudent' => ['created_at', 'updated_at', 'deleted_at'],
    'tblenrollment' => ['created_at', 'updated_at', 'deleted_at'],
    'tblcourse' => ['created_at', 'updated_at', 'deleted_at'],
    'tblsection' => ['created_at', 'updated_at', 'deleted_at'],
    'tblinstructor' => ['created_at', 'updated_at', 'deleted_at'],
    'tblprogram' => ['created_at', 'updated_at', 'deleted_at'],
    'tbldepartment' => ['created_at', 'updated_at', 'deleted_at'],
    'tblroom' => ['created_at', 'updated_at', 'deleted_at'],
    'tblterm' => ['created_at', 'updated_at', 'deleted_at'],
];

$tableHiddenColumns = $hiddenColumns[$table] ?? [];

// Filter out hidden columns
$visibleColumns = array_filter($columns, function($column) use ($tableHiddenColumns) {
    return !in_array($column['Field'], $tableHiddenColumns);
});
?>

<div class="table-container">
    <?php if (empty($rows)): ?>
        <div class="no-data">
            <?php echo iconSvg('search', 'icon lg'); ?>
            <p>No records found.</p>
        </div>
    <?php else: ?>
        <table class="grid">
            <thead>
                <tr>
                    <?php foreach ($visibleColumns as $column): ?>
                        <th><?php echo h(formatFieldLabel($column['Field'])); ?></th>
                    <?php endforeach; ?>
                    <?php if ($showActions): ?>
                        <th class="actions-header">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($visibleColumns as $column): ?>
                            <td>
                                <?php 
                                $value = $row[$column['Field']] ?? '';
                                $type = strtolower($column['Type']);
                                
                                if (isDateColumn($type) && $value) {
                                    echo h(date('M j, Y', strtotime($value)));
                                } elseif (preg_match('/time/i', $type) && !preg_match('/date/i', $type) && $value) {
                                    // Format time fields as HH:MM (without seconds)
                                    echo h(substr($value, 0, 5));
                                } elseif (is_bool($value)) {
                                    echo $value ? 'Yes' : 'No';
                                } elseif (strlen($value) > 50) {
                                    echo h(substr($value, 0, 50)) . '...';
                                } else {
                                    echo h($value);
                                }
                                ?>
                            </td>
                        <?php endforeach; ?>
                        
                        <?php if ($showActions): ?>
                            <td class="actions">
                                <?php if ($canEdit): ?>
                                    <button class="btn secondary sm" 
                                            onclick="openEditModal('<?php echo h($table); ?>', '<?php echo h($row[$primaryKey]); ?>')">
                                        <?php echo iconSvg('edit', 'icon'); ?>
                                        Edit
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($canDelete): ?>
                                    <button class="btn danger sm" 
                                            onclick="confirmDelete('<?php echo h($table); ?>', '<?php echo h($row[$primaryKey]); ?>')">
                                        <?php echo iconSvg('trash', 'icon'); ?>
                                        Delete
                                    </button>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>