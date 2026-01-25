<?php
/**
 * Role Management Page
 */

session_start();

require_once __DIR__ . '/../core/database.php';
require_once __DIR__ . '/../core/functions.php';
require_once __DIR__ . '/../core/template.php';
require_once __DIR__ . '/../auth/auth.php';

requireLogin();
if (!hasRole('super_admin')) {
    renderError('Access Denied', 'Only super administrators can manage roles.');
    exit;
}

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

<div class="roles-page">
    <div class="roles-header">
        <h1><?php echo iconSvg('role', 'icon'); ?> Role Management</h1>
        <p>System roles and their access levels</p>
    </div>
    
    <div class="roles-info">
        <?php echo iconSvg('info-cicle', 'icon'); ?>
        <div>
            <strong>Role-Based Access Control</strong>
            <p>Roles define what users can access in the system. Each role has predefined capabilities that cannot be modified to ensure system security and data integrity.</p>
        </div>
    </div>
    
    <div class="roles-table-container">
        <table class="roles-table">
            <thead>
                <tr>
                    <th>Role Name</th>
                    <th>Description</th>
                    <th>Users</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roles as $role): ?>
                    <tr>
                        <td class="role-name">
                            <?php echo h(ucwords(str_replace('_', ' ', $role['role_name']))); ?>
                        </td>
                        <td class="role-desc">
                            <?php echo h($role['role_description'] ?: 'No description'); ?>
                        </td>
                        <td class="role-count">
                            <span class="badge"><?php echo $role['user_count']; ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <div class="roles-footer">
        <?php echo iconSvg('lock', 'icon'); ?>
        <span>Role capabilities are managed by the system administrator and cannot be modified through this interface for security reasons.</span>
    </div>
</div>

<?php renderFooter(); ?>
