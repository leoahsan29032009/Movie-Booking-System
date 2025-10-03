<?php
/**
 * Showtime Expiry Cron Script
 * 
 * This script should be run daily via cron job to:
 * 1. Mark expired showtimes as non-bookable
 * 2. Cancel pending bookings for expired showtimes
 * 3. Clean up old data
 * 
 * Setup cron job:
 * 0 0 * * * /usr/bin/php /path/to/scripts/expire_showtimes.php
 * 
 * Or for Windows Task Scheduler:
 * php.exe "F:\xampp\htdocs\Movies booking system\scripts\expire_showtimes.php"
 */

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Include database configuration
require_once __DIR__ . '/../config/db.php';

// Log file path
$logFile = __DIR__ . '/../logs/cron.log';

// Create logs directory if it doesn't exist
$logDir = dirname($logFile);
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

// Logging function
function logMessage($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] $message" . PHP_EOL;
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    echo $logEntry; // Also output to console
}

try {
    logMessage("Starting showtime expiry process...");
    
    $currentTime = date('Y-m-d H:i:s');
    
    // 1. Mark expired showtimes as non-bookable
    $expiredShowtimes = $db->query(
        "UPDATE showtimes SET bookable = 0 WHERE start_time < ? AND bookable = 1",
        [$currentTime]
    );
    
    $expiredCount = $expiredShowtimes->rowCount();
    logMessage("Marked $expiredCount showtimes as non-bookable");
    
    // 2. Cancel pending bookings for expired showtimes
    $cancelledBookings = $db->query(
        "UPDATE bookings b 
         JOIN showtimes s ON b.showtime_id = s.id 
         SET b.status = 'CANCELLED' 
         WHERE s.start_time < ? AND b.status = 'PENDING'",
        [$currentTime]
    );
    
    $cancelledCount = $cancelledBookings->rowCount();
    logMessage("Cancelled $cancelledCount pending bookings for expired showtimes");
    
    // 3. Get statistics for the day
    $todayStart = date('Y-m-d 00:00:00');
    $todayEnd = date('Y-m-d 23:59:59');
    
    $stats = [
        'total_bookings' => $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE DATE(created_at) = CURDATE()")['count'],
        'paid_bookings' => $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE status = 'PAID' AND DATE(created_at) = CURDATE()")['count'],
        'pending_bookings' => $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE status = 'PENDING'")['count'],
        'cancelled_bookings' => $db->fetch("SELECT COUNT(*) as count FROM bookings WHERE status = 'CANCELLED' AND DATE(created_at) = CURDATE()")['count'],
        'total_revenue' => $db->fetch("SELECT SUM(total_price) as revenue FROM bookings WHERE status = 'PAID' AND DATE(created_at) = CURDATE()")['revenue'] ?? 0,
        'upcoming_showtimes' => $db->fetch("SELECT COUNT(*) as count FROM showtimes WHERE start_time > ? AND bookable = 1", [$currentTime])['count'],
        'active_movies' => $db->fetch("SELECT COUNT(*) as count FROM movies WHERE bookable = 1")['count']
    ];
    
    logMessage("Daily Statistics:");
    logMessage("- Total bookings today: " . $stats['total_bookings']);
    logMessage("- Paid bookings today: " . $stats['paid_bookings']);
    logMessage("- Pending bookings: " . $stats['pending_bookings']);
    logMessage("- Cancelled bookings today: " . $stats['cancelled_bookings']);
    logMessage("- Revenue today: PKR" . number_format($stats['total_revenue'], 2));
    logMessage("- Upcoming showtimes: " . $stats['upcoming_showtimes']);
    logMessage("- Active movies: " . $stats['active_movies']);
    
    // 4. Clean up old cancelled bookings (older than 30 days)
    $cleanupDate = date('Y-m-d H:i:s', strtotime('-30 days'));
    $cleanedBookings = $db->query(
        "DELETE FROM bookings WHERE status = 'CANCELLED' AND created_at < ?",
        [$cleanupDate]
    );
    
    $cleanedCount = $cleanedBookings->rowCount();
    if ($cleanedCount > 0) {
        logMessage("Cleaned up $cleanedCount old cancelled bookings");
    }
    
    // 5. Check for movies with no upcoming showtimes
    $moviesWithoutShows = $db->fetchAll("
        SELECT m.id, m.title 
        FROM movies m 
        LEFT JOIN showtimes s ON m.id = s.movie_id AND s.start_time > ? AND s.bookable = 1
        WHERE m.bookable = 1 AND s.id IS NULL
    ", [$currentTime]);
    
    if (!empty($moviesWithoutShows)) {
        logMessage("Movies without upcoming showtimes:");
        foreach ($moviesWithoutShows as $movie) {
            logMessage("- " . $movie['title'] . " (ID: " . $movie['id'] . ")");
        }
    }
    
    // 6. Check for screens with no upcoming showtimes
    $screensWithoutShows = $db->fetchAll("
        SELECT sc.id, sc.name 
        FROM screens sc 
        LEFT JOIN showtimes s ON sc.id = s.screen_id AND s.start_time > ? AND s.bookable = 1
        WHERE s.id IS NULL
    ", [$currentTime]);
    
    if (!empty($screensWithoutShows)) {
        logMessage("Screens without upcoming showtimes:");
        foreach ($screensWithoutShows as $screen) {
            logMessage("- " . $screen['name'] . " (ID: " . $screen['id'] . ")");
        }
    }
    
    // 7. Generate daily report
    $report = [
        'date' => date('Y-m-d'),
        'expired_showtimes' => $expiredCount,
        'cancelled_bookings' => $cancelledCount,
        'cleaned_bookings' => $cleanedCount,
        'statistics' => $stats,
        'movies_without_shows' => count($moviesWithoutShows),
        'screens_without_shows' => count($screensWithoutShows)
    ];
    
    // Save report to file
    $reportFile = __DIR__ . '/../logs/daily_report_' . date('Y-m-d') . '.json';
    file_put_contents($reportFile, json_encode($report, JSON_PRETTY_PRINT));
    
    logMessage("Daily report saved to: $reportFile");
    logMessage("Showtime expiry process completed successfully!");
    
} catch (Exception $e) {
    logMessage("ERROR: " . $e->getMessage());
    logMessage("Stack trace: " . $e->getTraceAsString());
    exit(1);
}

// Optional: Send email notification (uncomment and configure if needed)
/*
function sendEmailNotification($stats) {
    $to = 'admin@moviebooking.com';
    $subject = 'Daily Movie Booking System Report - ' . date('Y-m-d');
    $message = "
    Daily Report Summary:
    
    - Total bookings today: {$stats['total_bookings']}
    - Paid bookings today: {$stats['paid_bookings']}
    - Revenue today: PKR" . number_format($stats['total_revenue'], 2) . "
    - Pending bookings: {$stats['pending_bookings']}
    - Upcoming showtimes: {$stats['upcoming_showtimes']}
    - Active movies: {$stats['active_movies']}
    
    Generated at: " . date('Y-m-d H:i:s');
    
    mail($to, $subject, $message);
}
*/

exit(0);
?>
