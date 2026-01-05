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
                          'login_attempts', 'locked_until', 'password_reset_token', 'password_reset_expires'];
            
            // For enrollment table, allow student_id and section_id to be set during creation, but skip enrollment_id (auto-increment)
            if ($table === 'tblenrollment') {
                $skipFields[] = 'enrollment_id';
            } elseif ($table === 'tblsection') {
                // Allow instructor_id for sections, skip section_id (auto-increment)
                $skipFields[] = 'section_id';
            } else {
                $skipFields[] = 'student_id';
                $skipFields[] = 'instructor_id';
                $skipFields[] = 'section_id';
            }
            
            if (in_array($field, $skipFields)) {
                continue;
            }
            
            if ($primaryKey && $field === $primaryKey && $isEdit) {
                continue;
            }
            
            // Skip password_hash for edit (separate password change flow)
            if ($field === 'password_hash' && $isEdit) {
                continue;
            }
            
            $value = $isEdit ? ($row[$field] ?? '') : '';
            $required = (strtolower($column['Null']) === 'no' && $column['Default'] === null) ? 'required' : '';
            
            // Pre-process value based on column type
            $type = strtolower((string)$column['Type']);
            if ($value) {
                // For time fields, ensure value is in HH:MM format
                if (preg_match('/time/i', $type) && !preg_match('/date/i', $type)) {
                    if ($value !== '00:00:00') {
                        $value = substr($value, 0, 5); // Extract HH:MM from HH:MM:SS
                    } else {
                        $value = '';
                    }
                }
                // For datetime fields, convert to datetime-local format
                elseif (preg_match('/datetime|timestamp/i', $type)) {
                    if ($value !== '0000-00-00 00:00:00') {
                        $value = date('Y-m-d\TH:i', strtotime($value));
                    } else {
                        $value = '';
                    }
                }
            }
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
                    
                <?php elseif ($field === 'day_pattern'): ?>
                    <!-- Day Pattern Dropdown -->
                    <select name="<?php echo h($field); ?>" id="<?php echo h($field); ?>" <?php echo $required; ?>>
                        <option value="">-- Select Day --</option>
                        <option value="Monday" <?php echo $value === 'Monday' ? 'selected' : ''; ?>>Monday</option>
                        <option value="Tuesday" <?php echo $value === 'Tuesday' ? 'selected' : ''; ?>>Tuesday</option>
                        <option value="Wednesday" <?php echo $value === 'Wednesday' ? 'selected' : ''; ?>>Wednesday</option>
                        <option value="Thursday" <?php echo $value === 'Thursday' ? 'selected' : ''; ?>>Thursday</option>
                        <option value="Friday" <?php echo $value === 'Friday' ? 'selected' : ''; ?>>Friday</option>
                        <option value="Saturday" <?php echo $value === 'Saturday' ? 'selected' : ''; ?>>Saturday</option>
                        <option value="Sunday" <?php echo $value === 'Sunday' ? 'selected' : ''; ?>>Sunday</option>
                    </select>
                    
                <?php elseif ($field === 'is_irregular'): ?>
                    <!-- Is Irregular Yes/No Dropdown -->
                    <select name="<?php echo h($field); ?>" id="<?php echo h($field); ?>" <?php echo $required; ?>>
                        <option value="">-- Select --</option>
                        <option value="0" <?php echo ((string)$value === '0' || $value === '') ? 'selected' : ''; ?>>No</option>
                        <option value="1" <?php echo (string)$value === '1' ? 'selected' : ''; ?>>Yes</option>
                    </select>
                    
                <?php elseif ($field === 'irregular_courses'): ?>
                    <!-- Irregular Courses Dropdown -->
                    <?php
                    $courseOptions = [];
                    try {
                        $pdo = db()->pdo();
                        $stmt = $pdo->query('SELECT course_id, course_code, course_title FROM tblcourse WHERE deleted_at IS NULL ORDER BY course_code');
                        $courseOptions = $stmt->fetchAll();
                    } catch (Exception $e) {
                        // If query fails, continue without options
                    }
                    ?>
                    <select name="<?php echo h($field); ?>" id="<?php echo h($field); ?>" <?php echo $required; ?>>
                        <option value="">-- Select Course --</option>
                        <?php foreach ($courseOptions as $course): ?>
                            <?php
                            $selected = ((string)$value !== '' && (string)$value === (string)$course['course_id']) ? 'selected' : '';
                            ?>
                            <option value="<?php echo h((string)$course['course_id']); ?>" <?php echo $selected; ?>>
                                <?php echo h($course['course_code'] . ' - ' . $course['course_title']); ?>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.data-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(form);
            const action = form.action;
            
            // Show loading state
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner"></span> Processing...';
            
            fetch(action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .catch(() => {
                // If not JSON, it means the page redirected - just reload
                window.location.reload();
            })
            .then(data => {
                if (data && data.success) {
                    // Show success modal
                    showSuccessModal(data.message || 'Operation completed successfully');
                } else if (data && !data.success) {
                    // Show error modal
                    showErrorModal(data.message || 'An error occurred');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showErrorModal('An error occurred. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
    }
});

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
            <button class="btn primary" onclick="this.closest('.modal-overlay').remove(); window.location.reload();">OK</button>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Auto-close after 3 seconds
    setTimeout(() => {
        if (modal.parentNode) {
            modal.remove();
            window.location.reload();
        }
    }, 3000);
}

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
</script><?php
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