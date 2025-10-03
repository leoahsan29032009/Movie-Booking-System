<?php

namespace MovieBooking\Services;

use PDO;
use Exception;

class HoldService
{
    private $db;
    private $holdExpiryMinutes = 10; // Default hold expiry time

    public function __construct($database)
    {
        $this->db = $database;
    }

    /**
     * Create a seat hold with transaction and row-level locking
     */
    public function createHold($userId, $showtimeId, $seatIds, $holdDurationMinutes = null)
    {
        if ($holdDurationMinutes === null) {
            $holdDurationMinutes = $this->holdExpiryMinutes;
        }

        $holdToken = $this->generateHoldToken();
        $expiresAt = date('Y-m-d H:i:s', time() + ($holdDurationMinutes * 60));

        try {
            $this->db->getConnection()->beginTransaction();

            // Lock seats for update to prevent race conditions
            $seatPlaceholders = str_repeat('?,', count($seatIds) - 1) . '?';
            $lockQuery = "SELECT id FROM seats WHERE id IN ($seatPlaceholders) FOR UPDATE";
            $lockedSeats = $this->db->fetchAll($lockQuery, $seatIds);

            if (count($lockedSeats) !== count($seatIds)) {
                throw new Exception('Some seats are not available');
            }

            // Check if seats are already booked or held
            $bookedSeats = $this->db->fetchAll("
                SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(seats, CONCAT('$[', idx, ']'))) as seat_id
                FROM bookings b
                CROSS JOIN JSON_TABLE(
                    JSON_ARRAY_LENGTH(b.seats), 
                    '$[*]' COLUMNS (idx FOR ORDINALITY)
                ) AS t
                WHERE b.showtime_id = ? 
                AND b.status IN ('PENDING', 'PAID')
                AND JSON_UNQUOTE(JSON_EXTRACT(seats, CONCAT('$[', idx, ']'))) IN ($seatPlaceholders)
            ", array_merge([$showtimeId], $seatIds));

            $activeHolds = $this->db->fetchAll("
                SELECT seat_ids FROM seat_holds 
                WHERE showtime_id = ? 
                AND status = 'ACTIVE' 
                AND expires_at > NOW()
            ", [$showtimeId]);

            $heldSeats = [];
            foreach ($activeHolds as $hold) {
                $holdSeatIds = json_decode($hold['seat_ids'], true);
                $heldSeats = array_merge($heldSeats, $holdSeatIds);
            }

            $bookedSeatIds = array_column($bookedSeats, 'seat_id');
            $conflictingSeats = array_intersect($seatIds, array_merge($bookedSeatIds, $heldSeats));

            if (!empty($conflictingSeats)) {
                throw new Exception('Some seats are already booked or held');
            }

            // Create the hold
            $this->db->query("
                INSERT INTO seat_holds (user_id, showtime_id, seat_ids, hold_token, expires_at, status)
                VALUES (?, ?, ?, ?, ?, 'ACTIVE')
            ", [
                $userId,
                $showtimeId,
                json_encode($seatIds),
                $holdToken,
                $expiresAt
            ]);

            $this->db->getConnection()->commit();

            return [
                'success' => true,
                'hold_token' => $holdToken,
                'expires_at' => $expiresAt,
                'expires_in_minutes' => $holdDurationMinutes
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
     * Confirm a hold and convert it to a booking
     */
    public function confirmHold($holdToken, $userId, $paymentMethod = 'CASH_AT_RECEPTION', $paymentMetadata = null)
    {
        try {
            $this->db->getConnection()->beginTransaction();

            // Get hold details with lock
            $hold = $this->db->fetch("
                SELECT * FROM seat_holds 
                WHERE hold_token = ? AND user_id = ? AND status = 'ACTIVE' AND expires_at > NOW()
                FOR UPDATE
            ", [$holdToken, $userId]);

            if (!$hold) {
                throw new Exception('Hold not found or expired');
            }

            // Calculate pricing
            $pricingService = new PricingService($this->db);
            $seatIds = json_decode($hold['seat_ids'], true);
            $pricing = $pricingService->calculatePricing($hold['showtime_id'], $seatIds);

            // Create booking
            $bookingId = $this->db->query("
                INSERT INTO bookings (
                    user_id, showtime_id, seats, total_price, status, payment_method,
                    hold_token, hold_expires_at, payment_metadata, pricing_multiplier,
                    pricing_rule_id, base_price, final_price
                ) VALUES (?, ?, ?, ?, 'PENDING', ?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $userId,
                $hold['showtime_id'],
                $hold['seat_ids'],
                $pricing['final_price'],
                $paymentMethod,
                $holdToken,
                $hold['expires_at'],
                $paymentMetadata ? json_encode($paymentMetadata) : null,
                $pricing['multiplier'],
                $pricing['rule_id'],
                $pricing['base_price'],
                $pricing['final_price']
            ])->lastInsertId();

            // Update hold status
            $this->db->query("
                UPDATE seat_holds SET status = 'CONFIRMED' WHERE id = ?
            ", [$hold['id']]);

            $this->db->getConnection()->commit();

            return [
                'success' => true,
                'booking_id' => $bookingId,
                'hold_token' => $holdToken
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
     * Release a hold
     */
    public function releaseHold($holdToken, $userId)
    {
        try {
            $result = $this->db->query("
                UPDATE seat_holds 
                SET status = 'RELEASED' 
                WHERE hold_token = ? AND user_id = ? AND status = 'ACTIVE'
            ", [$holdToken, $userId]);

            if ($result->rowCount() === 0) {
                return [
                    'success' => false,
                    'message' => 'Hold not found or already processed'
                ];
            }

            return [
                'success' => true,
                'message' => 'Hold released successfully'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get hold details
     */
    public function getHoldDetails($holdToken, $userId)
    {
        $hold = $this->db->fetch("
            SELECT sh.*, s.start_time, s.end_time, m.title as movie_title, sc.name as screen_name
            FROM seat_holds sh
            JOIN showtimes s ON sh.showtime_id = s.id
            JOIN movies m ON s.movie_id = m.id
            JOIN screens sc ON s.screen_id = sc.id
            WHERE sh.hold_token = ? AND sh.user_id = ?
        ", [$holdToken, $userId]);

        if (!$hold) {
            return null;
        }

        $hold['seat_ids'] = json_decode($hold['seat_ids'], true);
        $hold['expires_in_seconds'] = strtotime($hold['expires_at']) - time();
        $hold['is_expired'] = $hold['expires_in_seconds'] <= 0;

        return $hold;
    }

    /**
     * Get user's active holds
     */
    public function getUserHolds($userId)
    {
        $holds = $this->db->fetchAll("
            SELECT sh.*, s.start_time, s.end_time, m.title as movie_title, sc.name as screen_name
            FROM seat_holds sh
            JOIN showtimes s ON sh.showtime_id = s.id
            JOIN movies m ON s.movie_id = m.id
            JOIN screens sc ON s.screen_id = sc.id
            WHERE sh.user_id = ? AND sh.status = 'ACTIVE' AND sh.expires_at > NOW()
            ORDER BY sh.created_at DESC
        ", [$userId]);

        foreach ($holds as &$hold) {
            $hold['seat_ids'] = json_decode($hold['seat_ids'], true);
            $hold['expires_in_seconds'] = strtotime($hold['expires_at']) - time();
        }

        return $holds;
    }

    /**
     * Release expired holds (called by cron job)
     */
    public function releaseExpiredHolds()
    {
        try {
            // Get expired holds
            $expiredHolds = $this->db->fetchAll("
                SELECT * FROM seat_holds 
                WHERE status = 'ACTIVE' AND expires_at <= NOW()
            ");

            $releasedCount = 0;
            foreach ($expiredHolds as $hold) {
                // Update hold status
                $this->db->query("
                    UPDATE seat_holds SET status = 'EXPIRED' WHERE id = ?
                ", [$hold['id']]);

                $releasedCount++;
            }

            return [
                'success' => true,
                'released_count' => $releasedCount
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Generate a unique hold token
     */
    private function generateHoldToken()
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * Check if user has too many active holds (abuse prevention)
     */
    public function canCreateHold($userId)
    {
        $activeHolds = $this->db->fetch("
            SELECT COUNT(*) as count FROM seat_holds 
            WHERE user_id = ? AND status = 'ACTIVE' AND expires_at > NOW()
        ", [$userId]);

        return $activeHolds['count'] < 3; // Max 3 active holds per user
    }
}
