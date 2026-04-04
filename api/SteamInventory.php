<?php
/**
 * Steam Inventory Fetcher
 * Fetches a user's CS2 inventory via Steam Community endpoint
 * and prices items using Skinport bulk pricing API.
 */

class SteamInventory
{
    private string $steamId;
    private int $appId = 730; // CS2
    private int $contextId = 2;

    public function __construct(string $steamId)
    {
        $this->steamId = $steamId;
    }

    /**
     * Fetch raw inventory from Steam Community
     * Returns array of items with market_hash_name, icon_url, asset_id, tradable
     */
    public function fetchInventory(): array
    {
        $items = [];
        $startAssetId = null;
        $maxPages = 10; // Safety limit (10 * 75 = 750 items max)

        for ($page = 0; $page < $maxPages; $page++) {
            $url = "https://steamcommunity.com/inventory/{$this->steamId}/{$this->appId}/{$this->contextId}?l=english&count=75";
            if ($startAssetId) {
                $url .= '&start_assetid=' . $startAssetId;
            }

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'User-Agent: FloatSniper/1.0',
                ],
                CURLOPT_FOLLOWLOCATION => true,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200 || !$response) {
                break;
            }

            $data = json_decode($response, true);
            if (!$data || empty($data['assets']) || empty($data['descriptions'])) {
                break;
            }

            // Build classid→description lookup
            $descMap = [];
            foreach ($data['descriptions'] as $desc) {
                $key = $desc['classid'] . '_' . $desc['instanceid'];
                $descMap[$key] = $desc;
            }

            // Map assets to items
            foreach ($data['assets'] as $asset) {
                $key = $asset['classid'] . '_' . $asset['instanceid'];
                $desc = $descMap[$key] ?? null;
                if (!$desc || empty($desc['market_hash_name'])) {
                    continue;
                }

                $items[] = [
                    'asset_id' => $asset['assetid'],
                    'market_hash_name' => $desc['market_hash_name'],
                    'icon_url' => !empty($desc['icon_url'])
                        ? 'https://community.akamai.steamstatic.com/economy/image/' . $desc['icon_url']
                        : null,
                    'tradable' => (int)($desc['tradable'] ?? 1),
                    'type' => $desc['type'] ?? '',
                    'name_color' => $desc['name_color'] ?? 'D2D2D2',
                ];
            }

            // Check for more pages
            if (empty($data['more_items']) || empty($data['last_assetid'])) {
                break;
            }
            $startAssetId = $data['last_assetid'];

            // Rate limit — don't hammer Steam
            usleep(200000); // 200ms
        }

        return $items;
    }

    /**
     * Group items by market_hash_name with quantities
     */
    public function groupItems(array $items): array
    {
        $grouped = [];
        foreach ($items as $item) {
            $name = $item['market_hash_name'];
            if (!isset($grouped[$name])) {
                $grouped[$name] = [
                    'market_hash_name' => $name,
                    'quantity' => 0,
                    'icon_url' => $item['icon_url'],
                    'tradable' => $item['tradable'],
                    'asset_ids' => [],
                    'type' => $item['type'],
                    'name_color' => $item['name_color'],
                ];
            }
            $grouped[$name]['quantity']++;
            $grouped[$name]['asset_ids'][] = $item['asset_id'];
        }
        return array_values($grouped);
    }

    /**
     * Fetch prices via Steam Market API for a list of item names.
     * Uses scan_cache (1h TTL) to avoid redundant API calls.
     * Returns [market_hash_name => price_in_dollars]
     */
    public function fetchPrices(string $currency = 'USD', array $itemNames = []): array
    {
        require_once __DIR__ . '/../config/app.php';
        require_once __DIR__ . '/SteamMarketClient.php';

        $db = getDB();
        $steam = new SteamMarketClient();
        $prices = [];
        $toFetch = $itemNames;

        // 1) Check scan_cache (1h TTL)
        if (!empty($itemNames)) {
            $placeholders = implode(',', array_fill(0, count($itemNames), '?'));
            $stmt = $db->prepare("
                SELECT market_hash_name, min_price FROM scan_cache
                WHERE market_hash_name IN ($placeholders) AND source = 'steam'
                  AND cached_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                  AND min_price > 0
                ORDER BY cached_at DESC
            ");
            $stmt->execute(array_values($itemNames));

            $cachedNames = [];
            foreach ($stmt->fetchAll() as $row) {
                $name = $row['market_hash_name'];
                if (!isset($cachedNames[$name])) {
                    $prices[$name] = (float)$row['min_price'];
                    $cachedNames[$name] = true;
                }
            }
            $toFetch = array_values(array_diff($itemNames, array_keys($cachedNames)));
        }

        // 2) Fetch missing prices from Steam Market (sequential, 1 req/3s to respect rate limit)
        $stmtCache = $db->prepare("
            INSERT INTO scan_cache (market_hash_name, source, min_price, avg_price, total_listings, cached_at)
            VALUES (:name, 'steam', :min, :avg, :vol, NOW())
            ON DUPLICATE KEY UPDATE min_price = VALUES(min_price), avg_price = VALUES(avg_price), cached_at = NOW()
        ");

        foreach ($toFetch as $i => $name) {
            $data = $steam->getItemPrice($name);
            if ($data && $data['lowest_price']) {
                $price = $data['lowest_price'];
                $prices[$name] = $price;
                $stmtCache->execute([
                    ':name' => $name,
                    ':min'  => $price,
                    ':avg'  => $data['median_price'] ?? $price,
                    ':vol'  => $data['volume'] ?? 0,
                ]);
            }
            // 500ms entre chaque requête pour éviter le rate limit Steam
            if ($i < count($toFetch) - 1) {
                usleep(500000);
            }
        }

        return $prices;
    }

    /**
     * Full pipeline: fetch inventory, price it, return enriched data
     */
    public function getPortfolio(string $currency = 'USD'): array
    {
        $rawItems = $this->fetchInventory();
        if (empty($rawItems)) {
            return ['items' => [], 'total_value' => 0, 'item_count' => 0];
        }

        $grouped = $this->groupItems($rawItems);
        $itemNames = array_column($grouped, 'market_hash_name');
        $prices = $this->fetchPrices($currency, $itemNames);

        $totalValue = 0;
        $pricedCount = 0;

        foreach ($grouped as &$item) {
            $name = $item['market_hash_name'];
            if (isset($prices[$name])) {
                $item['unit_price'] = $prices[$name];
                $item['total_value'] = $prices[$name] * $item['quantity'];
                $item['price_source'] = 'steam';
                $totalValue += $item['total_value'];
                $pricedCount++;
            } else {
                $item['unit_price'] = null;
                $item['total_value'] = null;
                $item['price_source'] = null;
            }
        }
        unset($item);

        // Sort by total value descending
        usort($grouped, function ($a, $b) {
            return ($b['total_value'] ?? 0) <=> ($a['total_value'] ?? 0);
        });

        return [
            'items' => $grouped,
            'total_value' => round($totalValue, 2),
            'item_count' => count($rawItems),
            'unique_count' => count($grouped),
            'priced_count' => $pricedCount,
        ];
    }
}
