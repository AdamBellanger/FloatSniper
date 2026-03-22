<?php
/**
 * POST /api/stripe_portal.php
 * Redirige vers le portail client Stripe (gérer/annuler abonnement)
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/StripeClient.php';

if (!isLoggedIn()) {
    header('Location: /FloatSniper/views/login.php');
    exit;
}

$user = currentUser();
$stripeCustomerId = $user['stripe_customer_id'] ?? null;

if (!$stripeCustomerId) {
    header('Location: /FloatSniper/views/plans.php');
    exit;
}

$stripe = new StripeClient();
$session = $stripe->createPortalSession($stripeCustomerId);

if (isset($session['url'])) {
    header('Location: ' . $session['url']);
} else {
    header('Location: /FloatSniper/views/plans.php?error=portal');
}
exit;
