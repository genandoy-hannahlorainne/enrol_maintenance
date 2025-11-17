<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

// Get program and year level from query parameters
$programId = $_GET['program_id'] ?? null;
$yearLevel = $_GET['year_level'] ?? null;
$programName = 'All Programs';
$students = [];

// If we have program_id and year_level, fetch the students
if ($programId && $yearLevel) {
    try {
        $pdo = db()->pdo();
        
        // Get program name
        $stmt = $pdo->prepare("SELECT program_name, program_code FROM tblprogram WHERE program_id = ?");
        $stmt->execute([$programId]);
        $program = $stmt->fetch(PDO::FETCH_ASSOC);
        $programName = $program ? ($program['program_name'] . ' (' . $program['program_code'] . ')') : 'Unknown Program';
        
        // Get enrolled students for this program and year level with their enrollment status
        $sql = "SELECT 
                    s.student_id, s.student_no, s.first_name, s.last_name, 
                    p.program_code, p.program_name, 
                    e.enrollment_id,
                    e.is_irregular,
                    e.date_enrolled AS enrollment_date,
                    sec.section_code,
                    t.term_code,
                    GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ', ') AS enrolled_courses
                FROM tblstudent s
                INNER JOIN tblenrollment e ON s.student_id = e.student_id
                INNER JOIN tblsection sec ON e.section_id = sec.section_id
                INNER JOIN tblterm t ON sec.term_id = t.term_id
                INNER JOIN tblcourse c ON sec.course_id = c.course_id
                LEFT JOIN tblprogram p ON s.program_id = p.program_id
                WHERE s.program_id = ? 
                AND s.year_level = ? 
                AND s.deleted_at IS NULL
                AND e.deleted_at IS NULL
                GROUP BY s.student_id, e.enrollment_id
                ORDER BY s.last_name, s.first_name, e.date_enrolled DESC";
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$programId, $yearLevel]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Error fetching student data: " . $e->getMessage());
    }
}

// Set page title
$pageTitle = 'Student List - ' . $programName . ' - Year ' . $yearLevel;

// Include header
include __DIR__ . '/header.php';
?>

<div class="main-container">
    <div class="student-list">
        <div class="student-list-header">
            <div class="student-list-summary">
                <h3>Student List - <?php echo htmlspecialchars($programName); ?> - Year <?php echo htmlspecialchars($yearLevel); ?></h3>
                <div class="summary-stats">
                    <span class="stat"><i class="fas fa-users"></i> Total: <strong id="total-count"><?php echo count($students); ?></strong></span>
                    <span class="stat"><i class="fas fa-check-circle"></i> Regular: <strong id="regular-count">0</strong></span>
                    <span class="stat"><i class="fas fa-exclamation-circle"></i> Irregular: <strong id="irregular-count">0</strong></span>
                </div>
            </div>
            
            <div class="student-list-controls">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="student-search" placeholder="Search students...">
                </div>
                <div class="filter-group">
                    <select id="status-filter">
                        <option value="all">All Status</option>
                        <option value="regular">Regular</option>
                        <option value="irregular">Irregular</option>
                    </select>
                </div>
                <a href="javascript:window.close()" class="action-btn">
                    <i class="fas fa-times"></i> Close
                </a>
            </div>
        </div>

        <?php if (!empty($students)): ?>
            <div class="table-container">
                <table class="grid">
                    <thead>
                        <tr>
                            <th>Student No</th>
                            <th>Student Name</th>
                            <th>Program</th>
                            <th>Year Level</th>
                            <th>Enrollment Type</th>
                            <th>Section</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): 
                            $fullName = htmlspecialchars($student['first_name'] . ' ' . $student['last_name']);
                            $initials = strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1));
                            $statusClass = $student['is_irregular'] ? 'irregular' : 'regular';
                            $statusText = $student['is_irregular'] ? 'Irregular' : 'Regular';
                            $enrollmentDate = !empty($student['enrollment_date']) ? date('M d, Y', strtotime($student['enrollment_date'])) : 'N/A';
                        ?>
                            <tr>
                                <td title="<?php echo htmlspecialchars($student['student_no']); ?>">
                                    <?php echo htmlspecialchars($student['student_no']); ?>
                                </td>
                                <td title="<?php echo $fullName; ?>">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div class="initials-avatar"><?php echo $initials; ?></div>
                                        <div>
                                            <div><?php echo $fullName; ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($student['email'] ?? ''); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($student['program_code']); ?></td>
                                <td>Year <?php echo htmlspecialchars($student['year_level']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $statusClass; ?>">
                                        <?php echo $statusText; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($student['section_code'] ?? 'N/A'); ?></td>
                                <td><?php echo $enrollmentDate; ?></td>
                                <td class="actions">
                                    <a href="?table=tblstudent&action=edit&id=<?php echo $student['student_id']; ?>" class="button" title="Edit" target="_blank">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?table=tblstudent&action=view&id=<?php echo $student['student_id']; ?>" class="button" title="View" target="_blank">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="student-list-footer">
                <div class="showing-count">
                    Showing <strong><?php echo count($students); ?></strong> students
                </div>
                <div class="last-updated">
                    <i class="far fa-clock"></i> Last updated: <?php echo date('M j, Y g:i A'); ?>
                </div>
            </div>
        <?php else: ?>
            <div class="no-students">
                <i class="fas fa-user-graduate"></i>
                <p>No students found for the selected program and year level.</p>
                <p class="mt-2">
                    <a href="javascript:window.close()" class="action-btn">
                        <i class="fas fa-times"></i> Close
                    </a>
                </p>
            </div>
        <?php endif; ?>
    </div><!-- /.student-list -->
</div><!-- /.main-container -->

<?php include __DIR__ . '/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update the regular/irregular counts
    const regularCount = document.querySelectorAll('.status-badge.regular').length;
    const irregularCount = document.querySelectorAll('.status-badge.irregular').length;
    
    document.getElementById('regular-count').textContent = regularCount;
    document.getElementById('irregular-count').textContent = irregularCount;
    
    // Handle search functionality
    const searchInput = document.getElementById('student-search');
    if (searchInput) {
        searchInput.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('.grid tbody tr');
            let visibleCount = 0;
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Update the total count
            document.getElementById('total-count').textContent = visibleCount;
        });
    }
    
    // Handle status filter
    const statusFilter = document.getElementById('status-filter');
    if (statusFilter) {
        statusFilter.addEventListener('change', function() {
            const status = this.value;
            const rows = document.querySelectorAll('.grid tbody tr');
            let visibleCount = 0;
            let regularCount = 0;
            let irregularCount = 0;
            
            rows.forEach(row => {
                const statusBadge = row.querySelector('.status-badge');
                if (!statusBadge) return;
                
                const rowStatus = statusBadge.classList.contains('irregular') ? 'irregular' : 'regular';
                const isVisible = status === 'all' || rowStatus === status;
                
                if (isVisible) {
                    row.style.display = '';
                    visibleCount++;
                    
                    // Update counts
                    if (rowStatus === 'regular') regularCount++;
                    else irregularCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Update the counts
            document.getElementById('total-count').textContent = visibleCount;
            document.getElementById('regular-count').textContent = regularCount;
            document.getElementById('irregular-count').textContent = irregularCount;
        });
    }
});
</script>
