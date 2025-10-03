<?php
/**
 * Quick Database Setup Script
 * Run this to create the database and tables
 */

// Database configuration
$host = 'localhost';
$username = 'root';
$password = ''; // Change this to your MySQL password
$database = 'movie_booking_system';

try {
    // Connect to MySQL server
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Connected to MySQL server\n";
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database`");
    echo "✅ Database '$database' created/verified\n";
    
    // Use the database
    $pdo->exec("USE `$database`");
    
    // Read and execute schema
    $schema = file_get_contents('db/schema.sql');
    $pdo->exec($schema);
    echo "✅ Database schema imported successfully\n";
    
    // Read and execute seed data
    $seed = file_get_contents('db/seed.sql');
    $pdo->exec($seed);
    echo "✅ Sample data imported successfully\n";
    
    // Test the connection
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM movies");
    $result = $stmt->fetch();
    echo "✅ Test query successful - Found {$result['count']} movies\n";
    
    echo "\n🎉 Database setup completed successfully!\n";
    echo "You can now access the system at: http://localhost/Movies%20booking%20system/public/\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "\nPlease check:\n";
    echo "1. MySQL server is running\n";
    echo "2. Username and password are correct\n";
    echo "3. You have permission to create databases\n";
}
?>
