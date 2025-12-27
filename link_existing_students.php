<?php
/**
 * Link existing students to user accounts
 * This script helps existing students who don't have user accounts yet
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

try {
    $pdo = db()->pdo();
    
    echo "=== LINKING EXISTING STUDENTS ===\n\n";
    
    // Find students without linked user accounts
    $stmt = $pdo->query('
        SELECT s.*, p.program_code, p.program_name
        FROM tblstudent s
        LEFT JOIN tblprogram p ON s.program_id = p.program_id
        LEFT JOIN tbluser u ON s.student_id = u.student_id
        WHERE u.user_id IS NULL AND s.deleted_at IS NULL
        ORDER BY s.student_no
    ');
    $unlinkedStudents = $stmt->fetchAll();
    
    echo "Found " . count($unlinkedStudents) . " students without user accounts:\n\n";
    
    foreach ($unlinkedStudents as $student) {
        echo "Student: {$student['student_no']} - {$student['first_name']} {$student['last_name']}\n";
        echo "Program: {$student['program_code']} Year {$student['year_level']}\n";
        echo "Email: {$student['email']}\n";
        
        // Check what sections are available for this student
        $expectedPattern = $student['program_code'] . '-' . $student['year_level'];
        $stmt = $pdo->prepare('
            SELECT COUNT(*) as section_count
            FROM tblsection s
            WHERE s.section_code = ? AND s.deleted_at IS NULL
        ');
        $stmt->execute([$expectedPattern]);
        $sectionCount = $stmt->fetchColumn();
        
        echo "Expected sections: {$expectedPattern} ({$sectionCount} available)\n";
        echo "---\n";
    }
    
    // Show summary by program and year
    echo "\n=== SUMMARY BY PROGRAM/YEAR ===\n";
    $stmt = $pdo->query('
        SELECT 
            p.program_code,
            s.year_level,
            COUNT(*) as student_count,
            GROUP_CONCAT(s.student_no ORDER BY s.student_no) as student_numbers
        FROM tblstudent s
        LEFT JOIN tblprogram p ON s.program_id = p.program_id
        LEFT JOIN tbluser u ON s.student_id = u.student_id
        WHERE u.user_id IS NULL AND s.deleted_at IS NULL
        GROUP BY p.program_code, s.year_level
        ORDER BY p.program_code, s.year_level
    ');
    $summary = $stmt->fetchAll();
    
    foreach ($summary as $group) {
        echo "{$group['program_code']} Year {$group['year_level']}: {$group['student_count']} students\n";
        
        // Check available sections for this group
        $expectedPattern = $group['program_code'] . '-' . $group['year_level'];
        $stmt = $pdo->prepare('
            SELECT COUNT(*) as section_count
            FROM tblsection s
            WHERE s.section_code = ? AND s.deleted_at IS NULL
        ');
        $stmt->execute([$expectedPattern]);
        $sectionCount = $stmt->fetchColumn();
        
        echo "  Available sections: {$sectionCount}\n";
        echo "  Students: " . substr($group['student_numbers'], 0, 100) . (strlen($group['student_numbers']) > 100 ? '...' : '') . "\n";
        echo "\n";
    }
    
    // Show what sections need to be created
    echo "=== SECTIONS NEEDED ===\n";
    foreach ($summary as $group) {
        $expectedPattern = $group['program_code'] . '-' . $group['year_level'];
        $stmt = $pdo->prepare('
            SELECT COUNT(*) as section_count
            FROM tblsection s
            WHERE s.section_code = ? AND s.deleted_at IS NULL
        ');
        $stmt->execute([$expectedPattern]);
        $sectionCount = $stmt->fetchColumn();
        
        if ($sectionCount == 0) {
            echo "NEED TO CREATE: {$expectedPattern} sections for {$group['student_count']} students\n";
        }
    }
    
    echo "\n=== RECOMMENDATIONS ===\n";
    echo "1. Create sections for programs that have students but no sections\n";
    echo "2. Run the create_additional_sections.sql script\n";
    echo "3. Existing students can then create user accounts via signup.php\n";
    echo "4. System will auto-link them to existing student records by email/name\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>