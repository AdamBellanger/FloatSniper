<?php

class SkinBaronClient {
    private string $baseUrl = 'https://api.skinbaron.de';

    private function post(string $endpoint, array $body = []): ?array {
        $url = $this->baseUrl . $endpoint;

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERAGENT => 'FloatSniper/1.0',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false) return null;
        return json_decode($response, true);
    }

    /**
     * Search for offers on SkinBaron
     * Uses the public search endpoint (no API key required)
     * Prices returned in EUR
     */
    public function getItemPrice(string $marketHashName): ?array {
        // Try the public price list endpoint
        $data = $this->post('/GetPriceList', [
            'appId' => 730,
            'search' => $marketHashName,
        ]);

        if (!$data || empty($data['map'])) return null;

        // Find exact match
        foreach ($data['map'] as $item) {
            if (strcasecmp($item['marketHashName'] ?? '', $marketHashName) === 0) {
                return [
                    'market_hash_name' => $marketHashName,
                    'min_price' => isset($item['lowestPrice']) ? round((float)$item['lowestPrice'], 2) : null,
                    'avg_price' => isset($item['averagePrice']) ? round((float)$item['averagePrice'], 2) : null,
                    'quantity' => (int)($item['offerCount'] ?? 0),
                    'source' => 'skinbaron',
                ];
            }
        }

        return null;
    }

    /**
     * Check if the SkinBaron API is reachable
     */
    public function isAvailable(): bool {
        $data = $this->post('/GetPriceList', ['appId' => 730, 'search' => 'test']);
        // If we get HTML back or "Bad authenticity token", API requires auth
        return is_array($data) && !isset($data['error']);
    }
}
