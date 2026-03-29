<?php
/**
 * MultiScanner — scans multiple marketplaces with caching, rate limiting, and key rotation.
 *
 * Features:
 *   - Global cache (20 min): same skin scanned by user A benefits user B
 *   - Key rotation for CSFloat (multiple API keys)
 *   - Adaptive delay: starts at 500ms, increases on rate-limit (429)
 *   - Graceful fallback: if a marketplace fails, skip and continue
 *   - Plan-based access: free=CSFloat only, pro/premium=all marketplaces
 */

require_once __DIR__ . '/../config/csfloat.php';
require_once __DIR__ . '/CsfloatClient.php';
require_once __DIR__ . '/SkinportClient.php';
require_once __DIR__ . '/DMarketClient.php';
require_once __DIR__ . '/WaxpeerClient.php';
require_once __DIR__ . '/SteamMarketClient.php';
require_once __DIR__ . '/SkinBaronClient.php';
require_once __DIR__ . '/BitSkinsClient.php';
require_once __DIR__ . '/BuffMarketClient.php';
require_once __DIR__ . '/SkinImageHelper.php';

class MultiScanner {
    private PDO $db;
    private int $cacheMinutes;
    private int $delayMs;
    private array $csfloatKeys;
    private int $currentKeyIndex = 0;

    // Marketplace clients (lazy-loaded)
    private ?CsfloatClient $csfloat = null;
    private ?SkinportClient $skinport = null;
    private ?DMarketClient $dmarket = null;
    private ?WaxpeerClient $waxpeer = null;
    private ?SteamMarketClient $steam = null;
    private ?SkinBaronClient $skinbaron = null;
    private ?BitSkinsClient $bitskins = null;
    private ?BuffMarketClient $buff = null;

    /**
     * @param PDO $db
     * @param int $cacheMinutes  Cache TTL in minutes (default 20)
     * @param int $delayMs       Base delay between API calls in ms (default 500)
     * @param array $csfloatKeys Array of CSFloat API keys for rotation
     */
    public function __construct(PDO $db, int $cacheMinutes = 20, int $delayMs = 500, array $csfloatKeys = []) {
        $this->db = $db;
        $this->cacheMinutes = $cacheMinutes;
        $this->delayMs = $delayMs;
        $this->csfloatKeys = !empty($csfloatKeys) ? $csfloatKeys : [CSFLOAT_API_KEY];
    }

    /**
     * Get marketplaces available for a given plan
     */
    public static function getMarketsForPlan(string $plan): array {
        if ($plan === 'free') {
            return ['csfloat'];
        }
        if ($plan === 'pro') {
            return ['csfloat', 'skinport', 'dmarket', 'waxpeer', 'steam'];
        }
        // premium gets all marketplaces including SkinBaron, BitSkins, Buff
        return ['csfloat', 'skinport', 'dmarket', 'waxpeer', 'steam', 'skinbaron', 'bitskins', 'buff'];
    }

    /**
     * Get the next CSFloat API key (rotation)
     */
    private function getNextCsfloatKey(): string {
        $key = $this->csfloatKeys[$this->currentKeyIndex];
        $this->currentKeyIndex = ($this->currentKeyIndex + 1) % count($this->csfloatKeys);
        return $key;
    }

    /**
     * Get or create a CsfloatClient with key rotation
     */
    private function getCsfloatClient(): CsfloatClient {
        // Always rotate key on each call
        return new CsfloatClient($this->getNextCsfloatKey());
    }

