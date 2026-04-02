<?php

class SkinportClient {
    private string $baseUrl = 'https://api.skinport.com/v1';
    private ?string $clientId;
    private ?string $clientSecret;

    public function __construct(?string $clientId = null, ?string $clientSecret = null) {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
    }

    private function get(string $endpoint, array $params = [], bool $auth = false): ?array {
        $url = $this->baseUrl . $endpoint;
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $headers = [
            'Content-Type: application/json',
            'Accept-Encoding: br, gzip, deflate',
        ];

        if ($auth && $this->clientId && $this->clientSecret) {
            $credentials = base64_encode($this->clientId . ':' . $this->clientSecret);
            $headers[] = 'Authorization: Basic ' . $credentials;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'FloatSniper/1.0',
            // Do NOT set CURLOPT_ENCODING — it would override our Accept-Encoding header
            // On Linux with brotli-capable libcurl, we handle it manually below
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false || $response === '') {
            return null;
        }

        // Try JSON decode directly (works when libcurl auto-decompressed or plain response)
        $data = json_decode($response, true);
        if ($data !== null) {
            return $data;
        }

        // Response is Brotli-compressed (libcurl without brotli support returns raw bytes)
        if (function_exists('brotli_uncompress')) {
            $decoded = brotli_uncompress($response);
            if ($decoded) return json_decode($decoded, true);
        }

        return null;
    }

    /**
     * Récupérer tous les items avec leurs prix (endpoint public, pas besoin d'auth)
     * Cache global 2h — Skinport rate-limite les IPs qui rappellent trop souvent
     */
    public function getItems(string $appId = '730', string $currency = 'USD'): ?array {
        $cacheFile = sys_get_temp_dir() . '/skinport_items_' . $appId . '_' . $currency . '.json';
        $cacheTtl  = 7200; // 2 heures

        if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
            $cached = json_decode(file_get_contents($cacheFile), true);
            if ($cached) return $cached;
        }

        $data = $this->get('/items', [
            'app_id' => $appId,
            'currency' => $currency,
        ]);

        if ($data) {
            @file_put_contents($cacheFile, json_encode($data));
        }

        return $data;
    }

    /**
     * Chercher le prix d'un skin spécifique
     */
    public function getItemPrice(string $marketHashName, string $currency = 'USD'): ?array {
        $items = $this->getItems('730', $currency);
        if (!$items) return null;

        foreach ($items as $item) {
            if ($item['market_hash_name'] === $marketHashName) {
                return [
                    'market_hash_name' => $item['market_hash_name'],
                    'min_price' => $item['min_price'] ?? null,
                    'max_price' => $item['max_price'] ?? null,
                    'suggested_price' => $item['suggested_price'] ?? null,
                    'quantity' => $item['quantity'] ?? 0,
                    'source' => 'skinport',
                ];
            }
        }

        return null;
    }

    /**
     * Récupérer l'historique des ventes (nécessite auth)
     */
    public function getSalesHistory(string $marketHashName, string $appId = '730', string $currency = 'USD'): ?array {
        return $this->get('/sales/history', [
            'app_id' => $appId,
            'market_hash_name' => $marketHashName,
            'currency' => $currency,
        ], true);
    }
}
