<?php
/**
 * GET /api/paypal_capture.php?token=XXXXX&plan=pro
 * Called by PayPal after user approves the payment
 * Captures the order and upgrades the user's plan
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/PayPalClient.php';

if (!isLoggedIn()) {
    header('Location: ' . APP_URL . '/views/auth/login.php');
    exit;
}

$orderId = $_GET['token'] ?? '';
$plan = $_GET['plan'] ?? $_SESSION['paypal_plan'] ?? '';

if (!$orderId || !in_array($plan, ['pro', 'premium'])) {
    header('Location: ' . APP_URL . '/views/plans.php?payment=error');
    exit;
}

$paypal = new PayPalClient();
$capture = $paypal->captureOrder($orderId);

$status = $capture['status'] ?? '';

if ($status === 'COMPLETED') {
    // Upgrade user plan
    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET plan = :plan WHERE id = :uid");
    $stmt->execute([':plan' => $plan, ':uid' => $_SESSION['user_id']]);

    // Clean up session
    unset($_SESSION['paypal_order_id'], $_SESSION['paypal_plan']);

    header('Location: ' . APP_URL . '/views/plans.php?payment=success');
    exit;
}

// Payment not completed
header('Location: ' . APP_URL . '/views/plans.php?payment=error');
exit;
