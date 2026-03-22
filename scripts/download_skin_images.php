<?php
/**
 * Download skin images locally from Steam CDN.
 * Downloads all skins from skin_icons.json cache to assets/skins/ as PNG files.
 * Also downloads a curated list of popular skins for new users.
 *
 * Usage: php scripts/download_skin_images.php
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('CLI only');
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/csfloat.php';
require_once __DIR__ . '/../api/SkinImageHelper.php';

$skinsDir = __DIR__ . '/../assets/skins';
if (!is_dir($skinsDir)) mkdir($skinsDir, 0755, true);

$steamCdn = 'https://community.akamai.steamstatic.com/economy/image/';

// Popular skins to pre-download (will be fetched via CSFloat API)
$popularSkins = [
    'AK-47 | Redline (Field-Tested)',
    'AWP | Asiimov (Field-Tested)',
    'Glock-18 | Fade (Factory New)',
    'AK-47 | Vulcan (Factory New)',
    'AWP | Dragon Lore (Factory New)',
    'M4A4 | Howl (Factory New)',
    'M4A1-S | Hyper Beast (Field-Tested)',
    'AWP | Printstream (Factory New)',
    'AK-47 | Neon Rider (Factory New)',
    'USP-S | Kill Confirmed (Factory New)',
    'Desert Eagle | Blaze (Factory New)',
    'AK-47 | Fire Serpent (Field-Tested)',
    'M4A4 | The Emperor (Factory New)',
    'AWP | Fade (Factory New)',
    'Glock-18 | Gamma Doppler (Factory New)',
    'AK-47 | Case Hardened (Field-Tested)',
    'M4A1-S | Printstream (Factory New)',
    'AWP | Lightning Strike (Factory New)',
    'Butterfly Knife | Fade (Factory New)',
    'Karambit | Doppler (Factory New)',
    'AK-47 | Bloodsport (Minimal Wear)',
    'M4A4 | Asiimov (Field-Tested)',
    'AWP | Hyper Beast (Field-Tested)',
    'USP-S | Neo-Noir (Factory New)',
    'Desert Eagle | Printstream (Factory New)',
    'AK-47 | Phantom Disruptor (Factory New)',
    'M4A1-S | Golden Coil (Factory New)',
    'AWP | Wildfire (Field-Tested)',
    'Glock-18 | Water Elemental (Factory New)',
    'P250 | See Ya Later (Factory New)',
];

/**
 * Generate a safe filename from market_hash_name
 */
function skinFilename(string $name): string {
    // Replace special chars with underscores, keep it readable
    $safe = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $name);
    $safe = preg_replace('/_+/', '_', $safe);
    $safe = trim($safe, '_');
    return $safe . '.png';
}

/**
 * Download an image from Steam CDN
 */
function downloadImage(string $url, string $destPath): bool {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
    ]);
    $data = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200 && $data && strlen($data) > 100) {
        file_put_contents($destPath, $data);
        return true;
    }
    return false;
}

// Step 1: Download from existing cache (skin_icons.json)
echo "[" . date('H:i:s') . "] Loading skin_icons.json cache...\n";
$cacheFile = __DIR__ . '/../cache/skin_icons.json';
$iconCache = [];
if (file_exists($cacheFile)) {
    $iconCache = json_decode(file_get_contents($cacheFile), true) ?: [];
}
echo "  Found " . count($iconCache) . " cached icon URLs.\n";

$downloaded = 0;
$skipped = 0;
$failed = 0;

foreach ($iconCache as $name => $iconUrl) {
    $filename = skinFilename($name);
    $destPath = $skinsDir . '/' . $filename;

    if (file_exists($destPath) && filesize($destPath) > 100) {
        $skipped++;
        continue;
    }

    $url = $steamCdn . $iconUrl . '/256x256';
    echo "  Downloading: {$name}... ";

    if (downloadImage($url, $destPath)) {
        echo "OK (" . round(filesize($destPath) / 1024) . " KB)\n";
        $downloaded++;
    } else {
        echo "FAILED\n";
        $failed++;
    }

    usleep(300000); // 300ms delay
}

