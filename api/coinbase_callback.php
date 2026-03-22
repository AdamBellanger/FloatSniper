<?php
/**
 * GET /api/coinbase_callback.php?plan=pro
 * Called after user completes crypto payment on Coinbase Commerce
 * Verifies the charge status and upgrades the user's plan
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/coinbase.php';

if (!isLoggedIn()) {
    header('Location: ' . APP_URL . '/views/auth/login.php');
    exit;
}

$plan = $_GET['plan'] ?? $_SESSION['coinbase_plan'] ?? '';
$chargeId = $_SESSION['coinbase_charge_id'] ?? '';

if (!$chargeId || !in_array($plan, ['pro', 'premium'])) {
    header('Location: ' . APP_URL . '/views/plans.php?payment=error');
    exit;
}

// Verify charge status with Coinbase Commerce API
$ch = curl_init(COINBASE_API_URL . '/charges/' . $chargeId);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-CC-Api-Key: ' . COINBASE_API_KEY,
        'X-CC-Version: 2018-03-22',
    ],
    CURLOPT_TIMEOUT => 30,
]);

$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
$timeline = $result['data']['timeline'] ?? [];
$lastStatus = end($timeline)['status'] ?? '';

// Check if payment was completed or confirmed
if (in_array($lastStatus, ['COMPLETED', 'RESOLVED'])) {
    // Upgrade user plan
    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET plan = :plan WHERE id = :uid");
    $stmt->execute([':plan' => $plan, ':uid' => $_SESSION['user_id']]);

    // Clean up session
    unset($_SESSION['coinbase_charge_id'], $_SESSION['coinbase_plan']);

    header('Location: ' . APP_URL . '/views/plans.php?payment=success');
    exit;
}

// Crypto payments can take time to confirm - check for pending
if (in_array($lastStatus, ['NEW', 'PENDING'])) {
    // Clean up session
    unset($_SESSION['coinbase_charge_id'], $_SESSION['coinbase_plan']);

    header('Location: ' . APP_URL . '/views/plans.php?payment=crypto_pending');
    exit;
}

// Payment failed or expired
unset($_SESSION['coinbase_charge_id'], $_SESSION['coinbase_plan']);
header('Location: ' . APP_URL . '/views/plans.php?payment=error');
exit;
