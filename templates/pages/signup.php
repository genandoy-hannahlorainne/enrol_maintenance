<?php
/**
 * Signup Template
 * User registration form with conditional fields based on account type
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo h($pageTitle); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/styles.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo baseUrl(); ?>assets/css/signup.css?v=<?php echo time(); ?>">
</head>
<body>
    <div class="signup-container">
        <div class="signup-card">
            <div class="signup-header">
                <div class="logo"><?php echo iconSvg('graduation-cap', 'icon xl'); ?></div>
                <h1>Create Account</h1>
                <p>Join the enrollment management system</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo iconSvg('exclamation', 'icon'); ?><span><?php echo h($error); ?></span></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo iconSvg('check-circle', 'icon'); ?><span><?php echo h($success); ?></span></div>
            <?php endif; ?>
            
            <form method="post" class="signup-form" id="signupForm">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                
                <!-- STEP 1: Account Type Selection (FIRST) -->
                <div class="form-row full-width">
                    <label for="role_id">Account Type <span class="required">*</span></label>
                    <select id="role_id" name="role_id" required>
                        <option value="">Select your account type</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?php echo $role['role_id']; ?>" 
                                    data-role="<?php echo h($role['role_name']); ?>"
                                    <?php echo ($_POST['role_id'] ?? '') == $role['role_id'] ? 'selected' : ''; ?>>
                                <?php echo h(ucwords(str_replace('_', ' ', $role['role_name']))); ?>
                                <?php if ($role['role_description']): ?> - <?php echo h($role['role_description']); ?><?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- STUDENT SECTION -->
                <div class="conditional-section" id="student_section">
                    <div class="section-divider">
                        <div class="section-title"><?php echo iconSvg('student', 'icon'); ?> Student Information</div>
                    </div>
                    
                    <!-- Link to existing student record -->
                    <div class="form-row full-width">
                        <label for="student_id">Link to Existing Student Record</label>
                        <select id="student_id" name="student_id">
                            <option value="">-- I don't have an existing record (Create New) --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['student_id']; ?>" 
                                        data-fname="<?php echo h($student['first_name']); ?>"
                                        data-lname="<?php echo h($student['last_name']); ?>"
                                        data-email="<?php echo h($student['email']); ?>"
                                        data-program="<?php echo h($student['program_code']); ?>"
                                        data-year="<?php echo h($student['year_level']); ?>"
                                        <?php echo ($_POST['student_id'] ?? '') == $student['student_id'] ? 'selected' : ''; ?>>
                                    <?php echo h($student['first_name'] . ' ' . $student['last_name']); ?><?php if ($student['program_code']): ?> (<?php echo h($student['program_code']); ?> - Year <?php echo h($student['year_level']); ?>)<?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-help">Select your student record if you're already registered in the system</small>
                    </div>
                    
                    <!-- Info display when existing student is selected -->
                    <div id="linked_student_info" class="linked-info" style="display: none;">
                        <p><strong>Name:</strong> <span id="linked_student_name"></span></p>
                        <p><strong>Program:</strong> <span id="linked_student_program"></span></p>
                        <p><strong>Year Level:</strong> <span id="linked_student_year"></span></p>
                    </div>
                    
                    <!-- New student fields (shown when no existing record selected) -->
                    <div id="new_student_fields">
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="first_name">First Name <span class="required">*</span></label>
                                <input type="text" id="first_name" name="first_name" value="<?php echo h($_POST['first_name'] ?? ''); ?>" placeholder="Enter your first name">
                            </div>
                            <div class="form-row">
                                <label for="last_name">Last Name <span class="required">*</span></label>
                                <input type="text" id="last_name" name="last_name" value="<?php echo h($_POST['last_name'] ?? ''); ?>" placeholder="Enter your last name">
                            </div>
                        </div>
                        
                        <div class="form-row full-width">
                            <label for="middle_initial">Middle Initial (Optional)</label>
                            <input type="text" id="middle_initial" name="middle_initial" value="<?php echo h($_POST['middle_initial'] ?? ''); ?>" placeholder="M" maxlength="5">
                        </div>
                        
                        <div class="form-row full-width">
                            <label for="student_no">Student Number (Optional)</label>
                            <input type="text" id="student_no" name="student_no" value="<?php echo h($_POST['student_no'] ?? ''); ?>" placeholder="e.g., 2024-1234-TG-0">
                            <small class="field-help">Leave blank to auto-generate</small>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="program_id">Program <span class="required">*</span></label>
                                <select id="program_id" name="program_id">
                                    <option value="">Select your program</option>
                                    <?php foreach ($programs as $program): ?>
                                        <option value="<?php echo $program['program_id']; ?>" <?php echo ($_POST['program_id'] ?? '') == $program['program_id'] ? 'selected' : ''; ?>>
                                            <?php echo h($program['program_code'] . ' - ' . $program['program_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-row">
                                <label for="year_level">Year Level <span class="required">*</span></label>
                                <select id="year_level" name="year_level">
                                    <option value="">Select year level</option>
                                    <option value="1" <?php echo ($_POST['year_level'] ?? '') == '1' ? 'selected' : ''; ?>>1st Year</option>
                                    <option value="2" <?php echo ($_POST['year_level'] ?? '') == '2' ? 'selected' : ''; ?>>2nd Year</option>
                                    <option value="3" <?php echo ($_POST['year_level'] ?? '') == '3' ? 'selected' : ''; ?>>3rd Year</option>
                                    <option value="4" <?php echo ($_POST['year_level'] ?? '') == '4' ? 'selected' : ''; ?>>4th Year</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="gender">Gender <span class="required">*</span></label>
                                <select id="gender" name="gender">
                                    <option value="">Select gender</option>
                                    <option value="Male" <?php echo ($_POST['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($_POST['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                            <div class="form-row">
                                <label for="birthdate">Birthdate <span class="required">*</span></label>
                                <input type="date" id="birthdate" name="birthdate" value="<?php echo h($_POST['birthdate'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- FACULTY SECTION -->
                <div class="conditional-section" id="faculty_section">
                    <div class="section-divider">
                        <div class="section-title"><?php echo iconSvg('instructor', 'icon'); ?> Faculty Information</div>
                    </div>
                    
                    <!-- Link to existing instructor record -->
                    <div class="form-row full-width">
                        <label for="instructor_id">Link to Existing Instructor Record</label>
                        <select id="instructor_id" name="instructor_id">
                            <option value="">-- I don't have an existing record (Create New) --</option>
                            <?php foreach ($instructors as $instructor): ?>
                                <option value="<?php echo $instructor['instructor_id']; ?>"
                                        data-fname="<?php echo h($instructor['first_name']); ?>"
                                        data-lname="<?php echo h($instructor['last_name']); ?>"
                                        data-email="<?php echo h($instructor['email']); ?>"
                                        data-dept="<?php echo h($instructor['dept_code']); ?>">
                                    <?php echo h($instructor['first_name'] . ' ' . $instructor['last_name']); ?>
                                    <?php if ($instructor['dept_code']): ?> (<?php echo h($instructor['dept_code']); ?>)<?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-help">Select your instructor record if you're already registered in the system</small>
                    </div>
                    
                    <!-- Info display when existing instructor is selected -->
                    <div id="linked_instructor_info" class="linked-info" style="display: none;">
                        <p><strong>Name:</strong> <span id="linked_instructor_name"></span></p>
                        <p><strong>Department:</strong> <span id="linked_instructor_dept"></span></p>
                    </div>
                    
                    <!-- New instructor fields -->
                    <div id="new_faculty_fields">
                        <div class="form-grid">
                            <div class="form-row">
                                <label for="faculty_first_name">First Name <span class="required">*</span></label>
                                <input type="text" id="faculty_first_name" name="first_name" value="<?php echo h($_POST['first_name'] ?? ''); ?>" placeholder="Enter your first name">
                            </div>
                            <div class="form-row">
                                <label for="faculty_last_name">Last Name <span class="required">*</span></label>
                                <input type="text" id="faculty_last_name" name="last_name" value="<?php echo h($_POST['last_name'] ?? ''); ?>" placeholder="Enter your last name">
                            </div>
                        </div>
                        
                        <div class="form-row full-width">
                            <label for="dept_id">Department <span class="required">*</span></label>
                            <select id="dept_id" name="dept_id">
                                <option value="">Select your department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['dept_id']; ?>" <?php echo ($_POST['dept_id'] ?? '') == $dept['dept_id'] ? 'selected' : ''; ?>>
                                        <?php echo h($dept['dept_code'] . ' - ' . $dept['dept_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- OTHER ROLES SECTION (for roles that are not student/faculty) -->
                <div class="conditional-section" id="other_section">
                    <div class="section-divider">
                        <div class="section-title"><?php echo iconSvg('user', 'icon'); ?> Personal Information</div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="other_first_name">First Name <span class="required">*</span></label>
                            <input type="text" id="other_first_name" name="first_name" value="<?php echo h($_POST['first_name'] ?? ''); ?>" placeholder="Enter your first name">
                        </div>
                        <div class="form-row">
                            <label for="other_last_name">Last Name <span class="required">*</span></label>
                            <input type="text" id="other_last_name" name="last_name" value="<?php echo h($_POST['last_name'] ?? ''); ?>" placeholder="Enter your last name">
                        </div>
                    </div>
                </div>
                
                <!-- ACCOUNT CREDENTIALS (shown after role-specific fields) -->
                <div class="conditional-section" id="credentials_section">
                    <div class="section-divider">
                        <div class="section-title"><?php echo iconSvg('lock', 'icon'); ?> Account Credentials</div>
                    </div>
                    
                    <div class="form-row full-width">
                        <label for="email">Email Address <span class="required">*</span></label>
                        <input type="email" id="email" name="email" value="<?php echo h($_POST['email'] ?? ''); ?>" placeholder="Enter your email address" required>
                    </div>
                    
                    <div class="form-row full-width">
                        <label for="username">Username <span class="required">*</span></label>
                        <input type="text" id="username" name="username" value="<?php echo h($_POST['username'] ?? ''); ?>" placeholder="Choose a username" required>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-row">
                            <label for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password" placeholder="Create a password" required>
                        </div>
                        <div class="form-row">
                            <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                        </div>
                    </div>
                </div>
                
                <div class="signup-actions">
                    <button type="submit" class="btn primary" id="submitBtn" disabled>
                        <?php echo iconSvg('user', 'icon'); ?> Create Account
                    </button>
                </div>
                
                <div class="login-link">
                    Already have an account? <a href="<?php echo baseUrl(); ?>login.php">Sign in here</a>
                </div>
            </form>
            
            <div class="signup-footer">
                <p><small>&copy; <?php echo date('Y'); ?> <?php echo h(config()['app']['title']); ?></small></p>
            </div>
        </div>
    </div>

    <script src="<?php echo baseUrl(); ?>assets/js/signup.js?v=<?php echo time(); ?>"></script>
</body>
</html>
