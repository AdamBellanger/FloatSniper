<?php
/**
 * Script CLI pour rafraîchir le cache des noms de skins CS2
 * Usage: php scripts/refresh_skin_cache.php
 */

$cacheFile = __DIR__ . '/../cache/skin_names.json';
$cacheDir = dirname($cacheFile);
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}

echo "Fetching skin names from Skinport API...\n";

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://api.skinport.com/v1/items?app_id=730&currency=USD',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 60,
    CURLOPT_USERAGENT => 'FloatSniper/1.0',
    CURLOPT_HTTPHEADER => ['Accept-Encoding: br'],
    CURLOPT_ENCODING => 'br',
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "HTTP $httpCode\n";
if ($error) {
    echo "cURL error: $error\n";
}

if ($httpCode !== 200 || !$response) {
    // Fallback: try with shell curl (supports brotli natively)
    echo "PHP curl failed, trying shell curl...\n";
    $response = shell_exec('curl -s --compressed -H "Accept-Encoding: br" "https://api.skinport.com/v1/items?app_id=730&currency=USD"');
}

if (!$response) {
    echo "ERROR: Could not fetch data.\n";
    exit(1);
}

$items = json_decode($response, true);
if (!is_array($items)) {
    echo "ERROR: Invalid JSON response.\n";
    exit(1);
}

$skinNames = [];
foreach ($items as $item) {
    $name = $item['market_hash_name'] ?? '';
    if ($name !== '') {
        $skinNames[] = $name;
    }
}
sort($skinNames);

file_put_contents($cacheFile, json_encode($skinNames, JSON_UNESCAPED_UNICODE));
echo "OK: " . count($skinNames) . " skins cached to $cacheFile\n";
