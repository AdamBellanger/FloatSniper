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
     * Buff Market requires authentication — API not publicly accessible.
     * Returns null until API access is configured.
     */
    public function getItemPrice(string $marketHashName): ?array {
        return null;
    }
}
