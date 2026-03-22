<?php

class SteamMarketClient {
    private string $baseUrl = 'https://steamcommunity.com/market';

    private function get(string $url): ?array {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200 || $response === false) {
            return null;
        }

        return json_decode($response, true);
    }

    /**
     * Récupérer le prix d'un item sur le Steam Market
     */
    public function getItemPrice(string $marketHashName, string $currency = '1'): ?array {
        $url = $this->baseUrl . '/priceoverview/?appid=730&currency=' . $currency
             . '&market_hash_name=' . urlencode($marketHashName);

        $data = $this->get($url);
        if (!$data || !($data['success'] ?? false)) {
            return null;
        }

        return [
            'market_hash_name' => $marketHashName,
            'lowest_price' => $this->parsePrice($data['lowest_price'] ?? null),
            'median_price' => $this->parsePrice($data['median_price'] ?? null),
            'volume' => (int)str_replace(',', '', $data['volume'] ?? '0'),
            'source' => 'steam',
        ];
    }

    /**
     * Récupérer l'historique des prix (données de listing)
     */
    public function getListings(string $marketHashName, int $start = 0, int $count = 100): ?array {
        $url = $this->baseUrl . '/listings/730/' . urlencode($marketHashName) . '/render/'
             . '?start=' . $start . '&count=' . $count . '&currency=1&format=json';

        return $this->get($url);
    }

    /**
     * Convertir un prix Steam ("$11.20") en float
     */
    private function parsePrice(?string $priceStr): ?float {
        if (!$priceStr) return null;
        $cleaned = preg_replace('/[^0-9.,]/', '', $priceStr);
        $cleaned = str_replace(',', '.', $cleaned);
        return (float)$cleaned;
    }
}
