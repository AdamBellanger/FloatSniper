<?php

class BitSkinsClient {
    private string $baseUrl = 'https://api.bitskins.com';
    private ?string $apiKey;

    public function __construct() {
        $key = function_exists('env') ? env('BITSKINS_API_KEY') : ($_ENV['BITSKINS_API_KEY'] ?? getenv('BITSKINS_API_KEY') ?: '');
        $this->apiKey = $key !== '' ? $key : null;
    }

    private function get(string $endpoint, array $params = []): ?array {
        $url = $this->baseUrl . $endpoint;
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $headers = ['Accept: application/json'];
        if ($this->apiKey) {
            $headers[] = 'X-ApiKey: ' . $this->apiKey;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_USERAGENT      => 'FloatSniper/1.0',
            CURLOPT_ENCODING       => '',
        ]);

        $response = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false || $response === '') return null;
        return json_decode($response, true);
    }

    /**
     * Fetch all CS2 listings and return price data for the given skin.
     * BitSkins /market/insell/730 returns all items at once (no name filter).
     * Prices are in 1/1000 USD — divide by 1000.
     */
    public function getItemPrice(string $marketHashName): ?array {
        if (!$this->apiKey) return null;

        $data = $this->get('/market/insell/730');
        if (!$data || empty($data['list'])) return null;

        foreach ($data['list'] as $item) {
            if (($item['name'] ?? '') === $marketHashName) {
                $minPrice = isset($item['price_min']) ? round($item['price_min'] / 1000, 2) : null;
                $avgPrice = isset($item['price_avg']) ? round($item['price_avg'] / 1000, 2) : null;
                if ($minPrice === null || $minPrice <= 0) return null;

                return [
                    'market_hash_name' => $marketHashName,
                    'min_price'        => $minPrice,
                    'avg_price'        => $avgPrice,
                    'quantity'         => (int)($item['quantity'] ?? 0),
                    'source'           => 'bitskins',
                ];
            }
        }

        return null;
    }
}
