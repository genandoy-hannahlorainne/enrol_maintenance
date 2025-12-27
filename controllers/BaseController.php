<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

abstract class BaseController {
    protected $table;
    protected $columns;
    protected $primaryKey;
    protected $foreignKeys;
    protected $database;

    public function __construct($table) {
        $this->table = $table;
        $this->database = db();
        $this->columns = $this->database->getColumns($table);
        $this->primaryKey = $this->database->getPrimaryKey($table);
        $this->foreignKeys = $this->database->getForeignKeys($table);
    }

    public function list($page = 1, $search = '') {
        $pageSize = config()['app']['page_size'];
        $offset = ($page - 1) * $pageSize;
        return $this->getRows($pageSize, $offset, $search);
    }

    public function create($data) {
        $errors = $this->validateRequiredFields($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        
        $this->insertRow($data);
        return ['success' => true];
    }

    public function update($id, $data) {
        $this->updateRow($id, $data);
        return ['success' => true];
    }

    public function delete($id) {
        try {
            $this->deleteRow($id);
            return ['success' => true];
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ['success' => false, 'error' => 'Cannot delete: this record is referenced by other data. Remove or update related records first.'];
            }
            return ['success' => false, 'error' => 'Delete failed: ' . $e->getMessage()];
        }
    }

    public function exportCsv($search = '') {
        list($rows, $total) = $this->getRows(100000, 0, $search);
        return $rows;
    }

    protected function getRows($limit, $offset, $search) {
        $pdo = $this->database->pdo();
        $wheres = [];
        $params = [];
        
        if ($search !== '') {
            foreach ($this->columns as $col) {
                $field = $col['Field'];
                $wheres[] = '`' . $field . '` LIKE ?';
                $params[] = '%' . $search . '%';
            }
        }
        
        $whereSql = $wheres ? ('WHERE ' . implode(' OR ', $wheres)) : '';
        $order = $this->primaryKey ? ('ORDER BY `' . $this->primaryKey . '` DESC') : '';
        $sql = 'SELECT * FROM `' . $this->table . '` ' . $whereSql . ' ' . $order . ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $countSql = 'SELECT COUNT(*) AS cnt FROM `' . $this->table . '` ' . $whereSql;
        $cstmt = $pdo->prepare($countSql);
        $cstmt->execute($params);
        $total = (int)$cstmt->fetchColumn();
        
        return [$rows, $total];
    }

    protected function insertRow($data) {
        $pdo = $this->database->pdo();
        $pkIsAuto = $this->isAutoIncrementPk();
        $fields = [];
        $placeholders = [];
        $params = [];
        
        foreach ($this->columns as $c) {
            $field = $c['Field'];
            if ($this->primaryKey && $field === $this->primaryKey && $pkIsAuto) { continue; }
            
            $fields[] = '`' . $field . '`';
            $placeholders[] = '?';
            
            $val = $data[$field] ?? null;
            $type = strtolower((string)$c['Type']);
            if ($val === '' && (preg_match('/int|decimal|float|double|numeric/i', $type) || isset($this->foreignKeys[$field]))) {
                $val = null;
            }
            
            if ($this->primaryKey && $field === $this->primaryKey && !$pkIsAuto) {
                if ($val === null || $val === '') {
                    $val = $this->nextPkDenseValue($pdo);
                }
            }
            
            $params[] = $val;
        }
        
        $sql = 'INSERT INTO `' . $this->table . '` (' . implode(',', $fields) . ') VALUES (' . implode(',', $placeholders) . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    protected function updateRow($id, $data) {
        if (!$this->primaryKey) return;
        
        $pdo = $this->database->pdo();
        $sets = [];
        $params = [];
        
        foreach ($this->columns as $c) {
            $field = $c['Field'];
            if ($field === $this->primaryKey) continue;
            
            $sets[] = '`' . $field . '` = ?';
            $val = $data[$field] ?? null;
            $type = strtolower((string)$c['Type']);
            if ($val === '' && (preg_match('/int|decimal|float|double|numeric/i', $type) || isset($this->foreignKeys[$field]))) {
                $val = null;
            }
            $params[] = $val;
        }
        
        $params[] = $id;
        $sql = 'UPDATE `' . $this->table . '` SET ' . implode(',', $sets) . ' WHERE `' . $this->primaryKey . '` = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    protected function deleteRow($id) {
        if (!$this->primaryKey) return;
        
        $pdo = $this->database->pdo();
        $sql = 'DELETE FROM `' . $this->table . '` WHERE `' . $this->primaryKey . '` = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
    }

    protected function validateRequiredFields($data) {
        $errors = [];
        foreach ($this->columns as $c) {
            $field = $c['Field'];
            if ($this->primaryKey && $field === $this->primaryKey) { continue; }
            
            $nullAllowed = strtolower((string)$c['Null']) === 'yes';
            $hasDefault = ($c['Default'] !== null);
            
            if (!$nullAllowed && !$hasDefault) {
                $value = $data[$field] ?? null;
                if ($value === null || $value === '') {
                    $errors[] = $field . ' is required.';
                }
            }
        }
        return $errors;
    }

    protected function isAutoIncrementPk() {
        if (!$this->primaryKey) return false;
        foreach ($this->columns as $c) {
            if (($c['Field'] ?? null) === $this->primaryKey) {
                $extra = strtolower((string)($c['Extra'] ?? ''));
                return str_contains($extra, 'auto_increment');
            }
        }
        return false;
    }

    protected function nextPkDenseValue($pdo) {
        $t = str_replace('`','',$this->table);
        $c = str_replace('`','',$this->primaryKey);
        
        $stmt = $pdo->query('SELECT 1 FROM `'.$t.'` WHERE `'.$c.'` = 1 LIMIT 1');
        if (!$stmt->fetch()) { return 1; }
        
        $sql = 'SELECT MIN(a.`'.$c.'`) + 1 AS next_id
                FROM `'.$t.'` a
                LEFT JOIN `'.$t.'` b ON b.`'.$c.'` = a.`'.$c.'` + 1
                WHERE b.`'.$c.'` IS NULL';
        $gapStmt = $pdo->query($sql);
        $next = (int)$gapStmt->fetchColumn();
        if ($next > 0) { return $next; }
        
        $maxStmt = $pdo->query('SELECT COALESCE(MAX(`'.$c.'`),0) + 1 FROM `'.$t.'`');
        return (int)$maxStmt->fetchColumn();
    }

    protected function loadFkOptions($refTable, $refCol) {
        $pdo = $this->database->pdo();
        
        // Check if the reference table has a deleted_at column
        $hasDeletedAt = false;
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `" . str_replace('`', '', $refTable) . "` LIKE 'deleted_at'");
            $hasDeletedAt = $stmt->fetch() !== false;
        } catch (Exception $e) {
            // Table might not exist or no access, continue without filter
        }
        
        $whereClause = $hasDeletedAt ? 'WHERE deleted_at IS NULL' : '';
        $stmt = $pdo->query('SELECT * FROM `' . str_replace('`','',$refTable) . '` ' . $whereClause . ' ORDER BY `' . str_replace('`','',$refCol) . '` ASC LIMIT 1000');
        return $stmt->fetchAll();
    }

    protected function deriveLabel($row) {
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

    // Getters
    public function getTable() { return $this->table; }
    public function getColumns() { return $this->columns; }
    public function getPrimaryKey() { return $this->primaryKey; }
    public function getForeignKeys() { return $this->foreignKeys; }
}
