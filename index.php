<?php
require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';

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
	
	list($rows, $total) = list_rows($table, $columns, $primaryKey, $pageSize, 0, $_GET['q'] ?? '', $showDeletedOnly, $filters);
	$tableName = ucfirst(str_replace('tbl', '', $table));
	
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename=' . $table . '_' . date('Ymd_His') . '.csv');
	$out = fopen('php://output', 'w');
	
	// Add university header
	fputcsv($out, ['Polytechnic University of the Philippines - Taguig Campus']);
	fputcsv($out, [$tableName . ' Report']);
	fputcsv($out, ['Total Records: ' . $total]);
	fputcsv($out, ['Exported on: ' . date('F d, Y H:i:s')]);
	fputcsv($out, []); // Empty row for spacing
	
	// Add column headers (excluding deleted_at)
	$visibleColumns = array_filter($columns, fn($c) => $c['Field'] !== 'deleted_at');
	fputcsv($out, array_map(fn($c) => $c['Field'], $visibleColumns));
	
	// Add data rows (excluding deleted_at)
	foreach ($rows as $r) { 
		$rowData = [];
		foreach ($visibleColumns as $c) {
			$rowData[] = $r[$c['Field']] ?? '';
		}
		fputcsv($out, $rowData);
	}
	
	fclose($out);
	exit;
}

