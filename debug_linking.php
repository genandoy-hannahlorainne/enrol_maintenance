<?php
/**
 * Debug linking to existing student records
 */

session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Student Linking Debug Test</h1>";
echo "<pre>";

try {
    $pdo = db()->pdo();
    echo "✓ Database connection successful\n\n";
    
    // Show available students for linking
    echo "=== AVAILABLE STUDENTS FOR LINKING ===\n";
    $stmt = $pdo->query('
        SELECT s.student_id, s.student_no, s.first_name, s.last_name, s.email, p.program_code, s.year_level
        FROM tblstudent s 
        LEFT JOIN tblprogram p ON s.program_id = p.program_id
        WHERE s.deleted_at IS NULL 
        ORDER BY s.student_no
    ');
    $students = $stmt->fetchAll();
    
    foreach ($students as $student) {
        echo "ID: {$student['student_id']} | {$student['student_no']} | {$student['first_name']} {$student['last_name']} | {$student['email']} | {$student['program_code']} Year {$student['year_level']}\n";
    }
    echo "\n";
    
    // Check which students are already linked to user accounts
    echo "=== STUDENTS ALREADY LINKED TO USERS ===\n";
    $stmt = $pdo->query('
        SELECT u.user_id, u.username, u.email as user_email, s.student_id, s.student_no, s.first_name, s.last_name, s.email as student_email
        FROM tbluser u
        JOIN tblstudent s ON u.student_id = s.student_id
        WHERE s.deleted_at IS NULL
    ');
    $linkedStudents = $stmt->fetchAll();
    
    if (empty($linkedStudents)) {
        echo "No students are currently linked to user accounts\n";
    } else {
        foreach ($linkedStudents as $linked) {
            echo "User: {$linked['username']} ({$linked['user_email']}) → Student: {$linked['student_no']} - {$linked['first_name']} {$linked['last_name']} ({$linked['student_email']})\n";
        }
    }
    echo "\n";
    
    // Show available roles
    echo "=== AVAILABLE ROLES ===\n";
    $stmt = $pdo->query('SELECT role_id, role_name, role_description FROM tblrole WHERE deleted_at IS NULL');
    $roles = $stmt->fetchAll();
    
    foreach ($roles as $role) {
        echo "ID: {$role['role_id']} | {$role['role_name']} | {$role['role_description']}\n";
    }
    echo "\n";
    
    // Test linking process with first available unlinked student
    echo "=== TESTING LINKING PROCESS ===\n";
    
    // Find an unlinked student
    $stmt = $pdo->query('
        SELECT s.student_id, s.student_no, s.first_name, s.last_name, s.email
        FROM tblstudent s 
        LEFT JOIN tbluser u ON s.student_id = u.student_id
        WHERE u.user_id IS NULL AND s.deleted_at IS NULL
        LIMIT 1
    ');
    $unlinkStudent = $stmt->fetch();
    
    if ($unlinkStudent) {
        echo "Testing with unlinked student: {$unlinkStudent['student_no']} - {$unlinkStudent['first_name']} {$unlinkStudent['last_name']}\n";
        
        // Test data for linking
        $testData = [
            'username' => 'linktest' . rand(1000, 9999),
            'email' => 'linktest' . rand(1000, 9999) . '@example.com',
            'password' => 'password123',
            'firstName' => 'Link',
            'lastName' => 'Test',
            'roleId' => 2, // Student role
            'studentId' => $unlinkStudent['student_id'] // Link to existing student
        ];
        
        echo "Test data:\n";
        foreach ($testData as $key => $value) {
            echo "  {$key}: {$value}\n";
        }
        echo "\n";
        
        try {
            // Check if username/email already exists
            $stmt = $pdo->prepare('SELECT user_id FROM tbluser WHERE username = ? OR email = ?');
            $stmt->execute([$testData['username'], $testData['email']]);
            if ($stmt->fetch()) {
                echo "❌ Username or email already exists\n";
            } else {
                echo "✓ Username and email are available\n";
                
                // Check if role exists
                $stmt = $pdo->prepare('SELECT role_name FROM tblrole WHERE role_id = ? AND deleted_at IS NULL');
                $stmt->execute([$testData['roleId']]);
                $role = $stmt->fetch();
                
                if (!$role) {
                    echo "❌ Role not found\n";
                } else {
                    echo "✓ Role found: {$role['role_name']}\n";
                    
                    // Check if student exists and is not already linked
                    $stmt = $pdo->prepare('SELECT student_id FROM tblstudent WHERE student_id = ? AND deleted_at IS NULL');
                    $stmt->execute([$testData['studentId']]);
                    if (!$stmt->fetch()) {
                        echo "❌ Student record not found\n";
                    } else {
                        echo "✓ Student record exists\n";
                        
                        // Check if student is already linked
                        $stmt = $pdo->prepare('SELECT user_id FROM tbluser WHERE student_id = ?');
                        $stmt->execute([$testData['studentId']]);
                        if ($stmt->fetch()) {
                            echo "❌ Student is already linked to another user\n";
                        } else {
                            echo "✓ Student is not linked yet\n";
                            
                            // Try to create the user account
                            $pdo->beginTransaction();
                            
                            $passwordHash = password_hash($testData['password'], PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare('
                                INSERT INTO tbluser (username, email, password_hash, first_name, last_name, role_id, student_id, instructor_id) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                            ');
                            $stmt->execute([
                                $testData['username'],
                                $testData['email'],
                                $passwordHash,
                                $testData['firstName'],
                                $testData['lastName'],
                                $testData['roleId'],
                                $testData['studentId'],
                                null
                            ]);
                            
                            $userId = $pdo->lastInsertId();
                            $pdo->commit();
                            
                            echo "\n✅ LINKING TEST SUCCESSFUL!\n";
                            echo "User ID: {$userId}\n";
                            echo "Username: {$testData['username']}\n";
                            echo "Linked to Student: {$unlinkStudent['student_no']} - {$unlinkStudent['first_name']} {$unlinkStudent['last_name']}\n";
                        }
                    }
                }
            }
            
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "\n❌ LINKING TEST FAILED!\n";
            echo "Error: " . $e->getMessage() . "\n";
            echo "File: " . $e->getFile() . "\n";
            echo "Line: " . $e->getLine() . "\n";
            echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
        }
        
    } else {
        echo "No unlinked students available for testing\n";
    }
    
} catch (Exception $e) {
    echo "❌ FATAL ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

echo "</pre>";
?>