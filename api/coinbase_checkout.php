<?php
/**
 * POST /api/coinbase_checkout.php
 * Creates a Coinbase Commerce charge and returns the hosted checkout URL
 *
 * Body: { plan: "pro" | "premium" }
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/coinbase.php';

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

$price = COINBASE_PLAN_PRICES[$plan] ?? null;
if (!$price) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid plan price']);
    exit;
}

// Create a Coinbase Commerce charge
$chargeData = [
    'name' => 'FloatSniper ' . ucfirst($plan) . ' Plan',
    'description' => 'Monthly subscription - ' . ucfirst($plan),
    'pricing_type' => 'fixed_price',
    'local_price' => [
        'amount' => number_format($price, 2, '.', ''),
        'currency' => 'USD',
    ],
    'metadata' => [
        'user_id' => (string)$userId,
        'plan' => $plan,
    ],
    'redirect_url' => APP_URL . '/api/coinbase_callback.php?plan=' . $plan,
    'cancel_url' => APP_URL . '/views/plans.php?payment=cancel',
];

$ch = curl_init(COINBASE_API_URL . '/charges');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($chargeData),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-CC-Api-Key: ' . COINBASE_API_KEY,
        'X-CC-Version: 2018-03-22',
    ],
    CURLOPT_TIMEOUT => 30,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(500);
    echo json_encode(['error' => 'Connection error']);
    exit;
}

$result = json_decode($response, true);

if ($httpCode !== 201 || !isset($result['data']['hosted_url'])) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to create crypto payment', 'details' => $result['error'] ?? $result]);
    exit;
}

// Store charge info in session
$_SESSION['coinbase_charge_id'] = $result['data']['id'];
$_SESSION['coinbase_plan'] = $plan;

echo json_encode(['url' => $result['data']['hosted_url']]);
