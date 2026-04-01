<?php

require_once __DIR__ . '/CsfloatClient.php';
require_once __DIR__ . '/SkinportClient.php';
require_once __DIR__ . '/SteamMarketClient.php';
require_once __DIR__ . '/SkinBaronClient.php';
require_once __DIR__ . '/DMarketClient.php';
require_once __DIR__ . '/BitSkinsClient.php';
require_once __DIR__ . '/WaxpeerClient.php';
require_once __DIR__ . '/BuffMarketClient.php';
require_once __DIR__ . '/../config/database.php';

class PriceComparator {
    private CsfloatClient $csfloat;
    private SkinportClient $skinport;
    private SteamMarketClient $steam;
    private SkinBaronClient $skinbaron;
    private DMarketClient $dmarket;
    private BitSkinsClient $bitskins;
    private WaxpeerClient $waxpeer;
    private BuffMarketClient $buff;
    private PDO $db;

    public function __construct() {
        $this->db = getDB();
        $this->csfloat = new CsfloatClient();
        $this->skinport = new SkinportClient();
        $this->steam = new SteamMarketClient();
        $this->skinbaron = new SkinBaronClient();
        $this->dmarket = new DMarketClient();
        $this->bitskins = new BitSkinsClient();
        $this->waxpeer = new WaxpeerClient();
        $this->buff = new BuffMarketClient();
    }

    /**
     * Marketplace config: name, fee, url pattern, color
     */
    public static function getMarketplaceConfig(): array {
        return [
            'csfloat' => [
                'name' => 'CSFloat',
                'color' => 'accent',
                'fee' => '2%',
                'fee_pct' => 2.0,
                'url' => fn($name) => 'https://csfloat.com/search?market_hash_name=' . urlencode($name),
            ],
            'skinport' => [
                'name' => 'Skinport',
                'color' => 'orange-400',
                'fee' => '5%',
                'fee_pct' => 5.0,
                'url' => fn($name) => 'https://skinport.com/market?search=' . urlencode($name),
            ],
            'dmarket' => [
                'name' => 'DMarket',
                'color' => 'green-400',
                'fee' => '3%',
                'fee_pct' => 3.0,
                'url' => fn($name) => 'https://dmarket.com/ingame-items/item-list/csgo-skins?title=' . urlencode($name),
            ],
            'waxpeer' => [
                'name' => 'Waxpeer',
                'color' => 'cyan-400',
                'fee' => '5%',
                'fee_pct' => 5.0,
                'url' => fn($name) => 'https://waxpeer.com/csgo?search=' . urlencode($name),
            ],
            'steam' => [
                'name' => 'Steam Market',
                'color' => 'blue-400',
                'fee' => '15%',
                'fee_pct' => 15.0,
                'url' => fn($name) => 'https://steamcommunity.com/market/listings/730/' . rawurlencode($name),
            ],
            'skinbaron' => [
                'name' => 'SkinBaron',
                'color' => 'emerald-400',
                'fee' => '5%',
                'fee_pct' => 5.0,
                'url' => fn($name) => 'https://skinbaron.de/en/csgo?str=' . urlencode($name),
            ],
            'bitskins' => [
                'name' => 'BitSkins',
                'color' => 'violet-400',
                'fee' => '5%',
                'fee_pct' => 5.0,
                'url' => fn($name) => 'https://bitskins.com/market/cs2?search=' . urlencode($name),
            ],
            'buff' => [
                'name' => 'Buff Market',
                'color' => 'yellow-400',
                'fee' => '2.5%',
                'fee_pct' => 2.5,
                'url' => fn($name) => 'https://buff.163.com/market/csgo#tab=selling&search=' . urlencode($name),
            ],
        ];
    }

