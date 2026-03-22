<?php

class DMarketClient {
    private string $baseUrl = 'https://api.dmarket.com';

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
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false) return null;
        return json_decode($response, true);
    }

    /**
     * Search for items on DMarket (public market API)
     */
    public function getItemPrice(string $marketHashName): ?array {
        $data = $this->get('/exchange/v1/market/items', [
            'gameId' => 'a8db',
            'title' => $marketHashName,
            'limit' => 20,
            'currency' => 'USD',
            'orderBy' => 'price',
            'orderDir' => 'asc',
        ]);

        if (!$data || empty($data['objects'])) return null;

        $prices = [];
        foreach ($data['objects'] as $item) {
            if (isset($item['price']['USD'])) {
                $prices[] = round((float)$item['price']['USD'] / 100, 2);
            }
        }

        if (empty($prices)) return null;

        return [
            'market_hash_name' => $marketHashName,
            'min_price' => round(min($prices), 2),
            'avg_price' => round(array_sum($prices) / count($prices), 2),
            'quantity' => count($prices),
            'source' => 'dmarket',
        ];
    }
}
