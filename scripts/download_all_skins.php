<?php
/**
 * Download ALL CS2 weapon skin images locally using CSFloat API.
 * Groups skins by design (same image for all wear levels).
 *
 * Usage: php scripts/download_all_skins.php [--resume] [--batch=100]
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('CLI only');
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/csfloat.php';

$resume = in_array('--resume', $argv);
$batchSize = 0;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--batch=')) {
        $batchSize = (int)substr($arg, 8);
    }
}

$skinsDir = __DIR__ . '/../assets/skins';
if (!is_dir($skinsDir)) mkdir($skinsDir, 0755, true);

$cacheFile = __DIR__ . '/../cache/skin_icons.json';
$indexFile = $skinsDir . '/index.json';
$steamCdn = 'https://community.akamai.steamstatic.com/economy/image/';

// Load extra CSFloat keys for rotation
$csfloatKeys = [CSFLOAT_API_KEY];
$extraKeysFile = __DIR__ . '/../config/csfloat_keys.php';
if (file_exists($extraKeysFile)) {
    require_once $extraKeysFile;
    if (defined('CSFLOAT_EXTRA_KEYS') && is_array(CSFLOAT_EXTRA_KEYS)) {
        $csfloatKeys = array_merge($csfloatKeys, CSFLOAT_EXTRA_KEYS);
    }
}
$currentKeyIdx = 0;

function getNextKey(): string {
    global $csfloatKeys, $currentKeyIdx;
    $key = $csfloatKeys[$currentKeyIdx];
    $currentKeyIdx = ($currentKeyIdx + 1) % count($csfloatKeys);
    return $key;
}

// Load existing caches
$iconCache = file_exists($cacheFile) ? (json_decode(file_get_contents($cacheFile), true) ?: []) : [];
$localIndex = file_exists($indexFile) ? (json_decode(file_get_contents($indexFile), true) ?: []) : [];

// Load all skin names
$allNames = json_decode(file_get_contents(__DIR__ . '/../cache/skin_names.json'), true);

// Weapon prefixes
$weapons = [
    'AK-47','M4A4','M4A1-S','AWP','USP-S','Glock-18','Desert Eagle','P250',
    'Five-SeveN','Tec-9','CZ75-Auto','Dual Berettas','P2000','R8 Revolver',
    'MAG-7','Nova','Sawed-Off','XM1014','MAC-10','MP5-SD','MP7','MP9',
    'PP-Bizon','P90','UMP-45','AUG','FAMAS','Galil AR','SG 553',
    'SSG 08','G3SG1','SCAR-20','M249','Negev',
    'Bayonet','Bowie Knife','Butterfly Knife','Classic Knife','Falchion Knife',
    'Flip Knife','Gut Knife','Huntsman Knife','Karambit','Kukri Knife',
    'M9 Bayonet','Navaja Knife','Nomad Knife','Paracord Knife',
    'Skeleton Knife','Stiletto Knife','Survival Knife','Talon Knife',
    'Ursus Knife','Shadow Daggers',
    '★ Bloodhound Gloves','★ Broken Fang Gloves','★ Driver Gloves',
    '★ Hand Wraps','★ Hydra Gloves','★ Moto Gloves',
    '★ Specialist Gloves','★ Sport Gloves',
];

// Group skins by design
$designs = [];
foreach ($allNames as $name) {
    foreach ($weapons as $w) {
        if (str_starts_with($name, $w . ' |')) {
            $base = preg_replace('/\s*\((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)\s*$/', '', $name);
            $designs[$base][] = $name;
            break;
        }
    }
}

echo "[" . date('H:i:s') . "] Found " . count($designs) . " unique designs.\n";
echo "  CSFloat keys: " . count($csfloatKeys) . "\n";
echo "  Existing images: " . count(glob($skinsDir . '/*.png')) . "\n";
echo "  Icon cache: " . count($iconCache) . " entries\n\n";

function skinFilename(string $name): string {
    $safe = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $name);
    $safe = preg_replace('/_+/', '_', $safe);
    return trim($safe, '_') . '.png';
}

function downloadImage(string $url, string $destPath): bool {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
    ]);
    $data = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 200 && $data && strlen($data) > 500) {
        file_put_contents($destPath, $data);
        return true;
    }
    return false;
}

function fetchIconFromCsfloat(string $skinName): ?string {
    $key = getNextKey();
    $url = 'https://csfloat.com/api/v1/listings?market_hash_name=' . urlencode($skinName) . '&limit=1&sort_by=lowest_price';

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Authorization: ' . $key],
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 429) return 'RATE_LIMITED';
    if ($code !== 200 || !$response) return null;

    $data = json_decode($response, true);
    return $data['data'][0]['item']['icon_url'] ?? null;
}

$processed = 0;
$downloaded = 0;
$skipped = 0;
$failed = 0;
$fromCache = 0;
$iconCacheUpdated = false;
$delayMs = 1200; // Base delay between API calls

foreach ($designs as $baseName => $variants) {
    if ($batchSize > 0 && $processed >= $batchSize) {
        echo "\n[" . date('H:i:s') . "] Batch limit of $batchSize reached. Run again with --resume to continue.\n";
        break;
    }

    $filename = skinFilename($baseName);
    $destPath = $skinsDir . '/' . $filename;

    // Skip if already downloaded
    if ($resume && file_exists($destPath) && filesize($destPath) > 500) {
        $skipped++;
        foreach ($variants as $v) $localIndex[$v] = $filename;
        continue;
    }

    $processed++;

    // Choose FN variant to look up (user preference)
    $lookupName = $variants[0];
    foreach ($variants as $v) {
        if (str_contains($v, 'Factory New')) { $lookupName = $v; break; }
    }
    // Fallback to Minimal Wear, then Field-Tested
    if (!str_contains($lookupName, 'Factory New')) {
        foreach ($variants as $v) {
            if (str_contains($v, 'Minimal Wear')) { $lookupName = $v; break; }
        }
    }
    if (!str_contains($lookupName, 'Factory New') && !str_contains($lookupName, 'Minimal Wear')) {
        foreach ($variants as $v) {
            if (str_contains($v, 'Field-Tested')) { $lookupName = $v; break; }
        }
    }

    echo sprintf("[%d] %s ", $processed, $baseName);

    // Check icon cache first
    $iconUrl = null;
    foreach ($variants as $v) {
        if (isset($iconCache[$v])) {
            $iconUrl = $iconCache[$v];
            break;
        }
    }

    if ($iconUrl) {
        // Download from cache — no API call needed
        $cdnUrl = $steamCdn . $iconUrl . '/256x256';
        if (downloadImage($cdnUrl, $destPath)) {
            echo "[cache] OK (" . round(filesize($destPath) / 1024) . " KB)\n";
            $downloaded++;
            $fromCache++;
            foreach ($variants as $v) $localIndex[$v] = $filename;
            usleep(200000); // 200ms for CDN only
            continue;
        }
    }

    // Fetch from CSFloat API
    $iconUrl = fetchIconFromCsfloat($lookupName);

    if ($iconUrl === 'RATE_LIMITED') {
        echo "RATE LIMITED. Waiting 10s...\n";
        sleep(10);
        $delayMs = min($delayMs + 500, 3000);
        $iconUrl = fetchIconFromCsfloat($lookupName);
        if ($iconUrl === 'RATE_LIMITED') {
            echo "  Still limited. Skipping.\n";
            $failed++;
            continue;
        }
    }

    if (!$iconUrl) {
        echo "NO LISTINGS\n";
        $failed++;
        usleep($delayMs * 1000);
        continue;
    }

    // Cache icon for all variants
    foreach ($variants as $v) {
        $iconCache[$v] = $iconUrl;
    }
    $iconCacheUpdated = true;

    // Download image
    $cdnUrl = $steamCdn . $iconUrl . '/256x256';
    if (downloadImage($cdnUrl, $destPath)) {
        echo "OK (" . round(filesize($destPath) / 1024) . " KB)\n";
        $downloaded++;
        foreach ($variants as $v) $localIndex[$v] = $filename;
    } else {
        echo "CDN FAILED\n";
        $failed++;
    }

    usleep($delayMs * 1000);

    // Checkpoint every 50
    if ($downloaded % 50 === 0 && $downloaded > 0) {
        file_put_contents($indexFile, json_encode($localIndex, JSON_UNESCAPED_SLASHES));
        if ($iconCacheUpdated) {
            file_put_contents($cacheFile, json_encode($iconCache, JSON_UNESCAPED_SLASHES));
            $iconCacheUpdated = false;
        }
        echo "  [checkpoint] $downloaded downloads saved.\n";
    }
}

// Final save
file_put_contents($indexFile, json_encode($localIndex, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
if ($iconCacheUpdated) {
    file_put_contents($cacheFile, json_encode($iconCache, JSON_UNESCAPED_SLASHES));
}

echo "\n[" . date('H:i:s') . "] Complete!\n";
echo "  Downloaded: $downloaded ($fromCache from cache)\n";
echo "  Skipped: $skipped\n";
echo "  Failed: $failed\n";
echo "  Index entries: " . count($localIndex) . "\n";
echo "  Images on disk: " . count(glob($skinsDir . '/*.png')) . "\n";
