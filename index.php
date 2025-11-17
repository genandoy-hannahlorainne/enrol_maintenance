<?php
// Start output buffering to prevent any accidental output
ob_start();

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

// Function to check if the request is an AJAX request
if (!function_exists('is_ajax')) {
    function is_ajax() {
        // Check for X-Requested-With header (jQuery/AJAX)
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                 strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        
        // Also check for Accept header that includes 'application/json'
        $acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
        $wantsJson = strpos($acceptHeader, 'application/json') !== false;
        
        return $isAjax || $wantsJson;
    }
}

// Handle get_students_by_program action first, before any other output
if (isset($_GET['table']) && $_GET['table'] === 'tblstudent' && 
    isset($_GET['action']) && $_GET['action'] === 'get_students_by_program' && 
    isset($_GET['program_id']) && isset($_GET['year_level'])) {
    
    // Clear all output buffers and turn off output buffering
    while (ob_get_level()) ob_end_clean();
    
    // Set error reporting
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    
    // Force JSON response headers
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    
    // Function to send JSON response and exit
    $sendJsonResponse = function($data, $statusCode = 200) {
        http_response_code($statusCode);
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    };
    
    // Set default response
    $response = [
        'success' => false,
        'message' => 'An error occurred',
        'students' => [],
        'count' => 0,
        'program_id' => $_GET['program_id'] ?? null,
        'year_level' => $_GET['year_level'] ?? null
    ];
    
    try {
        // Get the program ID and year level from the request
        $programId = (int)$_GET['program_id'];
        $yearLevel = (int)$_GET['year_level'];
        
        // Include required files
        require_once __DIR__ . '/db.php';
        require_once __DIR__ . '/config.php';
        
        // Create database connection
        $config = config();
        $db = new Database($config['db']);
        $pdo = $db->pdo();
    
        // Query to get students with all required fields
        $sql = "SELECT 
                    s.student_id,
                    s.student_no,
                    s.first_name,
                    s.middle_initial,
                    s.last_name,
                    s.year_level,
                    s.email,
                    s.gender,
                    s.birthdate,
                    p.program_code,
                    p.program_id,
                    COALESCE(MAX(CASE WHEN e.is_irregular = 1 THEN 1 ELSE 0 END), 0) AS has_irregular,
                    GROUP_CONCAT(DISTINCT sec.section_code) as section_codes
                FROM tblstudent s
                LEFT JOIN tblprogram p ON s.program_id = p.program_id
                LEFT JOIN tblenrollment e ON s.student_id = e.student_id
                LEFT JOIN tblsection sec ON e.section_id = sec.section_id
                WHERE s.program_id = :program_id 
                AND s.year_level = :year_level
                AND s.deleted_at IS NULL
                GROUP BY s.student_id";
        
        // Prepare and execute the query with error handling
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([
            ':program_id' => $programId,
            ':year_level' => $yearLevel
        ]);
        
        if (!$success) {
            $error = $stmt->errorInfo();
            throw new Exception("Database error: " . ($error[2] ?? 'Unknown error'));
        }
        
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $students = [];
        
        // Format the students array to match frontend expectations
        foreach ($rows as $row) {
            $sectionCodes = [];
            if (!empty($row['section_codes'])) {
                $sectionCodes = array_values(array_filter(array_map('trim', explode(',', $row['section_codes']))));
            }
            $isIrregular = !empty($row['has_irregular']);
            $students[] = [
                'student_id' => $row['student_id'],
                'student_no' => $row['student_no'],
                'first_name' => $row['first_name'],
                'middle_initial' => $row['middle_initial'] ?? '',
                'last_name' => $row['last_name'],
                'email' => $row['email'] ?? '',
                'gender' => $row['gender'] ?? '',
                'birthdate' => $row['birthdate'] ?? null,
                'program_id' => $row['program_id'] ?? null,
                'program_code' => $row['program_code'] ?? '',
                'year_level' => $row['year_level'],
                'section_code' => $sectionCodes[0] ?? null,
                'sections' => $sectionCodes,
                'is_irregular' => $isIrregular,
                'enrollment_type' => $isIrregular ? 'Irregular' : 'Regular'
            ];
        }
        
        // Prepare success response
        $response = [
            'success' => true,
            'students' => $students,
            'count' => count($students),
            'message' => 'Students retrieved successfully',
            'program_id' => $programId,
            'year_level' => $yearLevel
        ];
        
        // Send the response
        $sendJsonResponse($response);
    } catch (Exception $e) {
        // Log the error
        error_log('Error in get_students_by_program: ' . $e->getMessage());
        
        // Prepare error response
        $response = [
            'success' => false,
            'error' => $e->getMessage(),
            'message' => 'Failed to retrieve students',
            'students' => [],
            'count' => 0,
            'program_id' => $programId ?? null,
            'year_level' => $yearLevel ?? null
        ];
        
        // Send the error response
        $sendJsonResponse($response, 500);
    }
    exit;
}

$cfg = config();
$database = db();

$table = $_GET['table'] ?? '';
$action = $_GET['action'] ?? '';

// Discover tables and map to names
$tables = array_map(function($row) {
	return $row[0];
}, $database->listTables());

// Only allow tables in schema; if none selected, stay on landing
if ($table !== '' && !in_array($table, $tables, true)) {
	$table = '';
}

$columns = $table ? $database->getColumns($table) : [];
$primaryKey = $table ? $database->getPrimaryKey($table) : null;
$foreignKeys = $table ? $database->getForeignKeys($table) : [];

function render_header(string $title, bool $showSidebar = true): void {
	$cfg = config();
	echo '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
	echo '<title>' . h($cfg['app']['title']) . ' - ' . h($title) . '</title>';
	echo '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">';
	echo '<link rel="stylesheet" href="styles.css?v=' . time() . '">';
	echo '</head><body>';
	echo '<header class="topbar"><div class="topbar-inner">'
		. '<div class="brand">' . h($cfg['app']['title']) . '</div>'
		. '<div class="top-actions"></div>'
		. '</div></header>';
	
	if ($showSidebar) {
		echo '<div class="layout">';
		echo '<aside class="sidebar" id="sidebar">';
		echo '<div class="sidebar-header">';
		echo '<div class="sidebar-title">Data Tables</div>';
		echo '<button class="sidebar-toggle" id="sidebarToggle">';
		echo '<span class="toggle-icon">&#9776;</span>';
		echo '</button>';
		echo '</div>';
		echo '<nav class="sidebar-nav"><ul>';
		$tables = array_map(function($row){ return $row[0]; }, db()->listTables());
		$base = base_url();
		foreach ($tables as $tbl) {
			$active = (($_GET['table'] ?? '') === $tbl) ? ' class="active"' : '';
			$label = humanize_table($tbl);
			echo '<li' . $active . '><a href="' . h($base . '?table=' . urlencode($tbl)) . '">' . h($label) . '</a></li>';
		}
		echo '</ul></nav>';
		echo '</aside>';
		echo '<main class="content" id="mainContent">';
	} else {
		echo '<div class="main-layout">';
		echo '<main class="main-content">';
	}
}

function render_footer(): void {
	echo '</main></div><footer class="footer"><div class="container"><small>&copy; ' . date('Y') . ' Enrollment Maintenance</small></div></footer>';
	echo '<script src="app.js"></script>';
	echo '<script>
		// Sidebar toggle functionality
		document.addEventListener("DOMContentLoaded", function() {
			// Create modal open/close
			const openCreate = document.getElementById("openCreateModal");
			const createModal = document.getElementById("createModal");
			const closeX = document.getElementById("createModalClose");
			const closeBtn = document.getElementById("createModalCloseBtn");
			if (openCreate && createModal) {
				openCreate.addEventListener("click", function(e){ e.preventDefault(); createModal.classList.add("show"); });
			}
			[closeX, closeBtn].forEach(function(el){ if (el) el.addEventListener("click", function(){ createModal.classList.remove("show"); }); });
			window.addEventListener("keydown", function(e){ if (e.key === "Escape" && createModal) { createModal.classList.remove("show"); } });

			const sidebar = document.getElementById("sidebar");
			const toggleBtn = document.getElementById("sidebarToggle");
			const mainContent = document.getElementById("mainContent");
			
			if (sidebar && toggleBtn && mainContent) {
				const isMobile = window.innerWidth <= 768;
				
				if (isMobile) {
					// Mobile behavior: slide in/out
					toggleBtn.addEventListener("click", function() {
						sidebar.classList.toggle("open");
					});
					
					// Close sidebar when clicking outside
					document.addEventListener("click", function(e) {
						if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
							sidebar.classList.remove("open");
						}
					});
				} else {
					// Desktop behavior: collapse/expand
					const layout = document.querySelector(".layout");
					const isCollapsed = localStorage.getItem("sidebarCollapsed") === "true";
					if (isCollapsed) {
						sidebar.classList.add("collapsed");
						if (layout) layout.classList.add("sidebar-collapsed");
					}
					
					toggleBtn.addEventListener("click", function() {
						sidebar.classList.toggle("collapsed");
						if (layout) layout.classList.toggle("sidebar-collapsed");
						
						// Save state to localStorage
						const isNowCollapsed = sidebar.classList.contains("collapsed");
						localStorage.setItem("sidebarCollapsed", isNowCollapsed.toString());
					});
				}
				
				// Handle window resize
				window.addEventListener("resize", function() {
					const isNowMobile = window.innerWidth <= 768;
					if (isNowMobile !== isMobile) {
						location.reload(); // Reload to reinitialize behavior
					}
				});
			}
		});
	</script>';
	echo '</body></html>';
}

if (!function_exists('fetch_program_year_students')) {
	/**
	 * Fetch student masterlist data for a given program and year level.
	 */
	function fetch_program_year_students(PDO $pdo, int $programId, $yearLevel, string $search = ''): array {
		$sql = "SELECT 
					s.student_id,
					s.student_no,
					s.first_name,
					s.middle_initial,
					s.last_name,
					s.email,
					s.year_level,
					p.program_code,
					COALESCE(MAX(CASE WHEN e.is_irregular = 1 THEN 1 ELSE 0 END), 0) AS is_irregular,
					GROUP_CONCAT(DISTINCT sec.section_code ORDER BY sec.section_code SEPARATOR ', ') AS section_codes,
					GROUP_CONCAT(DISTINCT t.term_code ORDER BY t.term_code SEPARATOR ', ') AS term_codes,
					MIN(e.date_enrolled) AS first_enrolled_at,
					MAX(e.date_enrolled) AS last_enrolled_at
				FROM tblenrollment e
				INNER JOIN tblstudent s ON e.student_id = s.student_id
				INNER JOIN tblprogram p ON s.program_id = p.program_id
				LEFT JOIN tblsection sec ON e.section_id = sec.section_id
				LEFT JOIN tblterm t ON sec.term_id = t.term_id
				WHERE s.program_id = :program_id
				  AND s.year_level = :year_level
				  AND s.deleted_at IS NULL
				  AND e.deleted_at IS NULL";
		
		$params = [
			':program_id' => $programId,
			':year_level' => $yearLevel
		];
		
		if ($search !== '') {
			$sql .= " AND (s.student_no LIKE :search OR s.first_name LIKE :search OR s.last_name LIKE :search)";
			$params[':search'] = '%' . $search . '%';
		}
		
		$sql .= " GROUP BY s.student_id
				  ORDER BY s.last_name, s.first_name";
		
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
		
		foreach ($rows as &$row) {
			$row['is_irregular'] = (int)$row['is_irregular'] === 1;
		}
		unset($row);
		
		return $rows;
	}
}

// Landing page (no table selected)
if ($table === '') {
	render_header('Welcome', false);
	if (empty($tables)) {
		echo '<p>No tables in database.</p>';
	} else {
		echo '<section class="hero">'
			. '<h2>Welcome</h2>'
			. '<p>Choose a dataset to manage:</p>'
			. '</section>';
		
		echo '<div class="table-grid">';
		$base = base_url();
		foreach ($tables as $tbl) {
			$label = humanize_table($tbl);
			echo '<div class="table-card">'
				. '<a href="' . h($base . '?table=' . urlencode($tbl)) . '">'
				. '<h3>' . h($label) . '</h3>'
				. '<p>' . h($tbl) . '</p>'
				. '</a>'
				. '</div>';
		}
		echo '</div>';
	}
	render_footer();
	exit;
}

if ($action === 'export_csv') {
	// CSV export of filtered results
	$pageSize = 100000; // export all filtered
	$showDeletedOnly = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
	$view = $_GET['view'] ?? ''; // Check if it's regular or irregular view
	
	// Get filter parameters for student table
	$filters = [];
	if ($table === 'tblstudent') {
		$programFilter = $_GET['program_filter'] ?? '';
		$yearLevelFilter = $_GET['year_level_filter'] ?? '';
		
		if ($programFilter !== '') {
			$filters['program_id'] = $programFilter;
		}
		if ($yearLevelFilter !== '') {
			$filters['year_level'] = $yearLevelFilter;
		}
	}
	
	// Special handling for enrollment views
	if ($table === 'tblenrollment' && $view === 'summary') {
		// Fetch detailed student data grouped by program and year level
		$pdo = db()->pdo();
		$prog = trim((string)($_GET['program_id'] ?? ''));
		$year = trim((string)($_GET['year_level'] ?? ''));
		$params = [];
		
		$sql = 'SELECT e.student_id, st.student_no, st.first_name, st.last_name, '
			 . 'p.program_code, st.year_level, t.term_code, '
			 . 'e.is_irregular, e.irregular_courses, '
			 . 'GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ", ") AS courses_from_sections '
			 . 'FROM tblenrollment e '
			 . 'JOIN tblstudent st ON e.student_id = st.student_id '
			 . 'JOIN tblprogram p ON st.program_id = p.program_id '
			 . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
			 . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
			 . 'LEFT JOIN tblcourse c ON sec.course_id = c.course_id '
			 . 'WHERE e.deleted_at IS NULL AND st.deleted_at IS NULL AND p.deleted_at IS NULL ';
		
		// Add filters if provided
		if ($prog !== '') {
			$sql .= 'AND st.program_id = ? ';
			$params[] = $prog;
		}
		if ($year !== '') {
			$sql .= 'AND st.year_level = ? ';
			$params[] = $year;
		}
		
		$sql .= 'GROUP BY e.student_id, st.student_no, st.first_name, st.last_name, p.program_code, st.year_level, t.term_code, e.is_irregular, e.irregular_courses '
			 . 'ORDER BY p.program_code, st.year_level, st.last_name, st.first_name';
		
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();
		$total = count($rows);
	} elseif ($table === 'tblenrollment' && $view === 'regular') {
		$q = trim((string)($_GET['q'] ?? ''));
		$prog = trim((string)($_GET['program_id'] ?? ''));
		$year = trim((string)($_GET['year_level'] ?? ''));
		$pdo = db()->pdo();
		$params = [];
		
		if ($showDeletedOnly) {
			$whereParts = ['e.deleted_at IS NOT NULL','(e.is_irregular = 0 OR e.is_irregular IS NULL)'];
		} else {
			$whereParts = ['e.deleted_at IS NULL','sec.deleted_at IS NULL','st.deleted_at IS NULL','(e.is_irregular = 0 OR e.is_irregular IS NULL)'];
		}
		if ($q !== '') {
			$whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
			array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
		}
		if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
		if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
		$where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';
		
		$sql = 'SELECT MIN(e.enrollment_id) AS enrollment_id, e.student_id, MIN(e.deleted_at) AS deleted_at, st.student_no, st.first_name, st.last_name, sec.term_id, t.term_code, '
			 . 'p.program_code, st.year_level, COUNT(DISTINCT e.enrollment_id) AS section_count '
			 . 'FROM tblenrollment e '
			 . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
			 . 'LEFT JOIN tblstudent st ON e.student_id = st.student_id '
			 . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
			 . 'LEFT JOIN tblprogram p ON st.program_id = p.program_id '
			 . $where
			 . ' GROUP BY e.student_id, sec.term_id, st.student_no, st.first_name, st.last_name, p.program_code, st.year_level, t.term_code '
			 . ' ORDER BY st.last_name, st.first_name, t.term_code';
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();
		$total = count($rows);
	} elseif ($table === 'tblenrollment' && $view === 'irregular') {
		$q = trim((string)($_GET['q'] ?? ''));
		$prog = trim((string)($_GET['program_id'] ?? ''));
		$year = trim((string)($_GET['year_level'] ?? ''));
		$pdo = db()->pdo();
		$params = [];
		
		if ($showDeletedOnly) {
			$whereParts = ['e.deleted_at IS NOT NULL','e.is_irregular = 1'];
		} else {
			$whereParts = ['e.deleted_at IS NULL','e.is_irregular = 1'];
		}
		if ($q !== '') {
			$whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
			array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
		}
		if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
		if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
		$where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';
		
		$sql = 'SELECT e.enrollment_id, e.student_id, e.deleted_at, st.student_no, st.first_name, st.last_name, '
			 . 'sec.term_id, t.term_code, p.program_code, st.year_level, '
			 . 'e.irregular_courses, '
			 . 'GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ", ") AS courses_from_sections '
			 . 'FROM tblenrollment e '
			 . 'LEFT JOIN tblstudent st ON e.student_id = st.student_id '
			 . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
			 . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
			 . 'LEFT JOIN tblcourse c ON sec.course_id = c.course_id '
			 . 'LEFT JOIN tblprogram p ON st.program_id = p.program_id '
			 . $where
			 . ' GROUP BY e.enrollment_id '
			 . ' ORDER BY st.last_name, st.first_name, e.enrollment_id';
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();
		$total = count($rows);
	} else {
		list($rows, $total) = list_rows($table, $columns, $primaryKey, $pageSize, 0, $_GET['q'] ?? '', $showDeletedOnly, $filters);
	}
	$tableName = ucfirst(str_replace('tbl', '', $table));
	
	// Create descriptive filename: TableName_TotalRecords_Date_Time.csv
	$filename = $tableName . '_Report_' . $total . '_records_' . date('Y-m-d_H-i-s') . '.csv';
	
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename=' . $filename);
	$out = fopen('php://output', 'w');
	
	// Add university header with better formatting
	fputcsv($out, ['POLYTECHNIC UNIVERSITY OF THE PHILIPPINES - TAGUIG CAMPUS']);
	fputcsv($out, [strtoupper($tableName) . ' REPORT']);
	fputcsv($out, ['Total Records:', $total]);
	fputcsv($out, ['Date:', date('m/d/Y H:i')]);
	fputcsv($out, []); // Empty row for spacing
	
	// Custom column headers for enrollment views
	if ($table === 'tblenrollment' && $view === 'summary') {
		// Detailed student list: Student No, Student Name, Program, Year Level, Term, Enrollment Type, Courses
		fputcsv($out, ['Student No', 'Student Name', 'Program', 'Year Level', 'Term', 'Enrollment Type', 'Courses Enrolled']);
		foreach ($rows as $r) {
			$studName = trim((string)($r['last_name'] ?? '') . ', ' . (string)($r['first_name'] ?? ''));
			$isIrregular = !empty($r['is_irregular']) && $r['is_irregular'] == 1;
			$enrollmentType = $isIrregular ? 'Irregular' : 'Regular';
			
			// Get courses
			if ($isIrregular && !empty($r['irregular_courses'])) {
				$courseIds = explode(',', (string)$r['irregular_courses']);
				$pdo = db()->pdo();
				$placeholders = implode(',', array_fill(0, count($courseIds), '?'));
				$courseStmt = $pdo->prepare("SELECT course_code FROM tblcourse WHERE course_id IN ($placeholders)");
				$courseStmt->execute($courseIds);
				$courseCodes = $courseStmt->fetchAll(PDO::FETCH_COLUMN);
				$courses = implode(', ', $courseCodes);
			} else {
				$courses = (string)($r['courses_from_sections'] ?? '');
			}
			
			fputcsv($out, [
				$r['student_no'] ?? '',
				$studName,
				$r['program_code'] ?? '',
				$r['year_level'] ?? '',
				$r['term_code'] ?? '',
				$enrollmentType,
				$courses
			]);
		}
	} elseif ($table === 'tblenrollment' && $view === 'regular') {
		// Regular enrollments: Student No, Student Name, Program, Year Level, Term
		fputcsv($out, ['Student No', 'Student Name', 'Program', 'Year Level', 'Term']);
		foreach ($rows as $r) {
			$studName = trim((string)($r['last_name'] ?? '') . ', ' . (string)($r['first_name'] ?? ''));
			fputcsv($out, [
				$r['student_no'] ?? '',
				$studName,
				$r['program_code'] ?? '',
				$r['year_level'] ?? '',
				$r['term_code'] ?? ''
			]);
		}
	} elseif ($table === 'tblenrollment' && $view === 'irregular') {
		// Irregular enrollments: Student No, Student Name, Program, Year Level, Term, Courses Enrolled
		fputcsv($out, ['Student No', 'Student Name', 'Program', 'Year Level', 'Term', 'Courses Enrolled']);
		foreach ($rows as $r) {
			$studName = trim((string)($r['last_name'] ?? '') . ', ' . (string)($r['first_name'] ?? ''));
			// Get courses from irregular_courses field
			$irregularCourseIds = (string)($r['irregular_courses'] ?? '');
			if ($irregularCourseIds !== '') {
				$courseIds = explode(',', $irregularCourseIds);
				$pdo = db()->pdo();
				$placeholders = implode(',', array_fill(0, count($courseIds), '?'));
				$courseStmt = $pdo->prepare("SELECT course_code FROM tblcourse WHERE course_id IN ($placeholders)");
				$courseStmt->execute($courseIds);
				$courseCodes = $courseStmt->fetchAll(PDO::FETCH_COLUMN);
				$courses = implode(', ', $courseCodes);
			} else {
				$courses = (string)($r['courses_from_sections'] ?? '');
			}
			fputcsv($out, [
				$r['student_no'] ?? '',
				$studName,
				$r['program_code'] ?? '',
				$r['year_level'] ?? '',
				$r['term_code'] ?? '',
				$courses
			]);
		}
	} else {
		// Default behavior for other tables
		$visibleColumns = array_filter($columns, fn($c) => $c['Field'] !== 'deleted_at' && $c['Field'] !== 'is_deleted');
		$headerRow = [];
		foreach ($visibleColumns as $c) {
			$header = $c['Field'];
			// Transform column names to be more readable
			$header = str_replace('_', ' ', $header); // Replace underscores with spaces
			$header = ucwords($header); // Capitalize each word
			$headerRow[] = $header;
		}
		fputcsv($out, $headerRow);
		
		// Add data rows with proper formatting
		foreach ($rows as $r) { 
			$rowData = [];
			foreach ($visibleColumns as $c) {
				$value = $r[$c['Field']] ?? '';
				// Format dates nicely if the field contains a date
				if (strpos($c['Field'], 'date') !== false && $value && $value !== '0000-00-00' && $value !== '0000-00-00 00:00:00') {
					$timestamp = strtotime($value);
					if ($timestamp !== false) {
						$value = date('M d, Y', $timestamp);
					}
				}
				$rowData[] = $value;
			}
			fputcsv($out, $rowData);
		}
	}
	
	fclose($out);
	exit;
}


