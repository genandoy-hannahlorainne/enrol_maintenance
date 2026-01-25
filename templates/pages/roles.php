<?php
/**
 * Roles Management Template
 * Display system roles and their capabilities
 */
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

<link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/roles.css?v=<?php echo time(); ?>">
