<?php
/**
 * Roles Controller
 * Handles role management and role capability display
 */

class RolesController {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = db()->pdo();
    }

    /**
     * Get role capabilities (hardcoded for security)
     */
    public function getRoleCapabilities(): array {
        return [
            'super_admin' => [
                'description' => 'Full system access with all administrative privileges',
                'color' => '#dc2626',
                'capabilities' => [
                    'Full access to all system features',
                    'Manage users and roles',
                    'Manage all academic data',
                    'System configuration',
                    'View all reports and analytics'
                ]
            ],
            'registrar' => [
                'description' => 'Manages student records, enrollments, and academic data',
                'color' => '#7c3aed',
                'capabilities' => [
                    'Manage student records',
                    'Process enrollments',
                    'Manage courses and sections',
                    'Manage terms and schedules',
                    'Generate enrollment reports'
                ]
            ],
            'faculty' => [
                'description' => 'Faculty member with access to assigned classes',
                'color' => '#16a34a',
                'capabilities' => [
                    'View assigned sections',
                    'View students in their classes',
                    'Manage grades for their sections',
                    'View class schedules',
                    'Export class lists'
                ]
            ],
            'student' => [
                'description' => 'Student with access to enrollment and personal records',
                'color' => '#2563eb',
                'capabilities' => [
                    'View and update own profile',
                    'Enroll in available courses',
                    'View enrolled courses',
                    'View class schedule',
                    'Drop courses (with confirmation)'
                ]
            ],
            'department_head' => [
                'description' => 'Department head with oversight of department faculty and courses',
                'color' => '#ea580c',
                'capabilities' => [
                    'View department faculty',
                    'View department courses',
                    'Approve course offerings',
                    'View department reports',
                    'Manage section assignments'
                ]
            ],
            'academic_advisor' => [
                'description' => 'Academic advisor helping students with course selection',
                'color' => '#0891b2',
                'capabilities' => [
                    'View student records',
                    'View course prerequisites',
                    'Advise on course selection',
                    'View enrollment status',
                    'Generate advising reports'
                ]
            ]
        ];
    }

    /**
     * Get all roles with user counts
     */
    public function getAllRoles(): array {
        try {
            $stmt = $this->pdo->query('
                SELECT r.*, COUNT(u.user_id) as user_count 
                FROM tblrole r 
                LEFT JOIN tbluser u ON r.role_id = u.role_id AND u.deleted_at IS NULL
                WHERE r.deleted_at IS NULL 
                GROUP BY r.role_id
                ORDER BY r.role_id
            ');
            return $stmt->fetchAll() ?: [];
        } catch (Exception $e) {
            logError('Error fetching roles: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get role info with capabilities
     */
    public function getRoleInfo(string $roleName): array {
        $capabilities = $this->getRoleCapabilities();
        return $capabilities[$roleName] ?? [
            'description' => 'Custom role',
            'color' => '#6b7280',
            'capabilities' => ['Access based on assigned permissions']
        ];
    }
}
