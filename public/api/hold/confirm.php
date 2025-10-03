<?php
/**
 * API endpoint to confirm a seat hold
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
    
    $holdToken = $input['hold_token'] ?? '';
    $paymentMethod = $input['payment_method'] ?? 'CASH_AT_RECEPTION';
    $paymentMetadata = $input['payment_metadata'] ?? null;
    
    if (empty($holdToken)) {
        throw new Exception('Hold token is required');
    }
    
    $holdService = new HoldService($db);
    $user = $auth->getCurrentUser();
    
    $result = $holdService->confirmHold($holdToken, $user['id'], $paymentMethod, $paymentMetadata);
    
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
