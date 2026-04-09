<?php
/**
 * Endpoint de scan sniper — multi-marketplace with caching
 * POST /api/scan.php
 *
 * Features:
 *   - Scans CSFloat (free) or all marketplaces (pro/premium)
 *   - 20-min global cache: shared across all users
 *   - Key rotation for CSFloat API
 *   - Adaptive rate limiting
 *   - Deal detection from CSFloat listings
 *   - Price target alerts
 *   - Discord notifications
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/csfloat.php';
require_once __DIR__ . '/MultiScanner.php';
require_once __DIR__ . '/DiscordNotifier.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

verifyCsrf();

$userId = $_SESSION['user_id'];
$db = getDB();

// Load user settings
$stmtUser = $db->prepare("SELECT u.plan, us.alert_discord_webhook, us.deal_threshold_good, us.deal_threshold_great, us.deal_threshold_insane
    FROM users u LEFT JOIN user_settings us ON u.id = us.user_id WHERE u.id = :uid");
$stmtUser->execute([':uid' => $userId]);
$userInfo = $stmtUser->fetch();
$plan = $userInfo['plan'] ?? 'free';

// Discord notifier
$discord = null;
if (!empty($userInfo['alert_discord_webhook'])) {
    $discord = new DiscordNotifier($userInfo['alert_discord_webhook']);
}

// Thresholds
$thresholdGood = $userInfo['deal_threshold_good'] ?? DEAL_THRESHOLD_GOOD;
$thresholdGreat = $userInfo['deal_threshold_great'] ?? DEAL_THRESHOLD_GREAT;
$thresholdInsane = $userInfo['deal_threshold_insane'] ?? DEAL_THRESHOLD_INSANE;

// Rate limit check — use dedicated rate_limits table (not bypassable)
$limits = getUserLimits();
$scanInterval = $limits['scan_interval'];

if (!checkRateLimit('scan_user_' . $userId, 1, $scanInterval)) {
    echo json_encode(['status' => 'rate_limited', 'message' => "Prochain scan dans quelques secondes", 'wait' => $scanInterval]);
    exit;
}

// Load watchlist
$stmt = $db->prepare("SELECT market_hash_name, target_price FROM tracked_items WHERE user_id = :uid");
$stmt->execute([':uid' => $userId]);
$watchlist = $stmt->fetchAll();

if (empty($watchlist)) {
    echo json_encode(['status' => 'empty', 'message' => 'Aucun skin dans la watchlist']);
    exit;
}

// CSFloat key rotation
$csfloatKeys = [CSFLOAT_API_KEY];
$extraKeysFile = __DIR__ . '/../config/csfloat_keys.php';
if (file_exists($extraKeysFile)) {
    require_once $extraKeysFile;
    if (defined('CSFLOAT_EXTRA_KEYS') && is_array(CSFLOAT_EXTRA_KEYS)) {
        $csfloatKeys = array_merge($csfloatKeys, CSFLOAT_EXTRA_KEYS);
    }
}

// Init multi-scanner
$scanner = new MultiScanner($db, cacheMinutes: 20, delayMs: 500, csfloatKeys: $csfloatKeys);
$marketplaces = MultiScanner::getMarketsForPlan($plan);

$results = [
    'status' => 'ok',
    'scanned' => 0,
    'prices_tracked' => 0,
    'deals_found' => 0,
    'alerts_created' => 0,
    'marketplaces' => $marketplaces,
    'items' => [],
];

foreach ($watchlist as $item) {
    $name = $item['market_hash_name'];
    $targetPrice = $item['target_price'] ? (float)$item['target_price'] : null;
    $itemResult = ['name' => $name, 'deals' => 0, 'alert' => false, 'sources' => []];

    // Scan across all available marketplaces
    $scanData = $scanner->scanSkin($name, $marketplaces);
    $results['scanned']++;

    if (empty($scanData)) {
        $itemResult['error'] = 'no_listings';
        $results['items'][] = $itemResult;
        continue;
    }

    // Find best price across all marketplaces
    $bestMinPrice = PHP_FLOAT_MAX;
    $bestSource = null;
    $csfloatAvgPrice = null;

    foreach ($scanData as $source => $data) {
        $itemResult['sources'][$source] = [
            'min' => $data['min_price'],
            'avg' => $data['avg_price'],
            'cached' => $data['from_cache'] ?? false,
        ];

        if ($data['min_price'] < $bestMinPrice) {
            $bestMinPrice = $data['min_price'];
            $bestSource = $source;
        }

        if ($source === 'csfloat') {
            $csfloatAvgPrice = $data['avg_price'];
        }
    }

    // Save price history (use CSFloat data if available, only if not from cache)
    $primaryData = $scanData['csfloat'] ?? reset($scanData);
    if ($primaryData && !($primaryData['from_cache'] ?? false)) {
        $stmtPrice = $db->prepare("
            INSERT INTO price_history (market_hash_name, avg_price, min_price, max_price, total_listings, tracked_at)
            VALUES (:name, :avg, :min, :max, :total, NOW())
        ");
        $stmtPrice->execute([
            ':name' => $name,
            ':avg' => $primaryData['avg_price'],
            ':min' => $primaryData['min_price'],
            ':max' => $primaryData['max_price'],
            ':total' => $primaryData['total_listings'],
        ]);
        $results['prices_tracked']++;
    }

    // Deal detection from CSFloat listings
    $avgPrice = $csfloatAvgPrice ?? $primaryData['avg_price'];
    $csfloatListings = $scanData['csfloat']['listings_data'] ?? null;

    if ($csfloatListings && $avgPrice > 0) {
        foreach ($csfloatListings as $listing) {
            $listingPrice = $listing['price'] / 100;
            $discount = (($avgPrice - $listingPrice) / $avgPrice) * 100;

            if ($discount >= $thresholdGood) {
                $dealLevel = 'good';
                if ($discount >= $thresholdInsane) {
                    $dealLevel = 'insane';
                } elseif ($discount >= $thresholdGreat) {
                    $dealLevel = 'great';
                }

                $isStatTrak = $listing['item']['is_stattrak'] ?? (str_contains($name, 'StatTrak') ? 1 : 0);
                $isSouvenir = $listing['item']['is_souvenir'] ?? (str_contains($name, 'Souvenir') ? 1 : 0);

                $stmtDeal = $db->prepare("
                    INSERT IGNORE INTO deals (listing_id, market_hash_name, price, avg_price, discount, deal_level, float_value, paint_seed, is_stattrak, is_souvenir, found_at)
                    VALUES (:lid, :name, :price, :avg, :discount, :level, :float, :seed, :st, :sv, NOW())
                ");
                $stmtDeal->execute([
                    ':lid' => $listing['id'],
                    ':name' => $name,
                    ':price' => $listingPrice,
                    ':avg' => $avgPrice,
                    ':discount' => round($discount, 2),
                    ':level' => $dealLevel,
                    ':float' => $listing['item']['float_value'] ?? null,
                    ':seed' => $listing['item']['paint_seed'] ?? null,
                    ':st' => $isStatTrak ? 1 : 0,
                    ':sv' => $isSouvenir ? 1 : 0,
                ]);

                if ($stmtDeal->rowCount() > 0) {
                    $dealId = $db->lastInsertId();
                    $results['deals_found']++;
                    $itemResult['deals']++;

                    $message = "{$name} listé à \${$listingPrice} — prix moyen \${$avgPrice} (-" . round($discount, 1) . "%)";
                    if ($bestSource !== 'csfloat' && $bestMinPrice < $listingPrice) {
                        $message .= " | Meilleur prix: \${$bestMinPrice} sur " . ucfirst($bestSource);
                    }

                    $stmtAlert = $db->prepare("
                        INSERT INTO alerts (user_id, deal_id, market_hash_name, alert_type, marketplace, message, created_at)
                        VALUES (:uid, :did, :name, 'deal', :marketplace, :msg, NOW())
                    ");
                    $stmtAlert->execute([':uid' => $userId, ':did' => $dealId, ':name' => $name, ':marketplace' => 'csfloat', ':msg' => $message]);
                    $results['alerts_created']++;
                    $itemResult['alert'] = true;

                    if ($discord) {
                        $discord->sendDealAlert($name, $listingPrice, $avgPrice, $discount, $dealLevel, $listing['item']['float_value'] ?? null, $listing['id'] ?? null);
                    }
                }
            }
        }
    }

    // Price target check (best price across ALL marketplaces)
    if ($targetPrice !== null && $bestMinPrice <= $targetPrice) {
        $stmtCheck = $db->prepare("
            SELECT COUNT(*) FROM alerts
            WHERE user_id = :uid AND market_hash_name = :name AND alert_type = 'price_target'
              AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $stmtCheck->execute([':uid' => $userId, ':name' => $name]);

        if ((int)$stmtCheck->fetchColumn() === 0) {
            $message = "{$name} est passé sous votre prix cible de \${$targetPrice} — actuellement à \${$bestMinPrice} sur " . ucfirst($bestSource);
            $stmtAlert = $db->prepare("
                INSERT INTO alerts (user_id, market_hash_name, alert_type, marketplace, message, created_at)
                VALUES (:uid, :name, 'price_target', :marketplace, :msg, NOW())
            ");
            $stmtAlert->execute([':uid' => $userId, ':name' => $name, ':marketplace' => $bestSource, ':msg' => $message]);
            $results['alerts_created']++;
            $itemResult['alert'] = true;

            if ($discord) {
                $discord->sendPriceTargetAlert($name, $bestMinPrice, $targetPrice);
            }

            // In-site toast notification
            pushNotification(
                $userId,
                'alert',
                '🎯 Price Target Reached',
                $name . ' — $' . $bestMinPrice . ' (target: $' . $targetPrice . ')',
                '/views/alerts.php'
            );
        }
    }

    $results['items'][] = $itemResult;
}

// Clean old cache periodically (1% chance per request)
if (rand(1, 100) === 1) {
    $scanner->cleanCache();
}

echo json_encode($results, JSON_UNESCAPED_UNICODE);
