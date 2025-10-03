<?php

namespace MovieBooking\Services;

use PDO;
use Exception;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use TCPDF;

class TicketService
{
    private $db;
    private $storagePath;

    public function __construct($database)
    {
        $this->db = $database;
        $this->storagePath = __DIR__ . '/../../storage/tickets/';
        
        // Create storage directory if it doesn't exist
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0755, true);
        }
    }

    /**
     * Generate ticket for a booking
     */
    public function generateTicket($bookingId)
    {
        try {
            // Get booking details
            $booking = $this->db->fetch("
                SELECT b.*, u.name as customer_name, u.email as customer_email,
                       s.start_time, s.end_time, m.title as movie_title, m.genre, m.runtime,
                       sc.name as screen_name, sc.rows as screen_rows, sc.cols as screen_cols
                FROM bookings b
                JOIN users u ON b.user_id = u.id
                JOIN showtimes s ON b.showtime_id = s.id
                JOIN movies m ON s.movie_id = m.id
                JOIN screens sc ON s.screen_id = sc.id
                WHERE b.id = ? AND b.status = 'PAID'
            ", [$bookingId]);

            if (!$booking) {
                throw new Exception('Booking not found or not paid');
            }

            // Generate unique ticket ID
            $ticketId = $this->generateTicketId();
            
            // Get seat details
            $seatIds = json_decode($booking['seats'], true);
            $seatPlaceholders = str_repeat('?,', count($seatIds) - 1) . '?';
            $seats = $this->db->fetchAll("
                SELECT seat_code, seat_type, price FROM seats 
                WHERE id IN ($seatPlaceholders)
                ORDER BY row_number, col_number
            ", $seatIds);

            // Generate QR code
            $qrCodePath = $this->generateQRCode($ticketId, $bookingId);
            
            // Generate PDF ticket
            $pdfPath = $this->generatePDF($booking, $seats, $ticketId, $qrCodePath);

            // Update booking with ticket information
            $this->db->query("
                UPDATE bookings 
                SET ticket_id = ?, ticket_path = ?
                WHERE id = ?
            ", [$ticketId, $pdfPath, $bookingId]);

            return [
                'success' => true,
                'ticket_id' => $ticketId,
                'pdf_path' => $pdfPath,
                'qr_path' => $qrCodePath
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Generate QR code for ticket
     */
    private function generateQRCode($ticketId, $bookingId)
    {
        $qrCode = QrCode::create($this->getTicketScanUrl($ticketId))
            ->setSize(200)
            ->setMargin(10);

        $writer = new PngWriter();
        $result = $writer->write($qrCode);

        $filename = "ticket_{$ticketId}_qr.png";
        $filePath = $this->storagePath . $filename;
        
        file_put_contents($filePath, $result->getString());

        return $filePath;
    }

    /**
     * Generate PDF ticket
     */
    private function generatePDF($booking, $seats, $ticketId, $qrCodePath)
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        
        // Set document information
        $pdf->SetCreator('Movie Booking System');
        $pdf->SetAuthor('CineMax');
        $pdf->SetTitle('Movie Ticket - ' . $booking['movie_title']);
        $pdf->SetSubject('Movie Ticket');

        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Set margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);

        // Add a page
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('helvetica', 'B', 20);
        
        // Title
        $pdf->Cell(0, 10, 'CINEMAX MOVIE TICKET', 0, 1, 'C');
        $pdf->Ln(5);

        // Ticket ID
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Ticket ID: ' . $ticketId, 0, 1, 'C');
        $pdf->Ln(5);

        // Movie details
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 8, $booking['movie_title'], 0, 1, 'C');
        
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 6, 'Genre: ' . $booking['genre'] . ' | Runtime: ' . $booking['runtime'] . ' min', 0, 1, 'C');
        $pdf->Ln(5);

        // Showtime details
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'Show Details', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 6, 'Date: ' . date('F j, Y', strtotime($booking['start_time'])), 0, 1, 'L');
        $pdf->Cell(0, 6, 'Time: ' . date('g:i A', strtotime($booking['start_time'])), 0, 1, 'L');
        $pdf->Cell(0, 6, 'Screen: ' . $booking['screen_name'], 0, 1, 'L');
        $pdf->Ln(5);

        // Seat details
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'Seat Details', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 12);
        $seatCodes = array_column($seats, 'seat_code');
        $pdf->Cell(0, 6, 'Seats: ' . implode(', ', $seatCodes), 0, 1, 'L');
        
        $seatTypes = array_unique(array_column($seats, 'seat_type'));
        $pdf->Cell(0, 6, 'Type: ' . implode(', ', $seatTypes), 0, 1, 'L');
        $pdf->Ln(5);

        // Pricing details
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'Pricing', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 6, 'Base Price: PKR ' . number_format($booking['base_price'], 2), 0, 1, 'L');
        
        if ($booking['pricing_multiplier'] > 1.0) {
            $pdf->Cell(0, 6, 'Multiplier: ' . $booking['pricing_multiplier'] . 'x', 0, 1, 'L');
        }
        
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'Total: PKR ' . number_format($booking['final_price'], 2), 0, 1, 'L');
        $pdf->Ln(5);

        // Customer details
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'Customer Details', 0, 1, 'L');
        
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 6, 'Name: ' . $booking['customer_name'], 0, 1, 'L');
        $pdf->Cell(0, 6, 'Email: ' . $booking['customer_email'], 0, 1, 'L');
        $pdf->Ln(10);

        // QR Code
        if (file_exists($qrCodePath)) {
            $pdf->Image($qrCodePath, 80, $pdf->GetY(), 50, 50, 'PNG');
            $pdf->Ln(60);
        }

        // Terms and conditions
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 5, 'Terms & Conditions:', 0, 1, 'L');
        $pdf->Cell(0, 5, '• Please arrive 15 minutes before showtime', 0, 1, 'L');
        $pdf->Cell(0, 5, '• Valid ID required for entry', 0, 1, 'L');
        $pdf->Cell(0, 5, '• No refunds or exchanges', 0, 1, 'L');
        $pdf->Cell(0, 5, '• Present this ticket at the entrance', 0, 1, 'L');

        // Generate filename and save
        $filename = "ticket_{$ticketId}.pdf";
        $filePath = $this->storagePath . $filename;
        
        $pdf->Output($filePath, 'F');

        return $filePath;
    }

    /**
     * Generate unique ticket ID
     */
    private function generateTicketId()
    {
        return strtoupper(uniqid('TKT') . bin2hex(random_bytes(4)));
    }

    /**
     * Get ticket scan URL
     */
    private function getTicketScanUrl($ticketId)
    {
        $baseUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
        return $baseUrl . '/public/api/ticket/scan.php?ticket_id=' . $ticketId;
    }

    /**
     * Scan ticket (mark as scanned)
     */
    public function scanTicket($ticketId)
    {
        try {
            // Check if ticket exists and is paid
            $booking = $this->db->fetch("
                SELECT id, scanned_at, status FROM bookings 
                WHERE ticket_id = ? AND status = 'PAID'
            ", [$ticketId]);

            if (!$booking) {
                return [
                    'success' => false,
                    'message' => 'Invalid ticket ID'
                ];
            }

            if ($booking['scanned_at']) {
                return [
                    'success' => false,
                    'message' => 'Ticket already scanned',
                    'scanned_at' => $booking['scanned_at']
                ];
            }

            // Mark as scanned
            $this->db->query("
                UPDATE bookings SET scanned_at = NOW() WHERE id = ?
            ", [$booking['id']]);

            return [
                'success' => true,
                'message' => 'Ticket scanned successfully',
                'scanned_at' => date('Y-m-d H:i:s')
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get ticket details
     */
    public function getTicketDetails($ticketId)
    {
        $booking = $this->db->fetch("
            SELECT b.*, u.name as customer_name, u.email as customer_email,
                   s.start_time, s.end_time, m.title as movie_title, m.genre, m.runtime,
                   sc.name as screen_name
            FROM bookings b
            JOIN users u ON b.user_id = u.id
            JOIN showtimes s ON b.showtime_id = s.id
            JOIN movies m ON s.movie_id = m.id
            JOIN screens sc ON s.screen_id = sc.id
            WHERE b.ticket_id = ?
        ", [$ticketId]);

        if (!$booking) {
            return null;
        }

        // Get seat details
        $seatIds = json_decode($booking['seats'], true);
        $seatPlaceholders = str_repeat('?,', count($seatIds) - 1) . '?';
        $seats = $this->db->fetchAll("
            SELECT seat_code, seat_type, price FROM seats 
            WHERE id IN ($seatPlaceholders)
            ORDER BY row_number, col_number
        ", $seatIds);

        $booking['seats'] = $seats;
        $booking['is_scanned'] = !empty($booking['scanned_at']);

        return $booking;
    }

    /**
     * Download ticket PDF
     */
    public function downloadTicket($ticketId)
    {
        $booking = $this->db->fetch("
            SELECT ticket_path FROM bookings WHERE ticket_id = ?
        ", [$ticketId]);

        if (!$booking || !file_exists($booking['ticket_path'])) {
            return [
                'success' => false,
                'message' => 'Ticket file not found'
            ];
        }

        return [
            'success' => true,
            'file_path' => $booking['ticket_path']
        ];
    }

    /**
     * Get ticket statistics for admin
     */
    public function getTicketStats($startDate = null, $endDate = null)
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
                COUNT(*) as total_tickets,
                COUNT(CASE WHEN b.scanned_at IS NOT NULL THEN 1 END) as scanned_tickets,
                COUNT(CASE WHEN b.scanned_at IS NULL THEN 1 END) as unscanned_tickets,
                SUM(b.final_price) as total_revenue
            FROM bookings b
            $whereClause
            GROUP BY DATE(b.created_at)
            ORDER BY date DESC
        ", $params);

        return $stats;
    }
}
