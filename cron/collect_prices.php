<?php
/**
 * Cron Job: Collect price snapshots for all tracked skins
 * Run every 1-2 hours via Task Scheduler (Windows) or cron (Linux)
 *
 * Windows Task Scheduler:
 *   Program: C:\xampp\php\php.exe
 *   Arguments: C:\xampp\htdocs\FloatSniper\cron\collect_prices.php
 *   Schedule: Every 1 hour
 *
 * Linux cron:
 *   0 * * * * /usr/bin/php /path/to/FloatSniper/cron/collect_prices.php
 */

// Prevent web access
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/csfloat.php';
require_once __DIR__ . '/../api/CsfloatClient.php';
require_once __DIR__ . '/../api/SkinImageHelper.php';

$db = getDB();
$client = new CsfloatClient();

// Get all unique tracked skins across all users
$stmt = $db->query("SELECT DISTINCT market_hash_name FROM tracked_items ORDER BY market_hash_name");
$skins = $stmt->fetchAll(PDO::FETCH_COLUMN);

$total = count($skins);
$success = 0;
$errors = 0;

echo "[" . date('Y-m-d H:i:s') . "] Starting price collection for {$total} skins\n";

foreach ($skins as $i => $skinName) {
    try {
        // Rate limiting: wait between requests to avoid API throttling
        if ($i > 0) {
            usleep(500000); // 500ms between requests
        }

        $listings = $client->searchListings($skinName, sort: 'lowest_price', limit: 50);

        if ($listings && !empty($listings['data'])) {
            SkinImageHelper::saveFromListings($listings['data']);
            $prices = array_map(fn($l) => $l['price'] / 100, $listings['data']);
            $avgPrice = round(array_sum($prices) / count($prices), 2);
            $minPrice = round(min($prices), 2);
            $maxPrice = round(max($prices), 2);
            $totalListings = count($prices);

            $stmtInsert = $db->prepare("
                INSERT INTO price_history (market_hash_name, avg_price, min_price, max_price, total_listings, tracked_at)
                VALUES (:name, :avg, :min, :max, :total, NOW())
            ");
            $stmtInsert->execute([
                ':name' => $skinName,
                ':avg' => $avgPrice,
                ':min' => $minPrice,
                ':max' => $maxPrice,
                ':total' => $totalListings,
            ]);

            $success++;
            echo "  [{$success}/{$total}] {$skinName}: avg=\${$avgPrice} min=\${$minPrice} max=\${$maxPrice} ({$totalListings} listings)\n";
        } else {
            echo "  [SKIP] {$skinName}: no listings found\n";
        }
    } catch (Exception $e) {
        $errors++;
        echo "  [ERROR] {$skinName}: " . $e->getMessage() . "\n";
    }
}

// Clean old data (keep 6 months)
$db->exec("DELETE FROM price_history WHERE tracked_at < DATE_SUB(NOW(), INTERVAL 180 DAY)");

echo "[" . date('Y-m-d H:i:s') . "] Done: {$success} collected, {$errors} errors\n";
