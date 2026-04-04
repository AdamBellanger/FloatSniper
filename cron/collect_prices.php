<?php
/**
 * Cron Job: Collect price snapshots for all tracked skins
 * Uses Skinport /v1/items — one API call for all skins, cached 2h
 * Run every 1-2 hours via Task Scheduler (Windows) or cron (Linux)
 *
 * Linux cron:
 *   0 * * * * /usr/bin/php /var/www/floatsniper/cron/collect_prices.php
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../api/SkinportClient.php';

$db = getDB();
$skinport = new SkinportClient();

// Get all unique tracked skins across all users
$stmt = $db->query("SELECT DISTINCT market_hash_name FROM tracked_items ORDER BY market_hash_name");
$skins = $stmt->fetchAll(PDO::FETCH_COLUMN);

$total = count($skins);
if (!$total) {
    echo "[" . date('Y-m-d H:i:s') . "] No tracked skins, nothing to do.\n";
    exit;
}

echo "[" . date('Y-m-d H:i:s') . "] Starting price collection for {$total} skins via Skinport\n";

// One API call — get all Skinport items (cached 2h)
$allItems = $skinport->getItems('730', 'USD');
if (!$allItems) {
    echo "[ERROR] Could not fetch Skinport items list\n";
    exit(1);
}

// Index by market_hash_name for O(1) lookup
$indexed = [];
foreach ($allItems as $item) {
    $indexed[$item['market_hash_name']] = $item;
}

echo "[" . date('Y-m-d H:i:s') . "] Skinport returned " . count($indexed) . " items\n";

$stmtInsert = $db->prepare("
    INSERT INTO price_history (market_hash_name, avg_price, min_price, max_price, total_listings, tracked_at)
    VALUES (:name, :avg, :min, :max, :total, NOW())
");

$success = 0;
$skipped = 0;

foreach ($skins as $skinName) {
    $item = $indexed[$skinName] ?? null;

    if (!$item || !($item['min_price'] ?? null)) {
        $skipped++;
        echo "  [SKIP] {$skinName}: not found on Skinport\n";
        continue;
    }

    $minPrice       = round((float)$item['min_price'], 2);
    $maxPrice       = round((float)($item['max_price'] ?? $minPrice), 2);
    $suggestedPrice = round((float)($item['suggested_price'] ?? $minPrice), 2);
    $quantity       = (int)($item['quantity'] ?? 0);

    $stmtInsert->execute([
        ':name'  => $skinName,
        ':avg'   => $suggestedPrice,
        ':min'   => $minPrice,
        ':max'   => $maxPrice,
        ':total' => $quantity,
    ]);

    $success++;
    echo "  [{$success}/{$total}] {$skinName}: min=\${$minPrice} suggested=\${$suggestedPrice} qty={$quantity}\n";
}

// Clean old data (keep 6 months)
$db->exec("DELETE FROM price_history WHERE tracked_at < DATE_SUB(NOW(), INTERVAL 180 DAY)");

echo "[" . date('Y-m-d H:i:s') . "] Done: {$success} collected, {$skipped} skipped\n";
