<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/csfloat.php';
require_once __DIR__ . '/CsfloatClient.php';
require_once __DIR__ . '/PriceTracker.php';

class DealSniper {
    private PDO $db;
    private CsfloatClient $client;
    private PriceTracker $tracker;

    public function __construct() {
        $this->db = getDB();
        $this->client = new CsfloatClient();
        $this->tracker = new PriceTracker();
    }

    /**
     * Scanner les listings pour trouver des deals
     */
    public function scan(string $marketHashName): array {
        $latestPrice = $this->tracker->getLatestPrice($marketHashName);
        if (!$latestPrice) {
            return [];
        }

        $avgPrice = $latestPrice['avg_price'];
        $listings = $this->client->searchListings($marketHashName, sort: 'lowest_price', limit: 50);

        if (!$listings || empty($listings['data'])) {
            return [];
        }

        $deals = [];
        foreach ($listings['data'] as $listing) {
            $listingPrice = $listing['price'] / 100;
            $discount = (($avgPrice - $listingPrice) / $avgPrice) * 100;

            if ($discount >= DEAL_THRESHOLD_GOOD) {
                $dealLevel = 'good';
                if ($discount >= DEAL_THRESHOLD_INSANE) {
                    $dealLevel = 'insane';
                } elseif ($discount >= DEAL_THRESHOLD_GREAT) {
                    $dealLevel = 'great';
                }

                $deals[] = [
                    'listing_id' => $listing['id'],
                    'market_hash_name' => $marketHashName,
                    'price' => $listingPrice,
                    'avg_price' => $avgPrice,
                    'discount' => round($discount, 2),
                    'deal_level' => $dealLevel,
                    'float_value' => $listing['item']['float_value'] ?? null,
                    'paint_seed' => $listing['item']['paint_seed'] ?? null,
                    'created_at' => $listing['created_at'] ?? null,
                ];
            }
        }

        // Sauvegarder les deals trouvés
        foreach ($deals as $deal) {
            $this->saveDeal($deal);
        }

        return $deals;
    }

    /**
     * Sauvegarder un deal en BDD
     */
    private function saveDeal(array $deal): void {
        $stmt = $this->db->prepare("
            INSERT IGNORE INTO deals (listing_id, market_hash_name, price, avg_price, discount, deal_level, float_value, found_at)
            VALUES (:lid, :name, :price, :avg, :discount, :level, :float, NOW())
        ");
        $stmt->execute([
            ':lid' => $deal['listing_id'],
            ':name' => $deal['market_hash_name'],
            ':price' => $deal['price'],
            ':avg' => $deal['avg_price'],
            ':discount' => $deal['discount'],
            ':level' => $deal['deal_level'],
            ':float' => $deal['float_value'],
        ]);
    }

    /**
     * Récupérer les derniers deals trouvés
     */
    public function getRecentDeals(int $limit = 20, ?string $level = null): array {
        $sql = "SELECT * FROM deals WHERE 1=1";
        $params = [];

        if ($level) {
            $sql .= " AND deal_level = :level";
            $params[':level'] = $level;
        }

        $sql .= " ORDER BY found_at DESC LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Scanner tous les items suivis par un utilisateur
     */
    public function scanUserWatchlist(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT market_hash_name FROM tracked_items WHERE user_id = :uid
        ");
        $stmt->execute([':uid' => $userId]);
        $items = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $allDeals = [];
        foreach ($items as $itemName) {
            $deals = $this->scan($itemName);
            $allDeals = array_merge($allDeals, $deals);
        }

        return $allDeals;
    }
}
