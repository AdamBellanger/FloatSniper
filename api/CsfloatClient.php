<?php

require_once __DIR__ . '/../config/csfloat.php';

class CsfloatClient {
    private string $apiKey;
    private string $baseUrl;

    public function __construct(?string $apiKey = null) {
        $this->apiKey = $apiKey ?? CSFLOAT_API_KEY;
        $this->baseUrl = CSFLOAT_API_BASE;
    }

    /**
     * Requête GET vers l'API CSFloat
     */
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
                'Authorization: ' . $this->apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 30,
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
     * Récupérer les listings actifs du marché
     */
    public function getListings(array $params = []): ?array {
        return $this->get('/listings', $params);
    }

    /**
     * Récupérer un listing spécifique
     */
    public function getListing(string $id): ?array {
        return $this->get('/listings/' . $id);
    }

    /**
     * Récupérer les listings avec filtres (nom, catégorie, prix min/max, float)
     */
    public function searchListings(
        ?string $marketHashName = null,
        ?float $minPrice = null,
        ?float $maxPrice = null,
        ?float $minFloat = null,
        ?float $maxFloat = null,
        string $sort = 'lowest_price',
        int $limit = 50
    ): ?array {
        $params = ['limit' => $limit, 'sort_by' => $sort];

        if ($marketHashName) $params['market_hash_name'] = $marketHashName;
        if ($minPrice !== null) $params['min_price'] = (int)($minPrice * 100);
        if ($maxPrice !== null) $params['max_price'] = (int)($maxPrice * 100);
        if ($minFloat !== null) $params['min_float'] = $minFloat;
        if ($maxFloat !== null) $params['max_float'] = $maxFloat;

        return $this->get('/listings', $params);
    }

    /**
     * Récupérer l'historique des ventes d'un item
     */
    public function getSalesHistory(string $marketHashName, array $params = []): ?array {
        $params['market_hash_name'] = $marketHashName;
        return $this->get('/history/sales', $params);
    }

    /**
     * Récupérer les buy orders pour un item
     */
    public function getBuyOrders(string $marketHashName): ?array {
        return $this->get('/buy-orders', ['market_hash_name' => $marketHashName]);
    }

    /**
     * Récupérer l'inventaire de l'utilisateur connecté
     */
    public function getMyInventory(): ?array {
        return $this->get('/me/inventory');
    }

    /**
     * Récupérer le stall (boutique) d'un utilisateur
     */
    public function getStall(string $steamId): ?array {
        return $this->get('/users/' . $steamId . '/stall');
    }

    /**
     * Récupérer les échanges
     */
    public function getTrades(array $params = []): ?array {
        return $this->get('/me/trades', $params);
    }
}
