<?php

class SteamMarketClient {
    private string $baseUrl = 'https://steamcommunity.com/market';

    private function get(string $url): ?array {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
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
     * Convertir un prix Steam en float
     * Gère les formats USD ("$1,234.56"), EUR ("1.234,56 €") et sans décimales ("920,-- €")
     */
    private function parsePrice(?string $priceStr): ?float {
        if (!$priceStr) return null;
        // Supprimer les tirets (ex: "920,--") et tout sauf chiffres, virgule, point
        $cleaned = preg_replace('/[^0-9.,]/', '', $priceStr);
        if ($cleaned === '' || $cleaned === '.' || $cleaned === ',') return null;

        $lastDot   = strrpos($cleaned, '.');
        $lastComma = strrpos($cleaned, ',');

        if ($lastDot !== false && $lastComma !== false) {
            // Les deux séparateurs présents : le dernier est le séparateur décimal
            if ($lastDot > $lastComma) {
                // Format US : "1,234.56" → supprimer les virgules
                $cleaned = str_replace(',', '', $cleaned);
            } else {
                // Format EU : "1.234,56" → supprimer les points, virgule → point
                $cleaned = str_replace('.', '', $cleaned);
                $cleaned = str_replace(',', '.', $cleaned);
            }
        } elseif ($lastComma !== false) {
            // Seulement une virgule : peut être décimale ("0,92") ou milliers ("920,")
            $afterComma = substr($cleaned, $lastComma + 1);
            if (strlen($afterComma) === 3 && ctype_digit($afterComma)) {
                // Virgule = séparateur milliers ("1,234") → la supprimer
                $cleaned = str_replace(',', '', $cleaned);
            } else {
                // Virgule = séparateur décimal ("920,92") → remplacer par point
                $cleaned = str_replace(',', '.', $cleaned);
            }
        }
        // Sinon : seulement un point ou rien → déjà bon format

        $value = (float)$cleaned;
        return $value > 0 ? $value : null;
    }
}
