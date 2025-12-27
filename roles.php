<?php
/**
 * Role Management Page
 * Simplified role-based access control for enrollment system
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';

// Require authentication and super admin role
requireLogin();
if (!hasRole('super_admin')) {
    renderError('Access Denied', 'Only super administrators can manage roles.');
    exit;
}

// Define role capabilities (hardcoded for security)
$roleCapabilities = [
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

// Get all roles from database
$pdo = db()->pdo();
$stmt = $pdo->query('
    SELECT r.*, COUNT(u.user_id) as user_count 
    FROM tblrole r 
    LEFT JOIN tbluser u ON r.role_id = u.role_id AND u.deleted_at IS NULL
    WHERE r.deleted_at IS NULL 
    GROUP BY r.role_id
    ORDER BY r.role_id
');
$roles = $stmt->fetchAll();

renderHeader('Role Management', true);
?>

<div class="roles-container">
    <div class="page-header">
        <div class="page-title">
            <h1><?php echo iconSvg('role', 'icon lg'); ?> Role Management</h1>
            <p>System roles and their access levels</p>
        </div>
    </div>
    
    <div class="info-notice">
        <?php echo iconSvg('info-cicle', 'icon'); ?>
        <div class="notice-content">
            <strong>Role-Based Access Control</strong>
            <p>Roles define what users can access in the system. Each role has predefined capabilities that cannot be modified to ensure system security and data integrity.</p>
        </div>
    </div>
    
    <div class="roles-grid">
        <?php foreach ($roles as $role): ?>
            <?php 
            $roleName = $role['role_name'];
            
            // Skip showing super_admin role card (current user's role)
            if ($roleName === 'super_admin') {
                continue;
            }
            
            $roleInfo = $roleCapabilities[$roleName] ?? [
                'description' => $role['role_description'] ?: 'Custom role',
                'color' => '#6b7280',
                'capabilities' => ['Access based on assigned permissions']
            ];
            ?>
            
            <div class="role-card">
                <div class="role-header" style="border-left: 4px solid <?php echo $roleInfo['color']; ?>">
                    <div class="role-title">
                        <h3><?php echo h(ucwords(str_replace('_', ' ', $roleName))); ?></h3>
                        <span class="user-count">
                            <?php echo iconSvg('user', 'icon sm'); ?>
                            <?php echo $role['user_count']; ?> user<?php echo $role['user_count'] != 1 ? 's' : ''; ?>
                        </span>
                    </div>
                    <?php if ($roleName === 'super_admin'): ?>
                        <span class="role-badge protected">Protected</span>
                    <?php endif; ?>
                </div>
                
                <div class="role-body">
                    <p class="role-description"><?php echo h($roleInfo['description']); ?></p>
                    
                    <div class="capabilities-section">
                        <h4>Capabilities</h4>
                        <ul class="capabilities-list">
                            <?php foreach ($roleInfo['capabilities'] as $capability): ?>
                                <li>
                                    <?php echo iconSvg('check-circle', 'icon sm'); ?>
                                    <span><?php echo h($capability); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <div class="roles-footer">
        <div class="footer-note">
            <?php echo iconSvg('lock', 'icon'); ?>
            <span>Role capabilities are managed by the system administrator and cannot be modified through this interface for security reasons.</span>
        </div>
    </div>
</div>

<style>
.roles-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1rem;
}

.info-notice {
    display: flex;
    gap: 1rem;
    padding: 1rem 1.25rem;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 10px;
    margin-bottom: 2rem;
}

.info-notice > .icon {
    color: #3b82f6;
    flex-shrink: 0;
    width: 24px;
    height: 24px;
}

.notice-content strong {
    display: block;
    color: #1e40af;
    font-size: 0.9375rem;
    margin-bottom: 0.25rem;
}

.notice-content p {
    margin: 0;
    color: #1e40af;
    font-size: 0.875rem;
    opacity: 0.9;
}

.roles-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

.role-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    transition: all 0.2s ease;
}

.role-card:hover {
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.role-header {
    padding: 1.25rem 1.5rem;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.role-title h3 {
    margin: 0 0 0.25rem 0;
    font-size: 1.125rem;
    font-weight: 600;
    color: #111827;
}

.user-count {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    font-size: 0.8125rem;
    color: #6b7280;
}

.user-count .icon {
    width: 14px;
    height: 14px;
}

.role-badge {
    padding: 0.25rem 0.625rem;
    border-radius: 50px;
    font-size: 0.6875rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.role-badge.protected {
    background: #fef2f2;
    color: #dc2626;
}

.role-body {
    padding: 1.5rem;
}

.role-description {
    margin: 0 0 1.25rem 0;
    color: #4b5563;
    font-size: 0.9375rem;
    line-height: 1.5;
}

.capabilities-section h4 {
    margin: 0 0 0.75rem 0;
    font-size: 0.8125rem;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.capabilities-list {
    list-style: none;
    margin: 0;
    padding: 0;
}

.capabilities-list li {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    padding: 0.5rem 0;
    border-bottom: 1px solid #f3f4f6;
    font-size: 0.875rem;
    color: #374151;
}

.capabilities-list li:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.capabilities-list li .icon {
    color: #10b981;
    flex-shrink: 0;
    width: 16px;
    height: 16px;
    margin-top: 2px;
}

.roles-footer {
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e5e7eb;
}

.footer-note {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: #6b7280;
    font-size: 0.875rem;
}

.footer-note .icon {
    width: 18px;
    height: 18px;
    flex-shrink: 0;
}

@media (max-width: 768px) {
    .roles-grid {
        grid-template-columns: 1fr;
    }
    
    .info-notice {
        flex-direction: column;
        gap: 0.75rem;
    }
}
</style>

<?php renderFooter(); ?>
