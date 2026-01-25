<?php
/**
 * Dashboard Controller
 * Handles student dashboard data retrieval and statistics calculation
 */

class DashboardController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db()->pdo();
    }

    /**
     * Get student information
     */
    public function getStudentInfo(array $user): ?array {
        // Method 1: User has student_id linked
        if ($user['student_id']) {
            return $this->fetchStudentById($user['student_id']);
        }

        // Method 2: Find student by email or name
        $student = $this->findStudentByEmailOrName($user['email'], $user['first_name'] ?? '', $user['last_name'] ?? '');

        // Link student to user if found
        if ($student && $user['role_name'] === 'student') {
            $this->linkStudentToUser($student['student_id'], $user['user_id']);
        }

        return $student;
    }

    /**
     * Fetch student by ID
     */
    private function fetchStudentById(int $studentId): ?array {
        $stmt = $this->pdo->prepare('
            SELECT s.*, p.program_name, p.program_code 
            FROM tblstudent s 
            LEFT JOIN tblprogram p ON s.program_id = p.program_id 
            WHERE s.student_id = ? AND s.deleted_at IS NULL
        ');
        $stmt->execute([$studentId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Find student by email or name
     */
    private function findStudentByEmailOrName(string $email, string $firstName, string $lastName): ?array {
        $stmt = $this->pdo->prepare('
            SELECT s.*, p.program_name, p.program_code 
            FROM tblstudent s 
            LEFT JOIN tblprogram p ON s.program_id = p.program_id 
            WHERE (s.email = ? OR (s.first_name = ? AND s.last_name = ?)) 
            AND s.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$email, $firstName, $lastName]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Link student to user
     */
    private function linkStudentToUser(int $studentId, int $userId): void {
        try {
            $stmt = $this->pdo->prepare('UPDATE tbluser SET student_id = ? WHERE user_id = ?');
            $stmt->execute([$studentId, $userId]);
        } catch (Exception $e) {
            logError('Error linking student to user: ' . $e->getMessage());
        }
    }

    /**
     * Get current term
     */
    public function getCurrentTerm(): ?array {
        try {
            // First, try to get a term that has sections
            $stmt = $this->pdo->query('
                SELECT t.* FROM tblterm t
                INNER JOIN tblsection s ON t.term_id = s.term_id
                WHERE t.deleted_at IS NULL AND s.deleted_at IS NULL
                GROUP BY t.term_id
                HAVING COUNT(s.section_id) > 0
                ORDER BY t.term_id DESC
                LIMIT 1
            ');
            $term = $stmt->fetch();

            // If no term with sections found, fall back to latest term
            if (!$term) {
                $stmt = $this->pdo->query('
                    SELECT * FROM tblterm 
                    WHERE deleted_at IS NULL 
                    ORDER BY term_id DESC 
                    LIMIT 1
                ');
                $term = $stmt->fetch();
            }

            return $term ?: null;
        } catch (Exception $e) {
            logError('Error fetching current term: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get enrollment statistics
     */
    public function getEnrollmentStats(int $studentId, int $termId): array {
        $stats = [
            'current_enrollments' => 0,
            'total_units' => 0,
            'completed_courses' => 0,
            'gpa' => 0.0
        ];

        try {
            // Current enrollments
            $stmt = $this->pdo->prepare('
                SELECT COUNT(*) as count, SUM(c.units) as total_units
                FROM tblenrollment e
                JOIN tblsection s ON e.section_id = s.section_id
                JOIN tblcourse c ON s.course_id = c.course_id
                WHERE e.student_id = ? AND s.term_id = ? AND e.deleted_at IS NULL
            ');
            $stmt->execute([$studentId, $termId]);
            $currentStats = $stmt->fetch();

            $stats['current_enrollments'] = $currentStats['count'] ?: 0;
            $stats['total_units'] = $currentStats['total_units'] ?: 0;
        } catch (Exception $e) {
            logError('Error fetching enrollment stats: ' . $e->getMessage());
        }

        return $stats;
    }

    /**
     * Get recent enrollments
     */
    public function getRecentEnrollments(int $studentId, int $termId, int $limit = 5): array {
        try {
            $stmt = $this->pdo->prepare('
                SELECT 
                    e.*,
                    s.section_code,
                    CONCAT(s.day_pattern, " ", TIME_FORMAT(s.start_time, "%h:%i %p"), " - ", TIME_FORMAT(s.end_time, "%h:%i %p")) as schedule,
                    c.course_code,
                    c.course_title,
                    c.units,
                    i.first_name as instructor_first_name,
                    i.last_name as instructor_last_name,
                    r.room_code as room_name
                FROM tblenrollment e
                JOIN tblsection s ON e.section_id = s.section_id
                JOIN tblcourse c ON s.course_id = c.course_id
                LEFT JOIN tblinstructor i ON s.instructor_id = i.instructor_id
                LEFT JOIN tblroom r ON s.room_id = r.room_id
                WHERE e.student_id = ? 
                AND s.term_id = ?
                AND e.deleted_at IS NULL
                ORDER BY e.date_enrolled DESC
                LIMIT ?
            ');
            $stmt->execute([$studentId, $termId, $limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            logError('Error fetching recent enrollments: ' . $e->getMessage());
            return [];
        }
    }
}
