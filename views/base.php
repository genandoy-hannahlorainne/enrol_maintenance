<?php
function render_header($title) {
    $cfg = config();
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($cfg['app']['title']) . ' - ' . h($title) . '</title>';
    echo '<link rel="stylesheet" href="styles.css?v=' . time() . '">';
    echo '</head><body>';
    echo '<header class="topbar"><div class="topbar-inner">'
        . '<div class="brand">' . h($cfg['app']['title']) . '</div>'
        . '<div class="top-actions"></div>'
        . '</div></header>';
    echo '<div class="layout">';
    echo '<aside class="sidebar">';
    echo '<div class="sidebar-title">Data Tables</div>';
    echo '<nav class="sidebar-nav"><ul>';
    
    $tables = array_map(function($row){ return $row[0]; }, db()->listTables());
    $base = base_url();
    foreach ($tables as $tbl) {
        $active = (($_GET['table'] ?? '') === $tbl) ? ' class="active"' : '';
        $label = humanize_table($tbl);
        echo '<li' . $active . '><a href="' . h($base . '?table=' . urlencode($tbl)) . '">' . h($label) . '</a></li>';
    }
    echo '</ul></nav>';
    echo '</aside>';
    echo '<main class="content">';
}

function render_footer() {
    echo '</main></div><footer class="footer"><div class="container"><small>&copy; ' . date('Y') . ' Enrollment Maintenance</small></div></footer>';
    echo '<script src="app.js"></script>';
    echo '</body></html>';
}

function render_table_html($table, $columns, $rows, $primaryKey, $withActions = true) {
    $base = base_url();
    $html = '<div class="table-container"><table class="grid"><thead><tr>';
    foreach ($columns as $c) { $html .= '<th>' . h($c['Field']) . '</th>'; }
    if ($withActions) { $html .= '<th>Actions</th>'; }
    $html .= '</tr></thead><tbody>';
    
    foreach ($rows as $r) {
        $html .= '<tr>';
        foreach ($columns as $c) {
            $val = $r[$c['Field']] ?? '';
            $html .= '<td title="' . h((string)$val) . '">' . h((string)$val) . '</td>';
        }
        if ($withActions && $primaryKey) {
            $id = $r[$primaryKey];
            $html .= '<td class="actions">'
                . '<button class="button" onclick="openEditModal(' . $id . ')">Edit</button>'
                . '<form method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=delete&id=' . urlencode((string)$id)) . '" onsubmit="return confirm(\'Delete this row?\');" style="display:inline-block">'
                . '<button type="submit" class="danger">Delete</button>'
                . '</form>'
                . '</td>';
        }
        $html .= '</tr>';
    }
    
    if (empty($rows)) {
        $colspan = count($columns) + ($withActions ? 1 : 0);
        $html .= '<tr><td colspan="' . $colspan . '"><em>No records</em></td></tr>';
    }
    $html .= '</tbody></table></div>';
    return $html;
}

function render_create_button($table) {
    return '<div style="text-align: center; margin: 20px 0;">
        <button class="create-button" onclick="openCreateModal()">+ Create New ' . h(humanize_table($table)) . '</button>
    </div>';
}

function render_create_modal($table, $columns, $primaryKey, $foreignKeys) {
    $base = base_url();
    $html = '<div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                Create New ' . h(humanize_table($table)) . '
                <span class="close" onclick="closeCreateModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="createForm" method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=create') . '">';
    
    foreach ($columns as $c) {
        $field = $c['Field'];
        $type = strtolower((string)$c['Type']);
        if ($primaryKey && $field === $primaryKey) { continue; }
        // Do not show deleted_at in create modal
        if ($field === 'deleted_at') { continue; }
        
        if (isset($foreignKeys[$field])) {
            list($refTable, $refCol) = $foreignKeys[$field];
            $options = load_fk_options($refTable, $refCol);
            $html .= '<div class="form-row">'
                . '<label>' . h($field) . '</label>'
                . '<select name="' . h($field) . '"><option value="">-- Select --</option>';
            foreach ($options as $opt) {
                $label = derive_label($opt);
                $html .= '<option value="' . h((string)$opt[$refCol]) . '">' . h($label) . '</option>';
            }
            $html .= '</select></div>';
        } else {
            $inputType = 'text';
            if (preg_match('/int|decimal|float|double|numeric/i', $type)) { $inputType = 'number'; }
            if (preg_match('/date/i', $type) && !preg_match('/time/i', $type)) { $inputType = 'date'; }
            if (preg_match('/time/i', $type) && !preg_match('/date/i', $type)) { $inputType = 'time'; }
            if (preg_match('/varchar\((\d+)\)/i', $type, $m)) { $maxlength = (int)$m[1]; } else { $maxlength = null; }
            
            $html .= '<div class="form-row">'
                . '<label>' . h($field) . '</label>'
                . '<input name="' . h($field) . '" type="' . h($inputType) . '"' . ($maxlength ? ' maxlength="' . $maxlength . '"' : '') . '>'
                . '</div>';
        }
    }
    
    $html .= '</form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeCreateModal()">Cancel</button>
                <button type="submit" form="createForm" class="btn">Create</button>
            </div>
        </div>
    </div>';
    
    return $html;
}