    /**
     * Check if we have fresh cached data for a skin+source
     */
    private function getCached(string $skinName, string $source): ?array {
        $stmt = $this->db->prepare("
            SELECT min_price, avg_price, max_price, total_listings, listings_data, cached_at
            FROM scan_cache
            WHERE market_hash_name = :name AND source = :source
              AND cached_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)
            ORDER BY cached_at DESC LIMIT 1
        ");
        $stmt->execute([':name' => $skinName, ':source' => $source, ':minutes' => $this->cacheMinutes]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;

        return [
            'min_price' => (float)$row['min_price'],
            'avg_price' => (float)$row['avg_price'],
            'max_price' => (float)$row['max_price'],
            'total_listings' => (int)$row['total_listings'],
            'listings_data' => $row['listings_data'] ? json_decode($row['listings_data'], true) : null,
            'from_cache' => true,
        ];
    }

    /**
     * Save scan results to cache
     */
    private function saveCache(string $skinName, string $source, array $data, ?array $rawListings = null): void {
        $stmt = $this->db->prepare("
            INSERT INTO scan_cache (market_hash_name, source, min_price, avg_price, max_price, total_listings, listings_data, cached_at)
            VALUES (:name, :source, :min, :avg, :max, :total, :listings, NOW())
        ");
        $stmt->execute([
            ':name' => $skinName,
            ':source' => $source,
            ':min' => $data['min_price'],
            ':avg' => $data['avg_price'],
            ':max' => $data['max_price'],
            ':total' => $data['total_listings'],
            ':listings' => $rawListings ? json_encode($rawListings) : null,
        ]);
    }

    /**
     * Adaptive delay — increases on rate-limit
     */
    private function delay(bool $rateLimited = false): void {
        $ms = $rateLimited ? $this->delayMs * 3 : $this->delayMs;
        if ($rateLimited) {
            // Permanently increase base delay after a rate-limit
            $this->delayMs = min($this->delayMs + 200, 2000);
        }
        usleep($ms * 1000);
    }

    /**
     * Scan a single skin across specified marketplaces.
     * Returns array with price data per marketplace + raw CSFloat listings for deal detection.
     */
    public function scanSkin(string $skinName, array $marketplaces): array {
        $results = [];

        foreach ($marketplaces as $i => $market) {
            if ($i > 0) {
                $this->delay();
            }

            // Check cache first
            $cached = $this->getCached($skinName, $market);
            if ($cached) {
                $results[$market] = $cached;
                continue;
            }

            // Fetch from API
            try {
                $data = $this->fetchFromMarketplace($skinName, $market);
                if ($data) {
                    $results[$market] = $data;
                    $this->saveCache($skinName, $market, $data, $data['listings_data'] ?? null);
                }
            } catch (\Exception $e) {
                // Check if rate-limited
                if (str_contains($e->getMessage(), '429') || str_contains($e->getMessage(), 'rate')) {
                    $this->delay(true);
                }
                // Skip this marketplace silently
            }
        }

        return $results;
    }

    /**
     * Fetch price data from a specific marketplace
     */
    private function fetchFromMarketplace(string $skinName, string $market): ?array {
        switch ($market) {
            case 'csfloat':
                $client = $this->getCsfloatClient();
                $listings = $client->searchListings($skinName, sort: 'lowest_price', limit: 50);
                if (!$listings || empty($listings['data'])) return null;

                SkinImageHelper::saveFromListings($listings['data']);
                $prices = array_map(fn($l) => $l['price'] / 100, $listings['data']);

                return [
                    'min_price' => round(min($prices), 2),
                    'avg_price' => round(array_sum($prices) / count($prices), 2),
                    'max_price' => round(max($prices), 2),
                    'total_listings' => count($prices),
                    'listings_data' => $listings['data'], // Keep raw for deal detection
                    'from_cache' => false,
                ];

            case 'skinport':
                if (!$this->skinport) $this->skinport = new SkinportClient();
                $data = $this->skinport->getItemPrice($skinName);
                if (!$data || $data['min_price'] === null) return null;

                return [
                    'min_price' => (float)$data['min_price'],
                    'avg_price' => (float)($data['suggested_price'] ?? $data['min_price']),
                    'max_price' => (float)($data['max_price'] ?? $data['min_price']),
                    'total_listings' => (int)($data['quantity'] ?? 0),
                    'from_cache' => false,
                ];

            case 'dmarket':
                if (!$this->dmarket) $this->dmarket = new DMarketClient();
                $data = $this->dmarket->getItemPrice($skinName);
                if (!$data || $data['min_price'] === null) return null;

                return [
                    'min_price' => (float)$data['min_price'],
                    'avg_price' => (float)$data['avg_price'],
                    'max_price' => (float)$data['avg_price'],
                    'total_listings' => (int)$data['quantity'],
                    'from_cache' => false,
                ];

            case 'waxpeer':
                if (!$this->waxpeer) $this->waxpeer = new WaxpeerClient();
                $data = $this->waxpeer->getItemPrice($skinName);
                if (!$data || $data['min_price'] === null) return null;

                return [
                    'min_price' => (float)$data['min_price'],
                    'avg_price' => (float)$data['avg_price'],
                    'max_price' => (float)$data['avg_price'],
                    'total_listings' => (int)$data['quantity'],
                    'from_cache' => false,
                ];

            case 'steam':
                if (!$this->steam) $this->steam = new SteamMarketClient();
                $data = $this->steam->getItemPrice($skinName);
                if (!$data) return null;

                return [
                    'min_price' => (float)($data['lowest_price'] ?? 0),
                    'avg_price' => (float)($data['median_price'] ?? $data['lowest_price'] ?? 0),
                    'max_price' => (float)($data['median_price'] ?? $data['lowest_price'] ?? 0),
                    'total_listings' => (int)($data['volume'] ?? 0),
                    'from_cache' => false,
                ];

            case 'skinbaron':
                if (!$this->skinbaron) $this->skinbaron = new SkinBaronClient();
                $data = $this->skinbaron->getItemPrice($skinName);
                if (!$data || $data['min_price'] === null) return null;

                return [
                    'min_price' => (float)$data['min_price'],
                    'avg_price' => (float)($data['avg_price'] ?? $data['min_price']),
                    'max_price' => (float)($data['avg_price'] ?? $data['min_price']),
                    'total_listings' => (int)$data['quantity'],
                    'from_cache' => false,
                ];

            case 'bitskins':
                if (!$this->bitskins) $this->bitskins = new BitSkinsClient();
                $data = $this->bitskins->getItemPrice($skinName);
                if (!$data || $data['min_price'] === null) return null;

                return [
                    'min_price' => (float)$data['min_price'],
                    'avg_price' => (float)$data['avg_price'],
                    'max_price' => (float)$data['avg_price'],
                    'total_listings' => (int)$data['quantity'],
                    'from_cache' => false,
                ];

            case 'buff':
                if (!$this->buff) $this->buff = new BuffMarketClient();
                $data = $this->buff->getItemPrice($skinName);
                if (!$data || $data['min_price'] === null) return null;

                return [
                    'min_price' => (float)$data['min_price'],
                    'avg_price' => (float)$data['avg_price'],
                    'max_price' => (float)$data['avg_price'],
                    'total_listings' => (int)$data['quantity'],
                    'from_cache' => false,
                ];

            default:
                return null;
        }
    }

    /**
     * Clean expired cache entries
     */
    public function cleanCache(): void {
        $this->db->exec("DELETE FROM scan_cache WHERE cached_at < DATE_SUB(NOW(), INTERVAL " . ($this->cacheMinutes * 2) . " MINUTE)");
    }
}