    /**
     * Comparer les prix d'un skin sur tous les marketplaces (cache fichier 15 min)
     */
    public function compare(string $marketHashName): array {
        $cacheDir  = __DIR__ . '/../cache/compare';
        $cacheFile = $cacheDir . '/' . md5($marketHashName) . '.json';
        $cacheTtl  = 900; // 15 minutes

        if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
            $cached = json_decode(file_get_contents($cacheFile), true);
            if ($cached && !empty($cached['prices'])) {
                return $cached;
            }
        }

        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }

        $results = [
            'market_hash_name' => $marketHashName,
            'prices' => [],
            'best_price' => null,
            'best_source' => null,
            'compared_at' => date('Y-m-d H:i:s'),
        ];

        $config = self::getMarketplaceConfig();

        // CSFloat
        try {
            $csfloatData = $this->csfloat->searchListings($marketHashName, sort: 'lowest_price', limit: 50);
            if ($csfloatData && !empty($csfloatData['data'])) {
                $prices = array_map(fn($l) => $l['price'] / 100, $csfloatData['data']);
                $results['prices']['csfloat'] = [
                    'min_price' => round(min($prices), 2),
                    'avg_price' => round(array_sum($prices) / count($prices), 2),
                    'listings' => count($csfloatData['data']),
                    'fee' => $config['csfloat']['fee_pct'],
                    'url' => ($config['csfloat']['url'])($marketHashName),
                ];
            }
        } catch (Exception $e) {}

        // Skinport
        try {
            $skinportData = $this->skinport->getItemPrice($marketHashName);
            if ($skinportData) {
                $results['prices']['skinport'] = [
                    'min_price' => $skinportData['min_price'],
                    'avg_price' => $skinportData['suggested_price'],
                    'listings' => $skinportData['quantity'],
                    'fee' => $config['skinport']['fee_pct'],
                    'url' => ($config['skinport']['url'])($marketHashName),
                ];
            }
        } catch (Exception $e) {}

        // SkinBaron (Premium)
        try {
            $skinbaronData = $this->skinbaron->getItemPrice($marketHashName);
            if ($skinbaronData && $skinbaronData['min_price'] !== null) {
                $results['prices']['skinbaron'] = [
                    'min_price' => $skinbaronData['min_price'],
                    'avg_price' => $skinbaronData['avg_price'] ?? $skinbaronData['min_price'],
                    'listings' => $skinbaronData['quantity'],
                    'fee' => $config['skinbaron']['fee_pct'],
                    'url' => ($config['skinbaron']['url'])($marketHashName),
                ];
            }
        } catch (Exception $e) {}

        // DMarket
        try {
            $dmarketData = $this->dmarket->getItemPrice($marketHashName);
            if ($dmarketData && $dmarketData['min_price'] !== null) {
                $results['prices']['dmarket'] = [
                    'min_price' => $dmarketData['min_price'],
                    'avg_price' => $dmarketData['avg_price'],
                    'listings' => $dmarketData['quantity'],
                    'fee' => $config['dmarket']['fee_pct'],
                    'url' => ($config['dmarket']['url'])($marketHashName),
                ];
            }
        } catch (Exception $e) {}

        // BitSkins (Premium)
        try {
            $bitskinsData = $this->bitskins->getItemPrice($marketHashName);
            if ($bitskinsData && $bitskinsData['min_price'] !== null) {
                $results['prices']['bitskins'] = [
                    'min_price' => $bitskinsData['min_price'],
                    'avg_price' => $bitskinsData['avg_price'],
                    'listings' => $bitskinsData['quantity'],
                    'fee' => $config['bitskins']['fee_pct'],
                    'url' => ($config['bitskins']['url'])($marketHashName),
                ];
            }
        } catch (Exception $e) {}

        // Waxpeer
        try {
            $waxpeerData = $this->waxpeer->getItemPrice($marketHashName);
            if ($waxpeerData && $waxpeerData['min_price'] !== null) {
                $results['prices']['waxpeer'] = [
                    'min_price' => $waxpeerData['min_price'],
                    'avg_price' => $waxpeerData['avg_price'],
                    'listings' => $waxpeerData['quantity'],
                    'fee' => $config['waxpeer']['fee_pct'],
                    'url' => ($config['waxpeer']['url'])($marketHashName),
                ];
            }
        } catch (Exception $e) {}

        // Steam Market
        try {
            $steamData = $this->steam->getItemPrice($marketHashName);
            if ($steamData) {
                $results['prices']['steam'] = [
                    'min_price' => $steamData['lowest_price'],
                    'avg_price' => $steamData['median_price'],
                    'listings' => $steamData['volume'],
                    'fee' => $config['steam']['fee_pct'],
                    'url' => ($config['steam']['url'])($marketHashName),
                ];
            }
        } catch (Exception $e) {}

        // Buff163 (Premium)
        try {
            $buffData = $this->buff->getItemPrice($marketHashName);
            if ($buffData && $buffData['min_price'] !== null) {
                $results['prices']['buff'] = [
                    'min_price' => $buffData['min_price'],
                    'avg_price' => $buffData['avg_price'],
                    'listings' => $buffData['quantity'],
                    'fee' => $config['buff']['fee_pct'],
                    'url' => ($config['buff']['url'])($marketHashName),
                ];
            }
        } catch (Exception $e) {}

        // Trouver le meilleur prix
        $bestPrice = PHP_FLOAT_MAX;
        foreach ($results['prices'] as $source => $data) {
            if ($data['min_price'] !== null && $data['min_price'] < $bestPrice) {
                $bestPrice = $data['min_price'];
                $results['best_price'] = $data['min_price'];
                $results['best_source'] = $source;
            }
        }

        // Sauvegarder la comparaison en BDD et en cache fichier
        $this->saveComparison($results);
        if (!empty($results['prices'])) {
            @file_put_contents($cacheFile, json_encode($results, JSON_UNESCAPED_UNICODE));
        }

        return $results;
    }

    /**
     * Sauvegarder une comparaison en BDD
     */
    private function saveComparison(array $results): void {
        $stmt = $this->db->prepare("
            INSERT INTO price_comparisons (market_hash_name, csfloat_price, skinport_price, steam_price, best_source, best_price, compared_at)
            VALUES (:name, :csfloat, :skinport, :steam, :best_source, :best_price, NOW())
        ");
        $stmt->execute([
            ':name' => $results['market_hash_name'],
            ':csfloat' => $results['prices']['csfloat']['min_price'] ?? null,
            ':skinport' => $results['prices']['skinport']['min_price'] ?? null,
            ':steam' => $results['prices']['steam']['min_price'] ?? null,
            ':best_source' => $results['best_source'],
            ':best_price' => $results['best_price'],
        ]);
    }

    /**
     * Récupérer les dernières comparaisons
     */
    public function getRecentComparisons(int $limit = 20): array {
        $stmt = $this->db->prepare("
            SELECT * FROM price_comparisons
            ORDER BY compared_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
