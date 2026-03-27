<?php
require_once __DIR__ . '/../config/app.php';

requireAuth();

// Verify CSRF token from header
verifyCsrf();

// Rate limit: 5 exports per 5 minutes
if (!checkRateLimit('export_csv', 5, 300)) {
    http_response_code(429);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Too many export requests']);
    exit;
}

$type = $_GET['type'] ?? '';
$userId = $_SESSION['user_id'];
$db = getDB();

$allowedTypes = ['deals', 'portfolio', 'watchlist'];
if (!in_array($type, $allowedTypes, true)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid export type. Allowed: deals, portfolio, watchlist']);
    exit;
}

// Set CSV headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="floatsniper_' . $type . '_' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-cache');

$output = fopen('php://output', 'w');

switch ($type) {
    case 'deals':
        fputcsv($output, ['Skin', 'Listed Price', 'Average Price', 'Discount %', 'Deal Level', 'Float', 'Found At']);

        $stmt = $db->prepare("
            SELECT DISTINCT d.market_hash_name, d.price, d.avg_price, d.discount, d.deal_level, d.float_value, d.found_at
            FROM deals d
            INNER JOIN alerts a ON a.deal_id = d.id AND a.user_id = :user_id
            ORDER BY d.found_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['market_hash_name'],
                $row['price'],
                $row['avg_price'],
                $row['discount'],
                $row['deal_level'],
                $row['float_value'] ?? '',
                $row['found_at'],
            ]);
        }
        break;

    case 'portfolio':
        fputcsv($output, ['Item Name', 'Quantity', 'Unit Price', 'Total Value', 'Price Source', 'Tradable']);

        $stmt = $db->prepare("
            SELECT market_hash_name, quantity, unit_price, total_value, price_source, tradable
            FROM user_inventory
            WHERE user_id = :user_id
            ORDER BY market_hash_name ASC
        ");
        $stmt->execute([':user_id' => $userId]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['market_hash_name'],
                $row['quantity'],
                $row['unit_price'] ?? '',
                $row['total_value'] ?? '',
                $row['price_source'] ?? '',
                $row['tradable'] ? 'Yes' : 'No',
            ]);
        }
        break;

    case 'watchlist':
        fputcsv($output, ['Skin Name', 'Target Price', 'Alert Enabled', 'Added At']);

        $stmt = $db->prepare("
            SELECT market_hash_name, target_price, alert_enabled, created_at
            FROM tracked_items
            WHERE user_id = :user_id
            ORDER BY created_at DESC
        ");
        $stmt->execute([':user_id' => $userId]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['market_hash_name'],
                $row['target_price'] ?? '',
                $row['alert_enabled'] ? 'Yes' : 'No',
                $row['created_at'],
            ]);
        }
        break;
}

fclose($output);
exit;
