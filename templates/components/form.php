<?php
$table = Template::get('table');
$columns = Template::get('columns');
$primaryKey = Template::get('primaryKey');
$row = Template::get('row');
$foreignKeys = Template::get('foreignKeys');
$isEdit = Template::get('isEdit', false);
$baseUrl = baseUrl();
$action = $isEdit ? 'update' : 'create';
?>

<div class="form-container">
    <div class="form-header">
        <h3><?php echo $isEdit ? 'Edit' : 'Create New'; ?> <?php echo h(humanizeTable($table)); ?></h3>
    </div>
    
    <form method="post" action="<?php echo h($baseUrl . '?table=' . urlencode($table) . '&action=' . $action . ($isEdit && $primaryKey && isset($row[$primaryKey]) ? '&id=' . urlencode((string)$row[$primaryKey]) : '')); ?>" class="data-form">
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?php echo Template::get('csrfToken'); ?>">
        
        <?php foreach ($columns as $column): ?>
            <?php
            $field = $column['Field'];
            $type = strtolower((string)$column['Type']);
            
            // Skip system fields and auto-managed fields
            $skipFields = ['deleted_at', 'is_deleted', 'created_at', 'updated_at', 'last_login', 
                          'login_attempts', 'locked_until', 'password_reset_token', 'password_reset_expires',
                          'student_id', 'instructor_id'];
            if (in_array($field, $skipFields) || ($primaryKey && $field === $primaryKey && $isEdit)) {
                continue;
            }
            
            // Skip password_hash for edit (separate password change flow)
            if ($field === 'password_hash' && $isEdit) {
                continue;
            }
            
            $value = $isEdit ? ($row[$field] ?? '') : '';
            $required = (strtolower($column['Null']) === 'no' && $column['Default'] === null) ? 'required' : '';
            ?>
            
            <div class="form-row">
                <label for="<?php echo h($field); ?>">
                    <?php echo h(formatFieldLabel($field)); ?>
                    <?php if ($required): ?>
                        <span class="required">*</span>
                    <?php endif; ?>
                </label>
                
                <?php if (isset($foreignKeys[$field])): ?>
                    <!-- Foreign Key Dropdown -->
                    <?php
                    list($refTable, $refCol) = $foreignKeys[$field];
                    $options = loadForeignKeyOptions($refTable, $refCol);
                    ?>
                    <select name="<?php echo h($field); ?>" id="<?php echo h($field); ?>" <?php echo $required; ?>>
                        <option value="">-- Select <?php echo h(formatFieldLabel($field)); ?> --</option>
                        <?php foreach ($options as $option): ?>
                            <?php
                            $selected = ((string)$value !== '' && (string)$value === (string)$option[$refCol]) ? 'selected' : '';
                            $label = deriveForeignKeyLabel($option);
                            ?>
                            <option value="<?php echo h((string)$option[$refCol]); ?>" <?php echo $selected; ?>>
                                <?php echo h($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                <?php elseif (preg_match('/enum\((.*)\)/i', $column['Type'], $matches)): ?>
                    <!-- Enum Dropdown -->
                    <?php
                    $enumValues = str_getcsv($matches[1], ',', "'");
                    ?>
                    <select name="<?php echo h($field); ?>" id="<?php echo h($field); ?>" <?php echo $required; ?>>
                        <option value="">-- Select <?php echo h(formatFieldLabel($field)); ?> --</option>
                        <?php foreach ($enumValues as $enumValue): ?>
                            <?php $selected = ((string)$value === $enumValue) ? 'selected' : ''; ?>
                            <option value="<?php echo h($enumValue); ?>" <?php echo $selected; ?>>
                                <?php echo h($enumValue); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                <?php elseif (preg_match('/text|longtext/i', $type)): ?>
                    <!-- Textarea for text fields -->
                    <textarea name="<?php echo h($field); ?>" id="<?php echo h($field); ?>" rows="4" <?php echo $required; ?>><?php echo h((string)$value); ?></textarea>
                    
                <?php else: ?>
                    <!-- Regular Input Field -->
                    <?php
                    $inputType = 'text';
                    $attributes = [];
                    
                    if (preg_match('/int|decimal|float|double|numeric/i', $type)) {
                        $inputType = 'number';
                        if (preg_match('/decimal\((\d+),(\d+)\)/i', $type, $matches)) {
                            $attributes['step'] = '0.' . str_repeat('0', (int)$matches[2] - 1) . '1';
                        }
                    } elseif (preg_match('/date/i', $type) && !preg_match('/time/i', $type)) {
                        $inputType = 'date';
                    } elseif (preg_match('/time/i', $type) && !preg_match('/date/i', $type)) {
                        $inputType = 'time';
                    } elseif (preg_match('/datetime|timestamp/i', $type)) {
                        $inputType = 'datetime-local';
                        if ($value && $value !== '0000-00-00 00:00:00') {
                            $value = date('Y-m-d\TH:i', strtotime($value));
                        } else {
                            $value = '';
                        }
                    }
                    
                    if (preg_match('/varchar\((\d+)\)/i', $type, $matches)) {
                        $attributes['maxlength'] = (int)$matches[1];
                    }
                    
                    $attributeString = '';
                    foreach ($attributes as $attr => $attrValue) {
                        $attributeString .= ' ' . $attr . '="' . h((string)$attrValue) . '"';
                    }
                    ?>
                    <input type="<?php echo h($inputType); ?>" 
                           name="<?php echo h($field); ?>" 
                           id="<?php echo h($field); ?>" 
                           value="<?php echo h((string)$value); ?>"
                           <?php echo $required; ?>
                           <?php echo $attributeString; ?>>
                <?php endif; ?>
                
                <?php if ($field === 'middle_initial'): ?>
                    <small class="field-help">Optional</small>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        
        <div class="form-actions">
            <button type="submit" class="btn primary">
                <?php echo iconSvg('save', 'icon'); ?>
                <?php echo $isEdit ? 'Update' : 'Create'; ?>
            </button>
            
            <a href="<?php echo h($baseUrl . '?table=' . urlencode($table)); ?>" class="btn secondary">
                <?php echo iconSvg('close', 'icon'); ?>
                Cancel
            </a>
        </div>
    </form>
</div>

<?php
/**
 * Load foreign key options
 */
function loadForeignKeyOptions(string $refTable, string $refCol): array {
    $pdo = db()->pdo();
    
    // Check if the reference table has a deleted_at column
    $hasDeletedAt = false;
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `" . str_replace('`', '', $refTable) . "` LIKE 'deleted_at'");
        $hasDeletedAt = $stmt->fetch() !== false;
    } catch (Exception $e) {
        // Table might not exist or no access, continue without filter
    }
    
    $whereClause = $hasDeletedAt ? 'WHERE deleted_at IS NULL' : '';
    $stmt = $pdo->query('SELECT * FROM `' . str_replace('`', '', $refTable) . '` ' . $whereClause . ' ORDER BY `' . str_replace('`', '', $refCol) . '` ASC LIMIT 1000');
    return $stmt->fetchAll();
}

/**
 * Derive label for foreign key option
 */
function deriveForeignKeyLabel(array $row): string {
    $preferred = ['name', 'title', 'dept_name', 'dept_code', 'program_name', 'program_code', 
                  'course_title', 'course_code', 'last_name', 'first_name', 'section_code', 
                  'room_code', 'term_code', 'student_no', 'email'];
    
    foreach ($preferred as $field) {
        if (array_key_exists($field, $row) && $row[$field] !== null && $row[$field] !== '') {
            return is_array($row[$field]) ? '' : (string)$row[$field];
        }
    }
    
    foreach ($row as $key => $value) {
        if ($value !== null && !is_array($value)) {
            return (string)$value;
        }
    }
    
    return (string)($row[array_key_first($row)] ?? '');
}
?>