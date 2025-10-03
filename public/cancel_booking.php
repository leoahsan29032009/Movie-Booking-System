<?php
header('Content-Type: application/json');

// Require login
require_once '../includes/auth.php';

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

// Get booking ID from POST data
$input = json_decode(file_get_contents('php://input'), true);
$bookingId = (int)($input['booking_id'] ?? 0);

// Debug information
error_log("Cancel booking request - Booking ID: $bookingId, User ID: " . $_SESSION['user_id']);

if (!$bookingId) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit;
}

try {
    // Start transaction to ensure atomicity
    $db->getConnection()->beginTransaction();
    
    // Get booking details with showtime in a single query with row lock
    $booking = $db->fetch("
        SELECT b.*, st.start_time
        FROM bookings b
        JOIN showtimes st ON b.showtime_id = st.id
        WHERE b.id = ? AND b.user_id = ?
        FOR UPDATE
    ", [$bookingId, $_SESSION['user_id']]);

    if (!$booking) {
        $db->getConnection()->rollBack();
        echo json_encode(['success' => false, 'message' => 'Booking not found or you do not have permission to cancel it']);
        exit;
    }

    // Debug: Log booking details
    error_log("Booking found - ID: $bookingId, Status: " . $booking['status'] . ", User ID: " . $booking['user_id']);

    // Check if booking can be cancelled (not already cancelled)
    $cancellableStatuses = ['PENDING', 'PAID'];
    if (!in_array($booking['status'], $cancellableStatuses)) {
        $db->getConnection()->rollBack();
        echo json_encode(['success' => false, 'message' => 'This booking cannot be cancelled (Status: ' . $booking['status'] . ')']);
        exit;
    }

    // Check if booking can be cancelled (within 20 minutes of showtime)
    $showtime = new DateTime($booking['start_time']);
    $now = new DateTime();
    $timeDiff = $showtime->getTimestamp() - $now->getTimestamp();
    $minutesUntilShow = $timeDiff / 60;

    if ($minutesUntilShow <= 20) {
        $db->getConnection()->rollBack();
        echo json_encode(['success' => false, 'message' => 'Cannot cancel within 20 minutes of showtime']);
        exit;
    }

    // Update booking status to cancelled
    $updateResult = $db->query("UPDATE bookings SET status = 'CANCELLED' WHERE id = ? AND status IN ('PENDING', 'PAID')", [$bookingId]);
    
    // Check if the update actually affected a row (prevents double cancellation)
    if ($updateResult->rowCount() === 0) {
        $db->getConnection()->rollBack();
        echo json_encode(['success' => false, 'message' => 'Booking could not be cancelled. It may have already been cancelled or processed.']);
        exit;
    }
    
    // Release the seats (if seats table has is_available column)
    $seats = json_decode($booking['seats'], true);
    if (is_array($seats)) {
        foreach ($seats as $seatId) {
            // Check if seats table has is_available column, if not, skip this step
            $seatColumns = $db->fetch("SHOW COLUMNS FROM seats LIKE 'is_available'");
            if ($seatColumns) {
                $db->query("UPDATE seats SET is_available = 1 WHERE id = ?", [$seatId]);
            }
        }
    }
    
    // Commit the transaction
    $db->getConnection()->commit();
    
    echo json_encode(['success' => true, 'message' => 'Booking cancelled successfully']);
    
} catch (Exception $e) {
    // Rollback on any error
    if ($db->getConnection()->inTransaction()) {
        $db->getConnection()->rollBack();
    }
    
    error_log("Cancel booking error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to cancel booking. Please try again.']);
}
?>
