<?php
/**
 * Export Generation Test Script
 * Tests CSV export generation and download functionality
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Services/ReportService.php';

use MovieBooking\Services\ReportService;

class ExportGenerationTest {
    private $db;
    private $reportService;
    private $testResults = [];
    
    public function __construct() {
        $this->db = $GLOBALS['db'];
        $this->reportService = new ReportService($this->db);
    }
    
    /**
     * Run the export generation test
     */
    public function runTest() {
        echo "Starting Export Generation Test...\n";
        echo "==================================\n\n";
        
        // Setup test data
        $this->setupTestData();
        
        // Test 1: Occupancy export
        $this->testOccupancyExport();
        
        // Test 2: Revenue export
        $this->testRevenueExport();
        
        // Test 3: Bookings export
        $this->testBookingsExport();
        
        // Test 4: Export file validation
        $this->testExportFileValidation();
        
        // Test 5: Export cleanup
        $this->testExportCleanup();
        
        // Display results
        $this->displayResults();
        
        // Cleanup
        $this->cleanupTestData();
    }
    
    /**
     * Setup test data
     */
    private function setupTestData() {
        echo "Setting up test data...\n";
        
        // Create test admin user
        $this->db->query("
            INSERT INTO users (name, email, password, role) 
            VALUES ('Test Admin', 'admin@example.com', 'password', 'ADMIN')
        ");
        $this->testAdminId = $this->db->lastInsertId();
        
        // Create test users
        for ($i = 1; $i <= 5; $i++) {
            $this->db->query("
                INSERT INTO users (name, email, password, role) 
                VALUES (?, ?, 'password', 'USER')
            ", ["Test User $i", "user$i@example.com"]);
        }
        $this->testUserIds = $this->db->fetchAll("SELECT id FROM users WHERE role = 'USER' ORDER BY id DESC LIMIT 5");
        $this->testUserIds = array_column($this->testUserIds, 'id');
        
        // Create test movie
        $this->db->query("
            INSERT INTO movies (title, description, genre, runtime, rating, bookable) 
            VALUES ('Test Movie', 'Test Description', 'Action', 120, 'PG-13', 1)
        ");
        $this->testMovieId = $this->db->lastInsertId();
        
        // Create test screen
        $this->db->query("
            INSERT INTO screens (name, rows, cols) 
            VALUES ('Test Screen', 5, 10)
        ");
        $this->testScreenId = $this->db->lastInsertId();
        
        // Create test seats
        for ($row = 1; $row <= 5; $row++) {
            for ($col = 1; $col <= 10; $col++) {
                $seatCode = chr(64 + $row) . $col;
                $this->db->query("
                    INSERT INTO seats (screen_id, row_number, col_number, seat_code, seat_type, price) 
                    VALUES (?, ?, ?, ?, 'REGULAR', 10.00)
                ", [$this->testScreenId, $row, $col, $seatCode]);
            }
        }
        
        // Get seat IDs
        $seats = $this->db->fetchAll("SELECT id FROM seats WHERE screen_id = ?", [$this->testScreenId]);
        $this->testSeatIds = array_column($seats, 'id');
        
        // Create test showtimes for different dates
        $showtimes = [];
        for ($i = 0; $i < 3; $i++) {
            $startTime = date('Y-m-d H:i:s', time() + ($i * 86400)); // Different days
            $endTime = date('Y-m-d H:i:s', time() + ($i * 86400) + 7200);
            
            $this->db->query("
                INSERT INTO showtimes (movie_id, screen_id, start_time, end_time, bookable) 
                VALUES (?, ?, ?, ?, 1)
            ", [$this->testMovieId, $this->testScreenId, $startTime, $endTime]);
            $showtimes[] = $this->db->lastInsertId();
        }
        $this->testShowtimeIds = $showtimes;
        
        // Create test bookings
        foreach ($this->testShowtimeIds as $showtimeId) {
            foreach ($this->testUserIds as $userId) {
                $seatCount = rand(1, 3);
                $selectedSeats = array_slice($this->testSeatIds, 0, $seatCount);
                $totalPrice = $seatCount * 10.00;
                
                $this->db->query("
                    INSERT INTO bookings (user_id, showtime_id, seats, total_price, status, base_price, final_price, pricing_multiplier) 
                    VALUES (?, ?, ?, ?, 'PAID', ?, ?, ?)
                ", [
                    $userId,
                    $showtimeId,
                    json_encode($selectedSeats),
                    $totalPrice,
                    $totalPrice,
                    $totalPrice,
                    1.0
                ]);
            }
        }
        
        echo "Test data created successfully.\n\n";
    }
    
    /**
     * Test occupancy export
     */
    private function testOccupancyExport() {
        echo "Test 1: Occupancy Export\n";
        echo "------------------------\n";
        
        $exportParams = [
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-d')
        ];
        
        $result = $this->reportService->generateCSVExport('OCCUPANCY', $exportParams, $this->testAdminId);
        
        $this->testResults['occupancy_export'] = [
            'export_success' => $result['success'],
            'file_path' => $result['file_path'] ?? null,
            'filename' => $result['filename'] ?? null,
            'export_id' => $result['export_id'] ?? null,
            'passed' => $result['success']
        ];
        
        if ($result['success']) {
            $this->occupancyExportId = $result['export_id'];
            echo "Occupancy export created successfully!\n";
            echo "File: {$result['filename']}\n";
            echo "Path: {$result['file_path']}\n";
        } else {
            echo "Occupancy export failed: {$result['message']}\n";
        }
        
        echo "Result: " . ($result['success'] ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test revenue export
     */
    private function testRevenueExport() {
        echo "Test 2: Revenue Export\n";
        echo "---------------------\n";
        
        $exportParams = [
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-d')
        ];
        
        $result = $this->reportService->generateCSVExport('REVENUE', $exportParams, $this->testAdminId);
        
        $this->testResults['revenue_export'] = [
            'export_success' => $result['success'],
            'file_path' => $result['file_path'] ?? null,
            'filename' => $result['filename'] ?? null,
            'export_id' => $result['export_id'] ?? null,
            'passed' => $result['success']
        ];
        
        if ($result['success']) {
            $this->revenueExportId = $result['export_id'];
            echo "Revenue export created successfully!\n";
            echo "File: {$result['filename']}\n";
            echo "Path: {$result['file_path']}\n";
        } else {
            echo "Revenue export failed: {$result['message']}\n";
        }
        
        echo "Result: " . ($result['success'] ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test bookings export
     */
    private function testBookingsExport() {
        echo "Test 3: Bookings Export\n";
        echo "-----------------------\n";
        
        $exportParams = [
            'start_date' => date('Y-m-01'),
            'end_date' => date('Y-m-d'),
            'status' => 'PAID'
        ];
        
        $result = $this->reportService->generateCSVExport('BOOKINGS', $exportParams, $this->testAdminId);
        
        $this->testResults['bookings_export'] = [
            'export_success' => $result['success'],
            'file_path' => $result['file_path'] ?? null,
            'filename' => $result['filename'] ?? null,
            'export_id' => $result['export_id'] ?? null,
            'passed' => $result['success']
        ];
        
        if ($result['success']) {
            $this->bookingsExportId = $result['export_id'];
            echo "Bookings export created successfully!\n";
            echo "File: {$result['filename']}\n";
            echo "Path: {$result['file_path']}\n";
        } else {
            echo "Bookings export failed: {$result['message']}\n";
        }
        
        echo "Result: " . ($result['success'] ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test export file validation
     */
    private function testExportFileValidation() {
        echo "Test 4: Export File Validation\n";
        echo "------------------------------\n";
        
        $validExports = 0;
        $totalExports = 0;
        
        // Test occupancy export file
        if (isset($this->occupancyExportId)) {
            $totalExports++;
            $fileResult = $this->reportService->getExportFile($this->occupancyExportId, $this->testAdminId);
            if ($fileResult['success'] && file_exists($fileResult['file_path'])) {
                $validExports++;
                echo "Occupancy export file is valid\n";
            } else {
                echo "Occupancy export file is invalid\n";
            }
        }
        
        // Test revenue export file
        if (isset($this->revenueExportId)) {
            $totalExports++;
            $fileResult = $this->reportService->getExportFile($this->revenueExportId, $this->testAdminId);
            if ($fileResult['success'] && file_exists($fileResult['file_path'])) {
                $validExports++;
                echo "Revenue export file is valid\n";
            } else {
                echo "Revenue export file is invalid\n";
            }
        }
        
        // Test bookings export file
        if (isset($this->bookingsExportId)) {
            $totalExports++;
            $fileResult = $this->reportService->getExportFile($this->bookingsExportId, $this->testAdminId);
            if ($fileResult['success'] && file_exists($fileResult['file_path'])) {
                $validExports++;
                echo "Bookings export file is valid\n";
            } else {
                echo "Bookings export file is invalid\n";
            }
        }
        
        $this->testResults['export_validation'] = [
            'valid_exports' => $validExports,
            'total_exports' => $totalExports,
            'passed' => $validExports === $totalExports && $totalExports > 0
        ];
        
        echo "Valid exports: $validExports/$totalExports\n";
        echo "Result: " . ($validExports === $totalExports && $totalExports > 0 ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test export cleanup
     */
    private function testExportCleanup() {
        echo "Test 5: Export Cleanup\n";
        echo "---------------------\n";
        
        $cleanupResult = $this->reportService->cleanupExpiredExports();
        
        $this->testResults['export_cleanup'] = [
            'cleanup_success' => $cleanupResult['success'],
            'deleted_files' => $cleanupResult['deleted_files'] ?? 0,
            'passed' => $cleanupResult['success']
        ];
        
        echo "Cleanup result: " . ($cleanupResult['success'] ? "SUCCESS" : "FAILED") . "\n";
        echo "Deleted files: " . ($cleanupResult['deleted_files'] ?? 0) . "\n";
        echo "Result: " . ($cleanupResult['success'] ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Display test results
     */
    private function displayResults() {
        echo "Test Results Summary\n";
        echo "===================\n\n";
        
        $totalTests = count($this->testResults);
        $passedTests = 0;
        
        foreach ($this->testResults as $testName => $result) {
            $status = $result['passed'] ? 'PASS' : 'FAIL';
            if ($result['passed']) $passedTests++;
            
            echo "$testName: $status\n";
            
            // Display additional details
            foreach ($result as $key => $value) {
                if ($key !== 'passed') {
                    echo "  $key: $value\n";
                }
            }
            echo "\n";
        }
        
        echo "Overall Result: $passedTests/$totalTests tests passed\n";
        echo "Status: " . ($passedTests === $totalTests ? "ALL TESTS PASSED" : "SOME TESTS FAILED") . "\n";
    }
    
    /**
     * Cleanup test data
     */
    private function cleanupTestData() {
        echo "\nCleaning up test data...\n";
        
        // Delete export files
        $exportFiles = glob(__DIR__ . '/../storage/exports/*.csv');
        foreach ($exportFiles as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }
        
        // Delete database records
        $this->db->query("DELETE FROM admin_exports WHERE admin_user_id = ?", [$this->testAdminId]);
        $this->db->query("DELETE FROM bookings WHERE user_id IN (" . implode(',', $this->testUserIds) . ")");
        $this->db->query("DELETE FROM showtimes WHERE id IN (" . implode(',', $this->testShowtimeIds) . ")");
        $this->db->query("DELETE FROM seats WHERE screen_id = ?", [$this->testScreenId]);
        $this->db->query("DELETE FROM screens WHERE id = ?", [$this->testScreenId]);
        $this->db->query("DELETE FROM movies WHERE id = ?", [$this->testMovieId]);
        $this->db->query("DELETE FROM users WHERE id IN (" . implode(',', array_merge($this->testUserIds, [$this->testAdminId])) . ")");
        
        echo "Cleanup completed.\n";
    }
}

// Run the test
$test = new ExportGenerationTest();
$test->runTest();
?>
