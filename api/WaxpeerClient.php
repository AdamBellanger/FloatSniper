<?php

class WaxpeerClient {
    private string $baseUrl = 'https://api.waxpeer.com/v1';

    private function get(string $endpoint, array $params = []): ?array {
        $url = $this->baseUrl . $endpoint;
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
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
     * Get price data from Waxpeer (public pricing endpoint)
     */
    public function getItemPrice(string $marketHashName): ?array {
        $data = $this->get('/prices', [
            'game' => 'csgo',
            'search' => $marketHashName,
        ]);

        if (!$data || !isset($data['items']) || empty($data['items'])) return null;

        // Find exact or best match
        foreach ($data['items'] as $name => $item) {
            if (strcasecmp($name, $marketHashName) === 0 || strcasecmp($item['name'] ?? '', $marketHashName) === 0) {
                // Waxpeer prices are in cents
                $minPrice = isset($item['min']) ? round((float)$item['min'] / 1000, 2) : null;
                $avgPrice = isset($item['avg']) ? round((float)$item['avg'] / 1000, 2) : null;

                if ($minPrice === null && $avgPrice === null) continue;

                return [
                    'market_hash_name' => $marketHashName,
                    'min_price' => $minPrice,
                    'avg_price' => $avgPrice ?? $minPrice,
                    'quantity' => (int)($item['count'] ?? 0),
                    'source' => 'waxpeer',
                ];
            }
        }

        return null;
    }
}
