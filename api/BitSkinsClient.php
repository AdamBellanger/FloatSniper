<?php

class BitSkinsClient {
    private string $baseUrl = 'https://api.bitskins.com';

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
                'Accept-Encoding: gzip, deflate',
            ],
            CURLOPT_ENCODING => '',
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
     * Search for items on BitSkins (public pricing API)
     * Prices are in cents (divide by 100)
     */
    public function getItemPrice(string $marketHashName): ?array {
        // Try the insell endpoint with search
        $data = $this->get('/market/insell/730', [
            'title' => $marketHashName,
            'limit' => 20,
        ]);

        if (!$data || empty($data['list'])) return null;

        // Find exact name match — prices are in cents (divide by 100)
        foreach ($data['list'] as $item) {
            $name = $item['name'] ?? '';
            if (strcasecmp($name, $marketHashName) !== 0) continue;

            $minPrice = isset($item['price_min']) ? round((float)$item['price_min'] / 100, 2) : null;
            $avgPrice = isset($item['price_avg']) ? round((float)$item['price_avg'] / 100, 2) : $minPrice;
            $quantity = (int)($item['quantity'] ?? 0);

            if ($minPrice === null) return null;

            return [
                'market_hash_name' => $marketHashName,
                'min_price' => $minPrice,
                'avg_price' => $avgPrice,
                'quantity' => $quantity,
                'source' => 'bitskins',
            ];
        }

        return null;
    }
}
