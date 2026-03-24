<?php
/**
 * API: Get trending skins data
 * GET /api/trending.php
 *
 * Returns:
 *   - most_tracked: skins tracked by the most users
 *   - biggest_deals: skins with the most deals found recently
 *   - price_movers: skins with the biggest price changes (up & down)
 */

require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$db = getDB();

// Most tracked skins (by number of users tracking them)
$stmtTracked = $db->query("
    SELECT market_hash_name, COUNT(DISTINCT user_id) AS tracker_count
    FROM tracked_items
    GROUP BY market_hash_name
    ORDER BY tracker_count DESC
    LIMIT 10
");
$mostTracked = $stmtTracked->fetchAll(PDO::FETCH_ASSOC);

// Most deals found in the last 7 days
$stmtDeals = $db->query("
    SELECT market_hash_name, COUNT(*) AS deal_count, MIN(price) AS best_price, MAX(discount) AS best_discount
    FROM deals
    WHERE found_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY market_hash_name
    ORDER BY deal_count DESC
    LIMIT 10
");
$biggestDeals = $stmtDeals->fetchAll(PDO::FETCH_ASSOC);

// Biggest price movers (comparing latest vs 7 days ago)
$stmtMovers = $db->query("
    SELECT
        ph_new.market_hash_name,
        ph_new.avg_price AS current_price,
        ph_old.avg_price AS old_price,
        ROUND(((ph_new.avg_price - ph_old.avg_price) / ph_old.avg_price) * 100, 2) AS change_pct
    FROM (
        SELECT market_hash_name, avg_price,
               ROW_NUMBER() OVER (PARTITION BY market_hash_name ORDER BY tracked_at DESC) AS rn
        FROM price_history
        WHERE tracked_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
    ) ph_new
    INNER JOIN (
        SELECT market_hash_name, avg_price,
               ROW_NUMBER() OVER (PARTITION BY market_hash_name ORDER BY tracked_at ASC) AS rn
        FROM price_history
        WHERE tracked_at >= DATE_SUB(NOW(), INTERVAL 8 DAY)
          AND tracked_at <= DATE_SUB(NOW(), INTERVAL 6 DAY)
    ) ph_old ON ph_new.market_hash_name = ph_old.market_hash_name
    WHERE ph_new.rn = 1 AND ph_old.rn = 1
      AND ph_old.avg_price > 0
    ORDER BY ABS(((ph_new.avg_price - ph_old.avg_price) / ph_old.avg_price) * 100) DESC
    LIMIT 10
");
$priceMovers = $stmtMovers->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'most_tracked' => $mostTracked,
    'biggest_deals' => $biggestDeals,
    'price_movers' => $priceMovers,
], JSON_UNESCAPED_UNICODE);
