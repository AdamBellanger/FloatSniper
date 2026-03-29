<?php

class BuffMarketClient {
    private string $baseUrl = 'https://buff.163.com/api/market/goods';

    private function get(string $url, array $params = []): ?array {
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Language: en-US,en;q=0.9',
            ],
            CURLOPT_ENCODING => '',
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            CURLOPT_FOLLOWLOCATION => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false) return null;
        return json_decode($response, true);
    }

    /**
     * Search for an item on Buff163 (CN marketplace, prices in CNY — converted to USD)
     * Uses public search endpoint (no authentication required)
     */
    public function getItemPrice(string $marketHashName): ?array {
        $data = $this->get($this->baseUrl, [
            'game' => 'csgo',
            'search' => $marketHashName,
            'page_num' => 1,
            'page_size' => 10,
            'sort_by' => 'price.asc',
        ]);

        if (!$data || empty($data['data']['items'])) return null;

        // CNY to USD approximate rate (Buff prices are in CNY)
        $cnyToUsd = 0.138;

        $prices = [];
        foreach ($data['data']['items'] as $item) {
            $name = $item['market_hash_name'] ?? $item['name'] ?? '';
            if (strcasecmp($name, $marketHashName) !== 0) continue;

            $minPrice = isset($item['sell_min_price']) ? round((float)$item['sell_min_price'] * $cnyToUsd, 2) : null;
            $avgPrice = isset($item['sell_reference_price']) ? round((float)$item['sell_reference_price'] * $cnyToUsd, 2) : $minPrice;
            $quantity = (int)($item['sell_num'] ?? 0);

            if ($minPrice !== null) {
                $prices[] = [
                    'min_price' => $minPrice,
                    'avg_price' => $avgPrice,
                    'quantity' => $quantity,
                ];
            }
        }

        if (empty($prices)) return null;

        return [
            'market_hash_name' => $marketHashName,
            'min_price' => $prices[0]['min_price'],
            'avg_price' => $prices[0]['avg_price'],
            'quantity' => $prices[0]['quantity'],
            'source' => 'buff',
        ];
    }
}
