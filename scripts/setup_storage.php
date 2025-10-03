<?php
/**
 * Setup storage directories and permissions
 * Run this after composer install
 */

$storageDirs = [
    __DIR__ . '/../storage/tickets',
    __DIR__ . '/../storage/exports',
    __DIR__ . '/../storage/logs'
];

foreach ($storageDirs as $dir) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "Created directory: $dir\n";
        } else {
            echo "Failed to create directory: $dir\n";
        }
    } else {
        echo "Directory already exists: $dir\n";
    }
}

echo "Storage setup completed.\n";
?>