function render_edit_modal($table, $columns, $primaryKey, $foreignKeys, $row) {
    $base = base_url();
    $isEdit = $row !== null;
    $action = $isEdit ? 'update' : 'create';
    
    $html = '<div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                Edit ' . h(humanize_table($table)) . '
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="editForm" method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=' . $action . ($isEdit && $primaryKey ? '&id=' . urlencode((string)$row[$primaryKey]) : '')) . '">';
    
    foreach ($columns as $c) {
        $field = $c['Field'];
        $type = strtolower((string)$c['Type']);
        if ($primaryKey && $field === $primaryKey) { continue; }
        // Do not show deleted_at in edit modal
        if ($field === 'deleted_at') { continue; }
        
        $val = $isEdit ? ($row[$field] ?? '') : '';
        
        if (isset($foreignKeys[$field])) {
            list($refTable, $refCol) = $foreignKeys[$field];
            $options = load_fk_options($refTable, $refCol);
            $html .= '<div class="form-row">'
                . '<label>' . h($field) . '</label>'
                . '<select name="' . h($field) . '"><option value="">-- Select --</option>';
            foreach ($options as $opt) {
                $selected = ((string)$val !== '' && (string)$val === (string)$opt[$refCol]) ? ' selected' : '';
                $label = derive_label($opt);
                $html .= '<option value="' . h((string)$opt[$refCol]) . '"' . $selected . '>' . h($label) . '</option>';
            }
            $html .= '</select></div>';
        } else {
            $inputType = 'text';
            if (preg_match('/int|decimal|float|double|numeric/i', $type)) { $inputType = 'number'; }
            if (preg_match('/date/i', $type) && !preg_match('/time/i', $type)) { $inputType = 'date'; }
            if (preg_match('/time/i', $type) && !preg_match('/date/i', $type)) { $inputType = 'time'; }
            if (preg_match('/varchar\((\d+)\)/i', $type, $m)) { $maxlength = (int)$m[1]; } else { $maxlength = null; }
            
            $html .= '<div class="form-row">'
                . '<label>' . h($field) . '</label>'
                . '<input name="' . h($field) . '" type="' . h($inputType) . '" value="' . h((string)$val) . '"' . ($maxlength ? ' maxlength="' . $maxlength . '"' : '') . '>'
                . '</div>';
        }
    }
    
    $html .= '</form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn secondary" onclick="closeEditModal()">Cancel</button>
                <button type="submit" form="editForm" class="btn">Update</button>
            </div>
        </div>
    </div>';
    
    return $html;
}

function is_auto_increment_pk($columns, $pk) {
    if (!$pk) return false;
    foreach ($columns as $c) {
        if (($c['Field'] ?? null) === $pk) {
            $extra = strtolower((string)($c['Extra'] ?? ''));
            return str_contains($extra, 'auto_increment');
        }
    }
    return false;
}

function load_fk_options($refTable, $refCol) {
    $pdo = db()->pdo();
    $stmt = $pdo->query('SELECT * FROM `' . str_replace('`','',$refTable) . '` ORDER BY `' . str_replace('`','',$refCol) . '` ASC LIMIT 1000');
    return $stmt->fetchAll();
}

function derive_label($row) {
    $preferred = ['name', 'dept_name', 'dept_code', 'program_name', 'program_code', 'course_title', 'course_code', 'last_name', 'first_name', 'section_code', 'room_code', 'term_code', 'student_no', 'email'];
    foreach ($preferred as $p) {
        if (array_key_exists($p, $row) && $row[$p] !== null && $row[$p] !== '') {
            return is_array($row[$p]) ? '' : (string)$row[$p];
        }
    }
    foreach ($row as $k => $v) {
        if ($v !== null && !is_array($v)) return (string)$v;
    }
    return (string)($row[array_key_first($row)] ?? '');
}
