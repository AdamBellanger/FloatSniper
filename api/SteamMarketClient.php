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
     * Récupérer l'historique des ventes mondiales Steam (30 derniers jours)
     * Retourne un tableau de ['date' => 'YYYY-MM-DD', 'avg_price' => float, 'volume' => int]
     */
    public function getPriceHistory(string $marketHashName): ?array {
        $url = $this->baseUrl . '/pricehistory/?appid=730'
             . '&market_hash_name=' . urlencode($marketHashName);

        $data = $this->get($url);
        if (!$data || !($data['success'] ?? false) || empty($data['prices'])) {
            return null;
        }

        // Steam renvoie : [["May 01 2025 01: +0", "12.34", "56"], ...]
        // On agrège par jour
        $byDay = [];
        foreach ($data['prices'] as $entry) {
            $dateRaw = $entry[0] ?? '';
            $price   = (float)($entry[1] ?? 0);
            $vol     = (int)($entry[2] ?? 0);
            if (!$price) continue;

            // Extraire la date : "May 01 2025 01: +0" → "2025-05-01"
            if (preg_match('/^(\w+ \d+ \d+)/', $dateRaw, $m)) {
                $day = date('Y-m-d', strtotime($m[1]));
            } else {
                continue;
            }

            if (!isset($byDay[$day])) {
                $byDay[$day] = ['sum' => 0, 'count' => 0, 'volume' => 0];
            }
            $byDay[$day]['sum']    += $price;
            $byDay[$day]['count']  += 1;
            $byDay[$day]['volume'] += $vol;
        }

        $result = [];
        foreach ($byDay as $day => $d) {
            $result[] = [
                'date'      => $day,
                'avg_price' => round($d['sum'] / $d['count'], 2),
                'volume'    => $d['volume'],
            ];
        }
        usort($result, fn($a, $b) => strcmp($a['date'], $b['date']));
        return $result;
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
