<?php
/**
 * Review database terms and current term logic
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/functions.php';

echo "<h1>Database Terms Review</h1>";
echo "<pre>";

try {
    $pdo = db()->pdo();
    
    // Check tblterm table structure
    echo "=== TBLTERM TABLE STRUCTURE ===\n";
    $stmt = $pdo->query('DESCRIBE tblterm');
    $termColumns = $stmt->fetchAll();
    
    foreach ($termColumns as $col) {
        echo "{$col['Field']} | {$col['Type']} | {$col['Null']} | {$col['Key']} | {$col['Default']}\n";
    }
    echo "\n";
    
    // Show all terms in the database
    echo "=== ALL TERMS IN DATABASE ===\n";
    $stmt = $pdo->query('SELECT * FROM tblterm ORDER BY term_id');
    $allTerms = $stmt->fetchAll();
    
    if (empty($allTerms)) {
        echo "No terms found in database\n";
    } else {
        foreach ($allTerms as $term) {
            $deletedStatus = $term['deleted_at'] ? ' (DELETED)' : '';
            echo "Term ID: {$term['term_id']}\n";
            
            // Check what columns exist
            foreach ($term as $key => $value) {
                if ($key !== 'term_id') {
                    echo "  {$key}: " . ($value ?: 'NULL') . "\n";
                }
            }
            echo "  Status: " . ($term['deleted_at'] ? 'DELETED' : 'ACTIVE') . $deletedStatus . "\n";
            echo "---\n";
        }
    }
    
    // Show current term selection logic
    echo "\n=== CURRENT TERM SELECTION LOGIC ===\n";
    echo "Query used: SELECT * FROM tblterm WHERE deleted_at IS NULL ORDER BY start_date DESC LIMIT 1\n\n";
    
    $stmt = $pdo->query('
        SELECT * FROM tblterm 
        WHERE deleted_at IS NULL 
        ORDER BY start_date DESC 
        LIMIT 1
    ');
    $currentTerm = $stmt->fetch();
    
    if ($currentTerm) {
        echo "Current term selected:\n";
        foreach ($currentTerm as $key => $value) {
            echo "  {$key}: " . ($value ?: 'NULL') . "\n";
        }
    } else {
        echo "No current term found\n";
    }
    
    // Show alternative selection methods
    echo "\n=== ALTERNATIVE TERM SELECTION ===\n";
    
    // By term_id DESC (latest created)
    echo "Latest by term_id:\n";
    $stmt = $pdo->query('
        SELECT * FROM tblterm 
        WHERE deleted_at IS NULL 
        ORDER BY term_id DESC 
        LIMIT 1
    ');
    $latestById = $stmt->fetch();
    if ($latestById) {
        echo "  Term ID: {$latestById['term_id']}\n";
        if (isset($latestById['term_code'])) {
            echo "  Term Code: {$latestById['term_code']}\n";
        }
        if (isset($latestById['start_date'])) {
            echo "  Start Date: {$latestById['start_date']}\n";
        }
    }
    echo "\n";
    
    // Check if there are terms with current dates
    echo "Terms with current/future dates:\n";
    $currentDate = date('Y-m-d');
    $stmt = $pdo->prepare('
        SELECT * FROM tblterm 
        WHERE deleted_at IS NULL 
        AND (start_date >= ? OR end_date >= ? OR start_date IS NULL)
        ORDER BY start_date ASC
    ');
    $stmt->execute([$currentDate, $currentDate]);
    $currentTerms = $stmt->fetchAll();
    
    if (empty($currentTerms)) {
        echo "  No terms with current/future dates\n";
    } else {
        foreach ($currentTerms as $term) {
            echo "  Term ID: {$term['term_id']}";
            if (isset($term['term_code'])) {
                echo " | Code: {$term['term_code']}";
            }
            if (isset($term['start_date'])) {
                echo " | Start: {$term['start_date']}";
            }
            if (isset($term['end_date'])) {
                echo " | End: {$term['end_date']}";
            }
            echo "\n";
        }
    }
    
    // Show sections linked to each term
    echo "\n=== SECTIONS BY TERM ===\n";
    $stmt = $pdo->query('
        SELECT t.term_id, COUNT(s.section_id) as section_count,
               GROUP_CONCAT(DISTINCT s.section_code) as section_codes
        FROM tblterm t
        LEFT JOIN tblsection s ON t.term_id = s.term_id AND s.deleted_at IS NULL
        WHERE t.deleted_at IS NULL
        GROUP BY t.term_id
        ORDER BY t.term_id
    ');
    $termSections = $stmt->fetchAll();
    
    foreach ($termSections as $termSection) {
        echo "Term ID {$termSection['term_id']}: {$termSection['section_count']} sections";
        if ($termSection['section_codes']) {
            echo " ({$termSection['section_codes']})";
        }
        echo "\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "</pre>";
?>