if ($action === 'export_pdf') {
	$tableName = ucfirst(str_replace('tbl', '', $table));
	$showDeletedOnly = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
	$view = $_GET['view'] ?? '';
	
	// Special handling for enrollment views
	if ($table === 'tblenrollment' && $view === 'summary') {
		// Fetch detailed student data grouped by program and year level
		$pdo = db()->pdo();
		$prog = trim((string)($_GET['program_id'] ?? ''));
		$year = trim((string)($_GET['year_level'] ?? ''));
		$params = [];
		
		$sql = 'SELECT e.student_id, st.student_no, st.first_name, st.last_name, '
			 . 'p.program_code, st.year_level, t.term_code, '
			 . 'e.is_irregular, e.irregular_courses, '
			 . 'GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ", ") AS courses_from_sections '
			 . 'FROM tblenrollment e '
			 . 'JOIN tblstudent st ON e.student_id = st.student_id '
			 . 'JOIN tblprogram p ON st.program_id = p.program_id '
			 . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
			 . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
			 . 'LEFT JOIN tblcourse c ON sec.course_id = c.course_id '
			 . 'WHERE e.deleted_at IS NULL AND st.deleted_at IS NULL AND p.deleted_at IS NULL ';
		
		// Add filters if provided
		if ($prog !== '') {
			$sql .= 'AND st.program_id = ? ';
			$params[] = $prog;
		}
		if ($year !== '') {
			$sql .= 'AND st.year_level = ? ';
			$params[] = $year;
		}
		
		$sql .= 'GROUP BY e.student_id, st.student_no, st.first_name, st.last_name, p.program_code, st.year_level, t.term_code, e.is_irregular, e.irregular_courses '
			 . 'ORDER BY p.program_code, st.year_level, st.last_name, st.first_name';
		
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();
		$total = count($rows);
	} elseif ($table === 'tblenrollment' && $view === 'regular') {
		$q = trim((string)($_GET['q'] ?? ''));
		$prog = trim((string)($_GET['program_id'] ?? ''));
		$year = trim((string)($_GET['year_level'] ?? ''));
		$pdo = db()->pdo();
		$params = [];
		
		if ($showDeletedOnly) {
			$whereParts = ['e.deleted_at IS NOT NULL','(e.is_irregular = 0 OR e.is_irregular IS NULL)'];
		} else {
			$whereParts = ['e.deleted_at IS NULL','sec.deleted_at IS NULL','st.deleted_at IS NULL','(e.is_irregular = 0 OR e.is_irregular IS NULL)'];
		}
		if ($q !== '') {
			$whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
			array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
		}
		if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
		if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
		$where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';
		
		$sql = 'SELECT MIN(e.enrollment_id) AS enrollment_id, e.student_id, MIN(e.deleted_at) AS deleted_at, st.student_no, st.first_name, st.last_name, sec.term_id, t.term_code, '
			 . 'p.program_code, st.year_level, COUNT(DISTINCT e.enrollment_id) AS section_count '
			 . 'FROM tblenrollment e '
			 . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
			 . 'LEFT JOIN tblstudent st ON e.student_id = st.student_id '
			 . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
			 . 'LEFT JOIN tblprogram p ON st.program_id = p.program_id '
			 . $where
			 . ' GROUP BY e.student_id, sec.term_id, st.student_no, st.first_name, st.last_name, p.program_code, st.year_level, t.term_code '
			 . ' ORDER BY st.last_name, st.first_name, t.term_code';
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();
		$total = count($rows);
	} elseif ($table === 'tblenrollment' && $view === 'irregular') {
		$q = trim((string)($_GET['q'] ?? ''));
		$prog = trim((string)($_GET['program_id'] ?? ''));
		$year = trim((string)($_GET['year_level'] ?? ''));
		$pdo = db()->pdo();
		$params = [];
		
		if ($showDeletedOnly) {
			$whereParts = ['e.deleted_at IS NOT NULL','e.is_irregular = 1'];
		} else {
			$whereParts = ['e.deleted_at IS NULL','e.is_irregular = 1'];
		}
		if ($q !== '') {
			$whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
			array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
		}
		if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
		if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
		$where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';
		
		$sql = 'SELECT e.enrollment_id, e.student_id, e.deleted_at, st.student_no, st.first_name, st.last_name, '
			 . 'sec.term_id, t.term_code, p.program_code, st.year_level, '
			 . 'e.irregular_courses, '
			 . 'GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ", ") AS courses_from_sections '
			 . 'FROM tblenrollment e '
			 . 'LEFT JOIN tblstudent st ON e.student_id = st.student_id '
			 . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
			 . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
			 . 'LEFT JOIN tblcourse c ON sec.course_id = c.course_id '
			 . 'LEFT JOIN tblprogram p ON st.program_id = p.program_id '
			 . $where
			 . ' GROUP BY e.enrollment_id '
			 . ' ORDER BY st.last_name, st.first_name, e.enrollment_id';
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();
		$total = count($rows);
	} else {
		list($rows, $total) = list_rows($table, $columns, $primaryKey, 100000, 0, $_GET['q'] ?? '', $showDeletedOnly);
	}
	?>
	<!DOCTYPE html>
	<html>
	<head>
		<meta charset="UTF-8">
		<title><?php echo $tableName; ?> Report</title>
		<style>
			body {
				font-family: 'Times New Roman', Times, serif; /* More formal font */
				margin: 40px; /* Increased margin for print look */
				color: #333;
			}
			.university-header {
				text-align: center;
				margin-bottom: 20px;
			}
			.university-header h2 {
				color: #800000; /* Regal Purple */
				font-size: 18pt;
				font-weight: bold;
				margin: 0;
				text-transform: uppercase;
				letter-spacing: 0.1em;
			}
			h1 {
				color: #800000; /* Regal Purple */
				text-align: center;
				margin-bottom: 5px;
				border-bottom: 2px solid #800000;
				padding-bottom: 10px;
				font-size: 24pt;
			}
			.report-info {
				text-align: center;
				color: #555;
				margin-bottom: 30px;
				font-size: 10pt;
			}
			table {
				width: 100%;
				border-collapse: collapse;
				margin-top: 20px;
				font-size: 9pt;
				box-shadow: 0 2px 4px rgba(0,0,0,0.1);
			}
			th, td {
				border: 1px solid #333;
				padding: 12px 8px;
				text-align: left;
			}
			th {
				background-color: #800000;
				color: white;
				font-weight: 700;
				text-transform: uppercase;
				letter-spacing: 0.8px;
				font-size: 10pt;
				border: 2px solid #000;
			}
			tr:nth-child(even) {
				background-color: #f9f9f9;
			}
			tr:nth-child(odd) {
				background-color: #ffffff;
			}
			td {
				font-size: 9pt;
				line-height: 1.5;
				color: #333;
			}
			.footer {
				margin-top: 50px;
				text-align: right;
				color: #777;
				font-size: 8pt;
				border-top: 1px solid #ddd;
				padding-top: 10px;
			}
			.print-button { /* Renamed for clarity and removing icon */
				padding: 10px 20px; 
				background-color: #800000; 
				color: white; 
				border: none; 
				border-radius: 4px; 
				cursor: pointer; 
				margin-bottom: 20px;
				font-size: 12pt;
				transition: background-color 0.3s;
			}
            .print-button:hover {
				background-color: #600000; /* Darker maroon on hover */
			}
			@media print {
				.no-print {
					display: none;
				}
				body {
					margin: 0;
					padding: 0;
					font-size: 8pt;
				}
				table {
					width: 100% !important;
					border-collapse: collapse !important;
					font-size: 7pt !important;
					table-layout: auto !important;
				}
				th, td {
					padding: 2px 3px !important;
					border: 1px solid #000 !important;
					font-size: 7pt !important;
					white-space: nowrap !important;
					overflow: visible !important;
					text-overflow: clip !important;
					max-width: none !important;
					width: auto !important;
				}
				th {
					background-color: #800000 !important;
					color: white !important;
					font-weight: bold !important;
					font-size: 7pt !important;
				}
				tr:nth-child(even) {
					background-color: #F3F3FF !important;
				}
                @page {
                    margin: 0.5in;
                    size: A4 landscape;
                    @bottom-center {
                        content: "Page " counter(page) " of " counter(pages);
                        font-size: 8pt;
                        color: #666;
                    }
                }
			}
            /* Remove manual page-number/print-date elements; rely on @page footer only */
		</style>
	</head>
	<body data-print-date="<?php echo date('F d, Y h:i A'); ?>">
		<div class="university-header">
			<img src="pupt_logo.png" alt="PUP Logo" style="width: 120px; height: 120px; display: block; margin: 0 auto 20px;">
			<h2>Polytechnic University of the Philippines - Taguig Campus</h2>
		</div>
		<h1><?php echo $tableName; ?> Report</h1>
        <div class="report-info">
            Total Records: <?php echo $total; ?><br>
            Printed on: <?php echo date('F d, Y \a\t h:i:s A'); ?>
        </div>
		
		<?php
        // Build display lookups to mirror UI values in print
        $pdo = db()->pdo();
        // Section table mappings
        $printTermCode = [];
        $printInstructor = [];
        $printCourseTitle = [];
        $printPrereqCourseTitle = [];

        if ($table === 'tblsection') {
            $c = $pdo->query('SELECT course_id, course_title FROM tblcourse');
            while ($r = $c->fetch()) { $printCourseTitle[$r['course_id']] = (string)($r['course_title'] ?? ''); }
            $t = $pdo->query('SELECT term_id, term_code FROM tblterm');
            while ($r = $t->fetch()) { $printTermCode[$r['term_id']] = $r['term_code']; }
            $i = $pdo->query('SELECT instructor_id, first_name, last_name FROM tblinstructor');
            while ($r = $i->fetch()) {
                $name = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? ''));
                $printInstructor[$r['instructor_id']] = $name !== '' ? $name : (string)$r['instructor_id'];
            }
        }
        // Enrollment table mappings
        $printEnrollStudent = [];
        $printEnrollSection = [];
        if ($table === 'tblenrollment') {
            $s = $pdo->query('SELECT student_id, student_no, first_name, last_name FROM tblstudent');
            while ($r = $s->fetch()) {
                $studNo = (string)($r['student_no'] ?? '');
                $fname = (string)($r['first_name'] ?? '');
                $lname = (string)($r['last_name'] ?? '');
                $fullName = trim($fname . ' ' . $lname);
                $label = trim($studNo . ($fullName !== '' ? ' - ' . $fullName : ''));
                if ($label === '') { $label = (string)$r['student_id']; }
                $printEnrollStudent[$r['student_id']] = $label;
            }
            $sec = $pdo->query('SELECT section_id, section_code FROM tblsection');
            while ($r = $sec->fetch()) {
                $printEnrollSection[$r['section_id']] = (string)($r['section_code'] ?? '');
            }
        }
        if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true)) {
            $pdo = db()->pdo();
            $cstmt = $pdo->query('SELECT course_id, course_title FROM tblcourse');
            while ($c = $cstmt->fetch()) {
                $printPrereqCourseTitle[$c['course_id']] = (string)($c['course_title'] ?? '');
                $cpCourseTitleData[$c['course_id']] = (string)($c['course_title'] ?? '');
            }
        }
        ?>
		<table>
			<thead>
				<tr>
                    <?php 
					// Custom columns for enrollment views
					if ($table === 'tblenrollment' && $view === 'summary'): ?>
						<th>Student No</th>
						<th>Student Name</th>
						<th>Program</th>
						<th>Year Level</th>
						<th>Term</th>
						<th>Type</th>
						<th>Courses</th>
					<?php elseif ($table === 'tblenrollment' && $view === 'regular'): ?>
						<th>Student No</th>
						<th>Student Name</th>
						<th>Program</th>
						<th>Year Level</th>
						<th>Term</th>
					<?php elseif ($table === 'tblenrollment' && $view === 'irregular'): ?>
						<th>Student No</th>
						<th>Student Name</th>
						<th>Program</th>
						<th>Year Level</th>
						<th>Term</th>
						<th>Courses Enrolled</th>
					<?php else: ?>
						<?php foreach ($columns as $col): ?>
							<?php
							// Skip deleted_at and is_deleted columns in print view
							if ($col['Field'] === 'deleted_at' || $col['Field'] === 'is_deleted') {
								continue;
							}
							
							$header = $col['Field'];
							if ($table === 'tblsection' && $header === 'course_id') { $header = 'Course'; }
							if ($table === 'tblsection' && $header === 'term_id') { $header = 'term_code'; }
							if ($table === 'tblsection' && $header === 'instructor_id') { $header = 'Instructor'; }
							if ($table === 'tblenrollment' && $header === 'student_id') { $header = 'Student'; }
							if ($table === 'tblenrollment' && $header === 'section_id') { $header = 'section_code'; }
							if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $header === 'prereq_course_id') { $header = 'Prerequisite'; }
							if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $header === 'course_id') { $header = 'Course'; }
							?>
							<th><?php echo htmlspecialchars($header); ?></th>
						<?php endforeach; ?>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php if ($table === 'tblenrollment' && $view === 'summary'): ?>
					<?php foreach ($rows as $row): ?>
						<?php
						$studName = trim((string)($row['last_name'] ?? '') . ', ' . (string)($row['first_name'] ?? ''));
						$isIrregular = !empty($row['is_irregular']) && $row['is_irregular'] == 1;
						$enrollmentType = $isIrregular ? 'Irregular' : 'Regular';
						
						// Get courses
						if ($isIrregular && !empty($row['irregular_courses'])) {
							$courseIds = explode(',', (string)$row['irregular_courses']);
							$pdo = db()->pdo();
							$placeholders = implode(',', array_fill(0, count($courseIds), '?'));
							$courseStmt = $pdo->prepare("SELECT course_code FROM tblcourse WHERE course_id IN ($placeholders)");
							$courseStmt->execute($courseIds);
							$courseCodes = $courseStmt->fetchAll(PDO::FETCH_COLUMN);
							$courses = implode(', ', $courseCodes);
						} else {
							$courses = (string)($row['courses_from_sections'] ?? '');
						}
						?>
						<tr>
							<td><?php echo htmlspecialchars($row['student_no'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($studName); ?></td>
							<td><?php echo htmlspecialchars($row['program_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['year_level'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['term_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($enrollmentType); ?></td>
							<td><?php echo htmlspecialchars($courses); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php elseif ($table === 'tblenrollment' && $view === 'regular'): ?>
					<?php foreach ($rows as $row): ?>
						<tr>
							<td><?php echo htmlspecialchars($row['student_no'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars(trim(($row['last_name'] ?? '') . ', ' . ($row['first_name'] ?? ''))); ?></td>
							<td><?php echo htmlspecialchars($row['program_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['year_level'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['term_code'] ?? ''); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php elseif ($table === 'tblenrollment' && $view === 'irregular'): ?>
					<?php foreach ($rows as $row): ?>
						<?php
						$studName = trim(($row['last_name'] ?? '') . ', ' . ($row['first_name'] ?? ''));
						$irregularCourseIds = (string)($row['irregular_courses'] ?? '');
						if ($irregularCourseIds !== '') {
							$courseIds = explode(',', $irregularCourseIds);
							$pdo = db()->pdo();
							$placeholders = implode(',', array_fill(0, count($courseIds), '?'));
							$courseStmt = $pdo->prepare("SELECT course_code FROM tblcourse WHERE course_id IN ($placeholders)");
							$courseStmt->execute($courseIds);
							$courseCodes = $courseStmt->fetchAll(PDO::FETCH_COLUMN);
							$courses = implode(', ', $courseCodes);
						} else {
							$courses = (string)($row['courses_from_sections'] ?? '');
						}
						?>
						<tr>
							<td><?php echo htmlspecialchars($row['student_no'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($studName); ?></td>
							<td><?php echo htmlspecialchars($row['program_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['year_level'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['term_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($courses); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else: ?>
					<?php foreach ($rows as $row): ?>
						<tr>
							<?php foreach ($columns as $col): ?>
								<?php
								// Skip deleted_at and is_deleted columns in print view
								if ($col['Field'] === 'deleted_at' || $col['Field'] === 'is_deleted') {
									continue;
								}
								
								$field = $col['Field'];
								$value = $row[$field] ?? '';
								if ($table === 'tblsection' && $field === 'course_id') {
									$value = $printCourseTitle[$value] ?? $value;
								}
								if ($table === 'tblsection' && $field === 'term_id') {
									$value = $printTermCode[$value] ?? $value;
								}
								if ($table === 'tblsection' && $field === 'instructor_id') {
									$value = $printInstructor[$value] ?? $value;
								}
								if ($table === 'tblenrollment' && $field === 'student_id') {
									$value = $printEnrollStudent[$value] ?? $value;
								}
								if ($table === 'tblenrollment' && $field === 'section_id') {
									$value = $printEnrollSection[$value] ?? $value;
								}
								if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $field === 'prereq_course_id') {
									$value = $printPrereqCourseTitle[$value] ?? $value;
								}
								if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $field === 'course_id') {
									$value = $cpCourseTitleData[$value] ?? $value;
								}
								?>
								<td><?php echo htmlspecialchars((string)$value); ?></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		
		
		
		
        <script>
            (function(){
                try {
                    var el = document.getElementById('printedOn');
                    if (el) {
                        var fmt = new Intl.DateTimeFormat('en-PH', {
                            year: 'numeric', month: 'long', day: '2-digit',
                            hour: '2-digit', minute: '2-digit', second: '2-digit',
                            hour12: true, timeZone: 'Asia/Manila'
                        });
                        el.textContent = fmt.format(new Date());
                    }
                } catch (e) {
                    // Fallback if Intl/timeZone unsupported
                    document.getElementById('printedOn').textContent = new Date().toLocaleString();
                }
            })();
			// Auto-open print dialog for PDF export
			window.addEventListener('load', function(){ window.print(); });
        </script>
    </body>
	</html>
	<?php
	exit;
}

if ($action === 'print') {
	$tableName = ucfirst(str_replace('tbl', '', $table));
	$showDeletedOnly = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
	$view = $_GET['view'] ?? '';
	
	// Special handling for enrollment views
	if ($table === 'tblenrollment' && $view === 'summary') {
		// Fetch detailed student data grouped by program and year level
		$pdo = db()->pdo();
		$prog = trim((string)($_GET['program_id'] ?? ''));
		$year = trim((string)($_GET['year_level'] ?? ''));
		$params = [];
		
		$sql = 'SELECT e.student_id, st.student_no, st.first_name, st.last_name, '
			 . 'p.program_code, st.year_level, t.term_code, '
			 . 'e.is_irregular, e.irregular_courses, '
			 . 'GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ", ") AS courses_from_sections '
			 . 'FROM tblenrollment e '
			 . 'JOIN tblstudent st ON e.student_id = st.student_id '
			 . 'JOIN tblprogram p ON st.program_id = p.program_id '
			 . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
			 . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
			 . 'LEFT JOIN tblcourse c ON sec.course_id = c.course_id '
			 . 'WHERE e.deleted_at IS NULL AND st.deleted_at IS NULL AND p.deleted_at IS NULL ';
		
		// Add filters if provided
		if ($prog !== '') {
			$sql .= 'AND st.program_id = ? ';
			$params[] = $prog;
		}
		if ($year !== '') {
			$sql .= 'AND st.year_level = ? ';
			$params[] = $year;
		}
		
		$sql .= 'GROUP BY e.student_id, st.student_no, st.first_name, st.last_name, p.program_code, st.year_level, t.term_code, e.is_irregular, e.irregular_courses '
			 . 'ORDER BY p.program_code, st.year_level, st.last_name, st.first_name';
		
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();
		$total = count($rows);
	} elseif ($table === 'tblenrollment' && $view === 'regular') {
		$q = trim((string)($_GET['q'] ?? ''));
		$prog = trim((string)($_GET['program_id'] ?? ''));
		$year = trim((string)($_GET['year_level'] ?? ''));
		$pdo = db()->pdo();
		$params = [];
		
		if ($showDeletedOnly) {
			$whereParts = ['e.deleted_at IS NOT NULL','(e.is_irregular = 0 OR e.is_irregular IS NULL)'];
		} else {
			$whereParts = ['e.deleted_at IS NULL','sec.deleted_at IS NULL','st.deleted_at IS NULL','(e.is_irregular = 0 OR e.is_irregular IS NULL)'];
		}
		if ($q !== '') {
			$whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
			array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
		}
		if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
		if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
		$where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';
		
		$sql = 'SELECT MIN(e.enrollment_id) AS enrollment_id, e.student_id, MIN(e.deleted_at) AS deleted_at, st.student_no, st.first_name, st.last_name, sec.term_id, t.term_code, '
			 . 'p.program_code, st.year_level, COUNT(DISTINCT e.enrollment_id) AS section_count '
			 . 'FROM tblenrollment e '
			 . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
			 . 'LEFT JOIN tblstudent st ON e.student_id = st.student_id '
			 . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
			 . 'LEFT JOIN tblprogram p ON st.program_id = p.program_id '
			 . $where
			 . ' GROUP BY e.student_id, sec.term_id, st.student_no, st.first_name, st.last_name, p.program_code, st.year_level, t.term_code '
			 . ' ORDER BY st.last_name, st.first_name, t.term_code';
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();
		$total = count($rows);
	} elseif ($table === 'tblenrollment' && $view === 'irregular') {
		$q = trim((string)($_GET['q'] ?? ''));
		$prog = trim((string)($_GET['program_id'] ?? ''));
		$year = trim((string)($_GET['year_level'] ?? ''));
		$pdo = db()->pdo();
		$params = [];
		
		if ($showDeletedOnly) {
			$whereParts = ['e.deleted_at IS NOT NULL','e.is_irregular = 1'];
		} else {
			$whereParts = ['e.deleted_at IS NULL','e.is_irregular = 1'];
		}
		if ($q !== '') {
			$whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
			array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
		}
		if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
		if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
		$where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';
		
		$sql = 'SELECT e.enrollment_id, e.student_id, e.deleted_at, st.student_no, st.first_name, st.last_name, '
			 . 'sec.term_id, t.term_code, p.program_code, st.year_level, '
			 . 'e.irregular_courses, '
			 . 'GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ", ") AS courses_from_sections '
			 . 'FROM tblenrollment e '
			 . 'LEFT JOIN tblstudent st ON e.student_id = st.student_id '
			 . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
			 . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
			 . 'LEFT JOIN tblcourse c ON sec.course_id = c.course_id '
			 . 'LEFT JOIN tblprogram p ON st.program_id = p.program_id '
			 . $where
			 . ' GROUP BY e.enrollment_id '
			 . ' ORDER BY st.last_name, st.first_name, e.enrollment_id';
		$stmt = $pdo->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();
		$total = count($rows);
	} else {
		list($rows, $total) = list_rows($table, $columns, $primaryKey, 100000, 0, $_GET['q'] ?? '', $showDeletedOnly);
	}
	?>
	<!DOCTYPE html>
	<html>
	<head>
		<meta charset="UTF-8">
		<title><?php echo $tableName; ?> Report</title>
		<style>
			body {
				font-family: 'Times New Roman', Times, serif; /* More formal font */
				margin: 40px; /* Increased margin for print look */
				color: #333;
			}
			.university-header {
				text-align: center;
				margin-bottom: 20px;
			}
			.university-header h2 {
				color: #800000; /* Regal Purple */
				font-size: 18pt;
				font-weight: bold;
				margin: 0;
				text-transform: uppercase;
				letter-spacing: 0.1em;
			}
			h1 {
				color: #800000; /* Regal Purple */
				text-align: center;
				margin-bottom: 5px;
				border-bottom: 2px solid #800000;
				padding-bottom: 10px;
				font-size: 24pt;
			}
			.report-info {
				text-align: center;
				color: #555;
				margin-bottom: 30px;
				font-size: 10pt;
			}
			table {
				width: 100%;
				border-collapse: collapse;
				margin-top: 20px;
				font-size: 9pt;
				box-shadow: 0 2px 4px rgba(0,0,0,0.1);
			}
			th, td {
				border: 1px solid #333;
				padding: 12px 8px;
				text-align: left;
			}
			th {
				background-color: #800000;
				color: white;
				font-weight: 700;
				text-transform: uppercase;
				letter-spacing: 0.8px;
				font-size: 10pt;
				border: 2px solid #000;
			}
			tr:nth-child(even) {
				background-color: #f9f9f9;
			}
			tr:nth-child(odd) {
				background-color: #ffffff;
			}
			td {
				font-size: 9pt;
				line-height: 1.5;
				color: #333;
			}
			.footer {
				margin-top: 50px;
				text-align: right;
				color: #777;
				font-size: 8pt;
				border-top: 1px solid #ddd;
				padding-top: 10px;
			}
			.print-button { /* Renamed for clarity and removing icon */
				padding: 10px 20px; 
				background-color: #800000; 
				color: white; 
				border: none; 
				border-radius: 4px; 
				cursor: pointer; 
				margin-bottom: 20px;
				font-size: 12pt;
				transition: background-color 0.3s;
			}
            .print-button:hover {
				background-color: #600000; /* Darker maroon on hover */
			}
			@media print {
				.no-print {
					display: none;
				}
				body {
					margin: 0;
					padding: 0;
					font-size: 8pt;
				}
				table {
					width: 100% !important;
					border-collapse: collapse !important;
					font-size: 7pt !important;
					table-layout: auto !important;
				}
				th, td {
					padding: 2px 3px !important;
					border: 1px solid #000 !important;
					font-size: 7pt !important;
					white-space: nowrap !important;
					overflow: visible !important;
					text-overflow: clip !important;
					max-width: none !important;
					width: auto !important;
				}
				th {
					background-color: #800000 !important;
					color: white !important;
					font-weight: bold !important;
					font-size: 7pt !important;
				}
				tr:nth-child(even) {
					background-color: #F3F3FF !important;
				}
                @page {
                    margin: 0.5in;
                    size: A4 landscape;
                    @bottom-center {
                        content: "Page " counter(page) " of " counter(pages);
                        font-size: 8pt;
                        color: #666;
                    }
                }
			}
            /* Remove manual page-number/print-date elements; rely on @page footer only */
		</style>
	</head>
	<body data-print-date="<?php echo date('F d, Y h:i A'); ?>">
		<div class="university-header">
			<img src="pupt_logo.png" alt="PUP Logo" style="width: 120px; height: 120px; display: block; margin: 0 auto 20px;">
			<h2>Polytechnic University of the Philippines - Taguig Campus</h2>
		</div>
		<h1><?php echo $tableName; ?> Report</h1>
        <div class="report-info">
            Total Records: <?php echo $total; ?><br>
            Printed on: <?php echo date('F d, Y \a\t h:i:s A'); ?>
        </div>
		
		<button class="no-print print-button" onclick="window.print()">
			Print Report
		</button>
		<?php if ($table === 'tblcourse'): ?>
		<script>
		window.addEventListener('load', function(){ window.print(); });
		</script>
		<?php endif; ?>
		
        <?php
        // Build display lookups to mirror UI values in print
        $pdo = db()->pdo();
        // Section table mappings
        $printTermCode = [];
        $printInstructor = [];
        $printCourseTitle = [];
        $printPrereqCourseTitle = [];

        if ($table === 'tblsection') {
            $c = $pdo->query('SELECT course_id, course_title FROM tblcourse');
            while ($r = $c->fetch()) { $printCourseTitle[$r['course_id']] = (string)($r['course_title'] ?? ''); }
            $t = $pdo->query('SELECT term_id, term_code FROM tblterm');
            while ($r = $t->fetch()) { $printTermCode[$r['term_id']] = $r['term_code']; }
            $i = $pdo->query('SELECT instructor_id, first_name, last_name FROM tblinstructor');
            while ($r = $i->fetch()) {
                $name = trim((string)($r['first_name'] ?? '') . ' ' . (string)($r['last_name'] ?? ''));
                $printInstructor[$r['instructor_id']] = $name !== '' ? $name : (string)$r['instructor_id'];
            }
        }
        // Enrollment table mappings
        $printEnrollStudent = [];
        $printEnrollSection = [];
        if ($table === 'tblenrollment') {
            $s = $pdo->query('SELECT student_id, student_no, first_name, last_name FROM tblstudent');
            while ($r = $s->fetch()) {
                $studNo = (string)($r['student_no'] ?? '');
                $fname = (string)($r['first_name'] ?? '');
                $lname = (string)($r['last_name'] ?? '');
                $fullName = trim($fname . ' ' . $lname);
                $label = trim($studNo . ($fullName !== '' ? ' - ' . $fullName : ''));
                if ($label === '') { $label = (string)$r['student_id']; }
                $printEnrollStudent[$r['student_id']] = $label;
            }
            $sec = $pdo->query('SELECT section_id, section_code FROM tblsection');
            while ($r = $sec->fetch()) {
                $printEnrollSection[$r['section_id']] = (string)($r['section_code'] ?? '');
            }
        }
        if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true)) {
            $pdo = db()->pdo();
            $cstmt = $pdo->query('SELECT course_id, course_title FROM tblcourse');
            while ($c = $cstmt->fetch()) {
                $printPrereqCourseTitle[$c['course_id']] = (string)($c['course_title'] ?? '');
                $cpCourseTitleData[$c['course_id']] = (string)($c['course_title'] ?? '');
            }
        }
        ?>
		<table>
			<thead>
				<tr>
                    <?php 
					// Custom columns for enrollment views
					if ($table === 'tblenrollment' && $view === 'summary'): ?>
						<th>Student No</th>
						<th>Student Name</th>
						<th>Program</th>
						<th>Year Level</th>
						<th>Term</th>
						<th>Type</th>
						<th>Courses</th>
					<?php elseif ($table === 'tblenrollment' && $view === 'regular'): ?>
						<th>Student No</th>
						<th>Student Name</th>
						<th>Program</th>
						<th>Year Level</th>
						<th>Term</th>
					<?php elseif ($table === 'tblenrollment' && $view === 'irregular'): ?>
						<th>Student No</th>
						<th>Student Name</th>
						<th>Program</th>
						<th>Year Level</th>
						<th>Term</th>
						<th>Courses Enrolled</th>
					<?php else: ?>
						<?php foreach ($columns as $col): ?>
							<?php
							// Skip deleted_at and is_deleted columns in print view
							if ($col['Field'] === 'deleted_at' || $col['Field'] === 'is_deleted') {
								continue;
							}
							
							$header = $col['Field'];
							if ($table === 'tblsection' && $header === 'course_id') { $header = 'Course'; }
							if ($table === 'tblsection' && $header === 'term_id') { $header = 'term_code'; }
							if ($table === 'tblsection' && $header === 'instructor_id') { $header = 'Instructor'; }
							if ($table === 'tblenrollment' && $header === 'student_id') { $header = 'Student'; }
							if ($table === 'tblenrollment' && $header === 'section_id') { $header = 'section_code'; }
							if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $header === 'prereq_course_id') { $header = 'Prerequisite'; }
							if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $header === 'course_id') { $header = 'Course'; }
							?>
							<th><?php echo htmlspecialchars($header); ?></th>
						<?php endforeach; ?>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php if ($table === 'tblenrollment' && $view === 'summary'): ?>
					<?php foreach ($rows as $row): ?>
						<?php
						$studName = trim((string)($row['last_name'] ?? '') . ', ' . (string)($row['first_name'] ?? ''));
						$isIrregular = !empty($row['is_irregular']) && $row['is_irregular'] == 1;
						$enrollmentType = $isIrregular ? 'Irregular' : 'Regular';
						
						// Get courses
						if ($isIrregular && !empty($row['irregular_courses'])) {
							$courseIds = explode(',', (string)$row['irregular_courses']);
							$pdo = db()->pdo();
							$placeholders = implode(',', array_fill(0, count($courseIds), '?'));
							$courseStmt = $pdo->prepare("SELECT course_code FROM tblcourse WHERE course_id IN ($placeholders)");
							$courseStmt->execute($courseIds);
							$courseCodes = $courseStmt->fetchAll(PDO::FETCH_COLUMN);
							$courses = implode(', ', $courseCodes);
						} else {
							$courses = (string)($row['courses_from_sections'] ?? '');
						}
						?>
						<tr>
							<td><?php echo htmlspecialchars($row['student_no'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($studName); ?></td>
							<td><?php echo htmlspecialchars($row['program_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['year_level'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['term_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($enrollmentType); ?></td>
							<td><?php echo htmlspecialchars($courses); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php elseif ($table === 'tblenrollment' && $view === 'regular'): ?>
					<?php foreach ($rows as $row): ?>
						<tr>
							<td><?php echo htmlspecialchars($row['student_no'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars(trim(($row['last_name'] ?? '') . ', ' . ($row['first_name'] ?? ''))); ?></td>
							<td><?php echo htmlspecialchars($row['program_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['year_level'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['term_code'] ?? ''); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php elseif ($table === 'tblenrollment' && $view === 'irregular'): ?>
					<?php foreach ($rows as $row): ?>
						<?php
						$studName = trim(($row['last_name'] ?? '') . ', ' . ($row['first_name'] ?? ''));
						$irregularCourseIds = (string)($row['irregular_courses'] ?? '');
						if ($irregularCourseIds !== '') {
							$courseIds = explode(',', $irregularCourseIds);
							$pdo = db()->pdo();
							$placeholders = implode(',', array_fill(0, count($courseIds), '?'));
							$courseStmt = $pdo->prepare("SELECT course_code FROM tblcourse WHERE course_id IN ($placeholders)");
							$courseStmt->execute($courseIds);
							$courseCodes = $courseStmt->fetchAll(PDO::FETCH_COLUMN);
							$courses = implode(', ', $courseCodes);
						} else {
							$courses = (string)($row['courses_from_sections'] ?? '');
						}
						?>
						<tr>
							<td><?php echo htmlspecialchars($row['student_no'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($studName); ?></td>
							<td><?php echo htmlspecialchars($row['program_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['year_level'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($row['term_code'] ?? ''); ?></td>
							<td><?php echo htmlspecialchars($courses); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php else: ?>
					<?php foreach ($rows as $row): ?>
						<tr>
							<?php foreach ($columns as $col): ?>
								<?php
								// Skip deleted_at and is_deleted columns in print view
								if ($col['Field'] === 'deleted_at' || $col['Field'] === 'is_deleted') {
									continue;
								}
								
								$field = $col['Field'];
								$value = $row[$field] ?? '';
								if ($table === 'tblsection' && $field === 'course_id') {
									$value = $printCourseTitle[$value] ?? $value;
								}
								if ($table === 'tblsection' && $field === 'term_id') {
									$value = $printTermCode[$value] ?? $value;
								}
								if ($table === 'tblsection' && $field === 'instructor_id') {
									$value = $printInstructor[$value] ?? $value;
								}
								if ($table === 'tblenrollment' && $field === 'student_id') {
									$value = $printEnrollStudent[$value] ?? $value;
								}
								if ($table === 'tblenrollment' && $field === 'section_id') {
									$value = $printEnrollSection[$value] ?? $value;
								}
								if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $field === 'prereq_course_id') {
									$value = $printPrereqCourseTitle[$value] ?? $value;
								}
								if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $field === 'course_id') {
									$value = $cpCourseTitleData[$value] ?? $value;
								}
								?>
								<td><?php echo htmlspecialchars((string)$value); ?></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
		
		
		
		
        <script>
            (function(){
                try {
                    var el = document.getElementById('printedOn');
                    if (el) {
                        var fmt = new Intl.DateTimeFormat('en-PH', {
                            year: 'numeric', month: 'long', day: '2-digit',
                            hour: '2-digit', minute: '2-digit', second: '2-digit',
                            hour12: true, timeZone: 'Asia/Manila'
                        });
                        el.textContent = fmt.format(new Date());
                    }
                } catch (e) {
                    // Fallback if Intl/timeZone unsupported
                    document.getElementById('printedOn').textContent = new Date().toLocaleString();
                }
            })();
        </script>
    </body>
	</html>
	<?php
	exit;
}

// AJAX endpoint: get enrollment data
if ($action === 'get_enrollment_data' && $table === 'tblenrollment') {
    header('Content-Type: application/json');
    $pdo = db()->pdo();
    
    try {
        $sql = "SELECT 
                    e.enrollment_id,
                    s.student_no,
                    CONCAT(s.last_name, ', ', s.first_name) as student_name,
                    p.program_code,
                    s.year_level,
                    sec.section_code,
                    e.date_enrolled,
                    e.status,
                    e.is_irregular
                FROM tblenrollment e
                JOIN tblstudent s ON e.student_id = s.student_id
                JOIN tblprogram p ON s.program_id = p.program_id
                LEFT JOIN tblsection sec ON e.section_id = sec.section_id
                WHERE e.deleted_at IS NULL
                ORDER BY e.date_enrolled DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $enrollments
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching enrollment data: ' . $e->getMessage()
        ]);
    }
    exit;
}

// AJAX endpoint: get students by program and year level (for enrollment)
if ($action === 'get_students' && $table === 'tblenrollment') {
    header('Content-Type: application/json');
    
    $programId = (int)($_GET['program_id'] ?? 0);
    $yearLevel = (int)($_GET['year_level'] ?? 0);
    
    if (!$programId || !$yearLevel) {
        echo json_encode(['success' => false, 'message' => 'Missing program_id or year_level']);
        exit;
    }
    
    try {
        $pdo = db()->pdo();
        $sql = 'SELECT DISTINCT s.student_id, s.student_no, s.first_name, s.middle_initial, s.last_name, 
                       s.contact_number, s.email, p.program_code, sec.section_code, 
                       e.is_irregular, e.date_enrolled AS enrollment_date
                FROM tblstudent s
                JOIN tblprogram p ON s.program_id = p.program_id
                JOIN tblenrollment e ON s.student_id = e.student_id
                LEFT JOIN tblsection sec ON e.section_id = sec.section_id
                WHERE s.program_id = ? AND s.year_level = ? 
                AND e.deleted_at IS NULL AND s.deleted_at IS NULL
                ORDER BY s.last_name, s.first_name, e.date_enrolled DESC';
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$programId, $yearLevel]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'students' => $students]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error fetching students: ' . $e->getMessage()]);
    }
    exit;
}

// AJAX endpoint: return edit form HTML for modal (handle early and exit)
if ($action === 'edit_form' && $primaryKey) {
    $pdo = db()->pdo();
    $id = $_GET['id'] ?? '';
	$stmt = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE `' . $primaryKey . '` = ? AND `deleted_at` IS NULL');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        echo '<div class="alert error">Record not found or has been deleted.</div>';
        exit;
    }
    // Simply return the full form_html (already rendered open for edit mode)
    echo form_html($table, $columns, $primaryKey, $row, false, false, true);
    exit;
}

// CRUD handlers
if ($action === 'create' && request_method() === 'POST') {
	// Special handling for irregular enrollment: select COURSES, map to available sections per course
	if ($table === 'tblenrollment' && (($_POST['enrollment_type'] ?? 'Regular') === 'Irregular')) {
		$courseIds = $_POST['course_ids'] ?? [];
		if (!is_array($courseIds)) { $courseIds = []; }
		$courseIds = array_values(array_filter($courseIds, function($v){ return (string)$v !== ''; }));
		if (count($courseIds) === 0) {
			// Show error and re-render form preserving input
			render_header('Create ' . $table);
			echo '<div class="alert error">Please select at least one course for Irregular enrollment.</div>';
			echo form_html($table, $columns, $primaryKey, $_POST);
			render_footer();
			exit;
		}
		// Basic required field validation for Irregular flow
		$missing = [];
		if (empty($_POST['student_id'])) { $missing[] = 'Student'; }
		if (empty($_POST['date_enrolled'])) { $missing[] = 'date_enrolled'; }
		if (!empty($missing)) {
			render_header('Create ' . $table);
			echo '<div class="alert error">The following field(s) are required: ' . h(implode(', ', $missing)) . '.</div>';
			echo form_html($table, $columns, $primaryKey, $_POST);
			render_footer();
			exit;
		}
		$pdo = db()->pdo();
		$unavailable = [];
		$map = [];
		foreach ($courseIds as $cid) {
			// Find any available section that offers this course
			$stmt = $pdo->prepare('SELECT section_id FROM tblsection WHERE course_id = ? ORDER BY section_id ASC LIMIT 1');
			$stmt->execute([$cid]);
			$secId = $stmt->fetchColumn();
			if ($secId) {
				$map[] = [(int)$cid, (int)$secId];
			} else {
				$unavailable[] = (int)$cid;
			}
		}
		if (!empty($unavailable)) {
			// Load course labels for message
			$inClause = implode(',', array_fill(0, count($unavailable), '?'));
			$stmt = $pdo->prepare('SELECT course_id, COALESCE(course_title, course_code) AS label FROM tblcourse WHERE course_id IN (' . $inClause . ')');
			$stmt->execute($unavailable);
			$labels = [];
			while ($r = $stmt->fetch()) { $labels[] = (string)($r['label'] ?? $r['course_id']); }
			render_header('Create ' . $table);
			echo '<div class="alert error">No available section found for the following course(s): ' . h(implode(', ', $labels)) . '.</div>';
			echo form_html($table, $columns, $primaryKey, $_POST);
			render_footer();
			exit;
		}
		// Insert one row per mapped course->section
        $coursesCsv = implode(',', array_map('strval', $courseIds));
        foreach ($map as [$cid, $sid]) {
            $data = $_POST;
            $data['section_id'] = $sid;
            // Mark this enrollment as irregular and record all requested courses
            $data['is_irregular'] = 1;
            $data['irregular_courses'] = $coursesCsv;
            unset($data['course_ids'], $data['enrollment_type']);
            create_row($table, $columns, $primaryKey, $data);
        }
		redirect(base_url() . '?table=' . urlencode($table) . '&success=created');
	}

	// Default create flow
	$errors = validate_required_fields($columns, $primaryKey, $_POST);
	if (!empty($errors)) {
		render_header('Create ' . $table);
		echo '<div class="alert error">' . h(implode(' ', $errors)) . '</div>';
		echo form_html($table, $columns, $primaryKey, $_POST);
		render_footer();
		exit;
	}
	// Ensure system-managed fields get safe defaults for enrollment
	if ($table === 'tblenrollment') {
		if (!array_key_exists('is_irregular', $_POST)) { $_POST['is_irregular'] = 0; }
		if (!array_key_exists('irregular_courses', $_POST)) { $_POST['irregular_courses'] = null; }
	}
	try {
		create_row($table, $columns, $primaryKey, $_POST);
		redirect(base_url() . '?table=' . urlencode($table) . '&success=created');
	} catch (PDOException $e) {
		// Check if it's a duplicate entry error
		if ($e->getCode() == 23000 && strpos($e->getMessage(), 'Duplicate entry') !== false) {
			// Extract the duplicate value and field from error message
			preg_match("/Duplicate entry '(.+?)' for key '(.+?)'/", $e->getMessage(), $matches);
			$duplicateValue = $matches[1] ?? 'unknown';
			$duplicateKey = $matches[2] ?? 'field';
			
			// Make error message more user-friendly
			$fieldName = $duplicateKey;
			if (strpos($duplicateKey, 'PRIMARY') !== false) {
				$fieldName = 'ID';
			} elseif (preg_match('/\.(.+)$/', $duplicateKey, $m)) {
				$fieldName = $m[1];
			}
			
			render_header('Create ' . humanize_table($table));
			echo '<div id="duplicateModal" class="modal show">';
			echo '<div class="modal-content">';
			echo '<div class="modal-header">';
			echo '<span class="error-icon">⚠️</span> Duplicate Entry Error!';
			echo '</div>';
			echo '<div class="modal-body">';
			echo '<p style="font-size: 14px; line-height: 1.6; color: #333;">The value <strong style="background: #ffe6e6; padding: 2px 8px; border-radius: 3px; font-family: monospace;">' . h($duplicateValue) . '</strong> already exists for field <strong>' . h(str_replace('_', ' ', ucwords($fieldName, '_'))) . '</strong>.</p>';
			echo '<p style="font-size: 14px; color: #666;">Would you like to try again with a different value?</p>';
			echo '</div>';
			echo '<div class="modal-footer">';
			echo '<button class="btn success" onclick="closeModal()">Yes, Try Again</button>';
			echo '<a class="btn secondary" href="' . h(base_url() . '?table=' . urlencode($table)) . '">No, Cancel</a>';
			echo '</div>';
			echo '</div>';
			echo '</div>';
			echo '<script>';
			echo 'function closeModal() { document.getElementById("duplicateModal").style.display = "none"; }';
			echo '</script>';
			echo form_html($table, $columns, $primaryKey, $_POST, true);
			render_footer();
			exit;
		}
		// Handle other database errors
		render_header('Create ' . humanize_table($table));
		echo '<div class="alert error">';
		echo '<strong>Database Error:</strong><br>';
		echo 'Error Code: ' . h($e->getCode()) . '<br>';
		echo 'Message: ' . h($e->getMessage());
		echo '</div>';
		echo form_html($table, $columns, $primaryKey, $_POST, true);
		render_footer();
		exit;
	} catch (Exception $e) {
		// Handle any other errors
		render_header('Create ' . humanize_table($table));
		echo '<div class="alert error">';
		echo '<strong>Error:</strong><br>';
		echo h($e->getMessage());
		echo '</div>';
		echo form_html($table, $columns, $primaryKey, $_POST, true);
		render_footer();
		exit;
	}
}

if ($action === 'update' && request_method() === 'POST') {
	$id = $_GET['id'] ?? '';
	try {
		update_row($table, $columns, $primaryKey, $id, $_POST);
		redirect(base_url() . '?table=' . urlencode($table) . '&success=updated');
	} catch (PDOException $e) {
		// Check if it's a duplicate entry error
		if ($e->getCode() == 23000 && strpos($e->getMessage(), 'Duplicate entry') !== false) {
			preg_match("/Duplicate entry '(.+?)' for key '(.+?)'/", $e->getMessage(), $matches);
			$duplicateValue = $matches[1] ?? 'unknown';
			$duplicateKey = $matches[2] ?? 'field';
			
			// Make error message more user-friendly
			$fieldName = $duplicateKey;
			if (strpos($duplicateKey, 'PRIMARY') !== false) {
				$fieldName = 'ID';
			} elseif (preg_match('/\.(.+)$/', $duplicateKey, $m)) {
				$fieldName = $m[1];
			}
			
			render_header('Update ' . humanize_table($table));
			echo '<div id="duplicateModal" class="modal show">';
			echo '<div class="modal-content">';
			echo '<div class="modal-header">';
			echo '<span class="error-icon">⚠️</span> Duplicate Entry Error!';
			echo '</div>';
			echo '<div class="modal-body">';
			echo '<p style="font-size: 14px; line-height: 1.6; color: #333;">The value <strong style="background: #ffe6e6; padding: 2px 8px; border-radius: 3px; font-family: monospace;">' . h($duplicateValue) . '</strong> already exists for field <strong>' . h(str_replace('_', ' ', ucwords($fieldName, '_'))) . '</strong>.</p>';
			echo '<p style="font-size: 14px; color: #666;">This record cannot be updated with a duplicate value. Would you like to try again?</p>';
			echo '</div>';
			echo '<div class="modal-footer">';
			echo '<a class="btn success" href="' . h(base_url() . '?table=' . urlencode($table) . '&action=edit&id=' . urlencode($id)) . '">Yes, Try Again</a>';
			echo '<a class="btn secondary" href="' . h(base_url() . '?table=' . urlencode($table)) . '">No, Back to List</a>';
			echo '</div>';
			echo '</div>';
			echo '</div>';
			render_footer();
			exit;
		}
		// Re-throw other exceptions
		throw $e;
	}
}

if ($action === 'delete' && request_method() === 'POST') {
    $id = $_GET['id'] ?? '';
    $err = delete_row($table, $primaryKey, $id);
    if ($err) {
        render_header('Delete ' . $table);
        echo '<div class="alert error">' . h($err) . '</div>';
        echo '<p><a class="button" href="' . h(base_url() . '?table=' . urlencode($table)) . '">Back</a></p>';
        render_footer();
        exit;
    }
	redirect(base_url() . '?table=' . urlencode($table) . '&success=deleted');
}

if ($action === 'restore' && request_method() === 'POST') {
    $id = $_GET['id'] ?? '';
    $err = restore_row($table, $primaryKey, $id);
    if ($err) {
        render_header('Restore ' . $table);
        echo '<div class="alert error">' . h($err) . '</div>';
        echo '<p><a class="button" href="' . h(base_url() . '?table=' . urlencode($table)) . '">Back</a></p>';
        render_footer();
        exit;
    }
	redirect(base_url() . '?table=' . urlencode($table) . '&success=restored');
}

// Derived view: Irregular enrollments (flagged as is_irregular)
if ($table === 'tblenrollment' && $action === 'irregular') {
    $q = trim((string)($_GET['q'] ?? ''));
    $prog = trim((string)($_GET['program_id'] ?? ''));
    $year = trim((string)($_GET['year_level'] ?? ''));
    $showDeletedOnly = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
    $pdo = db()->pdo();
    $params = [];
    
    // Modify WHERE clause based on show deleted flag
    if ($showDeletedOnly) {
        $whereParts = ['e.deleted_at IS NOT NULL','e.is_irregular = 1'];
    } else {
        $whereParts = ['e.deleted_at IS NULL','e.is_irregular = 1'];
    }
    if ($q !== '') {
        $whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
        array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
    }
    if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
    if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
    $where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';
    $sql = 'SELECT e.enrollment_id, e.student_id, e.deleted_at, st.student_no, st.first_name, st.last_name, '
         . 'sec.term_id, t.term_code, p.program_code, st.year_level, '
         . 'e.irregular_courses, '
         . 'GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ", ") AS courses_from_sections '
         . 'FROM tblenrollment e '
         . 'LEFT JOIN tblstudent st ON e.student_id = st.student_id '
         . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
         . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
         . 'LEFT JOIN tblcourse c ON sec.course_id = c.course_id '
         . 'LEFT JOIN tblprogram p ON st.program_id = p.program_id '
         . $where
         . ' GROUP BY e.enrollment_id '
         . ' ORDER BY st.last_name, st.first_name, e.enrollment_id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Build export/print URLs for irregular enrollments
    $base = base_url();
    $exportUrl = $base . '?table=' . urlencode($table) . '&action=export_csv&view=irregular&q=' . urlencode($q);
    $printUrl = $base . '?table=' . urlencode($table) . '&action=print&view=irregular&q=' . urlencode($q);
    $pdfUrl = $base . '?table=' . urlencode($table) . '&action=export_pdf&view=irregular&q=' . urlencode($q);
    if ($showDeletedOnly) {
        $exportUrl .= '&show_deleted=1';
        $printUrl .= '&show_deleted=1';
        $pdfUrl .= '&show_deleted=1';
    }
    if ($prog !== '') {
        $exportUrl .= '&program_id=' . urlencode($prog);
        $printUrl .= '&program_id=' . urlencode($prog);
        $pdfUrl .= '&program_id=' . urlencode($prog);
    }
    if ($year !== '') {
        $exportUrl .= '&year_level=' . urlencode($year);
        $printUrl .= '&year_level=' . urlencode($year);
        $pdfUrl .= '&year_level=' . urlencode($year);
    }

    render_header('Irregular Enrollments');
    echo '<div class="page-header">'
        . '<div class="title">Irregular Enrollments</div>'
        . '</div>';

    // Toolbar with search and export buttons
    echo '<div class="toolbar">';
    echo '<form method="get" class="search-form">';
    echo '<input type="hidden" name="table" value="' . h($table) . '">';
    echo '<input type="hidden" name="action" value="irregular">';
    if ($showDeletedOnly) { echo '<input type="hidden" name="show_deleted" value="1">'; }
    if ($prog !== '') { echo '<input type="hidden" name="program_id" value="' . h($prog) . '">'; }
    if ($year !== '') { echo '<input type="hidden" name="year_level" value="' . h($year) . '">'; }
    echo '<input class="input short-input" type="text" name="q" placeholder="Search Student" maxlength="100" value="' . h($q) . '">';
    echo '<button class="btn" type="submit">Search</button>';
    echo '<div class="button-row">';
    echo '<a class="btn btn-back" href="' . h($base . '?table=' . urlencode($table)) . '">Back to All Enrollments</a>';
    echo '<a class="btn secondary" href="' . h($exportUrl) . '">Export CSV</a>';
    echo '<a class="btn secondary" target="_blank" href="' . h($printUrl) . '">Print</a>';
    echo '<a class="btn secondary" target="_blank" href="' . h($pdfUrl) . '">Export PDF</a>';
    // Show Deleted Records toggle button
    $toggleUrl = $base . '?table=' . urlencode($table) . '&action=irregular&q=' . urlencode($q);
    if ($prog !== '') { $toggleUrl .= '&program_id=' . urlencode($prog); }
    if ($year !== '') { $toggleUrl .= '&year_level=' . urlencode($year); }
    if ($showDeletedOnly) {
        echo '<a href="' . h($toggleUrl) . '" class="btn success toggle">Show Active Records</a>';
    } else {
        echo '<a href="' . h($toggleUrl . '&show_deleted=1') . '" class="btn danger toggle">Show Deleted Records</a>';
    }
    echo '</div>';
    echo '</form>';
    echo '</div>';

    echo '<div class="table-container">';
    echo '<table class="grid"><thead><tr>'
        . '<th>Student No</th>'
        . '<th>Student Name</th>'
        . '<th>Program</th>'
        . '<th>Year Level</th>'
        . '<th>Term</th>'
        . '<th>Courses Enrolled</th>'
        . '<th>Actions</th>'
        . '</tr></thead><tbody>';
    if (!empty($rows)) {
        foreach ($rows as $r) {
            $studName = trim((string)($r['last_name'] ?? '') . ', ' . (string)($r['first_name'] ?? ''));
            $program = (string)($r['program_code'] ?? 'N/A');
            $yearLevel = (string)($r['year_level'] ?? 'N/A');
            
            // For irregular enrollments, show courses from irregular_courses field
            // The irregular_courses field contains course IDs, we need to convert to course codes
            $irregularCourseIds = (string)($r['irregular_courses'] ?? '');
            if ($irregularCourseIds !== '') {
                // Fetch course codes for the irregular course IDs
                $courseIds = explode(',', $irregularCourseIds);
                $pdo = db()->pdo();
                $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
                $courseStmt = $pdo->prepare("SELECT course_code FROM tblcourse WHERE course_id IN ($placeholders)");
                $courseStmt->execute($courseIds);
                $courseCodes = $courseStmt->fetchAll(PDO::FETCH_COLUMN);
                $courses = implode(', ', $courseCodes);
            } else {
                $courses = (string)($r['courses_from_sections'] ?? 'N/A');
            }
            
            $enrollId = (string)($r['enrollment_id'] ?? '');
            $isDeleted = !empty($r['deleted_at']);
            echo '<tr>'
                . '<td>' . h((string)($r['student_no'] ?? '')) . '</td>'
                . '<td>' . h($studName) . '</td>'
                . '<td>' . h($program) . '</td>'
                . '<td>' . h($yearLevel) . '</td>'
                . '<td>' . h((string)($r['term_code'] ?? 'N/A')) . '</td>'
                . '<td>' . h($courses) . '</td>'
                . '<td>';
            if ($isDeleted) {
                // Show restore button for deleted records
                echo '<form method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=restore&id=' . urlencode($enrollId)) . '" style="display:inline-block">'
                    . '<button type="submit" class="btn success" onclick="return confirm(\'Restore this enrollment?\');">Restore</button>'
                    . '</form>';
            } else {
                // Show edit and delete buttons for active records
                echo '<a class="btn-action" href="#" onclick="openEditModal(\'' . h($table) . '\', \'' . h($enrollId) . '\'); return false;">Edit</a> '
                    . '<a class="btn-action delete" href="#" onclick="showDeleteModal(\'' . h($base . '?table=' . urlencode($table) . '&action=delete&id=' . urlencode($enrollId)) . '\', \'Are you sure you want to delete this enrollment?\'); return false;">Delete</a>';
            }
            echo '</td>'
                . '</tr>';
        }
    } else {
        echo '<tr><td colspan="7"><em>No irregular enrollments found.</em></td></tr>';
    }
    echo '</tbody></table>';
    echo '</div>';

    // Create form modal (same markup as list view)
    echo '<div class="modal" id="createModal"'
        . '><div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>Add New ' . h(humanize_table($table)) . '</span>'
        . '<span class="close" id="createModalClose">&times;</span>'
        . '</div>'
        . '<div class="modal-body">'
        . form_html($table, $columns, $primaryKey, null, true, false, true)
        . '</div>'
        . '<div class="modal-footer">'
        . '<button type="button" class="btn secondary" id="createModalCloseBtn">Close</button>'
        . '</div>'
        . '</div></div>';

    // Edit form modal (empty body; loaded via AJAX)
    echo '<div class="modal" id="editModal"'
        . '><div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>Edit ' . h(humanize_table($table)) . '</span>'
        . '<span class="close" id="editModalClose" onclick="closeEditModal()">&times;</span>'
        . '</div>'
        . '<div class="modal-body" id="editModalBody"></div>'
        . '<div class="modal-footer">'
        . '<button type="button" class="btn secondary" id="editModalCloseBtn" onclick="closeEditModal()">Close</button>'
        . '</div>'
        . '</div></div>';

    // Delete Confirmation Modal
    echo '<div id="deleteConfirmModal">'
        . '<div class="modal-content">'
        . '<div class="modal-header">⚠️ CONFIRM DELETE</div>'
        . '<div class="modal-body">'
        . '<p id="deleteMessage">Are you sure you want to delete this record?</p>'
        . '</div>'
        . '<div class="modal-footer">'
        . '<button class="btn-cancel" onclick="closeDeleteModal()">Cancel</button>'
        . '<button class="btn-confirm" id="confirmDeleteBtn">Delete</button>'
        . '</div>'
        . '</div>'
        . '</div>';

    echo '<script>
    let deleteUrl = "";

    function showDeleteModal(url, message) {
        deleteUrl = url;
        document.getElementById("deleteMessage").textContent = message || "Are you sure you want to delete this record?";
        document.getElementById("deleteConfirmModal").style.display = "block";
    }

    function closeDeleteModal() {
        document.getElementById("deleteConfirmModal").style.display = "none";
        deleteUrl = "";
    }

    document.getElementById("confirmDeleteBtn").onclick = function() {
        if (deleteUrl) {
            const form = document.createElement("form");
            form.method = "POST";
            form.action = deleteUrl;
            document.body.appendChild(form);
            form.submit();
        }
    };

    window.onclick = function(event) {
        const modal = document.getElementById("deleteConfirmModal");
        if (event.target === modal) {
            closeDeleteModal();
        }
    };
    </script>';

    render_footer();
    exit;
}

// Derived view: Regular enrollments (is_irregular = 0)
if ($table === 'tblenrollment' && $action === 'regular') {
    $q = trim((string)($_GET['q'] ?? ''));
    $prog = trim((string)($_GET['program_id'] ?? ''));
    $year = trim((string)($_GET['year_level'] ?? ''));
    $showDeletedOnly = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
    $pdo = db()->pdo();
    $params = [];
    
    // Modify WHERE clause based on show deleted flag
    if ($showDeletedOnly) {
        $whereParts = ['e.deleted_at IS NOT NULL','(e.is_irregular = 0 OR e.is_irregular IS NULL)'];
    } else {
        $whereParts = ['e.deleted_at IS NULL','sec.deleted_at IS NULL','st.deleted_at IS NULL','(e.is_irregular = 0 OR e.is_irregular IS NULL)'];
    }
    if ($q !== '') {
        $whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
        array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
    }
    if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
    if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
    $where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';

    $sql = 'SELECT MIN(e.enrollment_id) AS enrollment_id, e.student_id, MIN(e.deleted_at) AS deleted_at, st.student_no, st.first_name, st.last_name, sec.term_id, t.term_code, '
         . 'p.program_code, st.year_level, COUNT(DISTINCT e.enrollment_id) AS section_count '
         . 'FROM tblenrollment e '
         . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
         . 'LEFT JOIN tblstudent st ON e.student_id = st.student_id '
         . 'LEFT JOIN tblterm t ON sec.term_id = t.term_id '
         . 'LEFT JOIN tblprogram p ON st.program_id = p.program_id '
         . $where
         . ' GROUP BY e.student_id, sec.term_id, st.student_no, st.first_name, st.last_name, p.program_code, st.year_level, t.term_code '
         . ' ORDER BY st.last_name, st.first_name, t.term_code';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Build export/print URLs for regular enrollments
    $base = base_url();
    $exportUrl = $base . '?table=' . urlencode($table) . '&action=export_csv&view=regular&q=' . urlencode($q);
    $printUrl = $base . '?table=' . urlencode($table) . '&action=print&view=regular&q=' . urlencode($q);
    $pdfUrl = $base . '?table=' . urlencode($table) . '&action=export_pdf&view=regular&q=' . urlencode($q);
    if ($showDeletedOnly) {
        $exportUrl .= '&show_deleted=1';
        $printUrl .= '&show_deleted=1';
        $pdfUrl .= '&show_deleted=1';
    }
    if ($prog !== '') {
        $exportUrl .= '&program_id=' . urlencode($prog);
        $printUrl .= '&program_id=' . urlencode($prog);
        $pdfUrl .= '&program_id=' . urlencode($prog);
    }
    if ($year !== '') {
        $exportUrl .= '&year_level=' . urlencode($year);
        $printUrl .= '&year_level=' . urlencode($year);
        $pdfUrl .= '&year_level=' . urlencode($year);
    }

    render_header('Regular Enrollments');
    echo '<div class="page-header">'
        . '<div class="title">Regular Enrollments</div>'
        . '</div>';

    echo '<div class="toolbar">';
    echo '<form method="get" class="search-form">';
    echo '<input type="hidden" name="table" value="' . h($table) . '">';
    echo '<input type="hidden" name="action" value="regular">';
    if ($showDeletedOnly) { echo '<input type="hidden" name="show_deleted" value="1">'; }
    if ($prog !== '') { echo '<input type="hidden" name="program_id" value="' . h($prog) . '">'; }
    if ($year !== '') { echo '<input type="hidden" name="year_level" value="' . h($year) . '">'; }
    echo '<input class="input short-input" type="text" name="q" placeholder="Search Student" maxlength="100" value="' . h($q) . '">';
    echo '<button class="btn" type="submit">Search</button>';
    echo '<div class="button-row">';
    echo '<a class="btn btn-back" href="' . h($base . '?table=' . urlencode($table)) . '">Back to All Enrollments</a>';
    echo '<a class="btn secondary" href="' . h($exportUrl) . '">Export CSV</a>';
    echo '<a class="btn secondary" target="_blank" href="' . h($printUrl) . '">Print</a>';
    echo '<a class="btn secondary" target="_blank" href="' . h($pdfUrl) . '">Export PDF</a>';
    // Show Deleted Records toggle button
    $toggleUrl = $base . '?table=' . urlencode($table) . '&action=regular&q=' . urlencode($q);
    if ($prog !== '') { $toggleUrl .= '&program_id=' . urlencode($prog); }
    if ($year !== '') { $toggleUrl .= '&year_level=' . urlencode($year); }
    if ($showDeletedOnly) {
        echo '<a href="' . h($toggleUrl) . '" class="btn success toggle">Show Active Records</a>';
    } else {
        echo '<a href="' . h($toggleUrl . '&show_deleted=1') . '" class="btn danger toggle">Show Deleted Records</a>';
    }
    echo '</div>';
    echo '</form>';
    echo '</div>';

    echo '<div class="table-container">';
    echo '<table class="grid"><thead><tr>'
        . '<th>Student No</th>'
        . '<th>Student Name</th>'
        . '<th>Program</th>'
        . '<th>Year Level</th>'
        . '<th>Term</th>'
        . '<th>Actions</th>'
        . '</tr></thead><tbody>';
    if (!empty($rows)) {
        foreach ($rows as $r) {
            $studName = trim((string)($r['last_name'] ?? '') . ', ' . (string)($r['first_name'] ?? ''));
            $program = (string)($r['program_code'] ?? 'N/A');
            $yearLevel = (string)($r['year_level'] ?? 'N/A');
            $enrollId = (string)($r['enrollment_id'] ?? '');
            $isDeleted = !empty($r['deleted_at']);
            echo '<tr>'
                . '<td>' . h((string)($r['student_no'] ?? '')) . '</td>'
                . '<td>' . h($studName) . '</td>'
                . '<td>' . h($program) . '</td>'
                . '<td>' . h($yearLevel) . '</td>'
                . '<td>' . h((string)($r['term_code'] ?? '')) . '</td>'
                . '<td>';
            if ($isDeleted) {
                // Show restore button for deleted records
                echo '<form method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=restore&id=' . urlencode($enrollId)) . '" style="display:inline-block">'
                    . '<button type="submit" class="btn success" onclick="return confirm(\'Restore this enrollment?\');">Restore</button>'
                    . '</form>';
            } else {
                // Show edit and delete buttons for active records
                echo '<a class="btn-action" href="#" onclick="openEditModal(\'' . h($table) . '\', \'' . h($enrollId) . '\'); return false;">Edit</a> '
                    . '<a class="btn-action delete" href="#" onclick="showDeleteModal(\'' . h($base . '?table=' . urlencode($table) . '&action=delete&id=' . urlencode($enrollId)) . '\', \'Are you sure you want to delete this enrollment?\'); return false;">Delete</a>';
            }
            echo '</td>'
                . '</tr>';
        }
    } else {
        echo '<tr><td colspan="6"><em>No regular enrollments found.</em></td></tr>';
    }
    echo '</tbody></table>';
    echo '</div>';

    // Create form modal (hidden by default) for summary page
    echo '<div class="modal" id="createModal">'
        . '<div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>Add New ' . h(humanize_table($table)) . '</span>'
        . '<span class="close" id="createModalClose">&times;</span>'
        . '</div>'
        . '<div class="modal-body">'
        . form_html($table, $columns, $primaryKey, null, true, false, true)
        . '</div>'
        . '<div class="modal-footer">'
        . '<button type="button" class="btn secondary" id="createModalCloseBtn">Close</button>'
        . '</div>'
        . '</div>'
        . '</div>';

    // Edit form modal (empty body, will be filled via AJAX) for summary page
    echo '<div class="modal" id="editModal">'
        . '<div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>Edit ' . h(humanize_table($table)) . '</span>'
        . '<span class="close" id="editModalClose" onclick="closeEditModal()">&times;</span>'
        . '</div>'
        . '<div class="modal-body" id="editModalBody"></div>'
        . '<div class="modal-footer">'
        . '<button type="button" class="btn secondary" id="editModalCloseBtn" onclick="closeEditModal()">Close</button>'
        . '</div>'
        . '</div>'
        . '</div>';

    // Delete Confirmation Modal
    echo '<div id="deleteConfirmModal">'
        . '<div class="modal-content">'
        . '<div class="modal-header">⚠️ CONFIRM DELETE</div>'
        . '<div class="modal-body">'
        . '<p id="deleteMessage">Are you sure you want to delete this record?</p>'
        . '</div>'
        . '<div class="modal-footer">'
        . '<button class="btn-cancel" onclick="closeDeleteModal()">Cancel</button>'
        . '<button class="btn-confirm" id="confirmDeleteBtn">Delete</button>'
        . '</div>'
        . '</div>'
        . '</div>';

    echo '<script>
    let deleteUrl = "";

    function showDeleteModal(url, message) {
        deleteUrl = url;
        document.getElementById("deleteMessage").textContent = message || "Are you sure you want to delete this record?";
        document.getElementById("deleteConfirmModal").style.display = "block";
    }

    function closeDeleteModal() {
        document.getElementById("deleteConfirmModal").style.display = "none";
        deleteUrl = "";
    }

    document.getElementById("confirmDeleteBtn").onclick = function() {
        if (deleteUrl) {
            const form = document.createElement("form");
            form.method = "POST";
            form.action = deleteUrl;
            document.body.appendChild(form);
            form.submit();
        }
    };

    window.onclick = function(event) {
        const modal = document.getElementById("deleteConfirmModal");
        if (event.target === modal) {
            closeDeleteModal();
        }
    };
    </script>';

    render_footer();
    exit;
}

// Main dashboard for tblenrollment: counts per program and year, with action buttons
if ($table === 'tblenrollment' && ($action === '' || $action === 'list')) {
    $pdo = db()->pdo();
    $sql = 'SELECT st.program_id, p.program_code, p.program_name, st.year_level, '
         . 'COUNT(DISTINCT e.student_id) AS student_count, '
         . 'COUNT(DISTINCT CASE WHEN (e.is_irregular = 0 OR e.is_irregular IS NULL) THEN e.student_id END) AS regular_count, '
         . 'COUNT(DISTINCT CASE WHEN e.is_irregular = 1 THEN e.student_id END) AS irregular_count '
         . 'FROM tblenrollment e '
         . 'LEFT JOIN tblstudent st ON e.student_id = st.student_id '
         . 'LEFT JOIN tblprogram p ON st.program_id = p.program_id '
         . 'LEFT JOIN tblsection sec ON e.section_id = sec.section_id '
         . 'WHERE e.deleted_at IS NULL '
         . 'GROUP BY st.program_id, st.year_level '
         . 'ORDER BY COALESCE(p.program_code, \'\'), st.year_level';
    $rows = $pdo->query($sql)->fetchAll();

    render_header('Enrollments Summary');
    echo '<div class="page-header">'
        . '<div class="title">Enrollments</div>'
        . '<div class="subtitle">Summary by Program and Year</div>'
        . '</div>';

    // Build export URLs for summary
    $base = base_url();
    $exportUrl = $base . '?table=tblenrollment&action=export_csv&view=summary';
    $printUrl = $base . '?table=tblenrollment&action=print&view=summary';
    $pdfUrl = $base . '?table=tblenrollment&action=export_pdf&view=summary';

    // Top toolbar with quick actions
    echo '<div class="toolbar-secondary">';
    echo '<a href="#" class="create-button" id="openCreateModal">Add New</a>';
    echo '<a href="' . h(base_url() . '?table=tblenrollment&action=regular') . '" class="btn secondary">View Regular (All)</a>';
    echo '<a href="' . h(base_url() . '?table=tblenrollment&action=irregular') . '" class="btn secondary">View Irregular (All)</a>';
    echo '</div>';

    echo '<div class="table-container">';
    echo '<table class="summary-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Program</th>';
    echo '<th>Year Level</th>';
    echo '<th>Total Students</th>';
    echo '<th>Regular</th>';
    echo '<th>Irregular</th>';
    echo '<th>Actions</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    if (!empty($rows)) {
        foreach ($rows as $r) {
            $progId = (string)$r['program_id'];
            $progLabel = trim((string)($r['program_code'] ?? ''));
            if ($progLabel === '') { $progLabel = (string)($r['program_name'] ?? $progId); }
            $year = (string)($r['year_level'] ?? '');
            $count = (string)($r['student_count'] ?? '0');
            $regularCount = (string)($r['regular_count'] ?? '0');
            $irregularCount = (string)($r['irregular_count'] ?? '0');
            $base = base_url();
            $regUrl = $base . '?table=tblenrollment&action=regular&program_id=' . urlencode($progId) . '&year_level=' . urlencode($year);
            $irrUrl = $base . '?table=tblenrollment&action=irregular&program_id=' . urlencode($progId) . '&year_level=' . urlencode($year);
            
            // Build export URLs for this specific program/year
            $exportCsvUrl = $base . '?table=tblenrollment&action=export_csv&view=summary&program_id=' . urlencode($progId) . '&year_level=' . urlencode($year);
            $printUrl = $base . '?table=tblenrollment&action=print&view=summary&program_id=' . urlencode($progId) . '&year_level=' . urlencode($year);
            $pdfUrl = $base . '?table=tblenrollment&action=export_pdf&view=summary&program_id=' . urlencode($progId) . '&year_level=' . urlencode($year);
            $rowId = 'program-' . $progId . '-year-' . $year;
            $viewStudentsUrl = $base . '?table=tblenrollment&action=view_students&program_id=' . urlencode($progId) . '&year_level=' . urlencode($year);
            
            echo '<tr id="' . $rowId . '" class="summary-row" data-program="' . h($progId) . '" data-year="' . h($year) . '">'
                . '<td>' . h($progLabel) . '</td>'
                . '<td>' . h($year) . '</td>'
                . '<td>' . h($count) . '</td>'
                . '<td>' . h($regularCount) . '</td>'
                . '<td>' . h($irregularCount) . '</td>'
                . '<td class="actions">'
                . '<div class="action-buttons">'
                . '<a class="action-btn view-students" href="' . h($viewStudentsUrl) . '"><i class="fas fa-users"></i>View Students</a>'
                . '<a class="action-btn export-csv" href="' . h($exportCsvUrl) . '"><i class="fas fa-file-csv"></i>CSV</a>'
                . '<a class="action-btn print" target="_blank" href="' . h($printUrl) . '"><i class="fas fa-print"></i>Print</a>'
                . '<a class="action-btn export-pdf" target="_blank" href="' . h($pdfUrl) . '"><i class="fas fa-file-pdf"></i>PDF</a>'
                . '</div>'
                . '</td>'
                . '</tr>';
        }
    } else {
        echo '<tr><td colspan="6"><em>No enrollment data.</em></td></tr>';
    }
    echo '</tbody></table>';
    echo '</div>';

    // Create form modal (hidden by default) for summary page
    echo '<div class="modal" id="createModal">'
        . '<div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>Add New ' . h(humanize_table($table)) . '</span>'
        . '<span class="close" id="createModalClose">&times;</span>'
        . '</div>'
        . '<div class="modal-body">'
        . form_html($table, $columns, $primaryKey, null, true, false, true)
        . '</div>'
        . '<div class="modal-footer">'
        . '<button type="button" class="btn secondary" id="createModalCloseBtn">Close</button>'
        . '</div>'
        . '</div>'
        . '</div>';

    // Edit form modal (empty body, will be filled via AJAX) for summary page
    echo '<div class="modal" id="editModal">'
        . '<div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>Edit ' . h(humanize_table($table)) . '</span>'
        . '<span class="close" id="editModalClose" onclick="closeEditModal()">&times;</span>'
        . '</div>'
        . '<div class="modal-body" id="editModalBody"></div>'
        . '<div class="modal-footer">'
        . '<button type="button" class="btn secondary" id="editModalCloseBtn" onclick="closeEditModal()">Close</button>'
        . '</div>'
        . '</div>'
        . '</div>';

    render_footer();
    exit;
}

// Derived view: Student masterlist per program/year (similar experience to "View Regular")
if ($table === 'tblenrollment' && $action === 'view_students') {
    $programId = (int)($_GET['program_id'] ?? 0);
    $yearLevel = trim((string)($_GET['year_level'] ?? ''));
    $search = trim((string)($_GET['q'] ?? ''));
    
    if (!$programId || $yearLevel === '') {
        header('Location: ' . base_url() . '?table=tblenrollment');
        exit;
    }
    
    $pdo = db()->pdo();
    
    // Fetch program details
    $programStmt = $pdo->prepare('SELECT program_name, program_code FROM tblprogram WHERE program_id = ? AND deleted_at IS NULL');
    $programStmt->execute([$programId]);
    $program = $programStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $programName = $program['program_name'] ?? 'Unknown Program';
    $programCode = $program['program_code'] ?? '';
    
    $students = fetch_program_year_students($pdo, $programId, $yearLevel, $search);
    
    $totalStudents = count($students);
    $regularCount = 0;
    $irregularCount = 0;
    
    foreach ($students as $student) {
        if (!empty($student['is_irregular'])) {
            $irregularCount++;
        } else {
            $regularCount++;
        }
    }
    
    $base = base_url();
    $backUrl = $base . '?table=tblenrollment';
    
    render_header('Student Masterlist');
    echo '<div class="page-header">'
        . '<div class="title">Student Masterlist</div>'
        . '<div class="subtitle">' . h($programName) . ' '
        . ($programCode ? '(' . h($programCode) . ') ' : '')
        . '- Year ' . h($yearLevel) . '</div>'
        . '</div>';
    
    echo '<div class="toolbar">';
    echo '<form method="get" class="search-form">';
    echo '<input type="hidden" name="table" value="' . h($table) . '">';
    echo '<input type="hidden" name="action" value="view_students">';
    echo '<input type="hidden" name="program_id" value="' . h($programId) . '">';
    echo '<input type="hidden" name="year_level" value="' . h($yearLevel) . '">';
    echo '<input class="input short-input" type="text" name="q" placeholder="Search student" maxlength="100" value="' . h($search) . '">';
    echo '<button class="btn" type="submit">Search</button>';
    echo '<div class="button-row">'
        . '<a class="btn btn-back" href="' . h($backUrl) . '">Back to Summary</a>'
        . '</div>';
    echo '</form>';
    echo '</div>';
    
    echo '<div class="summary-stats masterlist-summary">';
    echo '<span class="stat">Total: <strong>' . h((string)$totalStudents) . '</strong></span>';
    echo '<span class="stat">Regular: <strong>' . h((string)$regularCount) . '</strong></span>';
    echo '<span class="stat">Irregular: <strong>' . h((string)$irregularCount) . '</strong></span>';
    echo '</div>';
    
    echo '<div class="table-container">';
    echo '<table class="grid masterlist-table"><thead><tr>'
        . '<th>Student No</th>'
        . '<th>Student Name</th>'
        . '<th>Program</th>'
        . '<th>Year Level</th>'
        . '<th>Enrollment Type</th>'
        . '<th>Sections</th>'
        . '<th>Terms</th>'
        . '<th>First Enrolled</th>'
        . '<th>Last Enrolled</th>'
        . '</tr></thead><tbody>';
    
    if (!empty($students)) {
        foreach ($students as $student) {
            $fullName = trim(($student['last_name'] ?? '') . ', ' . ($student['first_name'] ?? ''));
            $statusClass = $student['is_irregular'] ? 'irregular' : 'regular';
            $statusText = $student['is_irregular'] ? 'Irregular' : 'Regular';
            $sections = $student['section_codes'] ?? '';
            $terms = $student['term_codes'] ?? '';
            $firstEnrolled = $student['first_enrolled_at'] ? date('M d, Y', strtotime($student['first_enrolled_at'])) : 'N/A';
            $lastEnrolled = $student['last_enrolled_at'] ? date('M d, Y', strtotime($student['last_enrolled_at'])) : 'N/A';
            
            echo '<tr>'
                . '<td>' . h($student['student_no'] ?? '') . '</td>'
                . '<td>' . h($fullName) . '</td>'
                . '<td>' . h($student['program_code'] ?? '') . '</td>'
                . '<td>' . h('Year ' . ($student['year_level'] ?? '')) . '</td>'
                . '<td><span class="status-badge ' . h($statusClass) . '">' . h($statusText) . '</span></td>'
                . '<td>' . h($sections !== '' ? $sections : 'N/A') . '</td>'
                . '<td>' . h($terms !== '' ? $terms : 'N/A') . '</td>'
                . '<td>' . h($firstEnrolled) . '</td>'
                . '<td>' . h($lastEnrolled) . '</td>'
                . '</tr>';
        }
    } else {
        echo '<tr><td colspan="9"><em>No students found for this program and year level.</em></td></tr>';
    }
    
    echo '</tbody></table>';
    echo '</div>';
    
    render_footer();
    exit;
}

// Views
render_header(humanize_table($table) . ' - List');

// Success alerts
$success = $_GET['success'] ?? '';
if ($success) {
	$messages = [
		'created' => 'Record created successfully.',
		'updated' => 'Record updated successfully.',
		'deleted' => 'Record deleted successfully.',
		'restored' => 'Record restored successfully.'
	];
	if (isset($messages[$success])) {
		echo '<div class="alert success" id="successAlert">' . h($messages[$success]) . '</div>';
		echo '<script>
		setTimeout(function() {
			const alert = document.getElementById("successAlert");
			if (alert) {
				alert.style.transition = "opacity 0.5s ease";
				alert.style.opacity = "0";
				setTimeout(function() {
					alert.style.display = "none";
				}, 500);
			}
		}, 3000);
		</script>';
	}
}

$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = (int)$cfg['app']['page_size'];
$offset = ($page - 1) * $pageSize;
$showDeletedOnly = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';

// Get filter parameters for student table
$filters = [];
if ($table === 'tblstudent') {
	$programFilter = $_GET['program_filter'] ?? '';
	$yearLevelFilter = $_GET['year_level_filter'] ?? '';
	
	if ($programFilter !== '') {
		$filters['program_id'] = $programFilter;
	}
	if ($yearLevelFilter !== '') {
		$filters['year_level'] = $yearLevelFilter;
	}
}

list($rows, $total) = list_rows($table, $columns, $primaryKey, $pageSize, $offset, $q, $showDeletedOnly, $filters);

// Page header with print metadata
$printDate = date('F d, Y \a\t h:i:s A');
echo '<div class="page-header">'
	. '<img src="pupt_logo.png" alt="PUP Logo" class="print-logo" style="display:none;">'
	. '<div class="print-university" style="display:none;">POLYTECHNIC UNIVERSITY OF THE PHILIPPINES - TAGUIG CAMPUS</div>'
	. '<div class="title">' . h(humanize_table($table)) . '</div>'
	. '<div class="print-meta" style="display:none;">Total Records: ' . $total . '<br>Printed on: ' . $printDate . '</div>'
	. '</div>';

// Build export/print URLs early so we can place buttons wherever needed in the form
$exportUrl = base_url() . '?table=' . urlencode($table) . '&action=export_csv&q=' . urlencode($q);
$printUrl = base_url() . '?table=' . urlencode($table) . '&action=print&q=' . urlencode($q);
$pdfUrl = base_url() . '?table=' . urlencode($table) . '&action=export_pdf&q=' . urlencode($q);
if ($showDeletedOnly) {
    $exportUrl .= '&show_deleted=1';
    $printUrl  .= '&show_deleted=1';
	$pdfUrl    .= '&show_deleted=1';
}
// Add filter parameters to export and print URLs when on student table
if ($table === 'tblstudent') {
    if ($programFilter !== '') {
        $exportUrl .= '&program_filter=' . urlencode($programFilter);
        $printUrl  .= '&program_filter=' . urlencode($programFilter);
		$pdfUrl    .= '&program_filter=' . urlencode($programFilter);
    }
    if ($yearLevelFilter !== '') {
        $exportUrl .= '&year_level_filter=' . urlencode($yearLevelFilter);
        $printUrl  .= '&year_level_filter=' . urlencode($yearLevelFilter);
		$pdfUrl    .= '&year_level_filter=' . urlencode($yearLevelFilter);
    }
}

echo '<div class="toolbar">';
echo '<form method="get" class="search-form">';
echo '<input type="hidden" name="table" value="' . h($table) . '">';
if ($showDeletedOnly) {
    echo '<input type="hidden" name="show_deleted" value="1">';
}

// Add special filters for student table
if ($table === 'tblstudent') {
    // Program filter
    echo '<select class="input" name="program_filter">';
    echo '<option value="">-- All Programs --</option>';
    $pdo = db()->pdo();
    $programStmt = $pdo->query('SELECT program_id, program_name FROM tblprogram WHERE deleted_at IS NULL ORDER BY program_name');
    while ($program = $programStmt->fetch()) {
        $selected = ($programFilter === (string)$program['program_id']) ? ' selected' : '';
        echo '<option value="' . h($program['program_id']) . '"' . $selected . '>' . h($program['program_name']) . '</option>';
    }
    echo '</select>';
    
    // Year level filter
    echo '<select class="input" name="year_level_filter">';
    echo '<option value="">-- All Year Levels --</option>';
    $yearLevels = ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'];
    foreach ($yearLevels as $year) {
        $selected = ($yearLevelFilter === $year) ? ' selected' : '';
        echo '<option value="' . h($year) . '"' . $selected . '>' . h($year) . '</option>';
    }
    echo '</select>';

    // Place search input and button beside the year level dropdown for student table
    echo '<input class="input short-input" type="text" name="q" placeholder="Search Student" maxlength="100" value="' . h($q) . '">';
    echo '<button class="btn" type="submit">Search</button>';

	// Button row directly below the filters and search
	echo '<div class="button-row">'
		. '<a class="btn secondary" href="' . h($exportUrl) . '">Export CSV</a>'
		. '<a class="btn secondary" target="_blank" href="' . h($printUrl) . '">Print</a>'
		. '<a class="btn secondary" target="_blank" href="' . h($pdfUrl) . '">Export PDF</a>';
	// Add toggle button beside export buttons
	if ($showDeletedOnly) {
		echo '<a href="' . h(base_url() . '?table=' . urlencode($table) . '&q=' . urlencode($q)) . '" class="btn success toggle">Show Active Records</a>';
	} else {
		echo '<a href="' . h(base_url() . '?table=' . urlencode($table) . '&show_deleted=1&q=' . urlencode($q)) . '" class="btn danger toggle">Show Deleted Records</a>';
	}
	echo '</div>';
}

// For non-student tables, keep search input/button in the default position
if ($table !== 'tblstudent') {
    echo '<input class="input short-input" type="text" name="q" placeholder="Search ' . h(humanize_table($table)) . '" maxlength="100" value="' . h($q) . '">';
    echo '<button class="btn" type="submit">Search</button>';
	// Add export/print buttons for all other tables as well
	echo '<div class="button-row">'
		. '<a class="btn secondary" href="' . h($exportUrl) . '">Export CSV</a>'
		. '<a class="btn secondary" target="_blank" href="' . h($printUrl) . '">Print</a>'
		. '<a class="btn secondary" target="_blank" href="' . h($pdfUrl) . '">Export PDF</a>';
	// Add toggle button beside export buttons
	if ($showDeletedOnly) {
		echo '<a href="' . h(base_url() . '?table=' . urlencode($table) . '&q=' . urlencode($q)) . '" class="btn success toggle">Show Active Records</a>';
	} else {
		echo '<a href="' . h(base_url() . '?table=' . urlencode($table) . '&show_deleted=1&q=' . urlencode($q)) . '" class="btn danger toggle">Show Deleted Records</a>';
	}
	echo '</div>';
}
echo '</form>';
echo '</div>';

// Create button on separate row
echo '<div class="toolbar-secondary">';
echo '<a href="#" class="create-button" id="openCreateModal">Add New</a>';
// Extra control to view irregular enrollments when on enrollment table
if ($table === 'tblenrollment') {
    if ($action === 'irregular') {
        echo '<a href="' . h(base_url() . '?table=' . urlencode($table)) . '" class="btn secondary">Back to All Enrollments</a>';
    } else {
        echo '<a href="' . h(base_url() . '?table=' . urlencode($table) . '&action=irregular') . '" class="btn secondary">Irregular Enrolled</a>';
    }
}
echo '</div>';

echo '<div class="table-container">';
echo table_html($table, $columns, $rows, $primaryKey, true);
echo '</div>';

// Pagination
$pages = $total > 0 ? (int)ceil($total / $pageSize) : 1;
if ($pages > 1) {
	echo '<div class="pagination">';
	for ($i = 1; $i <= $pages; $i++) {
		$cls = $i === $page ? ' class="active"' : '';
		$href = base_url() . '?table=' . urlencode($table) . '&page=' . $i . '&q=' . urlencode($q);
		if ($showDeletedOnly) {
			$href .= '&show_deleted=1';
		}
		echo '<a' . $cls . ' href="' . h($href) . '">' . $i . '</a>';
	}
	echo '</div>';
}

// Create form modal (hidden by default)
echo '<div class="modal" id="createModal">'
    . '<div class="modal-content">'
    . '<div class="modal-header">'
    . '<span>Add New ' . h(humanize_table($table)) . '</span>'
    . '<span class="close" id="createModalClose">&times;</span>'
    . '</div>'
    . '<div class="modal-body">'
    . form_html($table, $columns, $primaryKey, null, true, false, true)
    . '</div>'
    . '<div class="modal-footer">'
    . '<button type="button" class="btn secondary" id="createModalCloseBtn">Close</button>'
    . '</div>'
    . '</div>'
    . '</div>';

// Edit form modal (empty body, will be filled via AJAX)
echo '<div class="modal" id="editModal">'
    . '<div class="modal-content">'
    . '<div class="modal-header">'
    . '<span>Edit ' . h(humanize_table($table)) . '</span>'
    . '<span class="close" id="editModalClose" onclick="closeEditModal()">&times;</span>'
    . '</div>'
    . '<div class="modal-body" id="editModalBody"></div>'
    . '<div class="modal-footer">'
    . '<button type="button" class="btn secondary" id="editModalCloseBtn" onclick="closeEditModal()">Close</button>'
    . '</div>'
    . '</div>'
    . '</div>';

// Delete Confirmation Modal
echo '<div id="deleteConfirmModal">'
    . '<div class="modal-content">'
    . '<div class="modal-header">⚠️ CONFIRM DELETE</div>'
    . '<div class="modal-body">'
    . '<p id="deleteMessage">Are you sure you want to delete this record?</p>'
    . '</div>'
    . '<div class="modal-footer">'
    . '<button class="btn-cancel" onclick="closeDeleteModal()">Cancel</button>'
    . '<button class="btn-confirm" id="confirmDeleteBtn">Delete</button>'
    . '</div>'
    . '</div>'
    . '</div>';

echo '<script>
let deleteUrl = "";

function showDeleteModal(url, message) {
    deleteUrl = url;
    document.getElementById("deleteMessage").textContent = message || "Are you sure you want to delete this record?";
    document.getElementById("deleteConfirmModal").style.display = "block";
}

function closeDeleteModal() {
    document.getElementById("deleteConfirmModal").style.display = "none";
    deleteUrl = "";
}

document.getElementById("confirmDeleteBtn").onclick = function() {
    if (deleteUrl) {
        // Create a form and submit it as POST
        const form = document.createElement("form");
        form.method = "POST";
        form.action = deleteUrl;
        document.body.appendChild(form);
        form.submit();
    }
};

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById("deleteConfirmModal");
    if (event.target === modal) {
        closeDeleteModal();
    }
};

// Create modal open/close functionality
document.addEventListener("DOMContentLoaded", function() {
    const openCreate = document.getElementById("openCreateModal");
    const createModal = document.getElementById("createModal");
    const closeX = document.getElementById("createModalClose");
    const closeBtn = document.getElementById("createModalCloseBtn");
    
    if (openCreate && createModal) {
        openCreate.addEventListener("click", function(e) {
            e.preventDefault();
            createModal.classList.add("show");
        });
    }
    
    if (closeX) {
        closeX.addEventListener("click", function() {
            createModal.classList.remove("show");
        });
    }
    
    if (closeBtn) {
        closeBtn.addEventListener("click", function() {
            createModal.classList.remove("show");
        });
    }
    
    // Close modal with Escape key
    window.addEventListener("keydown", function(e) {
        if (e.key === "Escape" && createModal && createModal.classList.contains("show")) {
            createModal.classList.remove("show");
        }
    });
    
    // Close modal when clicking outside
    if (createModal) {
        createModal.addEventListener("click", function(event) {
            if (event.target === createModal) {
                createModal.classList.remove("show");
            }
        });
    }
    
    // Edit modal functionality
    function openEditModal(table, id) {
        const editModal = document.getElementById("editModal");
        const editModalBody = document.getElementById("editModalBody");
        if (!editModal || !editModalBody) return;
        
        editModal.classList.add("show");
        editModalBody.innerHTML = "<div style=\"text-align:center;padding:20px;\">Loading...</div>";
        
        fetch("?table=" + encodeURIComponent(table) + "&action=edit_form&id=" + encodeURIComponent(id))
            .then(response => response.text())
            .then(html => {
                editModalBody.innerHTML = html;
            })
            .catch(error => {
                editModalBody.innerHTML = "<div class=\"alert error\">Error loading form: " + error + "</div>";
            });
    }
    
    function closeEditModal() {
        const editModal = document.getElementById("editModal");
        if (editModal) {
            editModal.classList.remove("show");
        }
    }
    
    // Make functions globally available
    window.openEditModal = openEditModal;
    window.closeEditModal = closeEditModal;
    
    const editModalClose = document.getElementById("editModalClose");
    const editModalCloseBtn = document.getElementById("editModalCloseBtn");
    
    if (editModalClose) {
        editModalClose.addEventListener("click", closeEditModal);
    }
    
    if (editModalCloseBtn) {
        editModalCloseBtn.addEventListener("click", closeEditModal);
    }
    
    // Close edit modal when clicking outside
    const editModal = document.getElementById("editModal");
    if (editModal) {
        editModal.addEventListener("click", function(event) {
            if (event.target === editModal) {
                closeEditModal();
            }
        });
    }
});
</script>';

render_footer();

// ---------------- Logic helpers -----------------
function list_rows(string $table, array $columns, ?string $pk, int $limit, int $offset, string $q, bool $showDeletedOnly = false, array $filters = []): array {
	$pdo = db()->pdo();
	$wheres = [];
	$params = [];
	
	// Add soft delete filter based on what we want to show
	if ($showDeletedOnly) {
		// Show only deleted records
		$wheres[] = '`deleted_at` IS NOT NULL';
	} else {
		// Show only active records (default)
		$wheres[] = '`deleted_at` IS NULL';
	}
	
	// Build search conditions (OR across all columns)
	$searchConditions = [];
	if ($q !== '') {
		foreach ($columns as $col) {
			$field = $col['Field'];
			// Skip deleted_at column from search
			// Skip deleted_at and is_deleted from search
			if ($field === 'deleted_at' || $field === 'is_deleted') {
				continue;
			}
			$searchConditions[] = '`' . $field . '` LIKE ?';
			$params[] = '%' . $q . '%';
		}
	}
	
	// If we have search conditions, wrap them in OR and add to wheres
	if (!empty($searchConditions)) {
		$wheres[] = '(' . implode(' OR ', $searchConditions) . ')';
	}
	
	// Add additional filters (AND conditions)
	if (!empty($filters)) {
		foreach ($filters as $field => $value) {
			if ($value !== '' && $value !== null) {
				$wheres[] = '`' . $field . '` = ?';
				$params[] = $value;
			}
		}
	}
	$whereSql = $wheres ? ('WHERE ' . implode(' AND ', $wheres)) : '';
	$order = $pk ? ('ORDER BY `' . $pk . '` DESC') : '';
	$sql = 'SELECT * FROM `' . $table . '` ' . $whereSql . ' ' . $order . ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
	$stmt = $pdo->prepare($sql);
	$stmt->execute($params);
	$rows = $stmt->fetchAll();

	$countSql = 'SELECT COUNT(*) AS cnt FROM `' . $table . '` ' . $whereSql;
	$cstmt = $pdo->prepare($countSql);
	$cstmt->execute($params);
	$total = (int)$cstmt->fetchColumn();
	return [$rows, $total];
}

function table_html(string $table, array $columns, array $rows, ?string $pk, bool $withActions): string {
	$base = base_url();
	$tableClass = $table === 'tblenrollment' ? 'grid enrollment-table' : 'grid';
	$html = '<table class="' . $tableClass . '"><thead><tr>';
	$showActions = $withActions && $pk && $table !== 'tblstudent';
	foreach ($columns as $c) { 
			// Skip deleted_at and is_deleted columns - don't show them in UI
			if ($c['Field'] === 'deleted_at' || $c['Field'] === 'is_deleted') {
			continue;
		}
        
        
        // Special headers for section and enrollment tables
        if ($table === 'tblsection' && $c['Field'] === 'course_id') {
            $html .= '<th data-field="' . h($c['Field']) . '">Course</th>';
        } elseif ($table === 'tblsection' && $c['Field'] === 'term_id') {
            $html .= '<th data-field="' . h($c['Field']) . '">term_code</th>';
        } elseif ($table === 'tblsection' && $c['Field'] === 'instructor_id') {
            $html .= '<th data-field="' . h($c['Field']) . '">Instructor</th>';
        } elseif ($table === 'tblenrollment' && $c['Field'] === 'student_id') {
            $html .= '<th data-field="' . h($c['Field']) . '">Student</th>';
        } elseif ($table === 'tblenrollment' && $c['Field'] === 'section_id') {
            $html .= '<th data-field="' . h($c['Field']) . '">section_code</th>';
        } elseif (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $c['Field'] === 'prereq_course_id') {
            $html .= '<th data-field="' . h($c['Field']) . '">Prerequisite</th>';
        } elseif (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $c['Field'] === 'course_id') {
            $html .= '<th data-field="' . h($c['Field']) . '">Course</th>';
        } else {
            // Format all column names - remove underscores and capitalize
            $headerText = ucwords(str_replace('_', ' ', $c['Field']));
            $html .= '<th data-field="' . h($c['Field']) . '">' . h($headerText) . '</th>';
        }
    }
	if ($showActions) { $html .= '<th>Actions</th>'; }
	$html .= '</tr></thead><tbody>';
	
    // Load lookup data for section/enrollment tables
    $courseData = [];
    $termCodeData = [];
    $instructorData = [];
    $enrollStudentData = [];
    $enrollSectionCode = [];
    $prereqCourseTitleData = [];
    $cpCourseTitleData = [];
    if ($table === 'tblsection') {
        $pdo = db()->pdo();
        // courses
        $stmt = $pdo->query('SELECT course_id, course_title FROM tblcourse');
        while ($row = $stmt->fetch()) {
            $courseData[$row['course_id']] = $row['course_title'];
        }
        // terms
        $tstmt = $pdo->query('SELECT term_id, term_code FROM tblterm');
        while ($t = $tstmt->fetch()) {
            $termCodeData[$t['term_id']] = $t['term_code'];
        }
        // instructors
        $istmt = $pdo->query('SELECT instructor_id, first_name, last_name FROM tblinstructor');
        while ($i = $istmt->fetch()) {
            $full = trim((string)($i['first_name'] ?? '') . ' ' . (string)($i['last_name'] ?? ''));
            if ($full === '') { $full = (string)$i['instructor_id']; }
            $instructorData[$i['instructor_id']] = $full;
        }
    }
    if ($table === 'tblenrollment') {
        $pdo = db()->pdo();
        $sstmt = $pdo->query('SELECT student_id, student_no, first_name, last_name FROM tblstudent');
        while ($s = $sstmt->fetch()) {
            $studNo = (string)($s['student_no'] ?? '');
            $fname = (string)($s['first_name'] ?? '');
            $lname = (string)($s['last_name'] ?? '');
            $fullName = trim($fname . ' ' . $lname);
            $label = trim($studNo . ($fullName !== '' ? ' - ' . $fullName : ''));
            if ($label === '') { $label = (string)$s['student_id']; }
            $enrollStudentData[$s['student_id']] = $label;
        }
        // Map section_id to section_code from tblsection
        $cstmt = $pdo->query('SELECT section_id, section_code FROM tblsection');
        while ($c = $cstmt->fetch()) {
            $enrollSectionCode[$c['section_id']] = (string)($c['section_code'] ?? '');
        }
    }
    if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true)) {
        $pdo = db()->pdo();
        // Load course titles for both course_id and prereq_course_id
        $stmt = $pdo->query('SELECT course_id, course_code, course_title FROM tblcourse');
        while ($row = $stmt->fetch()) {
            $label = trim((string)($row['course_code'] ?? '') . ' - ' . (string)($row['course_title'] ?? ''));
            if ($label === ' - ') { $label = (string)$row['course_id']; }
            $cpCourseTitleData[$row['course_id']] = $label;
            $prereqCourseTitleData[$row['course_id']] = $label;
        }
    }
	
	foreach ($rows as $r) {
		// Consider a row deleted if either deleted_at is set or legacy is_deleted flag is truthy
		$isDeleted = !empty($r['deleted_at']) || !empty($r['is_deleted']);
		$rowClass = $isDeleted ? ' class="deleted"' : '';
		$html .= '<tr' . $rowClass . '>';
		foreach ($columns as $c) {
			// Skip deleted_at and is_deleted columns - don't show them in UI
			if ($c['Field'] === 'deleted_at' || $c['Field'] === 'is_deleted') {
				continue;
			}
			
			$val = $r[$c['Field']] ?? '';
			
            // Special handling for section/enrollment table fields
            if ($table === 'tblsection' && $c['Field'] === 'course_id') {
                $displayVal = $courseData[$val] ?? $val;
                $html .= '<td data-field="' . h($c['Field']) . '">' . h((string)$displayVal) . '</td>';
            } elseif ($table === 'tblsection' && $c['Field'] === 'term_id') {
                $displayVal = $termCodeData[$val] ?? $val;
                $html .= '<td data-field="' . h($c['Field']) . '">' . h((string)$displayVal) . '</td>';
            } elseif ($table === 'tblsection' && $c['Field'] === 'instructor_id') {
                $displayVal = $instructorData[$val] ?? $val;
                $html .= '<td data-field="' . h($c['Field']) . '">' . h((string)$displayVal) . '</td>';
            } elseif ($table === 'tblenrollment' && $c['Field'] === 'student_id') {
                $displayVal = $enrollStudentData[$val] ?? $val;
                $html .= '<td data-field="' . h($c['Field']) . '">' . h((string)$displayVal) . '</td>';
            } elseif ($table === 'tblenrollment' && $c['Field'] === 'section_id') {
                // Display section_code for section_id
                $displayVal = $enrollSectionCode[$val] ?? $val;
                $html .= '<td data-field="' . h($c['Field']) . '">' . h((string)$displayVal) . '</td>';
            } elseif (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $c['Field'] === 'prereq_course_id') {
                $displayVal = $prereqCourseTitleData[$val] ?? $val;
                $html .= '<td data-field="' . h($c['Field']) . '">' . h((string)$displayVal) . '</td>';
            } elseif (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true) && $c['Field'] === 'course_id') {
                $displayVal = $cpCourseTitleData[$val] ?? $val;
                $html .= '<td data-field="' . h($c['Field']) . '">' . h((string)$displayVal) . '</td>';
            } else {
                $html .= '<td data-field="' . h($c['Field']) . '">' . h((string)$val) . '</td>';
            }
		}
        if ($showActions) {
            $id = $r[$pk];
            $html .= '<td class="actions">';
            
            if ($isDeleted) {
                // Show restore button for deleted records
                $html .= '<form method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=restore&id=' . urlencode((string)$id)) . '" style="display:inline-block">'
                    . '<button type="submit" class="btn success" onclick="return confirm(\'Restore this record?\')">Restore</button>'
                    . '</form>';
            } else {
                // Show edit (modal) and delete buttons for active records
                $deleteUrl = $base . '?table=' . urlencode($table) . '&action=delete&id=' . urlencode((string)$id);
                $html .= '<a class="btn-action" href="#" onclick="openEditModal(\'' . h($table) . '\',' . h((string)$id) . '); return false;">Edit</a>'
                    . '<a class="btn-action delete" href="#" onclick="showDeleteModal(\'' . h($deleteUrl) . '\', \'Are you sure you want to delete this record?\'); return false;">Delete</a>';
            }
            $html .= '</td>';
        }
		$html .= '</tr>';
	}
	if (empty($rows)) {
		$colspan = count($columns) + ($showActions ? 1 : 0);
		$html .= '<tr><td colspan="' . $colspan . '"><em>No records</em></td></tr>';
	}
	$html .= '</tbody></table>';
	return $html;
}

function is_auto_increment_pk(array $columns, ?string $pk): bool {
	if (!$pk) return false;
	foreach ($columns as $c) {
		if (($c['Field'] ?? null) === $pk) {
			$extra = strtolower((string)($c['Extra'] ?? ''));
			return str_contains($extra, 'auto_increment');
		}
	}
	return false;
}

function form_html(string $table, array $columns, ?string $pk, ?array $row, bool $forceOpen = false, bool $wrap = true, bool $isModal = false): string {
	$base = base_url();
	$isEdit = $row !== null;
	$action = $isEdit ? 'update' : 'create';
    $html = '';
    if ($wrap) {
        $html .= '<details class="form-panel"' . (($isEdit || $forceOpen) ? ' open' : '') . '><summary>' . ($isEdit ? 'Edit' : 'Create new') . ' ' . h(humanize_table($table)) . '</summary>';
    }
    $html .= '<form method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=' . $action . ($isEdit && $pk && isset($row[$pk]) ? '&id=' . urlencode((string)$row[$pk]) : '')) . '">';
	$pkIsAuto = is_auto_increment_pk($columns, $pk);
    $fks = db()->getForeignKeys($table);
    // Check if this is course_prerequisite table
    $isPrereqTable = (stripos($table, 'course') !== false && stripos($table, 'prerequisite') !== false);
    
    foreach ($columns as $c) {
		$field = $c['Field'];
		$type = strtolower((string)$c['Type']);
        
	// Never show deleted_at or is_deleted in any form
	if ($field === 'deleted_at' || $field === 'is_deleted') { continue; }
        // Hide system-managed irregular fields in enrollment forms
        if ($table === 'tblenrollment' && in_array($field, ['is_irregular','irregular_courses'], true)) { continue; }
        // Current value for edit, or empty for create THS
        $val = $isEdit ? ($row[$field] ?? '') : '';

        // FIRST: Handle course prerequisite table - must come before primary key check
        // This table has a composite primary key (course_id, prereq_course_id) so we need both fields
        if ($isPrereqTable && $field === 'course_id') {
            // Dropdown for selecting the main course
            $courseOptions = load_fk_options('tblcourse', 'course_id');
            $html .= '<div class="form-row">'
                . '<label>Course <span style="color: #e74c3c;">*</span></label>'
                . '<select name="' . h($field) . '" required><option value="">-- Select Course --</option>';
            foreach ($courseOptions as $opt) {
                $selected = ((string)$val !== '' && (string)$val === (string)$opt['course_id']) ? ' selected' : '';
                // Display format: "course_code - course_title"
                $courseCode = $opt['course_code'] ?? '';
                $courseTitle = $opt['course_title'] ?? '';
                if ($courseCode && $courseTitle) {
                    $label = $courseCode . ' - ' . $courseTitle;
                } elseif ($courseTitle) {
                    $label = $courseTitle;
                } elseif ($courseCode) {
                    $label = $courseCode;
                } else {
                    $label = $opt['course_id'];
                }
                $html .= '<option value="' . h((string)$opt['course_id']) . '"' . $selected . '>' . h($label) . '</option>';
            }
            $html .= '</select></div>';
            continue;
        }
        
        if ($isPrereqTable && $field === 'prereq_course_id') {
            // Dropdown for selecting the prerequisite course
            $courseOptions = load_fk_options('tblcourse', 'course_id');
            $html .= '<div class="form-row">'
                . '<label>Prerequisite Course <span style="color: #e74c3c;">*</span></label>'
                . '<select name="' . h($field) . '" required><option value="">-- Select Prerequisite Course --</option>';
            foreach ($courseOptions as $opt) {
                $selected = ((string)$val !== '' && (string)$val === (string)$opt['course_id']) ? ' selected' : '';
                // Display format: "course_code - course_title"
                $courseCode = $opt['course_code'] ?? '';
                $courseTitle = $opt['course_title'] ?? '';
                if ($courseCode && $courseTitle) {
                    $label = $courseCode . ' - ' . $courseTitle;
                } elseif ($courseTitle) {
                    $label = $courseTitle;
                } elseif ($courseCode) {
                    $label = $courseCode;
                } else {
                    $label = $opt['course_id'];
                }
                $html .= '<option value="' . h((string)$opt['course_id']) . '"' . $selected . '>' . h($label) . '</option>';
            }
            $html .= '</select></div>';
            continue;
        }

        // Skip primary key fields for other tables (but not for prerequisite table which needs both fields)
        if (!$isPrereqTable && $pk && $field === $pk) { continue; }

        // Special handling for section and enrollment tables
        if ($table === 'tblsection') {
			if ($field === 'section_code') {
				// Dropdown with program_code and year_level combination
				$programOptions = load_fk_options('tblprogram', 'program_code');
				$yearLevels = ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'];
				$html .= '<div class="form-row">'
					. '<label>' . h(format_field_label($field)) . '</label>'
					. '<select name="' . h($field) . '"><option value="">-- Select Program & Year --</option>';
				
				foreach ($programOptions as $program) {
					foreach ($yearLevels as $year) {
						$sectionCode = $program['program_code'] . '-' . substr($year, 0, 1); // e.g., "BSIT-1", "BSCS-2"
						$selected = ((string)$val === $sectionCode) ? ' selected' : '';
						$label = $program['program_code'] . ' - ' . $year . ' (' . ($program['program_name'] ?? '') . ')';
						$html .= '<option value="' . h($sectionCode) . '"' . $selected . '>' . h($label) . '</option>';
					}
				}
				$html .= '</select></div>';
				continue;
			}
			
			if ($field === 'course_id') {
				// Display course_title (full course name) instead of course_id
				$courseOptions = load_fk_options('tblcourse', 'course_id');
				$html .= '<div class="form-row">'
					. '<label>Course</label>'
					. '<select name="' . h($field) . '"><option value="">-- Select Course --</option>';
				foreach ($courseOptions as $opt) {
					$selected = ((string)$val !== '' && (string)$val === (string)$opt['course_id']) ? ' selected' : '';
					$label = $opt['course_title'] ?? $opt['course_id']; // Show full course title like "Basic Computer Hardware Servicing"
					$html .= '<option value="' . h((string)$opt['course_id']) . '"' . $selected . '>' . h($label) . '</option>';
				}
				$html .= '</select></div>';
				continue;
			}
			
            if ($field === 'term_id') {
                // Display term_code for selection (store term_id)
                $termOptions = load_fk_options('tblterm', 'term_id');
                $html .= '<div class="form-row">'
                    . '<label>Term</label>'
                    . '<select name="' . h($field) . '"><option value="">-- Select Term --</option>';
                foreach ($termOptions as $opt) {
                    $selected = ((string)$val !== '' && (string)$val === (string)$opt['term_id']) ? ' selected' : '';
                    $label = $opt['term_code'] ?? $opt['term_name'] ?? $opt['term_id'];
                    $html .= '<option value="' . h((string)$opt['term_id']) . '"' . $selected . '>' . h($label) . '</option>';
                }
                $html .= '</select></div>';
                continue;
            }
			
			if ($field === 'instructor_id') {
				// Display instructor name instead of instructor_id
				$instructorOptions = load_fk_options('tblinstructor', 'instructor_id');
				$html .= '<div class="form-row">'
					. '<label>Instructor</label>'
					. '<select name="' . h($field) . '"><option value="">-- Select Instructor --</option>';
				foreach ($instructorOptions as $opt) {
					$selected = ((string)$val !== '' && (string)$val === (string)$opt['instructor_id']) ? ' selected' : '';
					$label = ($opt['first_name'] ?? '') . ' ' . ($opt['last_name'] ?? '');
					if (trim($label) === '') {
						$label = $opt['instructor_id'];
					}
					$html .= '<option value="' . h((string)$opt['instructor_id']) . '"' . $selected . '>' . h($label) . '</option>';
				}
				$html .= '</select></div>';
				continue;
			}
			
			if ($field === 'day_pattern') {
				// Dropdown for days Mon-Sat
				$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
				$html .= '<div class="form-row">'
					. '<label>' . h(format_field_label($field)) . '</label>'
					. '<select name="' . h($field) . '"><option value="">-- Select Day --</option>';
				foreach ($days as $day) {
					$selected = ((string)$val === $day) ? ' selected' : '';
					$html .= '<option value="' . h($day) . '"' . $selected . '>' . h($day) . '</option>';
				}
				$html .= '</select></div>';
				continue;
			}
		}

		// Student table specific fields
		if ($table === 'tblstudent') {
			if ($field === 'gender') {
				// Gender dropdown with Male and Female options
				$genders = ['Male', 'Female'];
				$html .= '<div class="form-row">'
					. '<label>Gender</label>'
					. '<select name="' . h($field) . '"><option value="">-- Select Gender --</option>';
				foreach ($genders as $gender) {
					$selected = ((string)$val === $gender) ? ' selected' : '';
					$html .= '<option value="' . h($gender) . '"' . $selected . '>' . h($gender) . '</option>';
				}
				$html .= '</select></div>';
				continue;
			}
		}

		if ($table === 'tblenrollment') {
			if ($field === 'student_id') {
				// Display student names instead of just IDs
				$studentOptions = load_fk_options('tblstudent', 'student_id');
				$html .= '<div class="form-row">'
					. '<label>Student</label>'
					. '<select name="' . h($field) . '"><option value="">-- Select Student --</option>';
				foreach ($studentOptions as $opt) {
					$selected = ((string)$val !== '' && (string)$val === (string)$opt['student_id']) ? ' selected' : '';
					$studNo = (string)($opt['student_no'] ?? '');
					$fname = (string)($opt['first_name'] ?? '');
					$lname = (string)($opt['last_name'] ?? '');
					$fullName = trim($fname . ' ' . $lname);
					$label = trim($studNo . ($fullName !== '' ? ' - ' . $fullName : ''));
					if ($label === '') { $label = (string)$opt['student_id']; }
					$html .= '<option value="' . h((string)$opt['student_id']) . '"' . $selected . '>' . h($label) . '</option>';
				}
				$html .= '</select></div>';
				continue;
			}

			if ($field === 'section_id') {
				// Enrollment Type toggle (Regular vs Irregular)
				$enType = $_POST['enrollment_type'] ?? 'Regular';
				$html .= '<div class="form-row">'
					. '<label>Enrollment Type</label>'
					. '<select name="enrollment_type" id="enrollment_type" onchange="(function(et){var reg=document.getElementById(&#39;regular_section_row&#39;);var irr=document.getElementById(&#39;irregular_sections_row&#39;);var single=document.getElementById(&#39;section_id_single&#39;);if(!reg||!irr)return;if(et.value===&#39;Irregular&#39;){irr.style.display=&quot;&quot;;reg.style.display=&quot;none&quot;;if(single){single.value=&quot;&quot;;single.setAttribute(&#39;disabled&#39;,&#39;disabled&#39;);}}else{irr.style.display=&quot;none&quot;;reg.style.display=&quot;&quot;;if(single){single.removeAttribute(&#39;disabled&#39;);}}})(this)">'
					. '<option value="Regular"' . ($enType === 'Regular' ? ' selected' : '') . '>Regular</option>'
					. '<option value="Irregular"' . ($enType === 'Irregular' ? ' selected' : '') . '>Irregular</option>'
					. '</select>'
					. '</div>';

				// Load sections and courses for selectors
				$sectionOptions = load_fk_options('tblsection', 'section_id');
				$courseOptions = load_fk_options('tblcourse', 'course_id');

				// Group sections by section_code to avoid duplicates
				$uniqueSections = [];
				$seenCodes = [];
				foreach ($sectionOptions as $opt) {
					$code = $opt['section_code'] ?? $opt['section_id'];
					if (!in_array($code, $seenCodes, true)) {
						$seenCodes[] = $code;
						$uniqueSections[] = $opt;
					}
				}

				// Compute initial visibility based on current selection
				$regStyle = ($enType === 'Irregular') ? ' style="display:none"' : '';
				$irrStyle = ($enType === 'Irregular') ? '' : ' style="display:none"';

				// Regular: single section selector
				$html .= '<div class="form-row" id="regular_section_row"' . $regStyle . '>'
					. '<label>Section</label>'
					. '<select name="' . h($field) . '" id="section_id_single"><option value="">-- Select Section --</option>';
				foreach ($uniqueSections as $opt) {
					$selected = ((string)$val !== '' && (string)$val === (string)$opt['section_id']) ? ' selected' : '';
					$label = $opt['section_code'] ?? $opt['section_id'];
					$html .= '<option value="' . h((string)$opt['section_id']) . '"' . $selected . '>' . h($label) . '</option>';
				}
				$html .= '</select></div>';

				// Irregular: multi-select for COURSES
				$postedCourses = isset($_POST['course_ids']) && is_array($_POST['course_ids']) ? $_POST['course_ids'] : [];
				$html .= '<div class="form-row" id="irregular_sections_row"' . $irrStyle . '>'
					. '<label>Courses</label>'
					. '<select multiple size="8" name="course_ids[]" id="course_ids_multi">';
				foreach ($courseOptions as $opt) {
					$sel = in_array((string)$opt['course_id'], array_map('strval', $postedCourses), true) ? ' selected' : '';
					$label = $opt['course_title'] ?? $opt['course_code'] ?? $opt['course_id'];
					$html .= '<option value="' . h((string)$opt['course_id']) . '"' . $sel . '>' . h($label) . '</option>';
				}
				$html .= '</select></div>';

				// Toggle script
				$html .= '<script>(function(){\n'
					. 'var et = document.getElementById("enrollment_type");\n'
					. 'var regRow = document.getElementById("regular_section_row");\n'
					. 'var irrRow = document.getElementById("irregular_sections_row");\n'
					. 'function sync(){\n'
					. '  if (!et) return;\n'
					. '  if (et.value === "Irregular"){\n'
					. '    irrRow.style.display = "";\n'
					. '    regRow.style.display = "none";\n'
					. '    var single = document.getElementById("section_id_single"); if (single) single.value = "";\n'
					. '  } else {\n'
					. '    irrRow.style.display = "none";\n'
					. '    regRow.style.display = "";\n'
					. '  }\n'
					. '}\n'
					. 'if (et) { et.addEventListener("change", sync); setTimeout(sync,0); }\n'
					. '})();</script>';
				continue;
			}

			if ($field === 'status') {
				$statuses = ['Withdraw', 'Enrolled', 'Drop', 'Unenrolled', 'Failed'];
				$html .= '<div class="form-row">'
					. '<label>Status</label>'
					. '<select name="' . h($field) . '"><option value="">-- Select Status --</option>';
				foreach ($statuses as $st) {
					$selected = ((string)$val === $st) ? ' selected' : '';
					$html .= '<option value="' . h($st) . '"' . $selected . '>' . h($st) . '</option>';
				}
				$html .= '</select></div>';
				continue;
			}

			if ($field === 'letter_grade') {
				$grades = ['A', 'B', 'C', 'W', 'INC', 'D'];
				$html .= '<div class="form-row">'
					. '<label>Letter Grade</label>'
					. '<select name="' . h($field) . '"><option value="">-- Select Grade --</option>';
				foreach ($grades as $g) {
					$selected = ((string)$val === $g) ? ' selected' : '';
					$html .= '<option value="' . h($g) . '"' . $selected . '>' . h($g) . '</option>';
				}
				$html .= '</select></div>';
				continue;
			}
		}

		// Skip generic FK handler for course_prerequisite table fields (already handled at top of loop)
		if ($isPrereqTable && ($field === 'course_id' || $field === 'prereq_course_id')) {
			// Already handled above, skip
		} elseif (isset($fks[$field])) {
			list($refTable, $refCol) = $fks[$field];
			$options = load_fk_options($refTable, $refCol);
			$html .= '<div class="form-row">'
				. '<label>' . h(format_field_label($field)) . '</label>'
				. '<select name="' . h($field) . '"><option value="">-- Select --</option>';
			foreach ($options as $opt) {
				$selected = ((string)$val !== '' && (string)$val === (string)$opt[$refCol]) ? ' selected' : '';
				// Try to find a label column on the ref table
				$label = derive_label($opt);
				$html .= '<option value="' . h((string)$opt[$refCol]) . '"' . $selected . '>' . h($label) . '</option>';
			}
			$html .= '</select></div>';
		} else {
			$inputType = 'text';
			if (preg_match('/int|decimal|float|double|numeric/i', $type)) { $inputType = 'number'; }
			if (preg_match('/date/i', $type) && !preg_match('/time/i', $type)) { $inputType = 'date'; }
			if (preg_match('/time/i', $type) && !preg_match('/date/i', $type)) { $inputType = 'time'; }
			if (preg_match('/varchar\((\d+)\)/i', $type, $m)) { $maxlength = (int)$m[1]; } else { $maxlength = null; }
			
			// Add optional indicator for middle_initial field
			$labelText = h(format_field_label($field));
			if ($field === 'middle_initial') {
				$labelText .= ' <span style="color: #7f8c8d; font-size: 11px; font-weight: normal;">(Optional)</span>';
			}
			
			$html .= '<div class="form-row">'
				. '<label>' . $labelText . '</label>'
				. '<input name="' . h($field) . '" type="' . h($inputType) . '" value="' . h((string)$val) . '"' . ($maxlength ? ' maxlength="' . $maxlength . '"' : '') . '>'
				. '</div>';
		}
	}
	$html .= '<div class="form-actions">'
		. '<button type="submit">' . ($isEdit ? 'Update' : 'Create') . '</button>'
		. ($isEdit ? '<a class="button" href="' . h($base . '?table=' . urlencode($table)) . '">Cancel</a>' : '')
		. '</div>';
    $html .= '</form>';
    if ($wrap) { $html .= '</details>'; }
	return $html;
}

function create_row(string $table, array $columns, ?string $pk, array $data): void {
	$pdo = db()->pdo();
	$pkIsAuto = is_auto_increment_pk($columns, $pk);
	$fields = [];
	$placeholders = [];
	$params = [];
	foreach ($columns as $c) {
		$field = $c['Field'];
		// Skip primary key (if auto-increment) and deleted_at field (should always be NULL for new records)
		if ($pk && $field === $pk && $pkIsAuto) { continue; }
		// Don't include system-managed soft-delete columns in inserts
		if ($field === 'deleted_at' || $field === 'is_deleted') { continue; }
		$fields[] = '`' . $field . '`';
		$placeholders[] = '?';
		$val = $data[$field] ?? null;
		// Normalize empty strings to NULL for numeric/FK columns
		$type = strtolower((string)$c['Type']);
		if ($val === '' && (preg_match('/int|decimal|float|double|numeric/i', $type) || isset(db()->getForeignKeys($table)[$field]))) {
			$val = null;
		}
        if ($pk && $field === $pk && !$pkIsAuto) {
			// Fallback: auto-generate PK if not provided by user
			$provided = $val;
			if ($provided === null || $provided === '') {
                $params[] = next_pk_dense_value($table, $pk, $pdo);
			} else {
				$params[] = $provided;
			}
		} else {
			$params[] = $val;
		}
	}
	$sql = 'INSERT INTO `' . $table . '` (' . implode(',', $fields) . ') VALUES (' . implode(',', $placeholders) . ')';
	$stmt = $pdo->prepare($sql);
	$stmt->execute($params);
}

function update_row(string $table, array $columns, ?string $pk, $id, array $data): void {
	if (!$pk) return;
	$pdo = db()->pdo();
	$sets = [];
	$params = [];
	foreach ($columns as $c) {
		$field = $c['Field'];
		// Skip primary key and soft-delete columns (managed by delete/restore functions)
		if ($field === $pk || $field === 'deleted_at' || $field === 'is_deleted') continue;
		$sets[] = '`' . $field . '` = ?';
		$params[] = $data[$field] ?? null;
	}
	$params[] = $id;
	$sql = 'UPDATE `' . $table . '` SET ' . implode(',', $sets) . ' WHERE `' . $pk . '` = ? AND `deleted_at` IS NULL';
	$stmt = $pdo->prepare($sql);
	$stmt->execute($params);
}

function delete_row(string $table, ?string $pk, $id): ?string {
    if (!$pk) return null;
    $pdo = db()->pdo();
    try {
		// Soft delete: set deleted_at timestamp instead of actually deleting
		// If the legacy `is_deleted` column exists, update it as well for compatibility
		$hasIsDeleted = false;
		try {
			$cols = db()->getColumns($table);
			foreach ($cols as $c) {
				if (isset($c['Field']) && $c['Field'] === 'is_deleted') { $hasIsDeleted = true; break; }
			}
		} catch (Throwable $ex) {
			// If getColumns fails for any reason, continue with deleted_at only
			$hasIsDeleted = false;
		}

		if ($hasIsDeleted) {
			$sql = 'UPDATE `' . $table . '` SET `deleted_at` = NOW(), `is_deleted` = 1 WHERE `' . $pk . '` = ? AND `deleted_at` IS NULL';
		} else {
			$sql = 'UPDATE `' . $table . '` SET `deleted_at` = NOW() WHERE `' . $pk . '` = ? AND `deleted_at` IS NULL';
		}
		$stmt = $pdo->prepare($sql);
		$stmt->execute([$id]);

		if ($stmt->rowCount() === 0) {
			return 'Record not found or already deleted.';
		}
		return null;
    } catch (PDOException $e) {
        return 'Delete failed: ' . $e->getMessage();
    }
}

function restore_row(string $table, ?string $pk, $id): ?string {
    if (!$pk) return null;
    $pdo = db()->pdo();
    try {
		// Restore: set deleted_at to NULL (and clear is_deleted if present)
		$hasIsDeleted = false;
		try {
			$cols = db()->getColumns($table);
			foreach ($cols as $c) {
				if (isset($c['Field']) && $c['Field'] === 'is_deleted') { $hasIsDeleted = true; break; }
			}
		} catch (Throwable $ex) {
			$hasIsDeleted = false;
		}

		if ($hasIsDeleted) {
			$sql = 'UPDATE `' . $table . '` SET `deleted_at` = NULL, `is_deleted` = 0 WHERE `' . $pk . '` = ? AND `deleted_at` IS NOT NULL';
		} else {
			$sql = 'UPDATE `' . $table . '` SET `deleted_at` = NULL WHERE `' . $pk . '` = ? AND `deleted_at` IS NOT NULL';
		}
		$stmt = $pdo->prepare($sql);
		$stmt->execute([$id]);

		if ($stmt->rowCount() === 0) {
			return 'Record not found or not deleted.';
		}
		return null;
    } catch (PDOException $e) {
        return 'Restore failed: ' . $e->getMessage();
    }
}

// Edit view loader
if ($action === 'edit_form' && $primaryKey) {
	$pdo = db()->pdo();
	$id = $_GET['id'] ?? '';
	// Only allow editing of non-deleted records
	$stmt = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE `' . $primaryKey . '` = ? AND `deleted_at` IS NULL');
	$stmt->execute([$id]);
	$row = $stmt->fetch();
	if (!$row) {
		echo '<div class="alert error">Record not found or has been deleted.</div>';
		exit;
	}
	echo form_html($table, $columns, $primaryKey, $row, false, false, true);
	exit;
}

function validate_required_fields(array $columns, ?string $pk, array $data): array {
	$errors = [];
	$pkIsAuto = is_auto_increment_pk($columns, $pk);
	foreach ($columns as $c) {
		$field = $c['Field'];
		$nullAllowed = strtolower((string)$c['Null']) === 'yes';
		// Skip PK: either auto-increment or we will auto-generate a next value
		if ($pk && $field === $pk) { continue; }
		// Skip middle_initial - make it optional for student table
		if ($field === 'middle_initial') { continue; }
		// Skip system-managed soft-delete columns
		if ($field === 'deleted_at' || $field === 'is_deleted') { continue; }
		// consider NOT NULL fields without default as required
		$hasDefault = ($c['Default'] !== null);
		if (!$nullAllowed && !$hasDefault) {
			$value = $data[$field] ?? null;
			if ($value === null || $value === '') {
				$errors[] = $field . ' is required.';
			}
		}
	}
	return $errors;
}

function next_pk_dense_value(string $table, string $pk, PDO $pdo) {
    $t = str_replace('`','',$table);
    $c = str_replace('`','',$pk);
    // If 1 is missing, use 1
    $stmt = $pdo->query('SELECT 1 FROM `'.$t.'` WHERE `'.$c.'` = 1 LIMIT 1');
    if (!$stmt->fetch()) { return 1; }
    // Find smallest gap: rows r where no row with id = r.id + 1
    $sql = 'SELECT MIN(a.`'.$c.'`) + 1 AS next_id
            FROM `'.$t.'` a
            LEFT JOIN `'.$t.'` b ON b.`'.$c.'` = a.`'.$c.'` + 1
            WHERE b.`'.$c.'` IS NULL';
    $gapStmt = $pdo->query($sql);
    $next = (int)$gapStmt->fetchColumn();
    if ($next > 0) { return $next; }
    // No gaps; use max + 1
    $maxStmt = $pdo->query('SELECT COALESCE(MAX(`'.$c.'`),0) + 1 FROM `'.$t.'`');
    return (int)$maxStmt->fetchColumn();
}

function load_fk_options(string $refTable, string $refCol): array {
	$pdo = db()->pdo();
	$stmt = $pdo->query('SELECT * FROM `' . str_replace('`','',$refTable) . '` ORDER BY `' . str_replace('`','',$refCol) . '` ASC LIMIT 1000');
	return $stmt->fetchAll();
}

function derive_label(array $row): string {
	// Prefer common label fields
	$preferred = ['name', 'dept_name', 'dept_code', 'program_name', 'program_code', 'course_title', 'course_code', 'last_name', 'first_name', 'section_code', 'room_code', 'term_code', 'student_no', 'email'];
	foreach ($preferred as $p) {
		if (array_key_exists($p, $row) && $row[$p] !== null && $row[$p] !== '') {
			return is_array($row[$p]) ? '' : (string)$row[$p];
		}
	}
	// Fallback: first non-null scalar value
	foreach ($row as $k => $v) {
		if ($v !== null && !is_array($v)) return (string)$v;
	}
	return (string)($row[array_key_first($row)] ?? '');
}

function format_field_label(string $field): string {
	// Remove underscores and capitalize each word
	return ucwords(str_replace('_', ' ', $field));
}

// Debug endpoint to test if the handler is being hit
if ($action === 'test_endpoint') {
    // Clear any previous output
    if (ob_get_level()) ob_end_clean();
    
    // Set headers
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    
    // Send test response
    echo json_encode([
        'status' => 'success', 
        'message' => 'Test endpoint is working',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
}

// Test database connection endpoint
if ($action === 'test_db') {
    // Clear any previous output
    if (ob_get_level()) ob_end_clean();
    
    // Set headers
    header('Content-Type: application/json');
    header('Cache-Control: no-cache, must-revalidate');
    
    try {
        require_once __DIR__ . '/db.php';
        require_once __DIR__ . '/config.php';
        
        $config = config();
        $db = new Database($config['db']);
        $pdo = $db->pdo();
        
        // Test query
        $stmt = $pdo->query('SELECT 1 as test');
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'status' => 'success',
            'database' => 'Connection successful',
            'test_query' => $result
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Database connection failed',
            'error' => $e->getMessage()
        ]);
    }
    exit;
}

// Handle get_students_by_program action
if ($table === 'tblstudent' && $action === 'get_students_by_program' && isset($_GET['program_id']) && isset($_GET['year_level'])) {
    // Clear all output buffers and turn off output buffering
    while (ob_get_level()) ob_end_clean();
    
    // Set error reporting
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    
    // Force JSON response headers
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    
    // Function to send JSON response and exit
    $sendJsonResponse = function($data, $statusCode = 200) {
        http_response_code($statusCode);
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    };
    
    // Set default response
    $response = [
        'success' => false,
        'message' => 'An error occurred',
        'students' => [],
        'count' => 0,
        'program_id' => $_GET['program_id'] ?? null,
        'year_level' => $_GET['year_level'] ?? null
    ];
    
    try {
        // Get the program ID and year level from the request
        $programId = (int)$_GET['program_id'];
        $yearLevel = (int)$_GET['year_level'];
        
        // Include required files
        require_once __DIR__ . '/db.php';
        require_once __DIR__ . '/config.php';
        
        // Create database connection
        $config = config();
        $db = new Database($config['db']);
        $pdo = $db->pdo();
    
        // Query to get students with all required fields
        $sql = "SELECT 
                    s.student_id,
                    s.student_no,
                    s.first_name,
                    s.middle_initial,
                    s.last_name,
                    s.year_level,
                    s.email,
                    s.gender,
                    s.birthdate,
                    p.program_code,
                    p.program_id,
                    GROUP_CONCAT(DISTINCT sec.section_code) as section_codes
                FROM tblstudent s
                LEFT JOIN tblprogram p ON s.program_id = p.program_id
                LEFT JOIN tblenrollment e ON s.student_id = e.student_id
                LEFT JOIN tblsection sec ON e.section_id = sec.section_id
                WHERE s.program_id = :program_id 
                AND s.year_level = :year_level
                AND s.deleted_at IS NULL
                GROUP BY s.student_id
                LIMIT 10"; // Limit to 10 students for testing
        
        // Prepare and execute the query with error handling
        $stmt = $pdo->prepare($sql);
        $success = $stmt->execute([
            ':program_id' => $programId,
            ':year_level' => $yearLevel
        ]);
        
        // Debug: Log the query and parameters
        error_log("SQL Query: " . $sql);
        error_log("Parameters: program_id=$programId, year_level=$yearLevel");
        
        if (!$success) {
            $error = $stmt->errorInfo();
            error_log("SQL Error: " . print_r($error, true));
            throw new Exception("Database error: " . ($error[2] ?? 'Unknown error'));
        }
        
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Number of rows found: " . count($rows));
        
        $students = [];
        
        // Format the students array to match frontend expectations
        foreach ($rows as $row) {
            $students[] = [
                'student_id' => $row['student_id'],
                'student_no' => $row['student_no'],
                'first_name' => $row['first_name'],
                'middle_initial' => $row['middle_initial'] ?? '',
                'last_name' => $row['last_name'],
                'email' => $row['email'] ?? '',
                'gender' => $row['gender'] ?? '',
                'birthdate' => $row['birthdate'] ?? null,
                'program_id' => $row['program_id'] ?? null,
                'program_code' => $row['program_code'] ?? '',
                'year_level' => $row['year_level'],
                'section_code' => !empty($row['section_codes']) ? explode(',', $row['section_codes'])[0] : null,
                'is_irregular' => false // Default to false since the column doesn't exist
            ];
        }
        
        // Prepare success response
        $response = [
            'success' => true,
            'students' => $students,
            'count' => count($students),
            'message' => 'Students retrieved successfully',
            'program_id' => $programId,
            'year_level' => $yearLevel
        ];
        
        // Send the response
        $sendJsonResponse($response);
    } catch (Exception $e) {
        // Log the error
        error_log('Error in get_students_by_program: ' . $e->getMessage());
        error_log('Stack trace: ' . $e->getTraceAsString());
        
        // Prepare error response
        $response = [
            'success' => false,
            'error' => $e->getMessage(),
            'message' => 'Failed to retrieve students',
            'students' => [],
            'count' => 0,
            'program_id' => $programId ?? null,
            'year_level' => $yearLevel ?? null
        ];
        
        // Send the error response
        $sendJsonResponse($response, 500);
    }
    exit;
}
