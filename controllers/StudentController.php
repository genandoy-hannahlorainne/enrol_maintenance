<?php
require_once __DIR__ . '/BaseController.php';

class StudentController extends BaseController {
    public function __construct() {
        parent::__construct('tblstudent');
    }

    public function getStudentsByProgramAndYear($programId, $yearLevel) {
        try {
            $pdo = $this->db->pdo();
            
            // Log the input parameters
            error_log("Fetching students for program_id: $programId, year_level: $yearLevel");
            
            $sql = "SELECT 
                        s.student_id,
                        s.student_no,
                        s.first_name,
                        s.last_name,
                        p.program_code,
                        s.year_level,
                        GROUP_CONCAT(DISTINCT sec.section_code) as section_codes,
                        MAX(CASE WHEN e.is_irregular = 1 THEN 1 ELSE 0 END) as is_irregular
                    FROM tblstudent s
                    LEFT JOIN tblprogram p ON s.program_id = p.program_id
                    LEFT JOIN tblenrollment e ON s.student_id = e.student_id
                    LEFT JOIN tblsection sec ON e.section_id = sec.section_id
                    WHERE s.program_id = :program_id 
                    AND s.year_level = :year_level
                    AND s.deleted_at IS NULL
                    GROUP BY s.student_id, s.student_no, s.first_name, s.last_name, p.program_code, s.year_level";
            
            error_log("Executing SQL: $sql");
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':program_id' => $programId,
                ':year_level' => $yearLevel
            ]);
            
            $students = [];
            $count = 0;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $count++;
                $students[] = [
                    'student_id' => $row['student_id'],
                    'student_no' => $row['student_no'],
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'program_code' => $row['program_code'],
                    'year_level' => $row['year_level'],
                    'section_code' => !empty($row['section_codes']) ? explode(',', $row['section_codes'])[0] : null,
                    'is_irregular' => (bool)$row['is_irregular']
                ];
            }
            
            error_log("Found $count students");
            
            return $students;
            
        } catch (PDOException $e) {
            $error = "Error fetching students: " . $e->getMessage();
            error_log($error);
            // Return error information for debugging
            return [
                'error' => true,
                'message' => $error,
                'trace' => $e->getTraceAsString()
            ];
        }
    }
}
