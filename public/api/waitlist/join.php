<?php
/**
 * API endpoint to join waitlist
 */

header('Content-Type: application/json');
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../src/Services/WaitlistService.php';

use MovieBooking\Services\WaitlistService;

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
    $seatsRequested = (int)($input['seats_requested'] ?? 1);
    
    if (!$showtimeId) {
        throw new Exception('Showtime ID is required');
    }
    
    $waitlistService = new WaitlistService($db);
    $user = $auth->getCurrentUser();
    
    $result = $waitlistService->joinWaitlist($user['id'], $showtimeId, $seatsRequested);
    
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
