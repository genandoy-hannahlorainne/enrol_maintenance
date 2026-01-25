<?php
/**
 * Section Controller
 * Handles section creation, management, and schedule configuration
 */

class SectionController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db()->pdo();
    }

    /**
     * Get all programs
     */
    public function getPrograms(): array {
        $stmt = $this->pdo->query('SELECT * FROM tblprogram WHERE deleted_at IS NULL ORDER BY program_name');
        return $stmt->fetchAll();
    }

    /**
     * Get all courses
     */
    public function getCourses(): array {
        $stmt = $this->pdo->query('SELECT * FROM tblcourse WHERE deleted_at IS NULL ORDER BY course_code');
        return $stmt->fetchAll();
    }

    /**
     * Get all terms
     */
    public function getTerms(): array {
        $stmt = $this->pdo->query('SELECT * FROM tblterm WHERE deleted_at IS NULL ORDER BY start_date DESC');
        return $stmt->fetchAll();
    }

    /**
     * Get all instructors
     */
    public function getInstructors(): array {
        $stmt = $this->pdo->query('SELECT * FROM tblinstructor WHERE deleted_at IS NULL ORDER BY last_name, first_name');
        return $stmt->fetchAll();
    }

    /**
     * Get all rooms
     */
    public function getRooms(): array {
        $stmt = $this->pdo->query('SELECT * FROM tblroom WHERE deleted_at IS NULL ORDER BY building, room_code');
        return $stmt->fetchAll();
    }

    /**
     * Get existing sections summary
     */
    public function getSectionsSummary(): array {
        $stmt = $this->pdo->query('
            SELECT 
                s.section_code,
                COUNT(*) as course_count,
                GROUP_CONCAT(c.course_code ORDER BY c.course_code) as courses
            FROM tblsection s
            JOIN tblcourse c ON s.course_id = c.course_id
            WHERE s.deleted_at IS NULL
            GROUP BY s.section_code
            ORDER BY s.section_code
        ');
        return $stmt->fetchAll();
    }

    /**
     * Create sections with schedules
     */
    public function createSections(array $data): array {
        try {
            $programCode = $data['program_code'] ?? '';
            $yearLevel = $data['year_level'] ?? '';
            $courseIds = $data['course_ids'] ?? [];
            $termId = $data['term_id'] ?? '';
            $instructorId = $data['instructor_id'] ?? null;
            $courseSchedules = $data['course_schedules'] ?? [];

            // Validate required fields
            if (empty($programCode) || empty($yearLevel) || empty($courseIds) || empty($termId)) {
                return ['success' => false, 'message' => 'Please fill in all required fields.'];
            }

            if (empty($courseSchedules)) {
                return ['success' => false, 'message' => 'Please add at least one schedule for each course.'];
            }

            // Validate each course has at least one complete schedule
            $validationError = $this->validateCourseSchedules($courseIds, $courseSchedules);
            if ($validationError) {
                return ['success' => false, 'message' => $validationError];
            }

            // Create sections
            $this->pdo->beginTransaction();
            $sectionCode = $programCode . '-' . $yearLevel;
            $created = 0;

            foreach ($courseIds as $courseId) {
                $schedules = $courseSchedules[$courseId] ?? [];

                if (empty($schedules)) {
                    continue;
                }

                foreach ($schedules as $schedule) {
                    $dayPattern = $schedule['day_pattern'] ?? '';
                    $startTime = $schedule['start_time'] ?? '';
                    $endTime = $schedule['end_time'] ?? '';
                    $roomId = $schedule['room_id'] ?? null;
                    $maxCapacity = $schedule['max_capacity'] ?? 30;

                    // Skip if required fields are empty
                    if (empty($dayPattern) || empty($startTime) || empty($endTime)) {
                        continue;
                    }

                    // Check if section already exists
                    if ($this->sectionExists($sectionCode, $courseId, $termId, $dayPattern, $startTime, $endTime)) {
                        continue;
                    }

                    // Create new section
                    $stmt = $this->pdo->prepare('
                        INSERT INTO tblsection (section_code, course_id, term_id, instructor_id, day_pattern, start_time, end_time, room_id, max_capacity)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->execute([
                        $sectionCode,
                        $courseId,
                        $termId,
                        $instructorId ?: null,
                        $dayPattern,
                        $startTime,
                        $endTime,
                        $roomId,
                        $maxCapacity
                    ]);
                    $created++;
                }
            }

            $this->pdo->commit();

            if ($created > 0) {
                return ['success' => true, 'message' => "Successfully created {$created} section(s) for {$sectionCode}."];
            } else {
                return ['success' => false, 'message' => 'No new sections were created. All sections may already exist.'];
            }
        } catch (Exception $e) {
            $this->pdo->rollBack();
            logError('Section creation error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error creating sections: ' . $e->getMessage()];
        }
    }

    /**
     * Validate course schedules
     */
    private function validateCourseSchedules(array $courseIds, array $courseSchedules): ?string {
        foreach ($courseIds as $courseId) {
            if (empty($courseSchedules[$courseId])) {
                return "Please configure at least one schedule for each selected course.";
            }

            $hasValidSchedule = false;
            foreach ($courseSchedules[$courseId] as $schedule) {
                if (!empty($schedule['day_pattern']) && !empty($schedule['start_time']) && !empty($schedule['end_time'])) {
                    $hasValidSchedule = true;
                    break;
                }
            }

            if (!$hasValidSchedule) {
                return "All schedules must have day pattern, start time, and end time.";
            }
        }

        return null;
    }

    /**
     * Check if section already exists
     */
    private function sectionExists(string $sectionCode, int $courseId, int $termId, string $dayPattern, string $startTime, string $endTime): bool {
        $stmt = $this->pdo->prepare('
            SELECT section_id FROM tblsection 
            WHERE section_code = ? AND course_id = ? AND term_id = ? 
            AND day_pattern = ? AND start_time = ? AND end_time = ? AND deleted_at IS NULL
        ');
        $stmt->execute([$sectionCode, $courseId, $termId, $dayPattern, $startTime, $endTime]);
        return (bool) $stmt->fetch();
    }
}
