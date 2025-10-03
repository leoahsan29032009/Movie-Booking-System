<?php
/**
 * Movie Booking System Setup Script
 * This script sets up the proper directory structure and permissions for the movie system
 */

echo "=== Movie Booking System Setup ===\n\n";

// Check PHP version
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    die("Error: PHP 7.4 or higher is required. Current version: " . PHP_VERSION . "\n");
}

echo "✓ PHP Version: " . PHP_VERSION . " (OK)\n";

// Check required extensions
$requiredExtensions = ['pdo', 'pdo_mysql', 'gd', 'fileinfo'];
$missingExtensions = [];

foreach ($requiredExtensions as $ext) {
    if (!extension_loaded($ext)) {
        $missingExtensions[] = $ext;
    }
}

if (!empty($missingExtensions)) {
    die("Error: Missing required PHP extensions: " . implode(', ', $missingExtensions) . "\n");
}

echo "✓ Required PHP extensions loaded (OK)\n";

// Create upload directories
$uploadDirs = [
    'uploads',
    'uploads/movies',
    'uploads/cast',
    'uploads/temp'
];

foreach ($uploadDirs as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✓ Created directory: $dir\n";
        } else {
            echo "✗ Failed to create directory: $dir\n";
        }
    } else {
        echo "✓ Directory exists: $dir\n";
    }
}

// Create .htaccess files for security
$htaccessContent = "Options -Indexes\nDeny from all\n<Files ~ \"\\.(jpg|jpeg|png|gif|webp)$\">\nAllow from all\n</Files>";

$htaccessFiles = [
    'uploads/.htaccess',
    'uploads/movies/.htaccess',
    'uploads/cast/.htaccess'
];

foreach ($htaccessFiles as $file) {
    if (!file_exists($file)) {
        if (file_put_contents($file, $htaccessContent)) {
            echo "✓ Created security file: $file\n";
        } else {
            echo "✗ Failed to create security file: $file\n";
        }
    } else {
        echo "✓ Security file exists: $file\n";
    }
}

// Test database connection
try {
    require_once 'config/db.php';
    global $db;
    
    // Test connection
    $db->query("SELECT 1");
    echo "✓ Database connection successful\n";
    
    // Check if tables exist
    $tables = $db->fetchAll("SHOW TABLES");
    $tableNames = array_column($tables, array_keys($tables[0])[0]);
    
    $requiredTables = ['movies', 'cast', 'users', 'showtimes', 'screens', 'bookings'];
    $missingTables = array_diff($requiredTables, $tableNames);
    
    if (empty($missingTables)) {
        echo "✓ All required database tables exist\n";
    } else {
        echo "✗ Missing database tables: " . implode(', ', $missingTables) . "\n";
        echo "  Please run the database setup scripts first.\n";
    }
    
} catch (Exception $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
}

// Test file upload permissions
$testFile = 'uploads/temp/test.txt';
if (file_put_contents($testFile, 'test')) {
    echo "✓ File upload permissions OK\n";
    unlink($testFile);
} else {
    echo "✗ File upload permissions failed\n";
}

// Check PHP upload settings
$uploadMaxFilesize = ini_get('upload_max_filesize');
$postMaxSize = ini_get('post_max_size');
$maxExecutionTime = ini_get('max_execution_time');

echo "\n=== PHP Configuration ===\n";
echo "upload_max_filesize: $uploadMaxFilesize\n";
echo "post_max_size: $postMaxSize\n";
echo "max_execution_time: $maxExecutionTime\n";

if (intval($uploadMaxFilesize) < 5) {
    echo "⚠ Warning: upload_max_filesize is less than 5MB. Consider increasing it.\n";
}

if (intval($postMaxSize) < 10) {
    echo "⚠ Warning: post_max_size is less than 10MB. Consider increasing it.\n";
}

echo "\n=== Setup Complete ===\n";
echo "Your movie booking system is ready to use!\n";
echo "Admin Panel: http://localhost/Movies%20booking%20system/public/admin/movies_improved.php\n";
echo "Public Site: http://localhost/Movies%20booking%20system/public/movies_improved.php\n";
?>





