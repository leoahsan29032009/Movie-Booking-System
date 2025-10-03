<?php
/**
 * API endpoint to scan a ticket
 */

header('Content-Type: application/json');
require_once '../../config/db.php';
require_once '../../src/Services/TicketService.php';

use MovieBooking\Services\TicketService;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $ticketId = $_GET['ticket_id'] ?? '';
    
    if (empty($ticketId)) {
        throw new Exception('Ticket ID is required');
    }
    
    $ticketService = new TicketService($db);
    $result = $ticketService->scanTicket($ticketId);
    
    if ($result['success']) {
        http_response_code(200);
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
