<?php

namespace MovieBooking\Services;

use PDO;
use Exception;

class ReportService
{
    private $db;
    private $exportPath;

    public function __construct($database)
    {
        $this->db = $database;
        $this->exportPath = __DIR__ . '/../../storage/exports/';
        
        // Create export directory if it doesn't exist
        if (!is_dir($this->exportPath)) {
            mkdir($this->exportPath, 0755, true);
        }
    }

    /**
     * Get occupancy report
     */
    public function getOccupancyReport($startDate = null, $endDate = null)
    {
        $whereClause = "WHERE s.start_time >= ?";
        $params = [$startDate ?: date('Y-m-d')];

        if ($endDate) {
            $whereClause .= " AND s.start_time <= ?";
            $params[] = $endDate . ' 23:59:59';
        }

        $report = $this->db->fetchAll("
            SELECT 
                s.id as showtime_id,
                m.title as movie_title,
                s.start_time,
                s.end_time,
                sc.name as screen_name,
                sc.rows * sc.cols as total_seats,
                COALESCE(booked_seats, 0) as booked_seats,
                ROUND(COALESCE(booked_seats, 0) / (sc.rows * sc.cols) * 100, 2) as occupancy_percentage,
                COALESCE(revenue, 0) as revenue
            FROM showtimes s
            JOIN movies m ON s.movie_id = m.id
            JOIN screens sc ON s.screen_id = sc.id
            LEFT JOIN (
                SELECT 
                    b.showtime_id,
                    COUNT(DISTINCT JSON_UNQUOTE(JSON_EXTRACT(seats, CONCAT('$[', idx, ']')))) as booked_seats,
                    SUM(b.final_price) as revenue
                FROM bookings b
                CROSS JOIN JSON_TABLE(
                    JSON_ARRAY_LENGTH(b.seats), 
                    '$[*]' COLUMNS (idx FOR ORDINALITY)
                ) AS t
                WHERE b.status = 'PAID'
                GROUP BY b.showtime_id
            ) stats ON s.id = stats.showtime_id
            $whereClause
            ORDER BY s.start_time DESC
        ", $params);

        return $report;
    }

    /**
     * Get revenue report
     */
    public function getRevenueReport($startDate = null, $endDate = null)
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

        $report = $this->db->fetchAll("
            SELECT 
                DATE(b.created_at) as date,
                COUNT(*) as total_bookings,
                SUM(b.base_price) as base_revenue,
                SUM(b.final_price) as total_revenue,
                SUM(b.final_price - b.base_price) as dynamic_pricing_revenue,
                AVG(b.pricing_multiplier) as avg_multiplier,
                COUNT(CASE WHEN b.pricing_multiplier > 1.0 THEN 1 END) as dynamic_pricing_bookings
            FROM bookings b
            $whereClause
            GROUP BY DATE(b.created_at)
            ORDER BY date DESC
        ", $params);

        return $report;
    }

    /**
     * Get detailed booking report
     */
    public function getBookingReport($startDate = null, $endDate = null, $status = null)
    {
        $whereClause = "WHERE 1=1";
        $params = [];

        if ($startDate) {
            $whereClause .= " AND DATE(b.created_at) >= ?";
            $params[] = $startDate;
        }

        if ($endDate) {
            $whereClause .= " AND DATE(b.created_at) <= ?";
            $params[] = $endDate;
        }

        if ($status) {
            $whereClause .= " AND b.status = ?";
            $params[] = $status;
        }

        $report = $this->db->fetchAll("
            SELECT 
                b.id as booking_id,
                b.ticket_id,
                b.status,
                b.total_price,
                b.pricing_multiplier,
                b.created_at as booking_date,
                b.scanned_at,
                u.name as customer_name,
                u.email as customer_email,
                m.title as movie_title,
                s.start_time,
                s.end_time,
                sc.name as screen_name,
                GROUP_CONCAT(st.seat_code ORDER BY st.row_number, st.col_number) as seat_codes
            FROM bookings b
            JOIN users u ON b.user_id = u.id
            JOIN showtimes s ON b.showtime_id = s.id
            JOIN movies m ON s.movie_id = m.id
            JOIN screens sc ON s.screen_id = sc.id
            LEFT JOIN (
                SELECT 
                    b2.id as booking_id,
                    JSON_UNQUOTE(JSON_EXTRACT(b2.seats, CONCAT('$[', idx, ']'))) as seat_id
                FROM bookings b2
                CROSS JOIN JSON_TABLE(
                    JSON_ARRAY_LENGTH(b2.seats), 
                    '$[*]' COLUMNS (idx FOR ORDINALITY)
                ) AS t
            ) seat_data ON b.id = seat_data.booking_id
            LEFT JOIN seats st ON seat_data.seat_id = st.id
            $whereClause
            GROUP BY b.id
            ORDER BY b.created_at DESC
        ", $params);

        return $report;
    }

    /**
     * Generate CSV export
     */
    public function generateCSVExport($exportType, $params = [], $adminUserId)
    {
        try {
            $filename = $this->generateFilename($exportType);
            $filepath = $this->exportPath . $filename;

            // Get data based on export type
            $data = $this->getExportData($exportType, $params);
            
            if (empty($data)) {
                throw new Exception('No data available for export');
            }

            // Create CSV file
            $file = fopen($filepath, 'w');
            if (!$file) {
                throw new Exception('Could not create export file');
            }

            // Write headers
            $headers = array_keys($data[0]);
            fputcsv($file, $headers);

            // Write data
            foreach ($data as $row) {
                fputcsv($file, $row);
            }

            fclose($file);

            // Save export record
            $this->db->query("
                INSERT INTO admin_exports (admin_user_id, export_type, file_path, file_name, parameters, status, expires_at)
                VALUES (?, ?, ?, ?, ?, 'COMPLETED', ?)
            ", [
                $adminUserId,
                $exportType,
                $filepath,
                $filename,
                json_encode($params),
                date('Y-m-d H:i:s', time() + (24 * 60 * 60)) // 24 hours expiry
            ]);

            return [
                'success' => true,
                'file_path' => $filepath,
                'filename' => $filename,
                'export_id' => $this->db->lastInsertId()
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get export data based on type
     */
    private function getExportData($exportType, $params)
    {
        switch ($exportType) {
            case 'OCCUPANCY':
                return $this->getOccupancyReport($params['start_date'] ?? null, $params['end_date'] ?? null);
            
            case 'REVENUE':
                return $this->getRevenueReport($params['start_date'] ?? null, $params['end_date'] ?? null);
            
            case 'BOOKINGS':
                return $this->getBookingReport(
                    $params['start_date'] ?? null, 
                    $params['end_date'] ?? null, 
                    $params['status'] ?? null
                );
            
            default:
                throw new Exception('Invalid export type');
        }
    }

    /**
     * Generate filename for export
     */
    private function generateFilename($exportType)
    {
        $timestamp = date('Y-m-d_H-i-s');
        return strtolower($exportType) . '_export_' . $timestamp . '.csv';
    }

    /**
     * Get export file for download
     */
    public function getExportFile($exportId, $adminUserId)
    {
        $export = $this->db->fetch("
            SELECT * FROM admin_exports 
            WHERE id = ? AND admin_user_id = ? AND status = 'COMPLETED' AND expires_at > NOW()
        ", [$exportId, $adminUserId]);

        if (!$export || !file_exists($export['file_path'])) {
            return [
                'success' => false,
                'message' => 'Export file not found or expired'
            ];
        }

        return [
            'success' => true,
            'file_path' => $export['file_path'],
            'filename' => $export['file_name']
        ];
    }

    /**
     * Get export history for admin
     */
    public function getExportHistory($adminUserId, $limit = 50)
    {
        return $this->db->fetchAll("
            SELECT * FROM admin_exports 
            WHERE admin_user_id = ?
            ORDER BY created_at DESC
            LIMIT ?
        ", [$adminUserId, $limit]);
    }

    /**
     * Clean up expired exports
     */
    public function cleanupExpiredExports()
    {
        try {
            // Get expired exports
            $expiredExports = $this->db->fetchAll("
                SELECT file_path FROM admin_exports 
                WHERE expires_at <= NOW()
            ");

            $deletedCount = 0;
            foreach ($expiredExports as $export) {
                if (file_exists($export['file_path'])) {
                    unlink($export['file_path']);
                    $deletedCount++;
                }
            }

            // Delete expired records
            $this->db->query("
                DELETE FROM admin_exports WHERE expires_at <= NOW()
            ");

            return [
                'success' => true,
                'deleted_files' => $deletedCount
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats()
    {
        $today = date('Y-m-d');
        $thisMonth = date('Y-m-01');

        $stats = [];

        // Today's stats
        $stats['today'] = $this->db->fetch("
            SELECT 
                COUNT(*) as bookings,
                SUM(final_price) as revenue,
                COUNT(CASE WHEN scanned_at IS NOT NULL THEN 1 END) as scanned_tickets
            FROM bookings 
            WHERE DATE(created_at) = ? AND status = 'PAID'
        ", [$today]);

        // This month's stats
        $stats['this_month'] = $this->db->fetch("
            SELECT 
                COUNT(*) as bookings,
                SUM(final_price) as revenue,
                AVG(pricing_multiplier) as avg_multiplier
            FROM bookings 
            WHERE created_at >= ? AND status = 'PAID'
        ", [$thisMonth]);

        // Active holds
        $stats['active_holds'] = $this->db->fetch("
            SELECT COUNT(*) as count FROM seat_holds 
            WHERE status = 'ACTIVE' AND expires_at > NOW()
        ")['count'];

        // Waitlist entries
        $stats['waitlist_entries'] = $this->db->fetch("
            SELECT COUNT(*) as count FROM waitlists 
            WHERE status = 'WAITING'
        ")['count'];

        // Top movies
        $stats['top_movies'] = $this->db->fetchAll("
            SELECT 
                m.title,
                COUNT(b.id) as bookings,
                SUM(b.final_price) as revenue
            FROM movies m
            JOIN showtimes s ON m.id = s.movie_id
            JOIN bookings b ON s.id = b.showtime_id
            WHERE b.status = 'PAID' AND b.created_at >= ?
            GROUP BY m.id, m.title
            ORDER BY bookings DESC
            LIMIT 5
        ", [$thisMonth]);

        return $stats;
    }
}
