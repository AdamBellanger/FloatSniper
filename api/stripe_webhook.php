<?php
/**
 * POST /api/stripe_webhook.php
 * Reçoit les événements Stripe et met à jour le plan de l'utilisateur
 */

require_once __DIR__ . '/../config/stripe.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/StripeClient.php';

header('Content-Type: application/json');

// Lire le payload brut
$payload = file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

// REQUIRE webhook secret — reject all requests without it
if (!STRIPE_WEBHOOK_SECRET) {
    http_response_code(500);
    error_log("CRITICAL: STRIPE_WEBHOOK_SECRET is not configured. Rejecting webhook.");
    echo json_encode(['error' => 'Webhook not configured']);
    exit;
}

if (!StripeClient::verifyWebhookSignature($payload, $sigHeader, STRIPE_WEBHOOK_SECRET)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}

$event = json_decode($payload, true);
if (!$event || !isset($event['type'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payload']);
    exit;
}

$db = getDB();

// Log l'événement pour debug
error_log("Stripe webhook: " . $event['type'] . " - " . ($event['data']['object']['id'] ?? 'no_id'));

switch ($event['type']) {

    case 'checkout.session.completed':
        $session = $event['data']['object'];
        $customerId = $session['customer'] ?? null;
        $subscriptionId = $session['subscription'] ?? null;
        $userId = $session['metadata']['user_id'] ?? null;

        if ($userId && $subscriptionId) {
            // Récupérer l'abonnement pour connaître le prix
            $stripe = new StripeClient();
            $subscription = $stripe->getSubscription($subscriptionId);
            $priceId = $subscription['items']['data'][0]['price']['id'] ?? null;
            $plan = STRIPE_PRICE_TO_PLAN[$priceId] ?? null;

            if ($plan) {
                $stmt = $db->prepare("
                    UPDATE users SET plan = :plan, stripe_customer_id = :cid, stripe_subscription_id = :sid, updated_at = NOW()
                    WHERE id = :uid
                ");
                $stmt->execute([
                    ':plan' => $plan,
                    ':cid' => $customerId,
                    ':sid' => $subscriptionId,
                    ':uid' => $userId,
                ]);
                error_log("User $userId upgraded to $plan");
            }
        }
        break;

    case 'customer.subscription.updated':
        $subscription = $event['data']['object'];
        $subscriptionId = $subscription['id'];
        $status = $subscription['status'];
        $priceId = $subscription['items']['data'][0]['price']['id'] ?? null;
        $plan = STRIPE_PRICE_TO_PLAN[$priceId] ?? null;

        // Trouver l'utilisateur par subscription ID
        $stmt = $db->prepare("SELECT id FROM users WHERE stripe_subscription_id = :sid");
        $stmt->execute([':sid' => $subscriptionId]);
        $userId = $stmt->fetchColumn();

        if ($userId && $plan && $status === 'active') {
            $stmt = $db->prepare("UPDATE users SET plan = :plan, updated_at = NOW() WHERE id = :uid");
            $stmt->execute([':plan' => $plan, ':uid' => $userId]);
            error_log("User $userId plan updated to $plan");
        }
        break;

    case 'customer.subscription.deleted':
        $subscription = $event['data']['object'];
        $subscriptionId = $subscription['id'];

        // Downgrade vers free
        $stmt = $db->prepare("SELECT id FROM users WHERE stripe_subscription_id = :sid");
        $stmt->execute([':sid' => $subscriptionId]);
        $userId = $stmt->fetchColumn();

        if ($userId) {
            $stmt = $db->prepare("UPDATE users SET plan = 'free', stripe_subscription_id = NULL, updated_at = NOW() WHERE id = :uid");
            $stmt->execute([':uid' => $userId]);
            error_log("User $userId downgraded to free (subscription deleted)");
        }
        break;

    case 'invoice.payment_failed':
        $invoice = $event['data']['object'];
        $customerId = $invoice['customer'] ?? null;

        if ($customerId) {
            $stmt = $db->prepare("SELECT id FROM users WHERE stripe_customer_id = :cid");
            $stmt->execute([':cid' => $customerId]);
            $userId = $stmt->fetchColumn();

            if ($userId) {
                error_log("Payment failed for user $userId");
                // On pourrait créer une alerte ou envoyer un email ici
            }
        }
        break;
}

// Toujours répondre 200 à Stripe
http_response_code(200);
echo json_encode(['received' => true]);
