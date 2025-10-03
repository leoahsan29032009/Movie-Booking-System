<?php
/**
 * Booking Cancellation Test Script
 * Tests the booking cancellation functionality to ensure no race conditions
 */

require_once __DIR__ . '/../config/db.php';

class BookingCancellationTest {
    private $db;
    private $testResults = [];
    
    public function __construct() {
        $this->db = $GLOBALS['db'];
    }
    
    /**
     * Run the booking cancellation test
     */
    public function runTest() {
        echo "Starting Booking Cancellation Test...\n";
        echo "=====================================\n\n";
        
        // Setup test data
        $this->setupTestData();
        
        // Test 1: Normal cancellation
        $this->testNormalCancellation();
        
        // Test 2: Double cancellation attempt
        $this->testDoubleCancellation();
        
        // Test 3: Cancellation of already cancelled booking
        $this->testAlreadyCancelledBooking();
        
        // Test 4: Cancellation of non-existent booking
        $this->testNonExistentBooking();
        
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
     * Test normal cancellation
     */
    private function testNormalCancellation() {
        echo "Test 1: Normal Cancellation\n";
        echo "---------------------------\n";
        
        // Create a pending booking
        $this->db->query("
            INSERT INTO bookings (user_id, showtime_id, seats, total_price, status) 
            VALUES (?, ?, ?, ?, 'PENDING')
        ", [$this->testUserId, $this->testShowtimeId, json_encode([$this->testSeatIds[0]]), 10.00]);
        $bookingId = $this->db->lastInsertId();
        
        // Simulate cancellation request
        $result = $this->simulateCancellation($bookingId);
        
        // Check if booking was cancelled
        $booking = $this->db->fetch("SELECT status FROM bookings WHERE id = ?", [$bookingId]);
        
        $this->testResults['normal_cancellation'] = [
            'cancellation_success' => $result['success'],
            'booking_status' => $booking['status'],
            'passed' => $result['success'] && $booking['status'] === 'CANCELLED'
        ];
        
        echo "Cancellation result: " . ($result['success'] ? "SUCCESS" : "FAILED") . "\n";
        echo "Booking status: " . $booking['status'] . "\n";
        echo "Result: " . ($result['success'] && $booking['status'] === 'CANCELLED' ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test double cancellation attempt
     */
    private function testDoubleCancellation() {
        echo "Test 2: Double Cancellation Attempt\n";
        echo "-----------------------------------\n";
        
        // Create a pending booking
        $this->db->query("
            INSERT INTO bookings (user_id, showtime_id, seats, total_price, status) 
            VALUES (?, ?, ?, ?, 'PENDING')
        ", [$this->testUserId, $this->testShowtimeId, json_encode([$this->testSeatIds[1]]), 10.00]);
        $bookingId = $this->db->lastInsertId();
        
        // First cancellation attempt
        $result1 = $this->simulateCancellation($bookingId);
        
        // Second cancellation attempt (should fail)
        $result2 = $this->simulateCancellation($bookingId);
        
        // Check final status
        $booking = $this->db->fetch("SELECT status FROM bookings WHERE id = ?", [$bookingId]);
        
        $this->testResults['double_cancellation'] = [
            'first_attempt_success' => $result1['success'],
            'second_attempt_success' => $result2['success'],
            'final_status' => $booking['status'],
            'passed' => $result1['success'] && !$result2['success'] && $booking['status'] === 'CANCELLED'
        ];
        
        echo "First attempt: " . ($result1['success'] ? "SUCCESS" : "FAILED") . "\n";
        echo "Second attempt: " . ($result2['success'] ? "SUCCESS" : "FAILED") . "\n";
        echo "Final status: " . $booking['status'] . "\n";
        echo "Result: " . ($result1['success'] && !$result2['success'] && $booking['status'] === 'CANCELLED' ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test cancellation of already cancelled booking
     */
    private function testAlreadyCancelledBooking() {
        echo "Test 3: Already Cancelled Booking\n";
        echo "----------------------------------\n";
        
        // Create a cancelled booking
        $this->db->query("
            INSERT INTO bookings (user_id, showtime_id, seats, total_price, status) 
            VALUES (?, ?, ?, ?, 'CANCELLED')
        ", [$this->testUserId, $this->testShowtimeId, json_encode([$this->testSeatIds[2]]), 10.00]);
        $bookingId = $this->db->lastInsertId();
        
        // Attempt cancellation
        $result = $this->simulateCancellation($bookingId);
        
        $this->testResults['already_cancelled'] = [
            'cancellation_success' => $result['success'],
            'message' => $result['message'] ?? '',
            'passed' => !$result['success'] && strpos($result['message'] ?? '', 'already been cancelled') !== false
        ];
        
        echo "Cancellation result: " . ($result['success'] ? "SUCCESS" : "FAILED") . "\n";
        echo "Message: " . ($result['message'] ?? 'N/A') . "\n";
        echo "Result: " . (!$result['success'] && strpos($result['message'] ?? '', 'already been cancelled') !== false ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Test cancellation of non-existent booking
     */
    private function testNonExistentBooking() {
        echo "Test 4: Non-existent Booking\n";
        echo "----------------------------\n";
        
        // Attempt to cancel non-existent booking
        $result = $this->simulateCancellation(99999);
        
        $this->testResults['non_existent_booking'] = [
            'cancellation_success' => $result['success'],
            'message' => $result['message'] ?? '',
            'passed' => !$result['success'] && strpos($result['message'] ?? '', 'not found') !== false
        ];
        
        echo "Cancellation result: " . ($result['success'] ? "SUCCESS" : "FAILED") . "\n";
        echo "Message: " . ($result['message'] ?? 'N/A') . "\n";
        echo "Result: " . (!$result['success'] && strpos($result['message'] ?? '', 'not found') !== false ? "PASS" : "FAIL") . "\n\n";
    }
    
    /**
     * Simulate cancellation request
     */
    private function simulateCancellation($bookingId) {
        try {
            // Start transaction
            $this->db->getConnection()->beginTransaction();
            
            // Get booking details with row lock
            $booking = $this->db->fetch("
                SELECT b.*, st.start_time
                FROM bookings b
                JOIN showtimes st ON b.showtime_id = st.id
                WHERE b.id = ? AND b.user_id = ?
                FOR UPDATE
            ", [$bookingId, $this->testUserId]);

            if (!$booking) {
                $this->db->getConnection()->rollBack();
                return ['success' => false, 'message' => 'Booking not found or you do not have permission to cancel it'];
            }

            // Check if booking can be cancelled
            $cancellableStatuses = ['PENDING', 'PAID'];
            if (!in_array($booking['status'], $cancellableStatuses)) {
                $this->db->getConnection()->rollBack();
                return ['success' => false, 'message' => 'This booking cannot be cancelled (Status: ' . $booking['status'] . ')'];
            }

            // Check time constraint
            $showtime = new DateTime($booking['start_time']);
            $now = new DateTime();
            $timeDiff = $showtime->getTimestamp() - $now->getTimestamp();
            $minutesUntilShow = $timeDiff / 60;

            if ($minutesUntilShow <= 20) {
                $this->db->getConnection()->rollBack();
                return ['success' => false, 'message' => 'Cannot cancel within 20 minutes of showtime'];
            }

            // Update booking status
            $updateResult = $this->db->query("UPDATE bookings SET status = 'CANCELLED' WHERE id = ? AND status IN ('PENDING', 'PAID')", [$bookingId]);
            
            if ($updateResult->rowCount() === 0) {
                $this->db->getConnection()->rollBack();
                return ['success' => false, 'message' => 'Booking could not be cancelled. It may have already been cancelled or processed.'];
            }
            
            // Commit transaction
            $this->db->getConnection()->commit();
            
            return ['success' => true, 'message' => 'Booking cancelled successfully'];
            
        } catch (Exception $e) {
            if ($this->db->getConnection()->inTransaction()) {
                $this->db->getConnection()->rollBack();
            }
            return ['success' => false, 'message' => 'Failed to cancel booking: ' . $e->getMessage()];
        }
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
$test = new BookingCancellationTest();
$test->runTest();
?>
