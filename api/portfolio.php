<?php
/**
 * Portfolio API endpoint
 * GET  — returns cached inventory or refreshes if stale
 * POST action=refresh — force refresh from Steam
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/SteamInventory.php';

header('Content-Type: application/json');
requireAuth();

$user = currentUser();
if (empty($user['steam_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Steam account not linked']);
    exit;
}

$db = getDB();
$userId = $user['id'];
$steamId = $user['steam_id'];

// Get user preferred currency
$stmt = $db->prepare("SELECT preferred_currency FROM user_settings WHERE user_id = :uid");
$stmt->execute([':uid' => $userId]);
$settings = $stmt->fetch();
$currency = $settings['preferred_currency'] ?? 'USD';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ─── Force refresh ───
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'refresh') {
    // Rate limit: 1 refresh per 5 minutes
    $stmt = $db->prepare("
        SELECT MAX(updated_at) as last_update
        FROM user_inventory WHERE user_id = :uid
    ");
    $stmt->execute([':uid' => $userId]);
    $last = $stmt->fetch();

    if ($last && $last['last_update']) {
        $elapsed = time() - strtotime($last['last_update']);
        if ($elapsed < 300) {
            echo json_encode([
                'error' => 'Please wait ' . (300 - $elapsed) . ' seconds before refreshing',
                'cooldown' => 300 - $elapsed,
            ]);
            exit;
        }
    }

    // Étape 1 : fetch inventaire uniquement (sans prix, rapide)
    $inventory = new SteamInventory($steamId);
    $rawItems = $inventory->fetchInventory();
    $items = $inventory->groupItems($rawItems);

    if (empty($items)) {
        echo json_encode(['error' => 'Could not fetch inventory. Profile may be private.']);
        exit;
    }

    // Clear old inventory for this user
    $stmt = $db->prepare("DELETE FROM user_inventory WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);

    // Insert items sans prix pour l'instant
    $insertStmt = $db->prepare("
        INSERT INTO user_inventory (user_id, market_hash_name, quantity, asset_id, icon_url, tradable, unit_price, price_source, total_value)
        VALUES (:uid, :name, :qty, :asset, :icon, :tradable, NULL, NULL, NULL)
    ");

    $itemNames = [];
    foreach ($items as $item) {
        $firstAsset = $item['asset_ids'][0] ?? null;
        $insertStmt->execute([
            ':uid'     => $userId,
            ':name'    => $item['market_hash_name'],
            ':qty'     => $item['quantity'],
            ':asset'   => $firstAsset,
            ':icon'    => $item['icon_url'],
            ':tradable'=> $item['tradable'],
        ]);
        $itemNames[] = $item['market_hash_name'];
    }

    // Save snapshot sans valeur pour l'instant
    $stmt = $db->prepare("
        INSERT INTO portfolio_snapshots (user_id, total_value, item_count)
        VALUES (:uid, 0, :count)
    ");
    $stmt->execute([':uid' => $userId, ':count' => count($items)]);

    // Étape 2 : lancer le pricing en arrière-plan
    $scriptPath = __DIR__ . '/../scripts/price_portfolio.php';
    $logPath = sys_get_temp_dir() . '/portfolio_price_' . $userId . '.log';
    $cmd = '/usr/bin/php ' . escapeshellarg($scriptPath) . ' ' . (int)$userId . ' > ' . escapeshellarg($logPath) . ' 2>&1 &';
    exec($cmd);

    echo json_encode([
        'success'      => true,
        'pricing'      => 'background',
        'item_count'   => count($items),
        'unique_count' => count(array_unique($itemNames)),
    ]);
    exit;
}

// ─── GET cached portfolio ───
$stmt = $db->prepare("
    SELECT market_hash_name, quantity, icon_url, tradable, unit_price, price_source, total_value, updated_at
    FROM user_inventory WHERE user_id = :uid
    ORDER BY total_value DESC
");
$stmt->execute([':uid' => $userId]);
$items = $stmt->fetchAll();

$totalValue = 0;
$totalItems = 0;
foreach ($items as $item) {
    $totalValue += (float)($item['total_value'] ?? 0);
    $totalItems += (int)$item['quantity'];
}

// Get value history for chart
$stmt = $db->prepare("
    SELECT total_value, item_count, snapshot_at
    FROM portfolio_snapshots
    WHERE user_id = :uid
    ORDER BY snapshot_at ASC
    LIMIT 90
");
$stmt->execute([':uid' => $userId]);
$snapshots = $stmt->fetchAll();

$lastUpdate = !empty($items) ? $items[0]['updated_at'] : null;

echo json_encode([
    'items' => $items,
    'total_value' => round($totalValue, 2),
    'item_count' => $totalItems,
    'unique_count' => count($items),
    'currency' => $currency,
    'last_update' => $lastUpdate,
    'snapshots' => $snapshots,
]);
