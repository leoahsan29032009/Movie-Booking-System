<?php
/**
 * Concurrency Test Script
 * Tests concurrent hold attempts for the same seat to ensure only one succeeds
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Services/HoldService.php';

use MovieBooking\Services\HoldService;

class ConcurrencyTest {
    private $db;
    private $holdService;
    private $testResults = [];
    
    public function __construct() {
        $this->db = $GLOBALS['db'];
        $this->holdService = new HoldService($this->db);
    }
    
    /**
     * Run the concurrency test
     */
    public function runTest() {
        echo "Starting Concurrency Test...\n";
        echo "================================\n\n";
        
        // Setup test data
        $this->setupTestData();
        
        // Test 1: Concurrent holds for same seats
        $this->testConcurrentHolds();
        
        // Test 2: Hold expiry and release
        $this->testHoldExpiry();
        
        // Test 3: Waitlist promotion
        $this->testWaitlistPromotion();
        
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
     * Test concurrent holds for same seats
     */
    private function testConcurrentHolds() {
        echo "Test 1: Concurrent holds for same seats\n";
        echo "---------------------------------------\n";
        
        $testSeats = array_slice($this->testSeatIds, 0, 2); // Use first 2 seats
        $concurrentAttempts = 5;
        $successfulHolds = 0;
        $failedHolds = 0;
        
        // Create multiple concurrent hold attempts
        $processes = [];
        for ($i = 0; $i < $concurrentAttempts; $i++) {
            $processes[] = $this->createHoldProcess($i, $testSeats);
        }
        
        // Wait for all processes to complete
        foreach ($processes as $process) {
            $result = $process['result'];
            if ($result['success']) {
                $successfulHolds++;
                echo "Process {$process['id']}: Hold created successfully\n";
            } else {
                $failedHolds++;
                echo "Process {$process['id']}: Hold failed - {$result['message']}\n";
            }
        }
        
        // Verify only one hold succeeded
        $activeHolds = $this->db->fetchAll("
            SELECT * FROM seat_holds 
            WHERE showtime_id = ? AND status = 'ACTIVE' AND expires_at > NOW()
        ", [$this->testShowtimeId]);
        
        $this->testResults['concurrent_holds'] = [
            'attempts' => $concurrentAttempts,
            'successful' => $successfulHolds,
            'failed' => $failedHolds,
            'active_holds' => count($activeHolds),
            'passed' => count($activeHolds) === 1
        ];
        
        echo "Result: " . (count($activeHolds) === 1 ? "PASS" : "FAIL") . "\n";
        echo "Expected: 1 active hold, Got: " . count($activeHolds) . "\n\n";
    }
    
    /**
     * Create a hold process (simulated concurrent execution)
     */
    private function createHoldProcess($processId, $seatIds) {
        // Simulate concurrent execution with small random delays
        usleep(rand(1000, 5000)); // 1-5ms delay
        
        $result = $this->holdService->createHold(
            $this->testUserId,
            $this->testShowtimeId,
            $seatIds,
            1 // 1 minute hold for testing
        );
        
        return [
            'id' => $processId,
            'result' => $result
        ];
    }
    
    /**
     * Test hold expiry and release
     */
    private function testHoldExpiry() {
        echo "Test 2: Hold expiry and release\n";
        echo "-------------------------------\n";
        
        // Create a hold with very short expiry
        $testSeats = array_slice($this->testSeatIds, 0, 1);
        $result = $this->holdService->createHold(
            $this->testUserId,
            $this->testShowtimeId,
            $testSeats,
            0.1 // 6 seconds
        );
        
        if (!$result['success']) {
            echo "Failed to create test hold: {$result['message']}\n";
            return;
        }
        
        $holdToken = $result['hold_token'];
        echo "Created hold with token: $holdToken\n";
        
        // Wait for hold to expire
        echo "Waiting for hold to expire...\n";
        sleep(7);
        
        // Check if hold was released
        $hold = $this->db->fetch("
            SELECT * FROM seat_holds WHERE hold_token = ?
        ", [$holdToken]);
        
        $this->testResults['hold_expiry'] = [
            'hold_created' => $result['success'],
            'hold_expired' => $hold && $hold['status'] === 'EXPIRED',
            'passed' => $hold && $hold['status'] === 'EXPIRED'
        ];
        
        echo "Result: " . ($hold && $hold['status'] === 'EXPIRED' ? "PASS" : "FAIL") . "\n";
        echo "Hold status: " . ($hold ? $hold['status'] : 'NOT_FOUND') . "\n\n";
    }
    
    /**
     * Test waitlist promotion
     */
    private function testWaitlistPromotion() {
        echo "Test 3: Waitlist promotion\n";
        echo "--------------------------\n";
        
        require_once __DIR__ . '/../src/Services/WaitlistService.php';
        $waitlistService = new \MovieBooking\Services\WaitlistService($this->db);
        
        // Book all seats to make showtime sold out
        $allSeats = $this->testSeatIds;
        $this->db->query("
            INSERT INTO bookings (user_id, showtime_id, seats, total_price, status) 
            VALUES (?, ?, ?, ?, 'PAID')
        ", [$this->testUserId, $this->testShowtimeId, json_encode($allSeats), 100.00]);
        
        // Join waitlist
        $waitlistResult = $waitlistService->joinWaitlist($this->testUserId, $this->testShowtimeId, 1);
        echo "Waitlist join result: " . ($waitlistResult['success'] ? "SUCCESS" : "FAILED") . "\n";
        
        // Cancel one booking to free up a seat
        $this->db->query("
            UPDATE bookings SET status = 'CANCELLED' WHERE showtime_id = ? LIMIT 1
        ", [$this->testShowtimeId]);
        
        // Run waitlist promotion
        $promotionResult = $waitlistService->promoteFromWaitlist($this->testShowtimeId, 1);
        
        $this->testResults['waitlist_promotion'] = [
            'waitlist_joined' => $waitlistResult['success'],
            'promotion_successful' => $promotionResult['success'],
            'passed' => $waitlistResult['success'] && $promotionResult['success']
        ];
        
        echo "Promotion result: " . ($promotionResult['success'] ? "SUCCESS" : "FAILED") . "\n";
        echo "Result: " . ($waitlistResult['success'] && $promotionResult['success'] ? "PASS" : "FAIL") . "\n\n";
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
        
        // Delete in reverse order of dependencies
        $this->db->query("DELETE FROM bookings WHERE user_id = ?", [$this->testUserId]);
        $this->db->query("DELETE FROM seat_holds WHERE user_id = ?", [$this->testUserId]);
        $this->db->query("DELETE FROM waitlists WHERE user_id = ?", [$this->testUserId]);
        $this->db->query("DELETE FROM showtimes WHERE id = ?", [$this->testShowtimeId]);
        $this->db->query("DELETE FROM seats WHERE screen_id = ?", [$this->testScreenId]);
        $this->db->query("DELETE FROM screens WHERE id = ?", [$this->testScreenId]);
        $this->db->query("DELETE FROM movies WHERE id = ?", [$this->testMovieId]);
        $this->db->query("DELETE FROM users WHERE id = ?", [$this->testUserId]);
        
        echo "Cleanup completed.\n";
    }
}

// Run the test
$test = new ConcurrencyTest();
$test->runTest();
?>