echo "[" . date('H:i:s') . "] Cache download done: {$downloaded} new, {$skipped} skipped, {$failed} failed.\n\n";

// Step 2: Fetch popular skins from CSFloat API (if not already cached)
echo "[" . date('H:i:s') . "] Fetching popular skins from CSFloat API...\n";

$apiKey = defined('CSFLOAT_API_KEY') ? CSFLOAT_API_KEY : null;
if (!$apiKey) {
    echo "  No CSFloat API key configured. Skipping API fetch.\n";
} else {
    $newIcons = 0;
    foreach ($popularSkins as $skinName) {
        $filename = skinFilename($skinName);
        $destPath = $skinsDir . '/' . $filename;

        // Skip if already downloaded
        if (file_exists($destPath) && filesize($destPath) > 100) {
            continue;
        }

        // Check if we have the icon URL cached
        if (isset($iconCache[$skinName])) {
            $url = $steamCdn . $iconCache[$skinName] . '/256x256';
            echo "  [cache] {$skinName}... ";
            if (downloadImage($url, $destPath)) {
                echo "OK\n";
                $downloaded++;
                continue;
            }
            echo "FAILED, trying API...\n";
        }

        // Fetch from CSFloat API
        echo "  [API] {$skinName}... ";
        $ch = curl_init('https://csfloat.com/api/v1/listings?market_hash_name=' . urlencode($skinName) . '&limit=1&sort_by=lowest_price');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Authorization: ' . $apiKey],
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 429) {
            echo "RATE LIMITED. Waiting 5s...\n";
            sleep(5);
            continue;
        }

        if ($httpCode !== 200 || !$response) {
            echo "API error (HTTP {$httpCode})\n";
            usleep(500000);
            continue;
        }

        $data = json_decode($response, true);
        $listing = $data['data'][0] ?? null;
        $iconUrl = $listing['item']['icon_url'] ?? null;

        if (!$iconUrl) {
            echo "No icon URL in response\n";
            usleep(500000);
            continue;
        }

        // Save icon URL to cache
        $iconCache[$skinName] = $iconUrl;
        $newIcons++;

        // Download image
        $url = $steamCdn . $iconUrl . '/256x256';
        if (downloadImage($url, $destPath)) {
            echo "OK\n";
            $downloaded++;
        } else {
            echo "Download FAILED\n";
            $failed++;
        }

        usleep(1000000); // 1s delay between API calls
    }

    // Save updated icon cache
    if ($newIcons > 0) {
        file_put_contents($cacheFile, json_encode($iconCache, JSON_UNESCAPED_SLASHES));
        echo "  Updated skin_icons.json with {$newIcons} new entries.\n";
    }
}

// Step 3: Build the local image index
echo "\n[" . date('H:i:s') . "] Building local image index...\n";
$index = [];
$files = glob($skinsDir . '/*.png');
foreach ($files as $file) {
    $basename = basename($file);
    // Find matching skin name from icon cache
    foreach ($iconCache as $name => $url) {
        if (skinFilename($name) === $basename) {
            $index[$name] = $basename;
            break;
        }
    }
}

// Also index popular skins
foreach ($popularSkins as $name) {
    $filename = skinFilename($name);
    if (file_exists($skinsDir . '/' . $filename)) {
        $index[$name] = $filename;
    }
}

$indexFile = $skinsDir . '/index.json';
file_put_contents($indexFile, json_encode($index, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
echo "  Index saved with " . count($index) . " entries.\n";

echo "\n[" . date('H:i:s') . "] Done! Total: {$downloaded} downloaded, {$skipped} skipped, {$failed} failed.\n";
echo "  Images stored in: assets/skins/\n";
echo "  Serve via: /FloatSniper/assets/skins/<filename>.png\n";
