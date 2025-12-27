<?php
/**
 * Debug signup process to see actual errors
 */

session_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Signup Debug Test</h1>";
echo "<pre>";

try {
    $pdo = db()->pdo();
    echo "✓ Database connection successful\n\n";
    
    // Test data (modify as needed)
    $testData = [
        'username' => 'testuser' . rand(1000, 9999),
        'email' => 'test' . rand(1000, 9999) . '@example.com',
        'password' => 'password123',
        'firstName' => 'Test',
        'lastName' => 'User',
        'roleId' => 2, // Assuming student role ID is 2
        'studentId' => null, // Creating new student record
        'programId' => 5, // DIT program
        'yearLevel' => 1,
        'gender' => 'Male',
        'birthdate' => '2000-01-01',
        'middleInitial' => 'T'
    ];
    
    echo "=== TEST DATA ===\n";
    foreach ($testData as $key => $value) {
        echo "{$key}: {$value}\n";
    }
    echo "\n";
    
    // Check if role exists
    echo "=== CHECKING ROLE ===\n";
    $stmt = $pdo->prepare('SELECT role_id, role_name FROM tblrole WHERE role_id = ? AND deleted_at IS NULL');
    $stmt->execute([$testData['roleId']]);
    $role = $stmt->fetch();
    
    if ($role) {
        echo "✓ Role found: {$role['role_name']} (ID: {$role['role_id']})\n";
    } else {
        echo "✗ Role not found for ID: {$testData['roleId']}\n";
        
        // Show available roles
        $stmt = $pdo->query('SELECT role_id, role_name FROM tblrole WHERE deleted_at IS NULL');
        $roles = $stmt->fetchAll();
        echo "Available roles:\n";
        foreach ($roles as $r) {
            echo "  - ID: {$r['role_id']}, Name: {$r['role_name']}\n";
        }
    }
    echo "\n";
    
    // Check if program exists
    echo "=== CHECKING PROGRAM ===\n";
    $stmt = $pdo->prepare('SELECT program_id, program_code, program_name FROM tblprogram WHERE program_id = ? AND deleted_at IS NULL');
    $stmt->execute([$testData['programId']]);
    $program = $stmt->fetch();
    
    if ($program) {
        echo "✓ Program found: {$program['program_code']} - {$program['program_name']} (ID: {$program['program_id']})\n";
    } else {
        echo "✗ Program not found for ID: {$testData['programId']}\n";
        
        // Show available programs
        $stmt = $pdo->query('SELECT program_id, program_code, program_name FROM tblprogram WHERE deleted_at IS NULL');
        $programs = $stmt->fetchAll();
        echo "Available programs:\n";
        foreach ($programs as $p) {
            echo "  - ID: {$p['program_id']}, Code: {$p['program_code']}, Name: {$p['program_name']}\n";
        }
    }
    echo "\n";
    
    // Check if username/email already exists
    echo "=== CHECKING DUPLICATES ===\n";
    $stmt = $pdo->prepare('SELECT user_id, username, email FROM tbluser WHERE username = ? OR email = ?');
    $stmt->execute([$testData['username'], $testData['email']]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        echo "✗ User already exists: {$existing['username']} ({$existing['email']})\n";
    } else {
        echo "✓ Username and email are available\n";
    }
    echo "\n";
    
    // Test the actual signup process
    echo "=== TESTING SIGNUP PROCESS ===\n";
    
    if ($role && $program && !$existing) {
        try {
            $pdo->beginTransaction();
            
            // Create student record
            $studentNo = date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT) . '-TG-0';
            echo "Generated student number: {$studentNo}\n";
            
            $stmt = $pdo->prepare('
                INSERT INTO tblstudent (student_no, first_name, last_name, middle_initial, email, gender, birthdate, year_level, program_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $stmt->execute([
                $studentNo,
                $testData['firstName'],
                $testData['lastName'],
                $testData['middleInitial'],
                $testData['email'],
                $testData['gender'],
                $testData['birthdate'],
                $testData['yearLevel'],
                $testData['programId']
            ]);
            $studentId = $pdo->lastInsertId();
            echo "✓ Student record created with ID: {$studentId}\n";
            
            // Create user account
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
                $studentId,
                null
            ]);
            $userId = $pdo->lastInsertId();
            echo "✓ User account created with ID: {$userId}\n";
            
            $pdo->commit();
            echo "\n✅ SIGNUP TEST SUCCESSFUL!\n";
            echo "Username: {$testData['username']}\n";
            echo "Password: {$testData['password']}\n";
            
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "\n❌ SIGNUP TEST FAILED!\n";
            echo "Error: " . $e->getMessage() . "\n";
            echo "File: " . $e->getFile() . "\n";
            echo "Line: " . $e->getLine() . "\n";
        }
    } else {
        echo "❌ Cannot test signup - prerequisites not met\n";
    }
    
} catch (Exception $e) {
    echo "❌ FATAL ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
}

echo "</pre>";
?>