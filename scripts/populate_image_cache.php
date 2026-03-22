<?php
/**
 * Script pour peupler le cache d'images depuis les skins suivis
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/csfloat.php';
require_once __DIR__ . '/../api/CsfloatClient.php';
require_once __DIR__ . '/../api/SkinImageHelper.php';

$db = getDB();
$client = new CsfloatClient();

// Récupérer tous les noms de skins uniques (watchlist + deals)
$names = [];
$stmt = $db->query("SELECT DISTINCT market_hash_name FROM tracked_items");
foreach ($stmt->fetchAll() as $row) $names[] = $row['market_hash_name'];

$stmt = $db->query("SELECT DISTINCT market_hash_name FROM deals");
foreach ($stmt->fetchAll() as $row) $names[] = $row['market_hash_name'];

$names = array_unique($names);
echo "Found " . count($names) . " unique skins to cache\n";

$cached = 0;
foreach ($names as $name) {
    // Skip if already cached
    if (SkinImageHelper::getIconUrl($name)) {
        echo "  [cached] $name\n";
        $cached++;
        continue;
    }

    echo "  [fetch] $name... ";
    $listings = $client->searchListings($name, limit: 1);
    if ($listings && !empty($listings['data'])) {
        SkinImageHelper::saveFromListings($listings['data']);
        echo "OK\n";
        $cached++;
    } else {
        echo "no data\n";
    }
    usleep(300000); // 300ms delay
}

echo "\nDone! $cached/" . count($names) . " skins cached.\n";
