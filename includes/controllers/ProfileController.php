<?php
/**
 * Profile Controller
 * Handles user profile updates, password changes, and profile information retrieval
 */

class ProfileController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db()->pdo();
    }

    /**
     * Update last login timestamp
     */
    public function updateLastLogin(int $userId): void {
        try {
            $stmt = $this->pdo->prepare('UPDATE tbluser SET last_login = NOW() WHERE user_id = ?');
            $stmt->execute([$userId]);
        } catch (Exception $e) {
            // Silently fail - not critical
        }
    }

    /**
     * Update user profile and password
     */
    public function updateProfile(array $user, array $data): array {
        $email = trim($data['email'] ?? '');
        $currentPassword = $data['current_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        // Validate email
        if (empty($email)) {
            return ['success' => false, 'message' => 'Please enter your email address.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please enter a valid email address.'];
        }

        try {
            // Check if email is already taken by another user
            $stmt = $this->pdo->prepare('SELECT user_id FROM tbluser WHERE email = ? AND user_id != ?');
            $stmt->execute([$email, $user['user_id']]);

            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Email address is already in use.'];
            }

            // Update email
            $stmt = $this->pdo->prepare('
                UPDATE tbluser 
                SET email = ?, updated_at = NOW() 
                WHERE user_id = ?
            ');
            $stmt->execute([$email, $user['user_id']]);

            // Handle password change
            if (!empty($newPassword)) {
                $passwordValidation = $this->validatePasswordChange($currentPassword, $newPassword, $confirmPassword, $user['password_hash']);
                if (!$passwordValidation['success']) {
                    return $passwordValidation;
                }

                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $this->pdo->prepare('UPDATE tbluser SET password_hash = ? WHERE user_id = ?');
                $stmt->execute([$passwordHash, $user['user_id']]);

                $message = 'Profile and password updated successfully.';
            } else {
                $message = 'Profile updated successfully.';
            }

            logError("Profile updated for user ID: {$user['user_id']} ({$user['username']})");

            return ['success' => true, 'message' => $message];
        } catch (Exception $e) {
            logError("Profile update error for user ID: {$user['user_id']} - " . $e->getMessage());
            return ['success' => false, 'message' => 'Error updating profile: ' . $e->getMessage()];
        }
    }

    /**
     * Validate password change
     */
    private function validatePasswordChange(string $currentPassword, string $newPassword, string $confirmPassword, string $passwordHash): array {
        if (empty($currentPassword)) {
            return ['success' => false, 'message' => 'Please enter your current password to change it.'];
        }

        if (!password_verify($currentPassword, $passwordHash)) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }

        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'New password must be at least 6 characters long.'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'message' => 'New passwords do not match.'];
        }

        return ['success' => true];
    }

    /**
     * Get user's full name
     */
    public function getUserFullName(array $user): string {
        $fullName = $user['username'];

        if ($user['student_id']) {
            $stmt = $this->pdo->prepare('SELECT CONCAT(first_name, " ", last_name) as full_name FROM tblstudent WHERE student_id = ?');
            $stmt->execute([$user['student_id']]);
            $student = $stmt->fetch();
            if ($student && $student['full_name']) {
                $fullName = $student['full_name'];
            }
        }

        return $fullName;
    }

    /**
     * Get user's first name
     */
    public function getUserFirstName(array $user): string {
        $firstName = $user['username'];

        if ($user['student_id']) {
            $stmt = $this->pdo->prepare('SELECT first_name FROM tblstudent WHERE student_id = ?');
            $stmt->execute([$user['student_id']]);
            $student = $stmt->fetch();
            if ($student) {
                $firstName = $student['first_name'];
            }
        }

        return $firstName;
    }

    /**
     * Get user's last name
     */
    public function getUserLastName(array $user): string {
        $lastName = '';

        if ($user['student_id']) {
            $stmt = $this->pdo->prepare('SELECT last_name FROM tblstudent WHERE student_id = ?');
            $stmt->execute([$user['student_id']]);
            $student = $stmt->fetch();
            if ($student) {
                $lastName = $student['last_name'];
            }
        }

        return $lastName;
    }

    /**
     * Get student information
     */
    public function getStudentInfo(int $studentId): ?array {
        $stmt = $this->pdo->prepare('
            SELECT s.*, p.program_name, p.program_code 
            FROM tblstudent s 
            LEFT JOIN tblprogram p ON s.program_id = p.program_id 
            WHERE s.student_id = ?
        ');
        $stmt->execute([$studentId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Get instructor information
     */
    public function getInstructorInfo(int $instructorId): ?array {
        $stmt = $this->pdo->prepare('
            SELECT i.*, d.dept_name, d.dept_code 
            FROM tblinstructor i 
            LEFT JOIN tbldepartment d ON i.dept_id = d.dept_id 
            WHERE i.instructor_id = ?
        ');
        $stmt->execute([$instructorId]);
        return $stmt->fetch() ?: null;
    }
}
