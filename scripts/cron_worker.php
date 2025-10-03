<?php
/**
 * Background worker for hold expiry and waitlist promotion
 * Run this script every minute via cron job
 * 
 * Cron command: * * * * * /usr/bin/php /path/to/scripts/cron_worker.php
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../src/Services/HoldService.php';
require_once __DIR__ . '/../src/Services/WaitlistService.php';
require_once __DIR__ . '/../src/Services/ReportService.php';

use MovieBooking\Services\HoldService;
use MovieBooking\Services\WaitlistService;
use MovieBooking\Services\ReportService;

// Prevent multiple instances from running simultaneously
$lockFile = __DIR__ . '/cron_worker.lock';
$lockHandle = fopen($lockFile, 'w');

if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
    echo "Cron worker already running. Exiting.\n";
    exit(1);
}

try {
    echo "Starting cron worker at " . date('Y-m-d H:i:s') . "\n";

    $holdService = new HoldService($db);
    $waitlistService = new WaitlistService($db);
    $reportService = new ReportService($db);

    // 1. Release expired holds
    echo "Processing expired holds...\n";
    $holdResult = $holdService->releaseExpiredHolds();
    if ($holdResult['success']) {
        echo "Released {$holdResult['released_count']} expired holds\n";
    } else {
        echo "Error releasing holds: {$holdResult['message']}\n";
    }

    // 2. Process expired waitlist notifications
    echo "Processing expired waitlist notifications...\n";
    $waitlistResult = $waitlistService->processExpiredNotifications();
    if ($waitlistResult['success']) {
        echo "Processed {$waitlistResult['processed_count']} expired notifications\n";
    } else {
        echo "Error processing waitlist notifications: {$waitlistResult['message']}\n";
    }

    // 3. Promote users from waitlist for newly available seats
    echo "Promoting users from waitlist...\n";
    $promotedCount = 0;
    
    // Get all showtimes with active waitlists
    $showtimesWithWaitlists = $db->fetchAll("
        SELECT DISTINCT s.id as showtime_id
        FROM showtimes s
        JOIN waitlists w ON s.id = w.showtime_id
        WHERE w.status = 'WAITING' AND s.start_time > NOW()
    ");

    foreach ($showtimesWithWaitlists as $showtime) {
        // Check if there are available seats
        $availableSeats = $waitlistService->getAvailableSeats($showtime['showtime_id']);
        
        if (!empty($availableSeats)) {
            $promotionResult = $waitlistService->promoteFromWaitlist($showtime['showtime_id'], count($availableSeats));
            if ($promotionResult['success']) {
                $promotedCount++;
                echo "Promoted user {$promotionResult['user_id']} for showtime {$showtime['showtime_id']}\n";
            }
        }
    }

    echo "Promoted {$promotedCount} users from waitlist\n";

    // 4. Clean up expired exports (run once per hour)
    $lastCleanup = file_get_contents(__DIR__ . '/last_cleanup.txt') ?: '0';
    if (time() - $lastCleanup > 3600) { // 1 hour
        echo "Cleaning up expired exports...\n";
        $cleanupResult = $reportService->cleanupExpiredExports();
        if ($cleanupResult['success']) {
            echo "Cleaned up {$cleanupResult['deleted_files']} expired export files\n";
        }
        file_put_contents(__DIR__ . '/last_cleanup.txt', time());
    }

    // 5. Log statistics
    $stats = [
        'timestamp' => date('Y-m-d H:i:s'),
        'expired_holds_released' => $holdResult['released_count'] ?? 0,
        'expired_notifications_processed' => $waitlistResult['processed_count'] ?? 0,
        'users_promoted' => $promotedCount
    ];

    $logFile = __DIR__ . '/cron_worker.log';
    file_put_contents($logFile, json_encode($stats) . "\n", FILE_APPEND | LOCK_EX);

    echo "Cron worker completed successfully at " . date('Y-m-d H:i:s') . "\n";

} catch (Exception $e) {
    echo "Cron worker error: " . $e->getMessage() . "\n";
    error_log("Cron worker error: " . $e->getMessage());
} finally {
    // Release lock
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
    unlink($lockFile);
}

/**
 * Helper function to get available seats (duplicated from WaitlistService for cron)
 */
function getAvailableSeats($showtimeId) {
    global $db;
    
    // Get showtime details
    $showtime = $db->fetch("
        SELECT s.*, sc.rows, sc.cols 
        FROM showtimes s
        JOIN screens sc ON s.screen_id = sc.id
        WHERE s.id = ?
    ", [$showtimeId]);

    if (!$showtime) {
        return [];
    }

    // Get all seats for the screen
    $allSeats = $db->fetchAll("
        SELECT id FROM seats WHERE screen_id = ? ORDER BY row_number, col_number
    ", [$showtime['screen_id']]);

    // Get booked seats
    $bookedSeats = $db->fetchAll("
        SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(seats, CONCAT('$[', idx, ']'))) as seat_id
        FROM bookings b
        CROSS JOIN JSON_TABLE(
            JSON_ARRAY_LENGTH(b.seats), 
            '$[*]' COLUMNS (idx FOR ORDINALITY)
        ) AS t
        WHERE b.showtime_id = ? AND b.status IN ('PENDING', 'PAID')
    ", [$showtimeId]);

    $bookedSeatIds = array_column($bookedSeats, 'seat_id');

    // Get held seats
    $heldSeats = $db->fetchAll("
        SELECT seat_ids FROM seat_holds 
        WHERE showtime_id = ? AND status = 'ACTIVE' AND expires_at > NOW()
    ", [$showtimeId]);

    $heldSeatIds = [];
    foreach ($heldSeats as $hold) {
        $holdSeatIds = json_decode($hold['seat_ids'], true);
        $heldSeatIds = array_merge($heldSeatIds, $holdSeatIds);
    }

    // Find available seats
    $availableSeats = [];
    foreach ($allSeats as $seat) {
        if (!in_array($seat['id'], $bookedSeatIds) && !in_array($seat['id'], $heldSeatIds)) {
            $availableSeats[] = $seat['id'];
        }
    }

    return $availableSeats;
}
?>
