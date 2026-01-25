<?php
/**
 * Table Controller
 * Handles all table CRUD operations and data retrieval
 */

class TableController {
    private PDO $pdo;
    private Database $db;

    public function __construct() {
        $this->db = db();
        $this->pdo = $this->db->pdo();
    }

    /**
     * Get students by program and year level
     */
    public function getStudentsByProgram(int $programId, int $yearLevel): array {
        if (!$programId || !$yearLevel) {
            return [
                'success' => false,
                'message' => 'Program ID and Year Level are required',
                'students' => [],
                'count' => 0
            ];
        }

        try {
            $sql = "SELECT 
                        s.student_id,
                        s.student_no,
                        s.first_name,
                        s.middle_initial,
                        s.last_name,
                        s.year_level,
                        s.email,
                        s.gender,
                        s.birthdate,
                        p.program_code,
                        p.program_id,
                        COALESCE(MAX(CASE WHEN e.is_irregular = 1 THEN 1 ELSE 0 END), 0) AS has_irregular,
                        GROUP_CONCAT(DISTINCT sec.section_code) as section_codes
                    FROM tblstudent s
                    LEFT JOIN tblprogram p ON s.program_id = p.program_id
                    LEFT JOIN tblenrollment e ON s.student_id = e.student_id
                    LEFT JOIN tblsection sec ON e.section_id = sec.section_id
                    WHERE s.program_id = :program_id 
                    AND s.year_level = :year_level
                    AND s.deleted_at IS NULL
                    GROUP BY s.student_id";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':program_id' => $programId,
                ':year_level' => $yearLevel
            ]);

            $students = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $sectionCodes = [];
                if (!empty($row['section_codes'])) {
                    $sectionCodes = array_values(array_filter(array_map('trim', explode(',', $row['section_codes']))));
                }

