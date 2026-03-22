<?php
/**
 * POST /api/paypal_checkout.php
 * Creates a PayPal order and returns the approval URL
 *
 * Body: { plan: "pro" | "premium" }
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/PayPalClient.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

verifyCsrf();

$userId = $_SESSION['user_id'];
$user = currentUser();
$plan = $_POST['plan'] ?? '';

if (!in_array($plan, ['pro', 'premium'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid plan']);
    exit;
}

if ($user['plan'] === $plan) {
    echo json_encode(['error' => 'Already on this plan']);
    exit;
}

$paypal = new PayPalClient();
$order = $paypal->createOrder($plan, $userId);

if (!isset($order['id'])) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to create PayPal order', 'details' => $order]);
    exit;
}

// Find the approval link
$approvalUrl = '';
foreach ($order['links'] as $link) {
    if ($link['rel'] === 'approve') {
        $approvalUrl = $link['href'];
        break;
    }
}

if (!$approvalUrl) {
    http_response_code(500);
    echo json_encode(['error' => 'No approval URL returned']);
    exit;
}

// Store order ID in session for capture
$_SESSION['paypal_order_id'] = $order['id'];
$_SESSION['paypal_plan'] = $plan;

echo json_encode(['url' => $approvalUrl]);
