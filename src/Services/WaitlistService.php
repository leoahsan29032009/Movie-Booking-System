<?php

namespace MovieBooking\Services;

use PDO;
use Exception;

class WaitlistService
{
    private $db;
    private $holdService;

    public function __construct($database)
    {
        $this->db = $database;
        $this->holdService = new HoldService($database);
    }

    /**
     * Join waitlist for a showtime
     */
    public function joinWaitlist($userId, $showtimeId, $seatsRequested = 1)
    {
        try {
            // Check if user is already on waitlist
            $existing = $this->db->fetch("
                SELECT id FROM waitlists 
                WHERE user_id = ? AND showtime_id = ? AND status = 'WAITING'
            ", [$userId, $showtimeId]);

            if ($existing) {
                return [
                    'success' => false,
                    'message' => 'You are already on the waitlist for this showtime'
                ];
            }

            // Check if showtime is actually sold out
            $showtime = $this->db->fetch("
                SELECT s.*, sc.rows, sc.cols, 
                       (SELECT COUNT(*) FROM seats WHERE screen_id = s.screen_id) as total_seats,
                       (SELECT COUNT(DISTINCT JSON_UNQUOTE(JSON_EXTRACT(seats, CONCAT('$[', idx, ']'))))
                       FROM showtimes s
                       JOIN screens sc ON s.screen_id = sc.id
                       CROSS JOIN JSON_TABLE(
                           (SELECT GROUP_CONCAT(seats) FROM bookings WHERE showtime_id = s.id AND status IN ('PENDING', 'PAID')),
                           '$[*]' COLUMNS (idx FOR ORDINALITY)
                       ) AS t
                       WHERE s.id = ?
            ", [$showtimeId]);

            if (!$showtime) {
                return [
                    'success' => false,
                    'message' => 'Showtime not found'
                ];
            }

            // Add to waitlist
            $this->db->query("
                INSERT INTO waitlists (user_id, showtime_id, seats_requested, status)
                VALUES (?, ?, ?, 'WAITING')
            ", [$userId, $showtimeId, $seatsRequested]);

            return [
                'success' => true,
                'message' => 'Successfully joined waitlist'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get user's waitlist status
     */
    public function getWaitlistStatus($userId, $showtimeId = null)
    {
        $whereClause = "WHERE user_id = ?";
        $params = [$userId];

        if ($showtimeId) {
            $whereClause .= " AND showtime_id = ?";
            $params[] = $showtimeId;
        }

        $waitlists = $this->db->fetchAll("
            SELECT w.*, s.start_time, s.end_time, m.title as movie_title, sc.name as screen_name
            FROM waitlists w
            JOIN showtimes s ON w.showtime_id = s.id
            JOIN movies m ON s.movie_id = m.id
            JOIN screens sc ON s.screen_id = sc.id
            $whereClause
            ORDER BY w.created_at ASC
        ", $params);

        foreach ($waitlists as &$waitlist) {
            $waitlist['position'] = $this->getWaitlistPosition($waitlist['id']);
        }

        return $waitlists;
    }

    /**
     * Get waitlist position for a user
     */
    public function getWaitlistPosition($waitlistId)
    {
        $waitlist = $this->db->fetch("
            SELECT showtime_id, created_at FROM waitlists WHERE id = ?
        ", [$waitlistId]);

        if (!$waitlist) {
            return null;
        }

        $position = $this->db->fetch("
            SELECT COUNT(*) as position FROM waitlists 
            WHERE showtime_id = ? AND status = 'WAITING' AND created_at < ?
        ", [$waitlist['showtime_id'], $waitlist['created_at']]);

        return $position['position'] + 1;
    }

    /**
     * Promote next user from waitlist when seats become available
     */
    public function promoteFromWaitlist($showtimeId, $availableSeats = 1)
    {
        try {
            $this->db->getConnection()->beginTransaction();

            // Get next user in waitlist
            $nextUser = $this->db->fetch("
                SELECT * FROM waitlists 
                WHERE showtime_id = ? AND status = 'WAITING' 
                ORDER BY created_at ASC 
                LIMIT 1
                FOR UPDATE
            ", [$showtimeId]);

            if (!$nextUser) {
                $this->db->getConnection()->rollBack();
                return [
                    'success' => false,
                    'message' => 'No users on waitlist'
                ];
            }

            // Check if user can create a hold
            if (!$this->holdService->canCreateHold($nextUser['user_id'])) {
                // Skip this user and try next
                $this->db->query("
                    UPDATE waitlists SET status = 'EXPIRED' WHERE id = ?
                ", [$nextUser['id']]);

                $this->db->getConnection()->rollBack();
                return $this->promoteFromWaitlist($showtimeId, $availableSeats);
            }

            // Get available seats
            $availableSeatIds = $this->getAvailableSeats($showtimeId, $nextUser['seats_requested']);
            
            if (count($availableSeatIds) < $nextUser['seats_requested']) {
                $this->db->getConnection()->rollBack();
                return [
                    'success' => false,
                    'message' => 'Not enough seats available'
                ];
            }

            // Create hold for the user
            $holdResult = $this->holdService->createHold(
                $nextUser['user_id'],
                $showtimeId,
                array_slice($availableSeatIds, 0, $nextUser['seats_requested']),
                5 // 5 minutes to confirm
            );

            if (!$holdResult['success']) {
                $this->db->getConnection()->rollBack();
                return $holdResult;
            }

            // Update waitlist entry
            $notificationExpires = date('Y-m-d H:i:s', time() + (5 * 60)); // 5 minutes to confirm
            $this->db->query("
                UPDATE waitlists 
                SET status = 'NOTIFIED', 
                    notified_at = NOW(), 
                    notification_expires_at = ?,
                    hold_token = ?
                WHERE id = ?
            ", [$notificationExpires, $holdResult['hold_token'], $nextUser['id']]);

            $this->db->getConnection()->commit();

            return [
                'success' => true,
                'user_id' => $nextUser['user_id'],
                'hold_token' => $holdResult['hold_token'],
                'expires_in_minutes' => 5
            ];

        } catch (Exception $e) {
            $this->db->getConnection()->rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Process expired waitlist notifications
     */
    public function processExpiredNotifications()
    {
        try {
            // Get expired notifications
            $expiredNotifications = $this->db->fetchAll("
                SELECT * FROM waitlists 
                WHERE status = 'NOTIFIED' AND notification_expires_at <= NOW()
            ");

            $processedCount = 0;
            foreach ($expiredNotifications as $notification) {
                // Release the hold
                $this->holdService->releaseHold($notification['hold_token'], $notification['user_id']);

                // Mark waitlist as expired
                $this->db->query("
                    UPDATE waitlists SET status = 'EXPIRED' WHERE id = ?
                ", [$notification['id']]);

                $processedCount++;
            }

            return [
                'success' => true,
                'processed_count' => $processedCount
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Cancel waitlist entry
     */
    public function cancelWaitlist($userId, $showtimeId)
    {
        try {
            $result = $this->db->query("
                UPDATE waitlists 
                SET status = 'CANCELLED' 
                WHERE user_id = ? AND showtime_id = ? AND status = 'WAITING'
            ", [$userId, $showtimeId]);

            if ($result->rowCount() === 0) {
                return [
                    'success' => false,
                    'message' => 'Waitlist entry not found'
                ];
            }

            return [
                'success' => true,
                'message' => 'Waitlist entry cancelled'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get available seats for a showtime
     */
    private function getAvailableSeats($showtimeId, $count = 1)
    {
        // Get showtime details
        $showtime = $this->db->fetch("
            SELECT s.*, sc.rows, sc.cols 
            FROM showtimes s
            JOIN screens sc ON s.screen_id = sc.id
            WHERE s.id = ?
        ", [$showtimeId]);

        if (!$showtime) {
            return [];
        }

        // Get all seats for the screen
        $allSeats = $this->db->fetchAll("
            SELECT id FROM seats WHERE screen_id = ? ORDER BY row_number, col_number
        ", [$showtime['screen_id']]);

        // Get booked seats
        $bookedSeats = $this->db->fetchAll("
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
        $heldSeats = $this->db->fetchAll("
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
                if (count($availableSeats) >= $count) {
                    break;
                }
            }
        }

        return $availableSeats;
    }

    /**
     * Get waitlist statistics for admin
     */
    public function getWaitlistStats()
    {
        $stats = $this->db->fetchAll("
            SELECT 
                s.id as showtime_id,
                m.title as movie_title,
                s.start_time,
                COUNT(w.id) as total_waiting,
                COUNT(CASE WHEN w.status = 'WAITING' THEN 1 END) as waiting_count,
                COUNT(CASE WHEN w.status = 'NOTIFIED' THEN 1 END) as notified_count,
                COUNT(CASE WHEN w.status = 'CONFIRMED' THEN 1 END) as confirmed_count
            FROM showtimes s
            JOIN movies m ON s.movie_id = m.id
            LEFT JOIN waitlists w ON s.id = w.showtime_id
            WHERE s.start_time > NOW()
            GROUP BY s.id, m.title, s.start_time
            ORDER BY s.start_time
        ");

        return $stats;
    }
}
