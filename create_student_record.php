<?php
/**
 * Create Student Record Page
 * Allows users with student role to create their student record
 */

session_start();

// Include core files
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/template.php';
require_once __DIR__ . '/includes/auth.php';

// Require authentication and student role
requireLogin();
$user = getCurrentUser();

if (!$user || $user['role_name'] !== 'student') {
    renderError('Access Denied', 'Only users with student role can access this page.');
    exit;
}

// Check if user already has a student record
if ($user['student_id']) {
    redirect(baseUrl() . 'student_dashboard.php');
    exit;
}

$success = '';
$error = '';
$pdo = db()->pdo();

// Handle form submission
if (getRequestMethod() === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCsrfToken($token)) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $studentNo = trim($_POST['student_no'] ?? '');
        $programId = $_POST['program_id'] ?? '';
        $yearLevel = $_POST['year_level'] ?? '';
        
        if (empty($studentNo) || empty($programId) || empty($yearLevel)) {
            $error = 'Please fill in all required fields.';
        } else {
            try {
                // Check if student number already exists
                $stmt = $pdo->prepare('SELECT student_id FROM tblstudent WHERE student_no = ? AND deleted_at IS NULL');
                $stmt->execute([$studentNo]);
                if ($stmt->fetch()) {
                    $error = 'Student number already exists. Please use a different number.';
                } else {
                    // Create student record
                    $stmt = $pdo->prepare('
                        INSERT INTO tblstudent (student_no, first_name, last_name, email, year_level, program_id) 
                        VALUES (?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->execute([
                        $studentNo,
                        $user['first_name'],
                        $user['last_name'],
                        $user['email'],
                        $yearLevel,
                        $programId
                    ]);
                    
                    $studentId = $pdo->lastInsertId();
                    
                    // Link student record to user account
                    $stmt = $pdo->prepare('UPDATE tbluser SET student_id = ? WHERE user_id = ?');
                    $stmt->execute([$studentId, $user['user_id']]);
                    
                    $success = 'Student record created successfully! You can now access enrollment features.';
                    
                    // Redirect after 2 seconds
                    header('refresh:2;url=' . baseUrl() . 'student_dashboard.php');
                }
            } catch (Exception $e) {
                logError('Create student record error: ' . $e->getMessage());
                $error = 'Error creating student record. Please try again.';
            }
        }
    }
}

// Get available programs
$programs = [];
try {
    $stmt = $pdo->query('SELECT * FROM tblprogram WHERE deleted_at IS NULL ORDER BY program_name');
    $programs = $stmt->fetchAll();
} catch (Exception $e) {
    // Programs table might not exist
}

renderHeader('Create Student Record', true);
?>

