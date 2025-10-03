<?php
/**
 * Ticket Generation Test Script
 * Tests ticket generation, QR code creation, and scanning functionality
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Services/TicketService.php';
require_once __DIR__ . '/../src/Services/HoldService.php';

use MovieBooking\Services\TicketService;
use MovieBooking\Services\HoldService;

class TicketGenerationTest {
    private $db;
    private $ticketService;
    private $holdService;
    private $testResults = [];
    
    public function __construct() {
        $this->db = $GLOBALS['db'];
        $this->ticketService = new TicketService($this->db);
        $this->holdService = new HoldService($this->db);
    }
    
    /**
     * Run the ticket generation test
     */
    public function runTest() {
        echo "Starting Ticket Generation Test...\n";
        echo "==================================\n\n";
        
        // Setup test data
        $this->setupTestData();
        
        // Test 1: Create booking and generate ticket
        $this->testTicketGeneration();
        
        // Test 2: QR code generation
        $this->testQRCodeGeneration();
        
        // Test 3: PDF generation
        $this->testPDFGeneration();
        
        // Test 4: Ticket scanning
        $this->testTicketScanning();
        
        // Test 5: Ticket download
        $this->testTicketDownload();
        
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
        
        // Create test user
        $this->db->query("
            INSERT INTO users (name, email, password, role) 
            VALUES ('Test User', 'test@example.com', 'password', 'USER')
        ");
        $this->testUserId = $this->db->lastInsertId();
        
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
        
        // Create test showtime
        $startTime = date('Y-m-d H:i:s', time() + 3600); // 1 hour from now
        $endTime = date('Y-m-d H:i:s', time() + 7200); // 2 hours from now
        
        $this->db->query("
            INSERT INTO showtimes (movie_id, screen_id, start_time, end_time, bookable) 
            VALUES (?, ?, ?, ?, 1)
        ", [$this->testMovieId, $this->testScreenId, $startTime, $endTime]);
        $this->testShowtimeId = $this->db->lastInsertId();
        
        echo "Test data created successfully.\n\n";
    }
    
    /**
     * Test ticket generation
     */
    private function testTicketGeneration() {
        echo "Test 1: Ticket Generation\n";
        echo "-------------------------\n";
        
        // Create a paid booking
        $testSeats = array_slice($this->testSeatIds, 0, 2);
        $this->db->query("
            INSERT INTO bookings (user_id, showtime_id, seats, total_price, status, base_price, final_price, pricing_multiplier) 
            VALUES (?, ?, ?, ?, 'PAID', ?, ?, ?)
        ", [
            $this->testUserId,
            $this->testShowtimeId,
            json_encode($testSeats),
            20.00,
            20.00,
            20.00,
            1.0
        ]);
        $this->testBookingId = $this->db->lastInsertId();
        
        // Generate ticket
        $result = $this->ticketService->generateTicket($this->testBookingId);
        
        $this->testResults['ticket_generation'] = [
            'booking_created' => true,
            'ticket_generated' => $result['success'],
            'ticket_id' => $result['ticket_id'] ?? null,
            'pdf_path' => $result['pdf_path'] ?? null,
            'qr_path' => $result['qr_path'] ?? null,
            'passed' => $result['success']
        ];
        
        if ($result['success']) {
            $this->testTicketId = $result['ticket_id'];
            echo "Ticket generated successfully!\n";
            echo "Ticket ID: {$result['ticket_id']}\n";
            echo "PDF Path: {$result['pdf_path']}\n";
            echo "QR Path: {$result['qr_path']}\n";
        } else {
            echo "Ticket generation failed: {$result['message']}\n";
        }
        
        echo "Result: " . ($result['success'] ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test QR code generation
     */
    private function testQRCodeGeneration() {
        echo "Test 2: QR Code Generation\n";
        echo "--------------------------\n";
        
        if (!isset($this->testTicketId)) {
            echo "Skipping QR test - no ticket ID available\n\n";
            return;
        }
        
        // Check if QR file exists
        $qrPath = __DIR__ . '/../storage/tickets/ticket_' . $this->testTicketId . '_qr.png';
        $qrExists = file_exists($qrPath);
        
        // Check QR file size (should be > 0)
        $qrSize = $qrExists ? filesize($qrPath) : 0;
        
        $this->testResults['qr_generation'] = [
            'qr_file_exists' => $qrExists,
            'qr_file_size' => $qrSize,
            'passed' => $qrExists && $qrSize > 0
        ];
        
        echo "QR file exists: " . ($qrExists ? "YES" : "NO") . "\n";
        echo "QR file size: $qrSize bytes\n";
        echo "Result: " . ($qrExists && $qrSize > 0 ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test PDF generation
     */
    private function testPDFGeneration() {
        echo "Test 3: PDF Generation\n";
        echo "----------------------\n";
        
        if (!isset($this->testTicketId)) {
            echo "Skipping PDF test - no ticket ID available\n\n";
            return;
        }
        
        // Check if PDF file exists
        $pdfPath = __DIR__ . '/../storage/tickets/ticket_' . $this->testTicketId . '.pdf';
        $pdfExists = file_exists($pdfPath);
        
        // Check PDF file size (should be > 0)
        $pdfSize = $pdfExists ? filesize($pdfPath) : 0;
        
        // Check if it's a valid PDF (starts with %PDF)
        $isValidPDF = false;
        if ($pdfExists) {
            $handle = fopen($pdfPath, 'r');
            $header = fread($handle, 4);
            fclose($handle);
            $isValidPDF = ($header === '%PDF');
        }
        
        $this->testResults['pdf_generation'] = [
            'pdf_file_exists' => $pdfExists,
            'pdf_file_size' => $pdfSize,
            'is_valid_pdf' => $isValidPDF,
            'passed' => $pdfExists && $pdfSize > 0 && $isValidPDF
        ];
        
        echo "PDF file exists: " . ($pdfExists ? "YES" : "NO") . "\n";
        echo "PDF file size: $pdfSize bytes\n";
        echo "Valid PDF format: " . ($isValidPDF ? "YES" : "NO") . "\n";
        echo "Result: " . ($pdfExists && $pdfSize > 0 && $isValidPDF ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test ticket scanning
     */
    private function testTicketScanning() {
        echo "Test 4: Ticket Scanning\n";
        echo "-----------------------\n";
        
        if (!isset($this->testTicketId)) {
            echo "Skipping scan test - no ticket ID available\n\n";
            return;
        }
        
        // First scan attempt
        $scanResult1 = $this->ticketService->scanTicket($this->testTicketId);
        
        // Second scan attempt (should fail)
        $scanResult2 = $this->ticketService->scanTicket($this->testTicketId);
        
        // Get ticket details to verify scan status
        $ticketDetails = $this->ticketService->getTicketDetails($this->testTicketId);
        
        $this->testResults['ticket_scanning'] = [
            'first_scan_success' => $scanResult1['success'],
            'second_scan_failed' => !$scanResult2['success'],
            'ticket_scanned' => $ticketDetails ? $ticketDetails['is_scanned'] : false,
            'passed' => $scanResult1['success'] && !$scanResult2['success'] && $ticketDetails['is_scanned']
        ];
        
        echo "First scan: " . ($scanResult1['success'] ? "SUCCESS" : "FAILED") . "\n";
        echo "Second scan: " . ($scanResult2['success'] ? "SUCCESS" : "FAILED") . "\n";
        echo "Ticket marked as scanned: " . ($ticketDetails['is_scanned'] ? "YES" : "NO") . "\n";
        echo "Result: " . ($scanResult1['success'] && !$scanResult2['success'] && $ticketDetails['is_scanned'] ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test ticket download
     */
    private function testTicketDownload() {
        echo "Test 5: Ticket Download\n";
        echo "-----------------------\n";
        
        if (!isset($this->testTicketId)) {
            echo "Skipping download test - no ticket ID available\n\n";
            return;
        }
        
        $downloadResult = $this->ticketService->downloadTicket($this->testTicketId);
        
        $this->testResults['ticket_download'] = [
            'download_success' => $downloadResult['success'],
            'file_path' => $downloadResult['file_path'] ?? null,
            'passed' => $downloadResult['success']
        ];
        
        echo "Download result: " . ($downloadResult['success'] ? "SUCCESS" : "FAILED") . "\n";
        if ($downloadResult['success']) {
            echo "File path: {$downloadResult['file_path']}\n";
        } else {
            echo "Error: {$downloadResult['message']}\n";
        }
        echo "Result: " . ($downloadResult['success'] ? "PASS" : "FAIL") . "\n\n";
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
        
        // Delete generated files
        if (isset($this->testTicketId)) {
            $qrPath = __DIR__ . '/../storage/tickets/ticket_' . $this->testTicketId . '_qr.png';
            $pdfPath = __DIR__ . '/../storage/tickets/ticket_' . $this->testTicketId . '.pdf';
            
            if (file_exists($qrPath)) unlink($qrPath);
            if (file_exists($pdfPath)) unlink($pdfPath);
        }
        
        // Delete database records
        $this->db->query("DELETE FROM bookings WHERE user_id = ?", [$this->testUserId]);
        $this->db->query("DELETE FROM showtimes WHERE id = ?", [$this->testShowtimeId]);
        $this->db->query("DELETE FROM seats WHERE screen_id = ?", [$this->testScreenId]);
        $this->db->query("DELETE FROM screens WHERE id = ?", [$this->testScreenId]);
        $this->db->query("DELETE FROM movies WHERE id = ?", [$this->testMovieId]);
        $this->db->query("DELETE FROM users WHERE id = ?", [$this->testUserId]);
        
        echo "Cleanup completed.\n";
    }
}

// Run the test
$test = new TicketGenerationTest();
$test->runTest();
?>
