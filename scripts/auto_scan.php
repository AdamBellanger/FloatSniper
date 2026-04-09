<?php
/**
 * Auto-scan script — runs as a scheduled task (every 2 minutes)
 * Scans watchlists for all Premium users who have a Discord webhook configured.
 * Uses MultiScanner for multi-marketplace support with caching.
 *
 * Usage: php auto_scan.php
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('CLI only');
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/csfloat.php';
require_once __DIR__ . '/../api/MultiScanner.php';
require_once __DIR__ . '/../api/DiscordNotifier.php';

// Lock file
$lockFile = __DIR__ . '/auto_scan.lock';
if (file_exists($lockFile)) {
    $lockTime = (int)file_get_contents($lockFile);
    if (time() - $lockTime > 600) {
        unlink($lockFile);
    } else {
        echo "[" . date('Y-m-d H:i:s') . "] Another scan is already running. Skipping.\n";
        exit(0);
    }
}
file_put_contents($lockFile, time());
register_shutdown_function(function () use ($lockFile) {
    if (file_exists($lockFile)) unlink($lockFile);
});

$db = getDB();

// CSFloat key rotation
$csfloatKeys = [CSFLOAT_API_KEY];
$extraKeysFile = __DIR__ . '/../config/csfloat_keys.php';
if (file_exists($extraKeysFile)) {
    require_once $extraKeysFile;
    if (defined('CSFLOAT_EXTRA_KEYS') && is_array(CSFLOAT_EXTRA_KEYS)) {
        $csfloatKeys = array_merge($csfloatKeys, CSFLOAT_EXTRA_KEYS);
    }
}

$scanner = new MultiScanner($db, cacheMinutes: 20, delayMs: 500, csfloatKeys: $csfloatKeys);

echo "[" . date('Y-m-d H:i:s') . "] Auto-scan started with " . count($csfloatKeys) . " CSFloat key(s).\n";

// Fetch Premium users with Discord webhook
$stmt = $db->prepare("
    SELECT u.id, u.username, u.plan, us.alert_discord_webhook,
           us.deal_threshold_good, us.deal_threshold_great, us.deal_threshold_insane
    FROM users u
    INNER JOIN user_settings us ON u.id = us.user_id
    WHERE u.plan = 'premium'
      AND us.alert_discord_webhook IS NOT NULL AND us.alert_discord_webhook != ''
");
$stmt->execute();
$premiumUsers = $stmt->fetchAll();

if (empty($premiumUsers)) {
    echo "[" . date('Y-m-d H:i:s') . "] No Premium users with Discord webhooks. Exiting.\n";
    exit(0);
}

echo "[" . date('Y-m-d H:i:s') . "] Found " . count($premiumUsers) . " Premium user(s).\n";

foreach ($premiumUsers as $user) {
    $userId = $user['id'];
    $discord = new DiscordNotifier($user['alert_discord_webhook']);
    $marketplaces = MultiScanner::getMarketsForPlan($user['plan']);

    $thresholdGood = $user['deal_threshold_good'] ?? DEAL_THRESHOLD_GOOD;
    $thresholdGreat = $user['deal_threshold_great'] ?? DEAL_THRESHOLD_GREAT;
    $thresholdInsane = $user['deal_threshold_insane'] ?? DEAL_THRESHOLD_INSANE;

    echo "[" . date('Y-m-d H:i:s') . "] Scanning for {$user['username']} — " . implode(', ', $marketplaces) . "\n";

    $stmtWatch = $db->prepare("SELECT market_hash_name, target_price FROM tracked_items WHERE user_id = :uid");
    $stmtWatch->execute([':uid' => $userId]);
    $watchlist = $stmtWatch->fetchAll();

    if (empty($watchlist)) { echo "  -> Empty watchlist.\n"; continue; }

    $totalDeals = 0;
    $totalAlerts = 0;

    foreach ($watchlist as $item) {
        $name = $item['market_hash_name'];
        $targetPrice = $item['target_price'] ? (float)$item['target_price'] : null;

        $scanData = $scanner->scanSkin($name, $marketplaces);
        if (empty($scanData)) continue;

        // Best price
        $bestMinPrice = PHP_FLOAT_MAX;
        $bestSource = null;
        $csfloatAvgPrice = null;

        foreach ($scanData as $source => $data) {
            if ($data['min_price'] < $bestMinPrice) { $bestMinPrice = $data['min_price']; $bestSource = $source; }
            if ($source === 'csfloat') $csfloatAvgPrice = $data['avg_price'];
        }

        // Price history (skip if cached)
        $primaryData = $scanData['csfloat'] ?? reset($scanData);
        if ($primaryData && !($primaryData['from_cache'] ?? false)) {
            $stmtPrice = $db->prepare("INSERT INTO price_history (market_hash_name, avg_price, min_price, max_price, total_listings, tracked_at) VALUES (:name, :avg, :min, :max, :total, NOW())");
            $stmtPrice->execute([':name' => $name, ':avg' => $primaryData['avg_price'], ':min' => $primaryData['min_price'], ':max' => $primaryData['max_price'], ':total' => $primaryData['total_listings']]);
        }

        // Deal detection
        $avgPrice = $csfloatAvgPrice ?? $primaryData['avg_price'];
        $csfloatListings = $scanData['csfloat']['listings_data'] ?? null;

        if ($csfloatListings && $avgPrice > 0) {
            foreach ($csfloatListings as $listing) {
                $listingPrice = $listing['price'] / 100;
                $discount = (($avgPrice - $listingPrice) / $avgPrice) * 100;

                if ($discount >= $thresholdGood) {
                    $dealLevel = 'good';
                    if ($discount >= $thresholdInsane) $dealLevel = 'insane';
                    elseif ($discount >= $thresholdGreat) $dealLevel = 'great';

                    $stmtDeal = $db->prepare("INSERT IGNORE INTO deals (listing_id, market_hash_name, price, avg_price, discount, deal_level, float_value, found_at) VALUES (:lid, :name, :price, :avg, :discount, :level, :float, NOW())");
                    $stmtDeal->execute([':lid' => $listing['id'], ':name' => $name, ':price' => $listingPrice, ':avg' => $avgPrice, ':discount' => round($discount, 2), ':level' => $dealLevel, ':float' => $listing['item']['float_value'] ?? null]);

                    if ($stmtDeal->rowCount() > 0) {
                        $dealId = $db->lastInsertId();
                        $totalDeals++;
                        $message = "{$name} listé à \${$listingPrice} — prix moyen \${$avgPrice} (-" . round($discount, 1) . "%)";
                        $stmtAlert = $db->prepare("INSERT INTO alerts (user_id, deal_id, market_hash_name, alert_type, message, created_at) VALUES (:uid, :did, :name, 'deal', :msg, NOW())");
                        $stmtAlert->execute([':uid' => $userId, ':did' => $dealId, ':name' => $name, ':msg' => $message]);
                        $totalAlerts++;
                        $discord->sendDealAlert($name, $listingPrice, $avgPrice, $discount, $dealLevel, $listing['item']['float_value'] ?? null, $listing['id'] ?? null);

                        // In-site toast
                        $levelEmoji = $dealLevel === 'insane' ? '🔥' : ($dealLevel === 'great' ? '⭐' : '✅');
                        pushNotification($userId, 'deal',
                            $levelEmoji . ' ' . ucfirst($dealLevel) . ' Deal Found',
                            $name . ' — $' . $listingPrice . ' (-' . round($discount, 1) . '%)',
                            '/views/deals.php'
                        );
                    }
                }
            }
        }

        // Price target
        if ($targetPrice !== null && $bestMinPrice <= $targetPrice) {
            $stmtCheck = $db->prepare("SELECT COUNT(*) FROM alerts WHERE user_id = :uid AND market_hash_name = :name AND alert_type = 'price_target' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)");
            $stmtCheck->execute([':uid' => $userId, ':name' => $name]);
            if ((int)$stmtCheck->fetchColumn() === 0) {
                $message = "{$name} sous votre cible de \${$targetPrice} — \${$bestMinPrice} sur " . ucfirst($bestSource);
                $stmtAlert = $db->prepare("INSERT INTO alerts (user_id, market_hash_name, alert_type, message, created_at) VALUES (:uid, :name, 'price_target', :msg, NOW())");
                $stmtAlert->execute([':uid' => $userId, ':name' => $name, ':msg' => $message]);
                $totalAlerts++;
                $discord->sendPriceTargetAlert($name, $bestMinPrice, $targetPrice);

                // In-site toast
                pushNotification($userId, 'alert',
                    '🎯 Price Target Reached',
                    $name . ' — $' . $bestMinPrice . ' (target: $' . $targetPrice . ')',
                    '/views/alerts.php'
                );
            }
        }
    }

    echo "  -> " . count($watchlist) . " items, {$totalDeals} deals, {$totalAlerts} alerts.\n";
    sleep(1);
}

$scanner->cleanCache();
echo "[" . date('Y-m-d H:i:s') . "] Auto-scan completed.\n";