                $isIrregular = !empty($row['has_irregular']);
                $students[] = [
                    'student_id' => $row['student_id'],
                    'student_no' => $row['student_no'],
                    'first_name' => $row['first_name'],
                    'middle_initial' => $row['middle_initial'] ?? '',
                    'last_name' => $row['last_name'],
                    'email' => $row['email'] ?? '',
                    'gender' => $row['gender'] ?? '',
                    'birthdate' => $row['birthdate'] ?? null,
                    'program_id' => $row['program_id'] ?? null,
                    'program_code' => $row['program_code'] ?? '',
                    'year_level' => $row['year_level'],
                    'section_code' => $sectionCodes[0] ?? null,
                    'sections' => $sectionCodes,
                    'is_irregular' => $isIrregular,
                    'enrollment_type' => $isIrregular ? 'Irregular' : 'Regular'
                ];
            }

            return [
                'success' => true,
                'students' => $students,
                'count' => count($students),
                'message' => 'Students retrieved successfully',
                'program_id' => $programId,
                'year_level' => $yearLevel
            ];

        } catch (Exception $e) {
            logError('Error in getStudentsByProgram: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'message' => 'Failed to retrieve students',
                'students' => [],
                'count' => 0
            ];
        }
    }

    /**
     * Get form for creating/editing record
     */
    public function getForm(string $table, $id = null): string {
        $columns = $this->db->getColumns($table);
        $primaryKey = $this->db->getPrimaryKey($table);
        $foreignKeys = $this->db->getForeignKeys($table);

        $row = null;
        if ($id && $primaryKey) {
            $stmt = $this->pdo->prepare('SELECT * FROM `' . $table . '` WHERE `' . $primaryKey . '` = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
        }

        Template::set('table', $table);
        Template::set('columns', $columns);
        Template::set('primaryKey', $primaryKey);
        Template::set('row', $row);
        Template::set('foreignKeys', $foreignKeys);
        Template::set('isEdit', $row !== null);
        Template::set('csrfToken', generateCsrfToken());

        return Template::render('components/form');
    }

    /**
     * Create new record
     */
    public function create(string $table, array $data, array $columns, ?string $primaryKey): array {
        try {
            unset($data['csrf_token']);

            $fields = [];
            $placeholders = [];
            $params = [];

            foreach ($columns as $column) {
                $field = $column['Field'];

                if (($primaryKey && $field === $primaryKey && $this->isAutoIncrementColumn($column)) ||
                    in_array($field, ['deleted_at', 'is_deleted'])) {
                    continue;
                }

                $fields[] = '`' . $field . '`';
                $placeholders[] = '?';

                $value = $data[$field] ?? null;
                $value = $this->processFieldValue($value, $column);

                $params[] = $value;
            }

            $sql = 'INSERT INTO `' . $table . '` (' . implode(',', $fields) . ') VALUES (' . implode(',', $placeholders) . ')';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return ['success' => true, 'message' => 'Record created successfully'];
        } catch (PDOException $e) {
            logError('Error creating record: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error creating record: ' . $e->getMessage()];
        }
    }

    /**
     * Update existing record
     */
    public function update(string $table, $id, array $data, array $columns, string $primaryKey): array {
        try {
            unset($data['csrf_token']);

            $sets = [];
            $params = [];

            foreach ($columns as $column) {
                $field = $column['Field'];

                if ($field === $primaryKey || in_array($field, ['deleted_at', 'is_deleted'])) {
                    continue;
                }

                $sets[] = '`' . $field . '` = ?';

                $value = $data[$field] ?? null;
                $value = $this->processFieldValue($value, $column);

                $params[] = $value;
            }

            $params[] = $id;
            $sql = 'UPDATE `' . $table . '` SET ' . implode(',', $sets) . ' WHERE `' . $primaryKey . '` = ?';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return ['success' => true, 'message' => 'Record updated successfully'];
        } catch (PDOException $e) {
            logError('Error updating record: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error updating record: ' . $e->getMessage()];
        }
    }

    /**
     * Delete record (soft delete)
     */
    public function delete(string $table, $id, string $primaryKey): array {
        try {
            $columns = $this->db->getColumns($table);
            $hasDeletedAt = false;

            foreach ($columns as $column) {
                if ($column['Field'] === 'deleted_at') {
                    $hasDeletedAt = true;
                    break;
                }
            }

            if ($hasDeletedAt) {
                $sql = 'UPDATE `' . $table . '` SET deleted_at = NOW() WHERE `' . $primaryKey . '` = ?';
            } else {
                $sql = 'DELETE FROM `' . $table . '` WHERE `' . $primaryKey . '` = ?';
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);

            return ['success' => true, 'message' => 'Record deleted successfully'];
        } catch (PDOException $e) {
            logError('Error deleting record: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error deleting record: ' . $e->getMessage()];
        }
    }

    /**
     * Restore deleted record
     */
    public function restore(string $table, $id, string $primaryKey): array {
        try {
            $sql = 'UPDATE `' . $table . '` SET deleted_at = NULL WHERE `' . $primaryKey . '` = ?';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);

            return ['success' => true, 'message' => 'Record restored successfully'];
        } catch (PDOException $e) {
            logError('Error restoring record: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error restoring record: ' . $e->getMessage()];
        }
    }

    /**
     * Get table rows with pagination and search
     */
    public function getTableRows(string $table, array $columns, int $limit = 1000, int $offset = 0, string $search = '', bool $showDeleted = false): array {
        $wheres = [];
        $params = [];

        $this->addSoftDeleteFilter($wheres, $columns, $showDeleted);
        $this->addSearchFilter($wheres, $params, $columns, $search);
        $this->addStudentCourseFilter($wheres, $params, $table);

        $whereSql = !empty($wheres) ? 'WHERE ' . implode(' AND ', $wheres) : '';
        $sql = 'SELECT * FROM `' . $table . '` ' . $whereSql . ' ORDER BY ' . ($this->db->getPrimaryKey($table) ?: '1') . ' DESC LIMIT ' . $limit . ' OFFSET ' . $offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Get student rows with program and year level information
     */
    public function getStudentRows(string $table, array $columns, int $limit = 1000, int $offset = 0, string $search = '', bool $showDeleted = false): array {
        $wheres = [];
        $params = [];

        $this->addSoftDeleteFilter($wheres, $columns, $showDeleted, 's');
        $this->addStudentSearchFilter($wheres, $params, $search);
        $this->addStudentFilters($wheres, $params);

        $whereSql = !empty($wheres) ? 'WHERE ' . implode(' AND ', $wheres) : '';

        $sql = 'SELECT s.*, p.program_name, p.program_code 
                FROM tblstudent s 
                LEFT JOIN tblprogram p ON s.program_id = p.program_id 
                ' . $whereSql . ' 
                ORDER BY p.program_name, s.year_level, s.last_name, s.first_name 
                LIMIT ' . $limit . ' OFFSET ' . $offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Get total row count for pagination
     */
    public function getTotalRowCount(string $table, array $columns, string $search = '', bool $showDeleted = false): int {
        $wheres = [];
        $params = [];

        $this->addSoftDeleteFilter($wheres, $columns, $showDeleted);
        $this->addSearchFilter($wheres, $params, $columns, $search);
        $this->addStudentCourseFilter($wheres, $params, $table);

        $whereSql = !empty($wheres) ? 'WHERE ' . implode(' AND ', $wheres) : '';
        $sql = 'SELECT COUNT(*) FROM `' . $table . '` ' . $whereSql;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    /**
     * Get total student count for pagination
     */
    public function getTotalStudentCount(string $search = '', bool $showDeleted = false): int {
        $wheres = [];
        $params = [];

        $this->addSoftDeleteFilter($wheres, [], $showDeleted, 's');
        $this->addStudentSearchFilter($wheres, $params, $search);
        $this->addStudentFilters($wheres, $params);

        $whereSql = !empty($wheres) ? 'WHERE ' . implode(' AND ', $wheres) : '';

        $sql = 'SELECT COUNT(*) FROM tblstudent s 
                LEFT JOIN tblprogram p ON s.program_id = p.program_id 
                ' . $whereSql;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    /**
     * Export table to CSV
     */
    public function exportCsv(string $table, array $columns): void {
        $rows = $this->getTableRows($table, $columns, 10000);

        $filename = humanizeTable($table) . '_Export_' . date('Y-m-d_H-i-s') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');

        $headers = [];
        foreach ($columns as $column) {
            if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
                $headers[] = formatFieldLabel($column['Field']);
            }
        }
        fputcsv($output, $headers);

        foreach ($rows as $row) {
            $data = [];
            foreach ($columns as $column) {
                if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
                    $data[] = $row[$column['Field']] ?? '';
                }
            }
            fputcsv($output, $data);
        }

        fclose($output);
    }

    /**
     * Export table to PDF (HTML format)
     */
    public function exportPdf(string $table, array $columns): void {
        $rows = $this->getTableRows($table, $columns, 10000);

        header('Content-Type: text/html');
        echo '<!DOCTYPE html><html><head><title>' . humanizeTable($table) . ' Report</title>';
        echo '<style>body{font-family:Arial,sans-serif;margin:40px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #ddd;padding:8px;text-align:left;}th{background-color:#f2f2f2;}</style>';
        echo '</head><body>';
        echo '<h1>' . humanizeTable($table) . ' Report</h1>';
        echo '<p>Generated on: ' . date('Y-m-d H:i:s') . '</p>';

        echo '<table><thead><tr>';
        foreach ($columns as $column) {
            if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
                echo '<th>' . h(formatFieldLabel($column['Field'])) . '</th>';
            }
        }
        echo '</tr></thead><tbody>';

        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($columns as $column) {
                if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
                    echo '<td>' . h($row[$column['Field']] ?? '') . '</td>';
                }
            }
            echo '</tr>';
        }

        echo '</tbody></table></body></html>';
    }

    // ============ Private Helper Methods ============

    private function isAutoIncrementColumn(array $column): bool {
        $extra = strtolower($column['Extra'] ?? '');
        return str_contains($extra, 'auto_increment');
    }

    private function processFieldValue($value, array $column) {
        $type = strtolower($column['Type']);

        if ($value === '' && preg_match('/int|decimal|float|double|numeric/i', $type)) {
            return null;
        }

        if ($value && preg_match('/time/i', $type) && !preg_match('/date/i', $type)) {
            if (preg_match('/^\d{2}:\d{2}$/', $value)) {
                $value = $value . ':00';
            }
        }

        return $value;
    }

    private function addSoftDeleteFilter(&$wheres, array $columns, bool $showDeleted, string $tableAlias = ''): void {
        $hasDeletedAt = false;
        foreach ($columns as $column) {
            if ($column['Field'] === 'deleted_at') {
                $hasDeletedAt = true;
                break;
            }
        }

        if ($hasDeletedAt || !empty($columns)) {
            $prefix = $tableAlias ? $tableAlias . '.' : '';
            if ($showDeleted) {
                $wheres[] = $prefix . 'deleted_at IS NOT NULL';
            } else {
                $wheres[] = $prefix . 'deleted_at IS NULL';
            }
        }
    }

    private function addSearchFilter(&$wheres, &$params, array $columns, string $search): void {
        if ($search === '') {
            return;
        }

        $searchConditions = [];
        foreach ($columns as $column) {
            if (!in_array($column['Field'], ['deleted_at', 'is_deleted'])) {
                $searchConditions[] = '`' . $column['Field'] . '` LIKE ?';
                $params[] = '%' . $search . '%';
            }
        }

        if (!empty($searchConditions)) {
            $wheres[] = '(' . implode(' OR ', $searchConditions) . ')';
        }
    }

    private function addStudentSearchFilter(&$wheres, &$params, string $search): void {
        if ($search === '') {
            return;
        }

        $searchConditions = [
            's.student_no LIKE ?',
            's.first_name LIKE ?',
            's.last_name LIKE ?',
            's.email LIKE ?',
            'p.program_name LIKE ?'
        ];
        $searchTerm = '%' . $search . '%';
        $params = array_fill(0, count($searchConditions), $searchTerm);
        $wheres[] = '(' . implode(' OR ', $searchConditions) . ')';
    }

    private function addStudentFilters(&$wheres, &$params): void {
        $programFilter = $_GET['program_filter'] ?? '';
        if ($programFilter !== '') {
            $wheres[] = 's.program_id = ?';
            $params[] = (int)$programFilter;
        }

        $yearFilter = $_GET['year_filter'] ?? '';
        if ($yearFilter !== '') {
            $wheres[] = 's.year_level = ?';
            $params[] = (int)$yearFilter;
        }
    }

    private function addStudentCourseFilter(&$wheres, &$params, string $table): void {
        if ($table !== 'tblcourse') {
            return;
        }

        $user = getCurrentUser();
        if (!$user || $user['role_name'] !== 'student') {
            return;
        }

        $student_id = $user['student_id'] ?? null;

        if (!$student_id) {
            $stmt = $this->pdo->prepare('
                SELECT student_id
                FROM tblstudent s 
                WHERE (s.email = ? OR (s.first_name = ? AND s.last_name = ?)) 
                AND s.deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([$user['email'], $user['first_name'], $user['last_name']]);
            $studentRecord = $stmt->fetch();
            $student_id = $studentRecord['student_id'] ?? null;
        }

        if ($student_id) {
            $wheres[] = 'course_id IN (
                SELECT course_id 
                FROM tblstudent_course 
                WHERE student_id = ? AND deleted_at IS NULL
            )';
            $params[] = $student_id;
        } else {
            $wheres[] = '1 = 0';
        }
    }
}