if ($action === 'print') {
	$tableName = ucfirst(str_replace('tbl', '', $table));
	$showDeletedOnly = isset($_GET['show_deleted']) && $_GET['show_deleted'] === '1';
	list($rows, $total) = list_rows($table, $columns, $primaryKey, 100000, 0, $_GET['q'] ?? '', $showDeletedOnly);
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
				color: #5D3FD3; /* Regal Purple */
				font-size: 18pt;
				font-weight: bold;
				margin: 0;
				text-transform: uppercase;
				letter-spacing: 0.1em;
			}
			h1 {
				color: #5D3FD3; /* Regal Purple */
				text-align: center;
				margin-bottom: 5px;
				border-bottom: 2px solid #5D3FD3;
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
				font-size: 10pt;
			}
			th, td {
				border: 1px solid #aaa; /* Defined borders for formal table */
				padding: 10px;
				text-align: left;
			}
			th {
				background-color: #5D3FD3; /* Regal Purple background */
				color: white;
				font-weight: bold;
				text-transform: uppercase;
				letter-spacing: 0.05em;
			}
			tr:nth-child(even) {
				background-color: #F3F3FF; /* Very light purple/off-white for zebra striping */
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
				background-color: #5D3FD3; 
				color: white; 
				border: none; 
				border-radius: 4px; 
				cursor: pointer; 
				margin-bottom: 20px;
				font-size: 12pt;
				transition: background-color 0.3s;
			}
            .print-button:hover {
				background-color: #4A32A8; /* Darker purple on hover */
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
					background-color: #5D3FD3 !important;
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
			<h2>Polytechnic University of the Philippines - Taguig Campus</h2>
		</div>
		<h1><?php echo $tableName; ?> Report</h1>
        <div class="report-info">
            Total Records: <?php echo $total; ?><br>
            Printed on: <span id="printedOn"></span>
        </div>
		
		<button class="no-print print-button" onclick="window.print()">
			Print Report
		</button>
		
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
                    <?php foreach ($columns as $col): ?>
                        <?php
                        // Skip deleted_at column in print view
                        if ($col['Field'] === 'deleted_at') {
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
				</tr>
			</thead>
			<tbody>
				<?php foreach ($rows as $row): ?>
					<tr>
                        <?php foreach ($columns as $col): ?>
                            <?php
                            // Skip deleted_at column in print view
                            if ($col['Field'] === 'deleted_at') {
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
	create_row($table, $columns, $primaryKey, $_POST);
	redirect(base_url() . '?table=' . urlencode($table) . '&success=created');
}

if ($action === 'update' && request_method() === 'POST') {
	$id = $_GET['id'] ?? '';
	update_row($table, $columns, $primaryKey, $id, $_POST);
	redirect(base_url() . '?table=' . urlencode($table) . '&success=updated');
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
    $pdo = db()->pdo();
    $params = [];
    $whereParts = ['e.deleted_at IS NULL','sec.deleted_at IS NULL','st.deleted_at IS NULL','e.is_irregular = 1'];
    if ($q !== '') {
        $whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
        array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
    }
    if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
    if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
    $where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';
    $sql = 'SELECT e.student_id, st.student_no, st.first_name, st.last_name, sec.term_id, t.term_code, COUNT(*) AS distinct_sections '
         . 'FROM tblenrollment e '
         . 'JOIN tblsection sec ON e.section_id = sec.section_id '
         . 'JOIN tblstudent st ON e.student_id = st.student_id '
         . 'JOIN tblterm t ON sec.term_id = t.term_id '
         . $where
         . ' GROUP BY e.student_id, sec.term_id '
         . ' ORDER BY st.last_name, st.first_name, t.term_code';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    render_header('Irregular Enrollments');
    echo '<div class="page-header">'
        . '<div class="title">Irregular Enrollments</div>'
        . '<div class="subtitle">Derived from ' . h($table) . '</div>'
        . '</div>';

    // Simple search bar for irregular list
    echo '<div class="toolbar">';
    echo '<form method="get" class="search-form">';
    echo '<input type="hidden" name="table" value="' . h($table) . '">';
    echo '<input type="hidden" name="action" value="irregular">';
    if ($prog !== '') { echo '<input type="hidden" name="program_id" value="' . h($prog) . '">'; }
    if ($year !== '') { echo '<input type="hidden" name="year_level" value="' . h($year) . '">'; }
    echo '<input class="input short-input" type="text" name="q" placeholder="Search Student" maxlength="100" value="' . h($q) . '">';
    echo '<button class="btn" type="submit">Search</button>';
    echo '<div class="button-row">'
        . '<a class="btn secondary" href="' . h(base_url() . '?table=' . urlencode($table)) . '">Back to All Enrollments</a>'
        . '</div>';
    echo '</form>';
    echo '</div>';

    echo '<div class="table-container">';
    echo '<table class="grid"><thead><tr>'
        . '<th>Student No</th>'
        . '<th>Student Name</th>'
        . '<th>Term</th>'
        . '<th>Distinct Sections</th>'
        . '</tr></thead><tbody>';
    if (!empty($rows)) {
        foreach ($rows as $r) {
            $studName = trim((string)($r['last_name'] ?? '') . ', ' . (string)($r['first_name'] ?? ''));
            echo '<tr>'
                . '<td>' . h((string)($r['student_no'] ?? '')) . '</td>'
                . '<td>' . h($studName) . '</td>'
                . '<td>' . h((string)($r['term_code'] ?? '')) . '</td>'
                . '<td>' . h((string)($r['distinct_sections'] ?? '')) . '</td>'
                . '</tr>';
        }
    } else {
        echo '<tr><td colspan="4"><em>No irregular enrollments found.</em></td></tr>';
    }
    echo '</tbody></table>';
    echo '</div>';

    // Create form modal (same markup as list view)
    echo '<div class="modal" id="createModal"'
        . '><div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>New ' . h($table) . '</span>'
        . '<span class="close" id="createModalClose">&times;</span>'
        . '</div>'
        . '<div class="modal-body">'
        . form_html($table, $columns, $primaryKey, null, true, true, true)
        . '</div>'
        . '<div class="modal-footer">'
        . '<button type="button" class="btn secondary" id="createModalCloseBtn">Close</button>'
        . '</div>'
        . '</div></div>';

    // Edit form modal (empty body; loaded via AJAX)
    echo '<div class="modal" id="editModal"'
        . '><div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>Edit ' . h($table) . '</span>'
        . '<span class="close" id="editModalClose" onclick="closeEditModal()">&times;</span>'
        . '</div>'
        . '<div class="modal-body" id="editModalBody"></div>'
        . '<div class="modal-footer">'
        . '<button type="button" class="btn secondary" id="editModalCloseBtn" onclick="closeEditModal()">Close</button>'
        . '</div>'
        . '</div></div>';

    render_footer();
    exit;
}

// Derived view: Regular enrollments (is_irregular = 0)
if ($table === 'tblenrollment' && $action === 'regular') {
    $q = trim((string)($_GET['q'] ?? ''));
    $prog = trim((string)($_GET['program_id'] ?? ''));
    $year = trim((string)($_GET['year_level'] ?? ''));
    $pdo = db()->pdo();
    $params = [];
    $whereParts = ['e.deleted_at IS NULL','sec.deleted_at IS NULL','st.deleted_at IS NULL','(e.is_irregular = 0 OR e.is_irregular IS NULL)'];
    if ($q !== '') {
        $whereParts[] = '(st.student_no LIKE ? OR st.first_name LIKE ? OR st.last_name LIKE ?)';
        array_push($params, '%'.$q.'%','%'.$q.'%','%'.$q.'%');
    }
    if ($prog !== '') { $whereParts[] = 'st.program_id = ?'; $params[] = $prog; }
    if ($year !== '') { $whereParts[] = 'st.year_level = ?'; $params[] = $year; }
    $where = ' WHERE ' . implode(' AND ', $whereParts) . ' ';

    $sql = 'SELECT e.student_id, st.student_no, st.first_name, st.last_name, sec.term_id, t.term_code, COUNT(*) AS section_count '
         . 'FROM tblenrollment e '
         . 'JOIN tblsection sec ON e.section_id = sec.section_id '
         . 'JOIN tblstudent st ON e.student_id = st.student_id '
         . 'JOIN tblterm t ON sec.term_id = t.term_id '
         . $where
         . ' GROUP BY e.student_id, sec.term_id '
         . ' ORDER BY st.last_name, st.first_name, t.term_code';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    render_header('Regular Enrollments');
    echo '<div class="page-header">'
        . '<div class="title">Regular Enrollments</div>'
        . '<div class="subtitle">Derived from ' . h($table) . '</div>'
        . '</div>';

    echo '<div class="toolbar">';
    echo '<form method="get" class="search-form">';
    echo '<input type="hidden" name="table" value="' . h($table) . '">';
    echo '<input type="hidden" name="action" value="regular">';
    if ($prog !== '') { echo '<input type="hidden" name="program_id" value="' . h($prog) . '">'; }
    if ($year !== '') { echo '<input type="hidden" name="year_level" value="' . h($year) . '">'; }
    echo '<input class="input short-input" type="text" name="q" placeholder="Search Student" maxlength="100" value="' . h($q) . '">';
    echo '<button class="btn" type="submit">Search</button>';
    echo '<div class="button-row">'
        . '<a class="btn secondary" href="' . h(base_url() . '?table=' . urlencode($table)) . '">Back to All Enrollments</a>'
        . '</div>';
    echo '</form>';
    echo '</div>';

    echo '<div class="table-container">';
    echo '<table class="grid"><thead><tr>'
        . '<th>Student No</th>'
        . '<th>Student Name</th>'
        . '<th>Term</th>'
        . '<th>Sections (count)</th>'
        . '</tr></thead><tbody>';
    if (!empty($rows)) {
        foreach ($rows as $r) {
            $studName = trim((string)($r['last_name'] ?? '') . ', ' . (string)($r['first_name'] ?? ''));
            echo '<tr>'
                . '<td>' . h((string)($r['student_no'] ?? '')) . '</td>'
                . '<td>' . h($studName) . '</td>'
                . '<td>' . h((string)($r['term_code'] ?? '')) . '</td>'
                . '<td>' . h((string)($r['section_count'] ?? '')) . '</td>'
                . '</tr>';
        }
    } else {
        echo '<tr><td colspan="4"><em>No regular enrollments found.</em></td></tr>';
    }
    echo '</tbody></table>';
    echo '</div>';

    // Create form modal (hidden by default) for summary page
    echo '<div class="modal" id="createModal">'
        . '<div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>New ' . h($table) . '</span>'
        . '<span class="close" id="createModalClose">&times;</span>'
        . '</div>'
        . '<div class="modal-body">'
        . form_html($table, $columns, $primaryKey, null, true, true, true)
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
        . '<span>Edit ' . h($table) . '</span>'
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

// Main dashboard for tblenrollment: counts per program and year, with action buttons
if ($table === 'tblenrollment' && ($action === '' || $action === 'list')) {
    $pdo = db()->pdo();
    $sql = 'SELECT st.program_id, p.program_code, p.program_name, st.year_level, COUNT(DISTINCT e.student_id) AS student_count '
         . 'FROM tblenrollment e '
         . 'JOIN tblstudent st ON e.student_id = st.student_id '
         . 'JOIN tblprogram p ON st.program_id = p.program_id '
         . 'JOIN tblsection sec ON e.section_id = sec.section_id '
         . 'WHERE e.deleted_at IS NULL AND st.deleted_at IS NULL AND p.deleted_at IS NULL AND sec.deleted_at IS NULL '
         . 'GROUP BY st.program_id, st.year_level '
         . 'ORDER BY p.program_code, st.year_level';
    $rows = $pdo->query($sql)->fetchAll();

    render_header('Enrollments Summary');
    echo '<div class="page-header">'
        . '<div class="title">Enrollments</div>'
        . '<div class="subtitle">Summary by Program and Year</div>'
        . '</div>';

    // Top toolbar with quick actions
    echo '<div class="toolbar-secondary">';
    echo '<a href="#" class="create-button" id="openCreateModal">Create New</a>';
    echo '<a href="' . h(base_url() . '?table=tblenrollment&action=regular') . '" class="btn secondary">View Regular (All)</a>';
    echo '<a href="' . h(base_url() . '?table=tblenrollment&action=irregular') . '" class="btn secondary">View Irregular (All)</a>';
    echo '</div>';

    echo '<div class="table-container">';
    echo '<table class="grid"><thead><tr>'
        . '<th>Program</th>'
        . '<th>Year Level</th>'
        . '<th>Students</th>'
        . '</tr></thead><tbody>';
    if (!empty($rows)) {
        foreach ($rows as $r) {
            $progId = (string)$r['program_id'];
            $progLabel = trim((string)($r['program_code'] ?? ''));
            if ($progLabel === '') { $progLabel = (string)($r['program_name'] ?? $progId); }
            $year = (string)($r['year_level'] ?? '');
            $count = (string)($r['student_count'] ?? '0');
            $base = base_url();
            $regUrl = $base . '?table=tblenrollment&action=regular&program_id=' . urlencode($progId) . '&year_level=' . urlencode($year);
            $irrUrl = $base . '?table=tblenrollment&action=irregular&program_id=' . urlencode($progId) . '&year_level=' . urlencode($year);
            echo '<tr>'
                . '<td>' . h($progLabel) . '</td>'
                . '<td>' . h($year) . '</td>'
                . '<td>' . h($count) . '</td>'
                . '</tr>';
        }
    } else {
        echo '<tr><td colspan="3"><em>No enrollment data.</em></td></tr>';
    }
    echo '</tbody></table>';
    echo '</div>';

    // Create form modal (hidden by default) for summary page
    echo '<div class="modal" id="createModal">'
        . '<div class="modal-content">'
        . '<div class="modal-header">'
        . '<span>New ' . h($table) . '</span>'
        . '<span class="close" id="createModalClose">&times;</span>'
        . '</div>'
        . '<div class="modal-body">'
        . form_html($table, $columns, $primaryKey, null, true, true, true)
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
        . '<span>Edit ' . h($table) . '</span>'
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

// Views
render_header(humanize_table($table) . ' - List');
echo '<div class="page-header">'
	. '<div class="title">' . h(humanize_table($table)) . '</div>'
	. '<div class="subtitle">' . h($table) . '</div>'
	. '</div>';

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
		echo '<div class="alert success">' . h($messages[$success]) . '</div>';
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

// Build export/print URLs early so we can place buttons wherever needed in the form
$exportUrl = base_url() . '?table=' . urlencode($table) . '&action=export_csv&q=' . urlencode($q);
$printUrl = base_url() . '?table=' . urlencode($table) . '&action=print&q=' . urlencode($q);
if ($showDeletedOnly) {
    $exportUrl .= '&show_deleted=1';
    $printUrl  .= '&show_deleted=1';
}
// Add filter parameters to export and print URLs when on student table
if ($table === 'tblstudent') {
    if ($programFilter !== '') {
        $exportUrl .= '&program_filter=' . urlencode($programFilter);
        $printUrl  .= '&program_filter=' . urlencode($programFilter);
    }
    if ($yearLevelFilter !== '') {
        $exportUrl .= '&year_level_filter=' . urlencode($yearLevelFilter);
        $printUrl  .= '&year_level_filter=' . urlencode($yearLevelFilter);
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
        . '</div>';
}

// For non-student tables, keep search input/button in the default position
if ($table !== 'tblstudent') {
    echo '<input class="input short-input" type="text" name="q" placeholder="Search ' . h(humanize_table($table)) . '" maxlength="100" value="' . h($q) . '">';
    echo '<button class="btn" type="submit">Search</button>';
    // Add export/print buttons for all other tables as well
    echo '<div class="button-row">'
        . '<a class="btn secondary" href="' . h($exportUrl) . '">Export CSV</a>'
        . '<a class="btn secondary" target="_blank" href="' . h($printUrl) . '">Print</a>'
        . '</div>';
}
echo '</form>';
echo '</div>';

// Toggle and Create buttons on one row, left-aligned
echo '<div class="toolbar-secondary">';
if ($showDeletedOnly) {
    echo '<a href="' . h(base_url() . '?table=' . urlencode($table) . '&q=' . urlencode($q)) . '" class="btn success toggle">Show Active Records</a>';
} else {
    echo '<a href="' . h(base_url() . '?table=' . urlencode($table) . '&show_deleted=1&q=' . urlencode($q)) . '" class="btn danger toggle">Show Deleted Records</a>';
}
echo '<a href="#" class="create-button" id="openCreateModal">Create New</a>';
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
    . '<span>New ' . h($table) . '</span>'
    . '<span class="close" id="createModalClose">&times;</span>'
    . '</div>'
    . '<div class="modal-body">'
    . form_html($table, $columns, $primaryKey, null, true, true, true)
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
    . '<span>Edit ' . h($table) . '</span>'
    . '<span class="close" id="editModalClose" onclick="closeEditModal()">&times;</span>'
    . '</div>'
    . '<div class="modal-body" id="editModalBody"></div>'
    . '<div class="modal-footer">'
    . '<button type="button" class="btn secondary" id="editModalCloseBtn" onclick="closeEditModal()">Close</button>'
    . '</div>'
    . '</div>'
    . '</div>';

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
	
	if ($q !== '') {
		foreach ($columns as $col) {
			$field = $col['Field'];
			// Skip deleted_at column from search
			if ($field === 'deleted_at') {
				continue;
			}
			$wheres[] = '`' . $field . '` LIKE ?';
			$params[] = '%' . $q . '%';
		}
	}
	
	// Add additional filters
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
    foreach ($columns as $c) { 
        // Skip deleted_at column - don't show it in UI
        if ($c['Field'] === 'deleted_at') {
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
            $html .= '<th data-field="' . h($c['Field']) . '">' . h($c['Field']) . '</th>';
        }
    }
	if ($withActions) { $html .= '<th>Actions</th>'; }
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
	
	foreach ($rows as $r) {
		$isDeleted = !empty($r['deleted_at']);
		$rowClass = $isDeleted ? ' class="deleted"' : '';
		$html .= '<tr' . $rowClass . '>';
		foreach ($columns as $c) {
			// Skip deleted_at column - don't show it in UI
			if ($c['Field'] === 'deleted_at') {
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
        if ($withActions && $pk) {
            $id = $r[$pk];
            $html .= '<td class="actions">';
            
            if ($isDeleted) {
                // Show restore button for deleted records
                $html .= '<form method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=restore&id=' . urlencode((string)$id)) . '" style="display:inline-block">'
                    . '<button type="submit" class="btn success" onclick="return confirm(\'Restore this record?\')">Restore</button>'
                    . '</form>';
            } else {
                // Show edit (modal) and delete buttons for active records
                $html .= '<a class="button" href="#" onclick="openEditModal(\'' . h($table) . '\',' . h((string)$id) . '); return false;">Edit</a>'
                    . '<form method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=delete&id=' . urlencode((string)$id)) . '" style="display:inline-block">'
                    . '<button type="submit" class="danger" onclick="return confirm(\'Delete this record?\')">Delete</button>'
                    . '</form>';
            }
            $html .= '</td>';
        }
		$html .= '</tr>';
	}
	if (empty($rows)) {
		$colspan = count($columns) + ($withActions ? 1 : 0);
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
        $html .= '<details class="form-panel"' . (($isEdit || $forceOpen) ? ' open' : '') . '><summary>' . ($isEdit ? 'Edit' : 'Create new') . ' ' . h($table) . '</summary>';
    }
    $html .= '<form method="post" action="' . h($base . '?table=' . urlencode($table) . '&action=' . $action . ($isEdit && $pk ? '&id=' . urlencode((string)$row[$pk]) : '')) . '">';
	$pkIsAuto = is_auto_increment_pk($columns, $pk);
    $fks = db()->getForeignKeys($table);
    foreach ($columns as $c) {
		$field = $c['Field'];
		$type = strtolower((string)$c['Type']);
        // Never show primary key field in forms (create or edit)
        if ($pk && $field === $pk) { continue; }
        // Never show deleted_at in any form
        if ($field === 'deleted_at') { continue; }
        // Hide system-managed irregular fields in enrollment forms
        if ($table === 'tblenrollment' && in_array($field, ['is_irregular','irregular_courses'], true)) { continue; }
        // Current value for edit, or empty for create
        $val = $isEdit ? ($row[$field] ?? '') : '';

        // Special handling for section and enrollment tables
        if ($table === 'tblsection') {
			if ($field === 'section_code') {
				// Dropdown with program_code and year_level combination
				$programOptions = load_fk_options('tblprogram', 'program_code');
				$yearLevels = ['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year'];
				$html .= '<div class="form-row">'
					. '<label>' . h($field) . '</label>'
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
					. '<label>' . h($field) . '</label>'
					. '<select name="' . h($field) . '"><option value="">-- Select Day --</option>';
				foreach ($days as $day) {
					$selected = ((string)$val === $day) ? ' selected' : '';
					$html .= '<option value="' . h($day) . '"' . $selected . '>' . h($day) . '</option>';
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

				// Compute initial visibility based on current selection
				$regStyle = ($enType === 'Irregular') ? ' style="display:none"' : '';
				$irrStyle = ($enType === 'Irregular') ? '' : ' style="display:none"';

				// Regular: single section selector
				$html .= '<div class="form-row" id="regular_section_row"' . $regStyle . '>'
					. '<label>Section</label>'
					. '<select name="' . h($field) . '" id="section_id_single"><option value="">-- Select Section --</option>';
				foreach ($sectionOptions as $opt) {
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

        if (in_array(strtolower($table), ['tblcourse_prerequisite','tblcourseprerequisite'], true)) {
            if ($field === 'prereq_course_id' || $field === 'course_id') {
                $courseOptions = load_fk_options('tblcourse', 'course_id');
                $labelText = ($field === 'prereq_course_id') ? 'Prerequisite' : 'Course';
                $html .= '<div class="form-row">'
                    . '<label>' . h($labelText) . '</label>'
                    . '<select name="' . h($field) . '"><option value="">-- Select Course --</option>';
                foreach ($courseOptions as $opt) {
                    $selected = ((string)$val !== '' && (string)$val === (string)$opt['course_id']) ? ' selected' : '';
                    $label = $opt['course_title'] ?? $opt['course_code'] ?? $opt['course_id'];
                    $html .= '<option value="' . h((string)$opt['course_id']) . '"' . $selected . '>' . h($label) . '</option>';
                }
                $html .= '</select></div>';
                continue;
            }
        }

		if (isset($fks[$field])) {
			list($refTable, $refCol) = $fks[$field];
			$options = load_fk_options($refTable, $refCol);
			$html .= '<div class="form-row">'
				. '<label>' . h($field) . '</label>'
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
			$html .= '<div class="form-row">'
				. '<label>' . h($field) . '</label>'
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
		if ($field === 'deleted_at') { continue; }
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
		// Skip primary key and deleted_at field (soft delete should only be managed by delete/restore functions)
		if ($field === $pk || $field === 'deleted_at') continue;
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
        $sql = 'UPDATE `' . $table . '` SET `deleted_at` = NOW() WHERE `' . $pk . '` = ? AND `deleted_at` IS NULL';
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
        // Restore: set deleted_at to NULL
        $sql = 'UPDATE `' . $table . '` SET `deleted_at` = NULL WHERE `' . $pk . '` = ? AND `deleted_at` IS NOT NULL';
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


