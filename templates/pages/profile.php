<?php
/**
 * Profile Page Template
 * Displays user profile information and update form
 */
?>

<div class="profile-container">
    <div class="page-header">
        <div class="page-title">
            <h1>My Profile</h1>
            <span class="user-role-badge status-badge <?php echo $user['role_name']; ?>">
                <?php echo h(ucwords(str_replace('_', ' ', $user['role_name']))); ?>
            </span>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo iconSvg("check-circle", "icon"); ?>
            <span><?php echo h($success); ?></span>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo iconSvg("exclamation-triangle", "icon"); ?>
            <span><?php echo h($error); ?></span>
        </div>
    <?php endif; ?>

    <div class="profile-grid">
        <!-- Profile Information -->
        <div class="profile-card">
            <div class="form-container">
                <div class="form-header">
                    <h3><?php echo iconSvg("user", "icon"); ?> Profile Information</h3>
                </div>

                <form method="post" class="data-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

                    <div class="form-row">
                        <label for="first_name">First Name</label>
                        <input type="text"
                               id="first_name"
                               value="<?php echo h($firstName); ?>"
                               disabled>
                        <small class="field-help">Name cannot be changed</small>
                    </div>

                    <div class="form-row">
                        <label for="last_name">Last Name</label>
                        <input type="text"
                               id="last_name"
                               value="<?php echo h($lastName); ?>"
                               disabled>
                    </div>

                    <div class="form-row">
                        <label for="email">
                            Email Address
                            <span class="required">*</span>
                        </label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="<?php echo h($user['email']); ?>"
                               required>
                    </div>

                    <div class="form-row">
                        <label for="username">Username</label>
                        <input type="text"
                               id="username"
                               value="<?php echo h($user['username']); ?>"
                               disabled>
                        <small class="field-help">Username cannot be changed</small>
                    </div>

                    <div class="password-section">
                        <div class="section-header">
                            <?php echo iconSvg('lock', 'icon'); ?>
                            <span>Change Password</span>
                        </div>

                        <div class="password-fields">
                            <div class="form-row">
                                <label for="current_password">Current Password</label>
                                <input type="password"
                                       id="current_password"
                                       name="current_password"
                                       placeholder="Enter current password">
                                <small class="field-help">Required only if changing password</small>
                            </div>

                            <div class="form-row-grid">
                                <div class="form-row">
                                    <label for="new_password">New Password</label>
                                    <input type="password"
                                           id="new_password"
                                           name="new_password"
                                           placeholder="Enter new password">
                                    <small class="field-help">Minimum 6 characters</small>
                                </div>

                                <div class="form-row">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password"
                                           id="confirm_password"
                                           name="confirm_password"
                                           placeholder="Confirm new password">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn primary">
                            <?php echo iconSvg("save", "icon"); ?>
                            Update Profile
                        </button>
                        <a href="<?php echo baseUrl(); ?>" class="btn secondary">
                            <?php echo iconSvg('user', 'icon'); ?>
                            Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Account Information -->
        <div class="account-info">
            <div class="info-card">
                <div class="info-header">
                    <h3><?php echo iconSvg("info-cicle", "icon"); ?> Account Information</h3>
                </div>
                <div class="info-content">
                    <div class="info-item">
                        <label>Role</label>
                        <span class="status-badge <?php echo $user['role_name']; ?>">
                            <?php echo h(ucwords(str_replace('_', ' ', $user['role_name']))); ?>
                        </span>
                    </div>

                    <div class="info-item">
                        <label>Member Since</label>
                        <span><?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                    </div>

                    <div class="info-item">
                        <label>Last Login</label>
                        <span>
                            <?php if ($user['last_login']): ?>
                                <?php echo date('F j, Y g:i A', strtotime($user['last_login'])); ?>
                            <?php else: ?>
                                Never
                            <?php endif; ?>
                        </span>
                    </div>

                    <div class="info-item">
                        <label>Account Status</label>
                        <span class="status-badge success">Active</span>
                    </div>
                </div>
            </div>

            <?php if ($user['role_name'] === 'student' && $user['student_id'] && $studentInfo): ?>
                <!-- Student Information -->
                <div class="info-card">
                    <div class="info-header">
                        <h3><?php echo iconSvg("student", "icon"); ?> Student Information</h3>
                    </div>
                    <div class="info-content">
                        <div class="info-item">
                            <label>Student Number</label>
                            <span><?php echo h($studentInfo['student_no']); ?></span>
                        </div>

                        <div class="info-item">
                            <label>Program</label>
                            <span><?php echo h($studentInfo['program_name'] . ' (' . $studentInfo['program_code'] . ')'); ?></span>
                        </div>

                        <div class="info-item">
                            <label>Year Level</label>
                            <span><?php echo h($studentInfo['year_level']); ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($user['role_name'] === 'faculty' && $user['instructor_id'] && $instructorInfo): ?>
                <!-- Faculty Information -->
                <div class="info-card">
                    <div class="info-header">
                        <h3><?php echo iconSvg("instructor", "icon"); ?> Faculty Information</h3>
                    </div>
                    <div class="info-content">
                        <div class="info-item">
                            <label>Department</label>
                            <span><?php echo h($instructorInfo['dept_name'] . ' (' . $instructorInfo['dept_code'] . ')'); ?></span>
                        </div>

                        <div class="info-item">
                            <label>Faculty Email</label>
                            <span><?php echo h($instructorInfo['email']); ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/profile.css?v=<?php echo time(); ?>">
<script src="<?php echo baseUrl(); ?>assets/js/profile.js?v=<?php echo time(); ?>"></script>
