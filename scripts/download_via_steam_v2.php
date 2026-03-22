<?php
/**
 * Download skin images using Steam Market search API (v2 - improved matching).
 * Uses full market_hash_name (with wear) for much better search accuracy.
 * No API key needed.
 *
 * Usage: php scripts/download_via_steam_v2.php
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('CLI only');
}

require_once __DIR__ . '/../config/app.php';

$skinsDir = __DIR__ . '/../assets/skins';
if (!is_dir($skinsDir)) mkdir($skinsDir, 0755, true);

$cacheFile = __DIR__ . '/../cache/skin_icons.json';
$indexFile = $skinsDir . '/index.json';
$steamCdn = 'https://community.akamai.steamstatic.com/economy/image/';

// Load caches
$iconCache = file_exists($cacheFile) ? (json_decode(file_get_contents($cacheFile), true) ?: []) : [];
$localIndex = file_exists($indexFile) ? (json_decode(file_get_contents($indexFile), true) ?: []) : [];

// Load skin names
$allNames = json_decode(file_get_contents(__DIR__ . '/../cache/skin_names.json'), true);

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

/**
 * Get icon_url from Steam Market search API using FULL market hash name.
 * Searching "AK-47 | Redline (Field-Tested)" is much more accurate than just "AK-47 | Redline".
 */
function fetchSteamSearchIcon(string $fullName): ?string {
    $url = 'https://steamcommunity.com/market/search/render/?query=' . urlencode($fullName) . '&start=0&count=1&search_descriptions=0&sort_column=default&sort_dir=desc&appid=730&norender=1';

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
    ]);
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 429) return 'RATE_LIMITED';
    if ($code !== 200 || !$response) return null;

    $data = json_decode($response, true);
    if (!$data || !isset($data['results'][0])) return null;

    $result = $data['results'][0];
    $iconUrl = $result['asset_description']['icon_url'] ?? null;

    // Verify result matches (strip wear from both to compare base design)
    $resultName = $result['hash_name'] ?? '';
    $resultBase = preg_replace('/\s*\((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)\s*$/', '', $resultName);
    $searchBase = preg_replace('/\s*\((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)\s*$/', '', $fullName);

    if ($resultBase !== $searchBase) {
        return null;
    }

    return $iconUrl;
}

echo "[" . date('H:i:s') . "] Found " . count($designs) . " unique designs.\n";
echo "  Existing images: " . count(glob($skinsDir . '/*.png')) . "\n";
echo "  Icon cache: " . count($iconCache) . " entries\n\n";

$downloaded = 0;
$skipped = 0;
$failed = 0;
$fromCache = 0;
$apiCalls = 0;
$iconCacheUpdated = false;
$rateLimitCount = 0;
$attempted = 0;

foreach ($designs as $baseName => $variants) {
    $filename = skinFilename($baseName);
    $destPath = $skinsDir . '/' . $filename;

    // Skip if already downloaded
    if (file_exists($destPath) && filesize($destPath) > 500) {
        $skipped++;
        foreach ($variants as $v) $localIndex[$v] = $filename;
        continue;
    }

    // Check icon cache first
    $iconUrl = null;
    foreach ($variants as $v) {
        if (isset($iconCache[$v])) {
            $iconUrl = $iconCache[$v];
            break;
        }
    }

    if ($iconUrl) {
        $cdnUrl = $steamCdn . $iconUrl . '/256x256';
        echo sprintf("[%d] %s [cache]... ", $downloaded + $failed + 1, $baseName);
        if (downloadImage($cdnUrl, $destPath)) {
            echo "OK (" . round(filesize($destPath) / 1024) . " KB)\n";
            $downloaded++;
            $fromCache++;
            foreach ($variants as $v) $localIndex[$v] = $filename;
            usleep(100000);
            continue;
        }
        echo "CDN FAILED, trying search...\n";
    }

    // Pick best variant to search: prefer FN > MW > FT (most likely to have listings)
    $lookupName = $variants[0]; // fallback
    foreach (['Factory New', 'Minimal Wear', 'Field-Tested', 'Well-Worn', 'Battle-Scarred'] as $wear) {
        foreach ($variants as $v) {
            if (str_contains($v, $wear)) {
                $lookupName = $v;
                break 2;
            }
        }
    }

    $attempted++;
    echo sprintf("[%d] %s [steam: %s]... ", $downloaded + $failed + 1, $baseName, $lookupName);
    $apiCalls++;

    $iconUrl = fetchSteamSearchIcon($lookupName);

    if ($iconUrl === 'RATE_LIMITED') {
        $rateLimitCount++;
        echo "RATE LIMITED (#{$rateLimitCount}). Waiting 60s...\n";
        sleep(60);
        $iconUrl = fetchSteamSearchIcon($lookupName);
        if ($iconUrl === 'RATE_LIMITED') {
            echo "  Still limited. Waiting 120s...\n";
            sleep(120);
            $iconUrl = fetchSteamSearchIcon($lookupName);
        }
        if ($iconUrl === 'RATE_LIMITED') {
            echo "  Still limited. Skipping.\n";
            $failed++;
            continue;
        }
    }

    // If first variant failed, try other wear conditions
    if (!$iconUrl && count($variants) > 1) {
        foreach ($variants as $v) {
            if ($v === $lookupName) continue;
            usleep(3500000);
            $apiCalls++;
            $iconUrl = fetchSteamSearchIcon($v);
            if ($iconUrl === 'RATE_LIMITED') {
                sleep(60);
                break;
            }
            if ($iconUrl) {
                echo "(found via " . $v . ") ";
                break;
            }
        }
    }

    if (!$iconUrl) {
        echo "NO MATCH\n";
        $failed++;
        sleep(3);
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

    // 3.5s delay between Steam search API calls
    usleep(3500000);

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
echo "  API calls: $apiCalls\n";
echo "  Rate limits hit: $rateLimitCount\n";
echo "  Index entries: " . count($localIndex) . "\n";
echo "  Images on disk: " . count(glob($skinsDir . '/*.png')) . "\n";
