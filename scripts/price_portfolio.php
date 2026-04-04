<?php
/**
 * Background portfolio pricing script
 * Called by portfolio.php after inventory sync
 * Usage: php price_portfolio.php <user_id>
 */

if (php_sapi_name() !== 'cli') exit;

$userId = (int)($argv[1] ?? 0);
if (!$userId) exit;

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../api/SteamInventory.php';
require_once __DIR__ . '/../api/SteamMarketClient.php';

$db = getDB();
$steam = new SteamMarketClient();

// Récupérer les items sans prix
$stmt = $db->prepare("
    SELECT id, market_hash_name, quantity
    FROM user_inventory
    WHERE user_id = :uid AND unit_price IS NULL
");
$stmt->execute([':uid' => $userId]);
$items = $stmt->fetchAll();

if (empty($items)) exit;

$updateStmt = $db->prepare("
    UPDATE user_inventory
    SET unit_price = :price, price_source = 'steam', total_value = :total
    WHERE id = :id
");

$totalValue = 0;

foreach ($items as $i => $item) {
    // Vérifier d'abord le cache scan_cache
    $cacheStmt = $db->prepare("
        SELECT min_price FROM scan_cache
        WHERE market_hash_name = :name AND source = 'steam'
          AND cached_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
          AND min_price > 0
        ORDER BY cached_at DESC LIMIT 1
    ");
    $cacheStmt->execute([':name' => $item['market_hash_name']]);
    $cached = $cacheStmt->fetchColumn();

    if ($cached) {
        $price = (float)$cached;
    } else {
        $data = $steam->getItemPrice($item['market_hash_name']);
        $price = $data ? ($data['lowest_price'] ?? null) : null;

        if ($price) {
            $db->prepare("
                INSERT INTO scan_cache (market_hash_name, source, min_price, avg_price, total_listings, cached_at)
                VALUES (:name, 'steam', :min, :avg, :vol, NOW())
                ON DUPLICATE KEY UPDATE min_price = VALUES(min_price), avg_price = VALUES(avg_price), cached_at = NOW()
            ")->execute([
                ':name' => $item['market_hash_name'],
                ':min'  => $price,
                ':avg'  => $data['median_price'] ?? $price,
                ':vol'  => $data['volume'] ?? 0,
            ]);
        }

        // 800ms entre chaque requête Steam
        if ($i < count($items) - 1) usleep(800000);
    }

    if ($price) {
        $total = round($price * $item['quantity'], 2);
        $updateStmt->execute([':price' => $price, ':total' => $total, ':id' => $item['id']]);
        $totalValue += $total;
    }
}

// Mettre à jour le snapshot avec la vraie valeur
$db->prepare("
    UPDATE portfolio_snapshots
    SET total_value = :total
    WHERE user_id = :uid
    ORDER BY snapshot_at DESC LIMIT 1
")->execute([':total' => round($totalValue, 2), ':uid' => $userId]);

echo "Done. Total value: $" . round($totalValue, 2) . "\n";
