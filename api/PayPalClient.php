<?php

require_once __DIR__ . '/../config/paypal.php';

class PayPalClient {

    private string $clientId;
    private string $secret;
    private string $baseUrl;
    private ?string $accessToken = null;

    public function __construct() {
        $this->clientId = PAYPAL_CLIENT_ID;
        $this->secret = PAYPAL_SECRET;
        $this->baseUrl = PAYPAL_BASE_URL;
    }

    /**
     * Get OAuth2 access token
     */
    private function getAccessToken(): string {
        if ($this->accessToken) return $this->accessToken;

        $ch = curl_init($this->baseUrl . '/v1/oauth2/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
            CURLOPT_USERPWD => $this->clientId . ':' . $this->secret,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = json_decode(curl_exec($ch), true);
        curl_close($ch);

        $this->accessToken = $response['access_token'] ?? '';
        return $this->accessToken;
    }

    /**
     * Create a PayPal order (one-time payment for subscription)
     */
    public function createOrder(string $plan, int $userId): array {
        $price = PAYPAL_PLAN_PRICES[$plan] ?? null;
        if (!$price) return ['error' => 'Invalid plan'];

        $data = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => 'plan_' . $plan . '_user_' . $userId,
                'description' => 'FloatSniper ' . ucfirst($plan) . ' Plan - Monthly',
                'amount' => [
                    'currency_code' => 'EUR',
                    'value' => number_format($price, 2, '.', ''),
                ],
                'custom_id' => json_encode(['user_id' => $userId, 'plan' => $plan]),
            ]],
            'application_context' => [
                'brand_name' => 'FloatSniper',
                'landing_page' => 'LOGIN',
                'user_action' => 'PAY_NOW',
                'return_url' => APP_URL . '/api/paypal_capture.php?plan=' . $plan,
                'cancel_url' => APP_URL . '/views/plans.php?payment=cancel',
            ],
        ];

        return $this->post('/v2/checkout/orders', $data);
    }

    /**
     * Capture a PayPal order after approval
     */
    public function captureOrder(string $orderId): array {
        return $this->post('/v2/checkout/orders/' . $orderId . '/capture', []);
    }

    /**
     * Get order details
     */
    public function getOrder(string $orderId): array {
        return $this->get('/v2/checkout/orders/' . $orderId);
    }

    private function post(string $endpoint, array $data): array {
        $token = $this->getAccessToken();
        if (!$token) return ['error' => 'Failed to authenticate with PayPal'];

        $ch = curl_init($this->baseUrl . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true) ?: [];
    }

    private function get(string $endpoint): array {
        $token = $this->getAccessToken();
        if (!$token) return ['error' => 'Failed to authenticate with PayPal'];

        $ch = curl_init($this->baseUrl . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true) ?: [];
    }
}
