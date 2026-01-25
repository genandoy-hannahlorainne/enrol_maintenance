<?php
/**
 * Enrollment Controller
 * Handles student course enrollment, prerequisites, and enrollment management
 */

class EnrollmentController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db()->pdo();
    }

    /**
     * Get student information by various methods
     */
    public function getStudentInfo(array $user, ?int $studentIdParam = null): ?array {
        // Method 1: User has student_id linked
        if ($user['student_id']) {
            return $this->fetchStudentById($user['student_id']);
        }

        // Method 2: Super admin selecting a student
        if ($user['role_name'] === 'super_admin' && $studentIdParam) {
            return $this->fetchStudentById($studentIdParam);
        }

        // Method 3: Find student by email or name
        $student = $this->findStudentByEmailOrName($user['email'], $user['first_name'], $user['last_name']);

        // Link student to user if found (only for students, not super_admin)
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
        $stmt = $this->pdo->prepare('UPDATE tbluser SET student_id = ? WHERE user_id = ?');
        $stmt->execute([$studentId, $userId]);
    }

    /**
     * Get current term
     */
    public function getCurrentTerm(): ?array {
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
    }

    /**
     * Get available sections for student
     */
    public function getAvailableSections(int $studentId, int $termId, int $yearLevel): array {
        $stmt = $this->pdo->prepare('
            SELECT 
                s.*,
                c.course_code,
                c.course_title,
                c.units,
                i.first_name as instructor_first_name,
                i.last_name as instructor_last_name,
                r.room_code as room_name,
                CONCAT(s.day_pattern, " ", TIME_FORMAT(s.start_time, "%h:%i %p"), " - ", TIME_FORMAT(s.end_time, "%h:%i %p")) as schedule,
                COUNT(e.enrollment_id) as current_enrolled,
                MAX(CASE WHEN e.student_id = ? THEN e.enrollment_id END) as student_enrollment_id
            FROM tblsection s
            JOIN tblcourse c ON s.course_id = c.course_id
            LEFT JOIN tblinstructor i ON s.instructor_id = i.instructor_id
            LEFT JOIN tblroom r ON s.room_id = r.room_id
            LEFT JOIN tblenrollment e ON s.section_id = e.section_id AND e.deleted_at IS NULL
            WHERE s.term_id = ? 
            AND s.deleted_at IS NULL 
            AND c.deleted_at IS NULL
            AND (
                s.section_code LIKE CONCAT("DIT-", ?, "%")
                OR s.section_code LIKE CONCAT("DIT ", ?, "%")
                OR s.section_code LIKE CONCAT("DIT", ?, "%")
            )
            GROUP BY s.section_id
            ORDER BY c.course_code, s.section_code
        ');
        $stmt->execute([$studentId, $termId, $yearLevel, $yearLevel, $yearLevel]);
        $sections = $stmt->fetchAll();

        // Add prerequisites for each section
        foreach ($sections as &$section) {
            $section['prerequisites'] = $this->getPrerequisites($section['course_id']);
            $section['unmet_prerequisites'] = $this->getUnmetPrerequisites($studentId, $section['prerequisites']);
        }

        return $sections;
    }

    /**
     * Get current enrollments for student
     */
    public function getCurrentEnrollments(int $studentId, int $termId): array {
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
            ORDER BY c.course_code
        ');
        $stmt->execute([$studentId, $termId]);
        return $stmt->fetchAll();
    }

    /**
     * Get prerequisites for a course
     */
    private function getPrerequisites(int $courseId): array {
        $stmt = $this->pdo->prepare('
            SELECT cp.prereq_course_id, c.course_code, c.course_title
            FROM tblcourse_prerequisite cp
            JOIN tblcourse c ON cp.prereq_course_id = c.course_id
            WHERE cp.course_id = ? AND cp.deleted_at IS NULL
        ');
        $stmt->execute([$courseId]);
        return $stmt->fetchAll();
    }

    /**
     * Get unmet prerequisites for student
     */
    private function getUnmetPrerequisites(int $studentId, array $prerequisites): array {
        $unmet = [];

        foreach ($prerequisites as $prereq) {
            $stmt = $this->pdo->prepare('
                SELECT e.enrollment_id 
                FROM tblenrollment e
                JOIN tblsection s ON e.section_id = s.section_id
                WHERE e.student_id = ? 
                AND s.course_id = ? 
                AND e.status = "Enrolled"
                AND e.deleted_at IS NULL
            ');
            $stmt->execute([$studentId, $prereq['prereq_course_id']]);

            if (!$stmt->fetch()) {
                $unmet[] = $prereq;
            }
        }

        return $unmet;
    }

    /**
     * Enroll student in section
     */
    public function enrollStudent(int $studentId, int $sectionId): array {
        try {
            // Check if already enrolled
            $stmt = $this->pdo->prepare('
                SELECT enrollment_id FROM tblenrollment 
                WHERE student_id = ? AND section_id = ? AND deleted_at IS NULL
            ');
            $stmt->execute([$studentId, $sectionId]);

            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'You are already enrolled in this section.'];
            }

            // Get course ID for this section
            $stmt = $this->pdo->prepare('
                SELECT course_id FROM tblsection WHERE section_id = ? AND deleted_at IS NULL
            ');
            $stmt->execute([$sectionId]);
            $sectionData = $stmt->fetch();

            if (!$sectionData) {
                return ['success' => false, 'message' => 'Section not found or not available.'];
            }

            $courseId = $sectionData['course_id'];

            // Check prerequisites
            $prerequisites = $this->getPrerequisites($courseId);
            $unmetPrerequisites = $this->getUnmetPrerequisites($studentId, $prerequisites);

            if (!empty($unmetPrerequisites)) {
                $unmetCodes = array_map(function($p) {
                    return $p['course_code'] . ' - ' . $p['course_title'];
                }, $unmetPrerequisites);
                return ['success' => false, 'message' => 'You cannot enroll in this course. Unmet prerequisites: ' . implode(', ', $unmetCodes)];
            }

            // Check section capacity
            $stmt = $this->pdo->prepare('
                SELECT s.max_capacity, COUNT(e.enrollment_id) as current_enrolled
                FROM tblsection s
                LEFT JOIN tblenrollment e ON s.section_id = e.section_id AND e.deleted_at IS NULL
                WHERE s.section_id = ? AND s.deleted_at IS NULL
                GROUP BY s.section_id
            ');
            $stmt->execute([$sectionId]);
            $sectionInfo = $stmt->fetch();

            if (!$sectionInfo) {
                return ['success' => false, 'message' => 'Section not found or not available.'];
            }

            if ($sectionInfo['current_enrolled'] >= $sectionInfo['max_capacity']) {
                return ['success' => false, 'message' => 'Section is full. Cannot enroll.'];
            }

            // Enroll student
            $stmt = $this->pdo->prepare('
                INSERT INTO tblenrollment (student_id, section_id, date_enrolled, status) 
                VALUES (?, ?, NOW(), "Enrolled")
            ');
            $stmt->execute([$studentId, $sectionId]);

            return ['success' => true, 'message' => 'Successfully enrolled in the course section!'];
        } catch (Exception $e) {
            logError('Enrollment error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error processing enrollment. Please try again.'];
        }
    }

    /**
     * Drop course enrollment
     */
    public function dropCourse(int $studentId, int $sectionId, string $password, string $passwordHash): array {
        try {
            // Verify password
            if (!password_verify($password, $passwordHash)) {
                return ['success' => false, 'message' => 'Incorrect password. Course drop cancelled.'];
            }

            // Check if enrolled
            $stmt = $this->pdo->prepare('
                SELECT enrollment_id FROM tblenrollment 
                WHERE student_id = ? AND section_id = ? AND deleted_at IS NULL AND status = "Enrolled"
            ');
            $stmt->execute([$studentId, $sectionId]);
            $enrollment = $stmt->fetch();

            if (!$enrollment) {
                return ['success' => false, 'message' => 'You are not enrolled in this section.'];
            }

            // Drop enrollment (soft delete)
            $stmt = $this->pdo->prepare('
                UPDATE tblenrollment 
                SET deleted_at = NOW(), status = "Dropped" 
                WHERE enrollment_id = ?
            ');
            $stmt->execute([$enrollment['enrollment_id']]);

            return ['success' => true, 'message' => 'Successfully dropped from the course section.'];
        } catch (Exception $e) {
            logError('Drop enrollment error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error dropping enrollment. Please try again.'];
        }
    }

    /**
     * Backup current enrollments
     */
    public function backupEnrollments(int $studentId): array {
        try {
            $stmt = $this->pdo->prepare('
                SELECT e.enrollment_id, e.section_id, s.course_id, c.course_code, c.course_title
                FROM tblenrollment e
                JOIN tblsection s ON e.section_id = s.section_id
                JOIN tblcourse c ON s.course_id = c.course_id
                WHERE e.student_id = ? AND e.deleted_at IS NULL AND e.status = "Enrolled"
                ORDER BY c.course_code
            ');
            $stmt->execute([$studentId]);
            $enrollments = $stmt->fetchAll();

            if (empty($enrollments)) {
                return ['success' => false, 'message' => 'No active enrollments to backup.'];
            }

            return [
                'success' => true,
                'message' => 'Backup created successfully! (' . count($enrollments) . ' course' . (count($enrollments) !== 1 ? 's' : '') . ')',
                'backup' => [
                    'timestamp' => date('Y-m-d H:i:s'),
                    'student_id' => $studentId,
                    'enrollments' => $enrollments,
                    'count' => count($enrollments)
                ]
            ];
        } catch (Exception $e) {
            logError('Backup enrollments error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error creating backup. Please try again.'];
        }
    }

    /**
     * Restore enrollments from backup
     */
    public function restoreEnrollments(int $studentId, ?array $backup): array {
        try {
            if (!$backup) {
                return ['success' => false, 'message' => 'No backup found. Please create a backup first.'];
            }

            if ($backup['student_id'] !== $studentId) {
                return ['success' => false, 'message' => 'Backup is for a different student.'];
            }

            $restoredCount = 0;
            $skippedCount = 0;

            foreach ($backup['enrollments'] as $backupEnrollment) {
                // Check if already enrolled
                $stmt = $this->pdo->prepare('
                    SELECT enrollment_id FROM tblenrollment 
                    WHERE student_id = ? AND section_id = ? AND deleted_at IS NULL
                ');
                $stmt->execute([$studentId, $backupEnrollment['section_id']]);

                if ($stmt->fetch()) {
                    $skippedCount++;
                } else {
                    // Re-enroll
                    $stmt = $this->pdo->prepare('
                        INSERT INTO tblenrollment (student_id, section_id, date_enrolled, status)
                        VALUES (?, ?, CURDATE(), "Enrolled")
                    ');
                    $stmt->execute([$studentId, $backupEnrollment['section_id']]);
                    $restoredCount++;
                }
            }

            $message = 'Restored ' . $restoredCount . ' course' . ($restoredCount !== 1 ? 's' : '');
            if ($skippedCount > 0) {
                $message .= ' (' . $skippedCount . ' already enrolled)';
            }

            return ['success' => true, 'message' => $message . '.'];
        } catch (Exception $e) {
            logError('Restore enrollments error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error restoring enrollments. Please try again.'];
        }
    }

    /**
     * Search students (for super admin)
     */
    public function searchStudents(string $searchTerm, int $limit = 20): array {
        $searchTerm = '%' . $searchTerm . '%';
        $stmt = $this->pdo->prepare('
            SELECT s.*, p.program_name, p.program_code
            FROM tblstudent s
            LEFT JOIN tblprogram p ON s.program_id = p.program_id
            WHERE (s.student_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ?)
            AND s.deleted_at IS NULL
            ORDER BY s.student_no
            LIMIT ?
        ');
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $limit]);
        return $stmt->fetchAll();
    }
}
