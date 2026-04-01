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
            'Accept-Encoding: br',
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
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false || $response === '') {
            return null;
        }

        // Try JSON decode directly first (in case response is not compressed)
        $data = json_decode($response, true);
        if ($data !== null) {
            return $data;
        }

        // Response is likely Brotli-compressed — decompress via brotli CLI
        if (function_exists('brotli_uncompress')) {
            $decoded = brotli_uncompress($response);
        } else {
            $tmpFile = sys_get_temp_dir() . '/skinport_br_' . uniqid() . '.br';
            file_put_contents($tmpFile, $response);
            // Try known brotli binary locations
            $candidates = [
                'C:/xampp/php/brotli.exe',
                'C:/Program Files/Git/mingw64/bin/brotli.exe',
                '/mingw64/bin/brotli',
                'brotli',
            ];
            $brotliCmd = null;
            foreach ($candidates as $candidate) {
                if (str_contains($candidate, '/') || str_contains($candidate, '\\')) {
                    if (file_exists($candidate)) { $brotliCmd = '"' . $candidate . '"'; break; }
                } else {
                    $brotliCmd = $candidate;
                    break;
                }
            }
            $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
            $decoded = $brotliCmd ? shell_exec($brotliCmd . ' -d -c ' . escapeshellarg($tmpFile) . ' 2>' . $null) : false;
            @unlink($tmpFile);
        }

        if (!$decoded) {
            return null;
        }

        return json_decode($decoded, true);
    }

    /**
     * Récupérer tous les items avec leurs prix (endpoint public, pas besoin d'auth)
     */
    public function getItems(string $appId = '730', string $currency = 'USD'): ?array {
        return $this->get('/items', [
            'app_id' => $appId,
            'currency' => $currency,
        ]);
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
