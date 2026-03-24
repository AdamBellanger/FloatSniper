<?php
/**
 * Download missing CS2 skin images from Steam Community Market
 * Uses the market search API to get icon_url, then downloads from Steam CDN
 *
 * Usage: php scripts/download_skins_v2.php
 */

set_time_limit(0);
ini_set('memory_limit', '512M');

$skinNamesFile = __DIR__ . '/../cache/skin_names.json';
$skinsDir = __DIR__ . '/../assets/skins';
$indexFile = $skinsDir . '/index.json';
$iconCacheFile = __DIR__ . '/../cache/skin_icons.json';

if (!is_dir($skinsDir)) mkdir($skinsDir, 0755, true);

$allNames = json_decode(file_get_contents($skinNamesFile), true);
$index = file_exists($indexFile) ? json_decode(file_get_contents($indexFile), true) : [];
$iconCache = file_exists($iconCacheFile) ? json_decode(file_get_contents($iconCacheFile), true) : [];

function baseSkinName(string $name): string {
    $base = preg_replace('/^(StatTrak™ |Souvenir |★ StatTrak™ |★ )/', '', $name);
    $base = preg_replace('/ \((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)$/', '', $base);
    return $base;
}

function skinFilename(string $name): string {
    $base = baseSkinName($name);
    $safe = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $base);
    $safe = preg_replace('/_+/', '_', $safe);
    $safe = trim($safe, '_');
    return $safe . '.png';
}

function imageExists(string $name, string $skinsDir): bool {
    $filename = skinFilename($name);
    return file_exists($skinsDir . '/' . $filename);
}

// Collect unique base names that need images
$needed = [];
foreach ($allNames as $name) {
    if (!str_contains($name, '(Factory New)')) continue;
    if (str_starts_with($name, 'StatTrak')) continue;
    if (str_starts_with($name, 'Souvenir')) continue;
    if (!str_contains($name, ' | ')) continue;

    $base = baseSkinName($name);
    if (isset($needed[$base])) continue;
    if (imageExists($name, $skinsDir)) continue;

    $needed[$base] = $name; // base => full FN name
}

echo "Need images for " . count($needed) . " unique skins\n\n";

if (empty($needed)) {
    echo "Nothing to download!\n";
    exit(0);
}

// Method 1: Use Steam Market search to get icon_url
// The search API returns results with icon_url included
function getIconFromSteamSearch(string $marketHashName): ?string {
    $encoded = rawurlencode($marketHashName);
    // Use the market price overview which sometimes includes icon
    $url = "https://steamcommunity.com/market/priceoverview/?appid=730&currency=1&market_hash_name=" . $encoded;

    // Actually, let's use the search render API
    $searchUrl = "https://steamcommunity.com/market/search/render/?query=" . $encoded . "&start=0&count=1&search_descriptions=0&sort_column=default&sort_dir=desc&appid=730&norender=1";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $searchUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_COOKIEFILE => '',
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 429) {
        echo "[RATE LIMITED] ";
        return 'RATE_LIMITED';
    }

    if ($httpCode !== 200 || !$response) return null;

    $data = json_decode($response, true);
    if (!$data || empty($data['results'])) return null;

    // Find exact match
    foreach ($data['results'] as $result) {
        $name = $result['hash_name'] ?? $result['name'] ?? '';
        if ($name === $marketHashName) {
            $icon = $result['asset_description']['icon_url'] ?? null;
            if ($icon) return $icon;
        }
    }

    // If no exact match, use first result's icon
    $icon = $data['results'][0]['asset_description']['icon_url'] ?? null;
    return $icon;
}

// Method 2: Direct Steam CDN URL pattern (sometimes works for common items)
function trySteamCdnDirect(string $marketHashName): ?string {
    // Steam uses URL encoding for the item page
    $encoded = rawurlencode($marketHashName);
    $pageUrl = "https://steamcommunity.com/market/listings/730/" . $encoded;

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $pageUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_COOKIEFILE => '',
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 429) return 'RATE_LIMITED';
    if ($httpCode !== 200 || !$response) return null;

    // Extract icon_url from page HTML
    if (preg_match('/https:\/\/community\.akamai\.steamstatic\.com\/economy\/image\/([a-zA-Z0-9\-_\/]+)/', $response, $m)) {
        return $m[1];
    }

    return null;
}

function downloadImage(string $url, string $savePath): bool {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $data = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $data && strlen($data) > 500) {
        file_put_contents($savePath, $data);
        return true;
    }
    return false;
}

function updateIndex(string $baseName, string $filename, array &$index): void {
    $conditions = ['Factory New', 'Minimal Wear', 'Field-Tested', 'Well-Worn', 'Battle-Scarred'];
    $prefixes = ['', 'StatTrak™ ', '★ ', '★ StatTrak™ '];

    foreach ($prefixes as $prefix) {
        $fullBase = $prefix . $baseName;
        $index[$fullBase] = $filename;
        foreach ($conditions as $cond) {
            $index[$fullBase . ' (' . $cond . ')'] = $filename;
        }
    }
}

$downloaded = 0;
$failed = 0;
$rateLimited = false;
$total = count($needed);
$i = 0;

foreach ($needed as $base => $fnName) {
    $i++;
    $filename = skinFilename($fnName);
    $savePath = $skinsDir . '/' . $filename;

    echo "[$i/$total] $base ... ";

    // Check if icon already in cache
    $iconUrl = $iconCache[$fnName] ?? null;

    if (!$iconUrl) {
        // Try Steam search API
        $iconUrl = getIconFromSteamSearch($fnName);

        if ($iconUrl === 'RATE_LIMITED') {
            echo "RATE LIMITED - pausing 30s\n";
            sleep(30);
            $iconUrl = getIconFromSteamSearch($fnName);
            if ($iconUrl === 'RATE_LIMITED') {
                echo "Still rate limited, trying page scrape...\n";
                sleep(5);
                $iconUrl = trySteamCdnDirect($fnName);
            }
        }

        if ($iconUrl === 'RATE_LIMITED') {
            echo "SKIPPED (rate limit)\n";
            $failed++;
            continue;
        }
    }

    if ($iconUrl && $iconUrl !== 'RATE_LIMITED') {
        $cdnUrl = "https://community.akamai.steamstatic.com/economy/image/" . $iconUrl . "/256x256";
        if (downloadImage($cdnUrl, $savePath)) {
            $iconCache[$fnName] = $iconUrl;
            updateIndex($base, $filename, $index);
            $downloaded++;
            echo "OK (" . round(filesize($savePath) / 1024) . " KB)\n";
        } else {
            $failed++;
            echo "DOWNLOAD FAILED\n";
        }
    } else {
        $failed++;
        echo "NO ICON FOUND\n";
    }

    // Rate limit: 1 request per second for Steam API
    usleep(1500000); // 1.5s between requests

    // Save progress every 25 items
    if ($downloaded > 0 && $downloaded % 25 === 0) {
        file_put_contents($indexFile, json_encode($index, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        file_put_contents($iconCacheFile, json_encode($iconCache, JSON_UNESCAPED_SLASHES));
        echo "  [Progress saved: $downloaded downloaded]\n";
    }
}

// Final save
file_put_contents($indexFile, json_encode($index, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
file_put_contents($iconCacheFile, json_encode($iconCache, JSON_UNESCAPED_SLASHES));

echo "\n=== DONE ===\n";
echo "Downloaded: $downloaded / $total\n";
echo "Failed: $failed\n";
echo "Total index entries: " . count($index) . "\n";
