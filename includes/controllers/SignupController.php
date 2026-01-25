<?php
/**
 * Signup Controller
 * Handles user registration, validation, and account creation
 */

class SignupController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db()->pdo();
    }

    /**
     * Handle registration form submission
     */
    public function register(array $data): array {
        $username = trim($data['username'] ?? '');
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';
        $firstName = trim($data['first_name'] ?? '');
        $lastName = trim($data['last_name'] ?? '');
        $roleId = $data['role_id'] ?? '';
        $studentId = !empty($data['student_id']) ? $data['student_id'] : null;
        $instructorId = !empty($data['instructor_id']) ? $data['instructor_id'] : null;
        
        // Student-specific fields
        $studentNo = trim($data['student_no'] ?? '');
        $programId = $data['program_id'] ?? null;
        $yearLevel = $data['year_level'] ?? null;
        $gender = $data['gender'] ?? '';
        $birthdate = $data['birthdate'] ?? '';
        $middleInitial = trim($data['middle_initial'] ?? '');
        
        // Faculty-specific fields
        $deptId = $data['dept_id'] ?? null;

        // Get role information for validation
        $stmt = $this->pdo->prepare('SELECT role_name FROM tblrole WHERE role_id = ? AND deleted_at IS NULL');
        $stmt->execute([$roleId]);
        $roleInfo = $stmt->fetch();
        
        // Validation - different rules based on whether linking to existing record
        if (empty($roleId)) {
            return ['success' => false, 'message' => 'Please select an account type.'];
        } elseif (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Please fill in username and password.'];
        } elseif (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters long.'];
        } elseif ($password !== $confirmPassword) {
            return ['success' => false, 'message' => 'Passwords do not match.'];
        } elseif (strlen($username) < 3) {
            return ['success' => false, 'message' => 'Username must be at least 3 characters long.'];
        } elseif ($roleInfo && $roleInfo['role_name'] === 'student') {
            // Student validation
            if ($studentId) {
                // Linking to existing - email is required for account
                if (empty($email)) {
                    return ['success' => false, 'message' => 'Please enter your email address.'];
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return ['success' => false, 'message' => 'Please enter a valid email address.'];
                }
            } else {
                // Creating new student record - all fields required
                if (empty($firstName) || empty($lastName) || empty($email)) {
                    return ['success' => false, 'message' => 'Please fill in all personal information fields.'];
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return ['success' => false, 'message' => 'Please enter a valid email address.'];
                } elseif (empty($programId) || empty($yearLevel) || empty($gender) || empty($birthdate)) {
                    return ['success' => false, 'message' => 'Please fill in all required student information fields.'];
                } elseif (!in_array($yearLevel, ['1', '2', '3', '4'])) {
                    return ['success' => false, 'message' => 'Please select a valid year level.'];
                } elseif (!in_array($gender, ['Male', 'Female'])) {
                    return ['success' => false, 'message' => 'Please select a valid gender.'];
                }
            }
        } elseif ($roleInfo && $roleInfo['role_name'] === 'faculty') {
            // Faculty validation
            if ($instructorId) {
                // Linking to existing
                if (empty($email)) {
                    return ['success' => false, 'message' => 'Please enter your email address.'];
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return ['success' => false, 'message' => 'Please enter a valid email address.'];
                }
            } else {
                // Creating new instructor record
                if (empty($firstName) || empty($lastName) || empty($email)) {
                    return ['success' => false, 'message' => 'Please fill in all personal information fields.'];
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return ['success' => false, 'message' => 'Please enter a valid email address.'];
                } elseif (empty($deptId)) {
                    return ['success' => false, 'message' => 'Please select a department.'];
                }
            }
        } else {
            // Other roles - basic validation
            if (empty($firstName) || empty($lastName) || empty($email)) {
                return ['success' => false, 'message' => 'Please fill in all required fields.'];
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'Please enter a valid email address.'];
            }
        }

        try {
            // Check if username or email already exists
            $stmt = $this->pdo->prepare('SELECT user_id FROM tbluser WHERE username = ? OR email = ?');
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Username or email already exists.'];
            }

            // Validate role selection
            $stmt = $this->pdo->prepare('SELECT role_id, role_name FROM tblrole WHERE role_id = ? AND deleted_at IS NULL');
            $stmt->execute([$roleId]);
            $role = $stmt->fetch();
            
            if (!$role) {
                return ['success' => false, 'message' => 'Invalid role selected.'];
            }

            // Additional validation for student/faculty roles
            if ($role['role_name'] === 'student' && $studentId) {
                $stmt = $this->pdo->prepare('SELECT student_id, first_name, last_name, email FROM tblstudent WHERE student_id = ? AND deleted_at IS NULL');
                $stmt->execute([$studentId]);
                $existingStudent = $stmt->fetch();
                if (!$existingStudent) {
                    return ['success' => false, 'message' => 'Invalid student record selected.'];
                }
                // Use student record data for user account
                $firstName = $existingStudent['first_name'];
                $lastName = $existingStudent['last_name'];
            } elseif ($role['role_name'] === 'faculty' && $instructorId) {
                $stmt = $this->pdo->prepare('SELECT instructor_id, first_name, last_name, email FROM tblinstructor WHERE instructor_id = ? AND deleted_at IS NULL');
                $stmt->execute([$instructorId]);
                $existingInstructor = $stmt->fetch();
                if (!$existingInstructor) {
                    return ['success' => false, 'message' => 'Invalid instructor record selected.'];
                }
                // Use instructor record data for user account
                $firstName = $existingInstructor['first_name'];
                $lastName = $existingInstructor['last_name'];
            }

            // Start transaction
            $this->pdo->beginTransaction();
            
            try {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $finalStudentId = $studentId;
                $finalInstructorId = $instructorId;
                
                // Ensure proper null values based on role
                if ($role['role_name'] === 'student') {
                    $finalInstructorId = null;
                } elseif ($role['role_name'] === 'faculty') {
                    $finalStudentId = null;
                }

                if ($role['role_name'] === 'student' && !$studentId) {
                    // Auto-create student record
                    $finalStudentNo = $studentNo ?: (date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT) . '-TG-0');
                    
                    $stmt = $this->pdo->prepare('
                        INSERT INTO tblstudent (student_no, first_name, last_name, middle_initial, email, gender, birthdate, year_level, program_id) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->execute([
                        $finalStudentNo, $firstName, $lastName, $middleInitial,
                        $email, $gender, $birthdate, $yearLevel, $programId
                    ]);
                    $finalStudentId = $this->pdo->lastInsertId();
                } elseif ($role['role_name'] === 'faculty' && !$instructorId) {
                    // Auto-create instructor record
                    $stmt = $this->pdo->prepare('
                        INSERT INTO tblinstructor (first_name, last_name, email, dept_id) 
                        VALUES (?, ?, ?, ?)
                    ');
                    $stmt->execute([$firstName, $lastName, $email, $deptId]);
                    $finalInstructorId = $this->pdo->lastInsertId();
                }
                
                // Create user account
                $stmt = $this->pdo->prepare('
                    INSERT INTO tbluser (username, email, password_hash, first_name, last_name, role_id, student_id, instructor_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $username, $email, $passwordHash, $firstName, $lastName,
                    $roleId, $finalStudentId, $finalInstructorId
                ]);
                
                $this->pdo->commit();
                
                logError("New user registered: {$username} ({$email})");
                
                return ['success' => true, 'message' => 'Account created successfully!'];
            } catch (Exception $e) {
                $this->pdo->rollBack();
                throw $e;
            }
        } catch (Exception $e) {
            logError('Registration error: ' . $e->getMessage());
            return [
                'success' => false, 
                'message' => config()['app']['debug'] 
                    ? 'Debug Error: ' . $e->getMessage() 
                    : 'Error creating account. Please try again.'
            ];
        }
    }

    /**
     * Get available roles for registration (exclude super_admin)
     */
    public function getRoles(): array {
        $stmt = $this->pdo->query('SELECT * FROM tblrole WHERE role_name != "super_admin" AND deleted_at IS NULL ORDER BY role_name');
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Get available programs
     */
    public function getPrograms(): array {
        try {
            $stmt = $this->pdo->query('SELECT program_id, program_code, program_name FROM tblprogram WHERE deleted_at IS NULL ORDER BY program_name');
            return $stmt->fetchAll() ?: [];
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get available departments
     */
    public function getDepartments(): array {
        try {
            $stmt = $this->pdo->query('SELECT dept_id, dept_code, dept_name FROM tbldepartment WHERE deleted_at IS NULL ORDER BY dept_name');
            return $stmt->fetchAll() ?: [];
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get students available for linking (without user accounts)
     */
    public function getAvailableStudents(): array {
        try {
            $stmt = $this->pdo->query('
                SELECT s.student_id, s.student_no, s.first_name, s.last_name, s.email, p.program_code, s.year_level
                FROM tblstudent s 
                LEFT JOIN tblprogram p ON s.program_id = p.program_id
                LEFT JOIN tbluser u ON s.student_id = u.student_id
                WHERE s.deleted_at IS NULL 
                AND u.user_id IS NULL
                ORDER BY 
                    CASE WHEN p.program_code = "DIT" THEN 0 ELSE 1 END,
                    s.year_level ASC,
                    s.last_name ASC,
                    s.first_name ASC
            ');
            return $stmt->fetchAll() ?: [];
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Get instructors available for linking (without user accounts)
     */
    public function getAvailableInstructors(): array {
        try {
            $stmt = $this->pdo->query('
                SELECT i.instructor_id, i.first_name, i.last_name, i.email, d.dept_code
                FROM tblinstructor i 
                LEFT JOIN tbldepartment d ON i.dept_id = d.dept_id
                LEFT JOIN tbluser u ON i.instructor_id = u.instructor_id
                WHERE i.deleted_at IS NULL 
                AND u.user_id IS NULL
                ORDER BY i.last_name, i.first_name
            ');
            return $stmt->fetchAll() ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
}