<div class="create-student-container">
    <div class="page-header">
        <div class="page-title">
            <h1><?php echo iconSvg('student', 'icon lg'); ?> Create Student Record</h1>
            <p>Complete your student profile to access enrollment features</p>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?php echo iconSvg('check-circle', 'icon'); ?>
            <span><?php echo h($success); ?></span>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo iconSvg('exclamation', 'icon'); ?>
            <span><?php echo h($error); ?></span>
        </div>
    <?php endif; ?>
    
    <div class="form-card">
        <div class="card-header">
            <h3><?php echo iconSvg('user', 'icon'); ?> Student Information</h3>
        </div>
        <div class="card-body">
            <form method="post" class="student-form">
                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                
                <div class="form-row">
                    <label for="student_no">
                        Student Number
                        <span class="required">*</span>
                    </label>
                    <input type="text" 
                           id="student_no" 
                           name="student_no" 
                           value="<?php echo h($_POST['student_no'] ?? date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT)); ?>" 
                           placeholder="Enter your student number"
                           required>
                    <small class="field-help">Your unique student identification number</small>
                </div>
                
                <div class="form-row">
                    <label for="program_id">
                        Program
                        <span class="required">*</span>
                    </label>
                    <select id="program_id" name="program_id" required>
                        <option value="">Select your program</option>
                        <?php foreach ($programs as $program): ?>
                            <option value="<?php echo $program['program_id']; ?>" 
                                    <?php echo ($_POST['program_id'] ?? '') == $program['program_id'] ? 'selected' : ''; ?>>
                                <?php echo h($program['program_name'] . ' (' . $program['program_code'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <label for="year_level">
                        Year Level
                        <span class="required">*</span>
                    </label>
                    <select id="year_level" name="year_level" required>
                        <option value="">Select year level</option>
                        <option value="1" <?php echo ($_POST['year_level'] ?? '') == '1' ? 'selected' : ''; ?>>1st Year</option>
                        <option value="2" <?php echo ($_POST['year_level'] ?? '') == '2' ? 'selected' : ''; ?>>2nd Year</option>
                        <option value="3" <?php echo ($_POST['year_level'] ?? '') == '3' ? 'selected' : ''; ?>>3rd Year</option>
                        <option value="4" <?php echo ($_POST['year_level'] ?? '') == '4' ? 'selected' : ''; ?>>4th Year</option>
                        <option value="5" <?php echo ($_POST['year_level'] ?? '') == '5' ? 'selected' : ''; ?>>5th Year</option>
                    </select>
                </div>
                
                <div class="info-section">
                    <h4><?php echo iconSvg('info-cicle', 'icon'); ?> Account Information</h4>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Name</label>
                            <span><?php echo h($user['first_name'] . ' ' . $user['last_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <label>Email</label>
                            <span><?php echo h($user['email']); ?></span>
                        </div>
                    </div>
                    <small class="field-help">This information will be used for your student record</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn primary">
                        <?php echo iconSvg('save', 'icon'); ?>
                        Create Student Record
                    </button>
                    <a href="<?php echo baseUrl(); ?>" class="btn secondary">
                        <?php echo iconSvg('close', 'icon'); ?>
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.create-student-container {
    max-width: 600px;
    margin: 0 auto;
}

.form-card {
    background: var(--bento-surface);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius-lg);
    box-shadow: var(--bento-shadow);
    overflow: hidden;
    margin-top: 2rem;
}

.card-header {
    padding: 1.5rem;
    background: var(--bento-bg);
    border-bottom: 1px solid var(--bento-border);
}

.card-header h3 {
    margin: 0;
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--bento-text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.card-body {
    padding: 2rem;
}

.student-form .form-row {
    margin-bottom: 1.5rem;
}

.student-form label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--bento-text-primary);
    font-size: 0.875rem;
}

.student-form input,
.student-form select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius);
    font-size: 0.875rem;
    transition: all 0.2s ease;
    background: var(--bento-surface);
    color: var(--bento-text-primary);
    box-sizing: border-box;
}

.student-form input:focus,
.student-form select:focus {
    outline: none;
    border-color: var(--bento-primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.info-section {
    background: var(--bento-bg);
    border: 1px solid var(--bento-border);
    border-radius: var(--bento-radius);
    padding: 1.5rem;
    margin: 1.5rem 0;
}

.info-section h4 {
    margin: 0 0 1rem 0;
    font-size: 1rem;
    font-weight: 600;
    color: var(--bento-text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 1rem;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-item label {
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--bento-text-secondary);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0;
}

.info-item span {
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--bento-text-primary);
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
}

.form-actions .btn {
    flex: 1;
    padding: 0.75rem 1.5rem;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: var(--bento-radius);
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    text-decoration: none;
}

.form-actions .btn.primary {
    background: var(--bento-primary);
    color: white;
}

.form-actions .btn.primary:hover {
    background: var(--bento-primary-hover);
    transform: translateY(-1px);
    box-shadow: var(--bento-shadow-md);
}

.form-actions .btn.secondary {
    background: var(--bento-bg);
    color: var(--bento-text-primary);
    border: 1px solid var(--bento-border);
}

.form-actions .btn.secondary:hover {
    background: var(--bento-border);
}

@media (max-width: 480px) {
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<?php renderFooter(); ?>