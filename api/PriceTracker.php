<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/CsfloatClient.php';

class PriceTracker {
    private PDO $db;
    private CsfloatClient $client;

    public function __construct() {
        $this->db = getDB();
        $this->client = new CsfloatClient();
    }

    /**
     * Enregistrer un snapshot de prix pour un item suivi
     */
    public function trackPrice(string $marketHashName): bool {
        $listings = $this->client->searchListings($marketHashName, limit: 50);
        if (!$listings || empty($listings['data'])) {
            return false;
        }

        $prices = array_map(fn($l) => $l['price'] / 100, $listings['data']);
        $avgPrice = round(array_sum($prices) / count($prices), 2);
        $minPrice = round(min($prices), 2);
        $maxPrice = round(max($prices), 2);
        $totalListings = count($prices);

        $stmt = $this->db->prepare("
            INSERT INTO price_history (market_hash_name, avg_price, min_price, max_price, total_listings, tracked_at)
            VALUES (:name, :avg, :min, :max, :total, NOW())
        ");

        return $stmt->execute([
            ':name' => $marketHashName,
            ':avg' => $avgPrice,
            ':min' => $minPrice,
            ':max' => $maxPrice,
            ':total' => $totalListings,
        ]);
    }

    /**
     * Récupérer l'historique des prix d'un item
     */
    public function getHistory(string $marketHashName, int $days = 30): array {
        $stmt = $this->db->prepare("
            SELECT avg_price, min_price, max_price, total_listings, tracked_at
            FROM price_history
            WHERE market_hash_name = :name
              AND tracked_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
            ORDER BY tracked_at ASC
        ");
        $stmt->execute([':name' => $marketHashName, ':days' => $days]);
        return $stmt->fetchAll();
    }

    /**
     * Récupérer le dernier prix connu d'un item
     */
    public function getLatestPrice(string $marketHashName): ?array {
        $stmt = $this->db->prepare("
            SELECT avg_price, min_price, max_price, total_listings, tracked_at
            FROM price_history
            WHERE market_hash_name = :name
            ORDER BY tracked_at DESC
            LIMIT 1
        ");
        $stmt->execute([':name' => $marketHashName]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Calculer la tendance (variation en %) sur une période
     */
    public function getTrend(string $marketHashName, int $hours = 24): ?float {
        $stmt = $this->db->prepare("
            SELECT avg_price, tracked_at
            FROM price_history
            WHERE market_hash_name = :name
              AND tracked_at >= DATE_SUB(NOW(), INTERVAL :hours HOUR)
            ORDER BY tracked_at ASC
            LIMIT 1
        ");
        $stmt->execute([':name' => $marketHashName, ':hours' => $hours]);
        $old = $stmt->fetch();

        $current = $this->getLatestPrice($marketHashName);

        if (!$old || !$current || $old['avg_price'] == 0) {
            return null;
        }

        return round((($current['avg_price'] - $old['avg_price']) / $old['avg_price']) * 100, 2);
    }
}
