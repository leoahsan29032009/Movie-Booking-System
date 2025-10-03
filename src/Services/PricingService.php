<?php

namespace MovieBooking\Services;

use PDO;
use Exception;

class PricingService
{
    private $db;

    public function __construct($database)
    {
        $this->db = $database;
    }

    /**
     * Calculate final pricing for seats with all applicable rules
     */
    public function calculatePricing($showtimeId, $seatIds)
    {
        try {
            // Get base seat prices
            $seatPlaceholders = str_repeat('?,', count($seatIds) - 1) . '?';
            $seats = $this->db->fetchAll("
                SELECT id, price, seat_type FROM seats 
                WHERE id IN ($seatPlaceholders)
            ", $seatIds);

            $basePrice = array_sum(array_column($seats, 'price'));
            $seatTypes = array_column($seats, 'seat_type');

            // Get showtime details
            $showtime = $this->db->fetch("
                SELECT s.*, m.title as movie_title, sc.name as screen_name
                FROM showtimes s
                JOIN movies m ON s.movie_id = m.id
                JOIN screens sc ON s.screen_id = sc.id
                WHERE s.id = ?
            ", [$showtimeId]);

            if (!$showtime) {
                throw new Exception('Showtime not found');
            }

            // Calculate occupancy
            $occupancy = $this->calculateOccupancy($showtimeId);

            // Get time until show
            $timeUntilShow = $this->getTimeUntilShow($showtime['start_time']);

            // Get applicable pricing rules
            $rules = $this->getApplicableRules($occupancy, $timeUntilShow, $seatTypes);

            // Apply rules
            $finalMultiplier = 1.0;
            $appliedRules = [];
            $ruleId = null;

            foreach ($rules as $rule) {
                if ($this->isRuleApplicable($rule, $occupancy, $timeUntilShow, $seatTypes)) {
                    $finalMultiplier *= $rule['multiplier'];
                    $appliedRules[] = $rule;
                    $ruleId = $rule['id'];
                }
            }

            $finalPrice = round($basePrice * $finalMultiplier, 2);

            return [
                'base_price' => $basePrice,
                'final_price' => $finalPrice,
                'multiplier' => $finalMultiplier,
                'rule_id' => $ruleId,
                'applied_rules' => $appliedRules,
                'occupancy' => $occupancy,
                'time_until_show_minutes' => $timeUntilShow
            ];

        } catch (Exception $e) {
            throw new Exception('Pricing calculation failed: ' . $e->getMessage());
        }
    }

    /**
     * Calculate current occupancy percentage for a showtime
     */
    private function calculateOccupancy($showtimeId)
    {
        // Get total seats
        $totalSeats = $this->db->fetch("
            SELECT COUNT(*) as total FROM seats s
            JOIN showtimes st ON s.screen_id = st.screen_id
            WHERE st.id = ?
        ", [$showtimeId])['total'];

        // Get booked seats
        $bookedSeats = $this->db->fetch("
            SELECT COUNT(DISTINCT JSON_UNQUOTE(JSON_EXTRACT(seats, CONCAT('$[', idx, ']')))) as booked
            FROM bookings b
            CROSS JOIN JSON_TABLE(
                JSON_ARRAY_LENGTH(b.seats), 
                '$[*]' COLUMNS (idx FOR ORDINALITY)
            ) AS t
            WHERE b.showtime_id = ? AND b.status IN ('PENDING', 'PAID')
        ", [$showtimeId])['booked'];

        return $totalSeats > 0 ? round(($bookedSeats / $totalSeats) * 100, 2) : 0;
    }

    /**
     * Get time until show in minutes
     */
    private function getTimeUntilShow($startTime)
    {
        $now = new \DateTime();
        $showTime = new \DateTime($startTime);
        $diff = $now->diff($showTime);
        
        return ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
    }

    /**
     * Get applicable pricing rules ordered by priority
     */
    private function getApplicableRules($occupancy, $timeUntilShow, $seatTypes)
    {
        return $this->db->fetchAll("
            SELECT * FROM pricing_rules 
            WHERE is_active = 1
            ORDER BY priority DESC, created_at ASC
        ");
    }

    /**
     * Check if a rule is applicable to current conditions
     */
    private function isRuleApplicable($rule, $occupancy, $timeUntilShow, $seatTypes)
    {
        $conditions = json_decode($rule['conditions'], true);

        switch ($rule['rule_type']) {
            case 'OCCUPANCY':
                $threshold = $conditions['occupancy_threshold'] ?? 0;
                return $occupancy >= $threshold;

            case 'TIME_BEFORE_SHOW':
                $minutes = $conditions['minutes_before_show'] ?? 0;
                return $timeUntilShow <= $minutes;

            case 'SEAT_TYPE':
                $ruleSeatTypes = $conditions['seat_types'] ?? [];
                return !empty(array_intersect($seatTypes, $ruleSeatTypes));

            case 'GLOBAL':
                return true;

            default:
                return false;
        }
    }

    /**
     * Get pricing explanation for display
     */
    public function getPricingExplanation($showtimeId, $seatIds)
    {
        $pricing = $this->calculatePricing($showtimeId, $seatIds);
        
        $explanations = [];
        foreach ($pricing['applied_rules'] as $rule) {
            $percentage = round(($rule['multiplier'] - 1) * 100);
            $reason = $this->getRuleReason($rule, $pricing['occupancy'], $pricing['time_until_show_minutes']);
            $explanations[] = "+{$percentage}% ({$reason})";
        }

        return [
            'base_price' => $pricing['base_price'],
            'final_price' => $pricing['final_price'],
            'multiplier' => $pricing['multiplier'],
            'explanation' => implode(', ', $explanations),
            'applied_rules' => $pricing['applied_rules']
        ];
    }

    /**
     * Get human-readable reason for a pricing rule
     */
    private function getRuleReason($rule, $occupancy, $timeUntilShow)
    {
        $conditions = json_decode($rule['conditions'], true);

        switch ($rule['rule_type']) {
            case 'OCCUPANCY':
                $threshold = $conditions['occupancy_threshold'] ?? 0;
                return "high demand ({$occupancy}% occupied)";

            case 'TIME_BEFORE_SHOW':
                $minutes = $conditions['minutes_before_show'] ?? 0;
                return "last minute booking";

            case 'SEAT_TYPE':
                $seatTypes = $conditions['seat_types'] ?? [];
                return "premium seating (" . implode(', ', $seatTypes) . ")";

            case 'GLOBAL':
                return "standard pricing";

            default:
                return "special pricing";
        }
    }

    /**
     * Create a new pricing rule
     */
    public function createRule($name, $ruleType, $conditions, $multiplier, $priority = 0)
    {
        try {
            $this->db->query("
                INSERT INTO pricing_rules (name, rule_type, conditions, multiplier, priority)
                VALUES (?, ?, ?, ?, ?)
            ", [$name, $ruleType, json_encode($conditions), $multiplier, $priority]);

            return [
                'success' => true,
                'rule_id' => $this->db->lastInsertId()
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Update a pricing rule
     */
    public function updateRule($ruleId, $name, $ruleType, $conditions, $multiplier, $priority = 0, $isActive = true)
    {
        try {
            $this->db->query("
                UPDATE pricing_rules 
                SET name = ?, rule_type = ?, conditions = ?, multiplier = ?, priority = ?, is_active = ?
                WHERE id = ?
            ", [$name, $ruleType, json_encode($conditions), $multiplier, $priority, $isActive, $ruleId]);

            return [
                'success' => true,
                'message' => 'Rule updated successfully'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get all pricing rules
     */
    public function getAllRules()
    {
        return $this->db->fetchAll("
            SELECT * FROM pricing_rules 
            ORDER BY priority DESC, created_at ASC
        ");
    }

    /**
     * Delete a pricing rule
     */
    public function deleteRule($ruleId)
    {
        try {
            $this->db->query("DELETE FROM pricing_rules WHERE id = ?", [$ruleId]);
            return [
                'success' => true,
                'message' => 'Rule deleted successfully'
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get pricing statistics for admin
     */
    public function getPricingStats($startDate = null, $endDate = null)
    {
        $whereClause = "WHERE b.status = 'PAID'";
        $params = [];

        if ($startDate) {
            $whereClause .= " AND DATE(b.created_at) >= ?";
            $params[] = $startDate;
        }

        if ($endDate) {
            $whereClause .= " AND DATE(b.created_at) <= ?";
            $params[] = $endDate;
        }

        $stats = $this->db->fetchAll("
            SELECT 
                DATE(b.created_at) as date,
                COUNT(*) as total_bookings,
                SUM(b.base_price) as total_base_revenue,
                SUM(b.final_price) as total_final_revenue,
                AVG(b.pricing_multiplier) as avg_multiplier,
                SUM(b.final_price - b.base_price) as total_dynamic_pricing_revenue
            FROM bookings b
            $whereClause
            GROUP BY DATE(b.created_at)
            ORDER BY date DESC
        ", $params);

        return $stats;
    }
}
