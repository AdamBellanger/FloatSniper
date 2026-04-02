<?php

require_once __DIR__ . '/../config/stripe.php';

class StripeClient {

    private string $secretKey;

    public function __construct() {
        $this->secretKey = STRIPE_SECRET_KEY;
    }

    /**
     * Créer un client Stripe (ou récupérer l'existant)
     */
    public function createCustomer(string $email, string $name, int $userId): array {
        return $this->post('/customers', [
            'email' => $email,
            'name' => $name,
            'metadata[user_id]' => $userId,
        ]);
    }

    /**
     * Créer une session Checkout pour un abonnement
     */
    public function createCheckoutSession(string $customerId, string $priceId, int $userId, bool $desktop = false): array {
        return $this->post('/checkout/sessions', [
            'customer' => $customerId,
            'mode' => 'subscription',
            'line_items[0][price]' => $priceId,
            'line_items[0][quantity]' => 1,
            'success_url' => $desktop ? 'floatsniper://payment/success' : STRIPE_BASE_URL . '/views/plans.php?payment=success',
            'cancel_url' => $desktop ? 'floatsniper://payment/cancel' : STRIPE_BASE_URL . '/views/plans.php?payment=cancel',
            'metadata[user_id]' => $userId,
            'subscription_data[metadata][user_id]' => $userId,
        ]);
    }

    /**
     * Créer un portail client pour gérer l'abonnement
     */
    public function createPortalSession(string $customerId): array {
        return $this->post('/billing_portal/sessions', [
            'customer' => $customerId,
            'return_url' => STRIPE_BASE_URL . '/views/plans.php',
        ]);
    }

    /**
     * Récupérer un abonnement
     */
    public function getSubscription(string $subscriptionId): array {
        return $this->get('/subscriptions/' . $subscriptionId);
    }

    /**
     * Lister les abonnements d'un client
     */
    public function listSubscriptions(string $customerId): array {
        return $this->get('/subscriptions?customer=' . urlencode($customerId) . '&status=active&limit=5');
    }

    /**
     * Annuler un abonnement (à la fin de la période)
     */
    public function cancelSubscription(string $subscriptionId): array {
        return $this->post('/subscriptions/' . $subscriptionId, [
            'cancel_at_period_end' => 'true',
        ]);
    }

    /**
     * Vérifier la signature d'un webhook
     */
    public static function verifyWebhookSignature(string $payload, string $sigHeader, string $secret): bool {
        if (!$secret) return true; // Skip si pas de secret configuré

        $elements = [];
        foreach (explode(',', $sigHeader) as $item) {
            [$key, $value] = explode('=', $item, 2);
            $elements[trim($key)] = trim($value);
        }

        $timestamp = $elements['t'] ?? '';
        $signature = $elements['v1'] ?? '';

        if (!$timestamp || !$signature) return false;

        // Vérifier que le timestamp n'est pas trop vieux (5 min)
        if (abs(time() - (int)$timestamp) > 300) return false;

        $signedPayload = $timestamp . '.' . $payload;
        $expected = hash_hmac('sha256', $signedPayload, $secret);

        return hash_equals($expected, $signature);
    }

    private function post(string $endpoint, array $data = []): array {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => 'https://api.stripe.com/v1' . $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_USERPWD => $this->secretKey . ':',
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true) ?: [];
    }

    private function get(string $endpoint): array {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => 'https://api.stripe.com/v1' . $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $this->secretKey . ':',
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true) ?: [];
    }
}
