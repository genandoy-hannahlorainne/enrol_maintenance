<?php
$tables = Template::get('tables', []);
$currentTable = Template::get('currentTable', '');
$baseUrl = baseUrl();
$accessibleTables = function_exists('getAccessibleTables') ? getAccessibleTables() : [];
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-title">Data Tables</div>
        <button class="sidebar-toggle" id="sidebarToggle">
            <span class="toggle-icon">&#9776;</span>
        </button>
    </div>
    
    <nav class="sidebar-nav">
        <?php if (function_exists('hasRole') && hasRole('super_admin')): ?>
            <div class="sidebar-section">
                <div class="sidebar-section-title">Administration</div>
                <ul>
                    <li>
                        <a href="<?php echo h(baseUrl() . 'roles.php'); ?>">
                            <?php echo iconSvg('role', 'icon'); ?>
                            Role Management
                        </a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (function_exists('hasRole') && hasRole('student')): ?>
            <div class="sidebar-section">
                <div class="sidebar-section-title">Student Services</div>
                <ul>
                    <li>
                        <a href="<?php echo h(baseUrl() . 'student_dashboard.php'); ?>">
                            <?php echo iconSvg('student-dashboard', 'icon'); ?>
                            Student Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo h(baseUrl() . 'student_enrollment.php'); ?>">
                            <?php echo iconSvg('enrollment', 'icon'); ?>
                            Course Enrollment
                        </a>
                    </li>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="sidebar-section">
            <div class="sidebar-section-title">Database Tables</div>
            <ul>
            <?php foreach ($tables as $table): ?>
                <?php 
                // Skip tables not accessible to current user
                if (!empty($accessibleTables) && !array_key_exists($table, $accessibleTables)) {
                    continue;
                }
                
                $active = ($currentTable === $table) ? ' class="active"' : '';
                $label = $accessibleTables[$table] ?? humanizeTable($table);
                
                // Add icons for different table types
                $icons = [
                    'tblstudent' => 'student',
                    'tblenrollment' => 'enrollment',
                    'tblcourse' => 'course',
                    'tblprogram' => 'program',
                    'tblinstructor' => 'instructor',
                    'tbldepartment' => 'department',
                    'tblsection' => 'section',
                    'tblroom' => 'room',
                    'tblterm' => 'term',
                    'tblcourse_prerequisite' => 'prereq',
                    'tbluser' => 'user',
                    'tblrole' => 'role'
                ];
                $icon = $icons[$table] ?? 'dashboard';
                ?>
                <li<?php echo $active; ?>>
                    <a href="<?php echo h($baseUrl . '?table=' . urlencode($table)); ?>">
                        <?php echo iconSvg($icon, 'icon'); ?>
                        <?php echo h($label); ?>
                    </a>
                </li>
            <?php endforeach; ?>
            </ul>
        </div>
    </nav>
</aside>