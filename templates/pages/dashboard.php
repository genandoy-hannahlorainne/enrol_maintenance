<?php
$tables = Template::get('tables', []);
$baseUrl = baseUrl();
?>

<div class="dashboard">
    <section class="hero">
        <h2>Welcome to Enrollment Management</h2>
        <p>Choose a dataset to manage:</p>
    </section>

    <?php if (empty($tables)): ?>
        <div class="no-tables">
            <?php echo iconSvg('dashboard', 'icon xl'); ?>
            <p>No tables found in database.</p>
        </div>
    <?php else: ?>
        <div class="table-grid">
            <?php foreach ($tables as $table): ?>
                <?php 
                $label = humanizeTable($table);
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
                $icon = $icons[$table] ?? 'user';
                ?>
                <div class="table-card">
                    <a href="<?php echo h($baseUrl . '?table=' . urlencode($table)); ?>">
                        <div class="card-icon">
                            <?php echo iconSvg($icon, 'icon xl'); ?>
                        </div>
                        <h3><?php echo h($label); ?></h3>
                        <p><?php echo h($table); ?></p>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>