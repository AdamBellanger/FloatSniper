<?php
/**
 * POST /api/stripe_checkout.php
 * Crée une session Stripe Checkout et retourne l'URL de paiement
 *
 * Body: { plan: "pro" | "premium" }
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/StripeClient.php';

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

// Vérifier que l'user n'a pas déjà ce plan
if ($user['plan'] === $plan) {
    echo json_encode(['error' => 'Already on this plan']);
    exit;
}

$priceId = STRIPE_PLAN_TO_PRICE[$plan] ?? null;
if (!$priceId) {
    http_response_code(400);
    echo json_encode(['error' => 'Price not configured']);
    exit;
}

$db = getDB();
$stripe = new StripeClient();

// Créer ou récupérer le customer Stripe
$stripeCustomerId = $user['stripe_customer_id'] ?? null;

if (!$stripeCustomerId) {
    $customer = $stripe->createCustomer($user['email'], $user['username'], $userId);
    if (!isset($customer['id'])) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to create Stripe customer']);
        exit;
    }
    $stripeCustomerId = $customer['id'];

    // Sauvegarder le customer ID
    $stmt = $db->prepare("UPDATE users SET stripe_customer_id = :cid WHERE id = :uid");
    $stmt->execute([':cid' => $stripeCustomerId, ':uid' => $userId]);
}

// Créer la session Checkout
$isDesktop = !empty($_SERVER['HTTP_X_DESKTOP_APP']);
$session = $stripe->createCheckoutSession($stripeCustomerId, $priceId, $userId, $isDesktop);

if (!isset($session['url'])) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to create checkout session', 'details' => $session]);
    exit;
}

echo json_encode(['url' => $session['url']]);
