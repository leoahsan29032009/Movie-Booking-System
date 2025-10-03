<?php
/**
 * API endpoint to calculate pricing
 */

header('Content-Type: application/json');
require_once '../../config/db.php';
require_once '../../src/Services/PricingService.php';

use MovieBooking\Services\PricingService;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $showtimeId = (int)($_GET['showtime_id'] ?? 0);
    $seatIds = $_GET['seat_ids'] ?? '';
    
    if (!$showtimeId || empty($seatIds)) {
        throw new Exception('Showtime ID and seat IDs are required');
    }
    
    $seatIds = explode(',', $seatIds);
    $seatIds = array_map('intval', $seatIds);
    
    $pricingService = new PricingService($db);
    $result = $pricingService->getPricingExplanation($showtimeId, $seatIds);
    
    http_response_code(200);
    echo json_encode(['success' => true, 'data' => $result]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
