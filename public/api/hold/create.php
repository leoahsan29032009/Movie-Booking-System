<?php
/**
 * API endpoint to create a seat hold
 */

header('Content-Type: application/json');
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../src/Services/HoldService.php';

use MovieBooking\Services\HoldService;

// Check if user is logged in
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $showtimeId = (int)($input['showtime_id'] ?? 0);
    $seatIds = $input['seat_ids'] ?? [];
    $holdDuration = (int)($input['hold_duration'] ?? 10); // minutes
    
    if (!$showtimeId || empty($seatIds)) {
        throw new Exception('Missing required parameters');
    }
    
    if (!is_array($seatIds)) {
        throw new Exception('Invalid seat IDs format');
    }
    
    $holdService = new HoldService($db);
    $user = $auth->getCurrentUser();
    
    // Check if user can create a hold
    if (!$holdService->canCreateHold($user['id'])) {
        throw new Exception('You have too many active holds. Please complete or release existing holds first.');
    }
    
    $result = $holdService->createHold($user['id'], $showtimeId, $seatIds, $holdDuration);
    
    if ($result['success']) {
        http_response_code(201);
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
