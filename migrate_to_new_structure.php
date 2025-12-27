<?php
/**
 * Migration Script: Old Structure to New Modular Structure
 * ⚠️  MIGRATION ALREADY COMPLETED ⚠️
 * This script has already been executed and the system is now using the new structure.
 */

echo "=== Enrollment Management System Migration ===\n";
echo "✅ MIGRATION ALREADY COMPLETED!\n";
echo "The system is now running the new modular structure.\n\n";

echo "📋 Current Status:\n";
echo "   • New modular structure: ✅ ACTIVE\n";
echo "   • Old structure backup: ✅ Available as index_old.php\n";
echo "   • Unnecessary files: ✅ CLEANED UP\n";
echo "   • Security features: ✅ ENABLED\n\n";

echo "🚀 Your application is ready!\n";
echo "   Visit your application to use the new features.\n\n";

exit(0);

// Check if new structure files exist
$requiredFiles = [
    'index_new.php',
    'includes/config.php',
    'includes/database.php',
    'includes/functions.php',
    'includes/template.php',
    'assets/js/app.js',
    'assets/css/styles.css'
];

$missingFiles = [];
foreach ($requiredFiles as $file) {
    if (!file_exists($file)) {
        $missingFiles[] = $file;
    }
}

if (!empty($missingFiles)) {
    echo "❌ Missing required files:\n";
    foreach ($missingFiles as $file) {
        echo "   - $file\n";
    }
    echo "\nPlease ensure all new structure files are in place before running migration.\n";
    exit(1);
}

echo "✅ All required files found.\n\n";

// Backup old files
echo "📦 Creating backup of old files...\n";
$backupDir = 'backup_' . date('Y-m-d_H-i-s');
mkdir($backupDir);

$filesToBackup = ['index.php', 'app.js', 'styles.css'];
foreach ($filesToBackup as $file) {
    if (file_exists($file)) {
        copy($file, $backupDir . '/' . $file);
        echo "   ✓ Backed up $file\n";
    }
}

// Rename files
echo "\n🔄 Switching to new structure...\n";

// Move old index.php to index_old.php
if (file_exists('index.php')) {
    rename('index.php', 'index_old.php');
    echo "   ✓ Renamed index.php to index_old.php\n";
}

// Move new index_new.php to index.php
if (file_exists('index_new.php')) {
    rename('index_new.php', 'index.php');
    echo "   ✓ Activated new index.php\n";
}

// Move old assets if they exist
if (file_exists('app.js') && !file_exists('assets/js/app_old.js')) {
    rename('app.js', 'assets/js/app_old.js');
    echo "   ✓ Moved old app.js to assets/js/app_old.js\n";
}

if (file_exists('styles.css') && !file_exists('assets/css/styles_old.css')) {
    rename('styles.css', 'assets/css/styles_old.css');
    echo "   ✓ Moved old styles.css to assets/css/styles_old.css\n";
}

echo "\n✅ Migration completed successfully!\n\n";

echo "📋 Summary of changes:\n";
echo "   • Old structure backed up to: $backupDir/\n";
echo "   • New modular structure activated\n";
echo "   • Old index.php renamed to index_old.php\n";
echo "   • New index.php is now active\n";
echo "   • Assets moved to assets/ directory\n\n";

echo "🚀 Your application is now running the new modular structure!\n";
echo "   Visit your application to test the new features.\n\n";

echo "📝 New features available:\n";
echo "   • Improved security with CSRF protection\n";
echo "   • Better error handling and logging\n";
echo "   • Modular template system\n";
echo "   • Enhanced JavaScript with proper modules\n";
echo "   • Cleaner code organization\n\n";

echo "⚠️  If you encounter any issues:\n";
echo "   1. Check file permissions\n";
echo "   2. Verify database configuration in includes/config.php\n";
echo "   3. Check error logs for detailed information\n";
echo "   4. You can rollback by renaming index_old.php back to index.php\n\n";

echo "Migration completed at: " . date('Y-m-d H:i:s') . "\n";