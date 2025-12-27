<?php
/**
 * Test database constraints and table structure
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

echo "<h1>Database Constraints Test</h1>";
echo "<pre>";

try {
    $pdo = db()->pdo();
    
    // Check tbluser table structure
    echo "=== TBLUSER TABLE STRUCTURE ===\n";
    $stmt = $pdo->query('DESCRIBE tbluser');
    $userColumns = $stmt->fetchAll();
    
    foreach ($userColumns as $col) {
        echo "{$col['Field']} | {$col['Type']} | {$col['Null']} | {$col['Key']} | {$col['Default']} | {$col['Extra']}\n";
    }
    echo "\n";
    
    // Check for foreign key constraints
    echo "=== FOREIGN KEY CONSTRAINTS ===\n";
    $stmt = $pdo->query("
        SELECT 
            CONSTRAINT_NAME,
            COLUMN_NAME,
            REFERENCED_TABLE_NAME,
            REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'tbluser' 
        AND REFERENCED_TABLE_NAME IS NOT NULL
    ");
    $constraints = $stmt->fetchAll();
    
    if (empty($constraints)) {
        echo "No foreign key constraints found\n";
    } else {
        foreach ($constraints as $constraint) {
            echo "{$constraint['CONSTRAINT_NAME']}: {$constraint['COLUMN_NAME']} → {$constraint['REFERENCED_TABLE_NAME']}.{$constraint['REFERENCED_COLUMN_NAME']}\n";
        }
    }
    echo "\n";
    
    // Check if there are any unique constraints that might be causing issues
    echo "=== UNIQUE CONSTRAINTS ===\n";
    $stmt = $pdo->query("SHOW INDEX FROM tbluser WHERE Non_unique = 0");
    $indexes = $stmt->fetchAll();
    
    foreach ($indexes as $index) {
        echo "{$index['Key_name']}: {$index['Column_name']}\n";
    }
    echo "\n";
    
    // Test a simple insert to see what happens
    echo "=== TESTING SIMPLE INSERT ===\n";
    
    $testUsername = 'constraint_test_' . rand(1000, 9999);
    $testEmail = 'test_' . rand(1000, 9999) . '@example.com';
    
    try {
        $stmt = $pdo->prepare('
            INSERT INTO tbluser (username, email, password_hash, first_name, last_name, role_id, student_id, instructor_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $testUsername,
            $testEmail,
            password_hash('test123', PASSWORD_DEFAULT),
            'Test',
            'User',
            2, // Student role
            null, // No student linked
            null  // No instructor linked
        ]);
        
        $userId = $pdo->lastInsertId();
        echo "✓ Simple insert successful - User ID: {$userId}\n";
        
        // Clean up
        $stmt = $pdo->prepare('DELETE FROM tbluser WHERE user_id = ?');
        $stmt->execute([$userId]);
        echo "✓ Test record cleaned up\n";
        
    } catch (Exception $e) {
        echo "❌ Simple insert failed: " . $e->getMessage() . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}

echo "</pre>";
?>