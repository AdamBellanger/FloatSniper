<?php
/**
 * Download skin images from icon cache ONLY (no CSFloat API calls).
 * Uses skin_icons.json cache to download directly from Steam CDN.
 * Much faster than download_all_skins.php since no API rate limits.
 *
 * Usage: php scripts/download_cached_skins.php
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

// Load icon cache
$iconCache = file_exists($cacheFile) ? (json_decode(file_get_contents($cacheFile), true) ?: []) : [];
echo "[" . date('H:i:s') . "] Icon cache: " . count($iconCache) . " entries\n";

// Load existing index
$localIndex = file_exists($indexFile) ? (json_decode(file_get_contents($indexFile), true) ?: []) : [];

// Load skin names for grouping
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

$downloaded = 0;
$skipped = 0;
$failed = 0;
$noCache = 0;

echo "[" . date('H:i:s') . "] Found " . count($designs) . " unique designs.\n";
echo "  Existing images: " . count(glob($skinsDir . '/*.png')) . "\n\n";

foreach ($designs as $baseName => $variants) {
    $filename = skinFilename($baseName);
    $destPath = $skinsDir . '/' . $filename;

    // Skip if already downloaded
    if (file_exists($destPath) && filesize($destPath) > 500) {
        $skipped++;
        foreach ($variants as $v) $localIndex[$v] = $filename;
        continue;
    }

    // Find icon URL from cache
    $iconUrl = null;
    foreach ($variants as $v) {
        if (isset($iconCache[$v])) {
            $iconUrl = $iconCache[$v];
            break;
        }
    }

    if (!$iconUrl) {
        $noCache++;
        continue;
    }

    // Download from Steam CDN
    $cdnUrl = $steamCdn . $iconUrl . '/256x256';
    echo sprintf("[%d] %s... ", $downloaded + $failed + 1, $baseName);

    if (downloadImage($cdnUrl, $destPath)) {
        echo "OK (" . round(filesize($destPath) / 1024) . " KB)\n";
        $downloaded++;
        foreach ($variants as $v) $localIndex[$v] = $filename;
    } else {
        echo "FAILED\n";
        $failed++;
    }

    usleep(150000); // 150ms between CDN downloads (no rate limit concern)

    // Checkpoint every 100
    if ($downloaded % 100 === 0 && $downloaded > 0) {
        file_put_contents($indexFile, json_encode($localIndex, JSON_UNESCAPED_SLASHES));
        echo "  [checkpoint] $downloaded downloads saved.\n";
    }
}

// Final save
file_put_contents($indexFile, json_encode($localIndex, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));

echo "\n[" . date('H:i:s') . "] Complete!\n";
echo "  Downloaded: $downloaded\n";
echo "  Skipped (already had): $skipped\n";
echo "  Failed: $failed\n";
echo "  No cache (need API): $noCache\n";
echo "  Index entries: " . count($localIndex) . "\n";
echo "  Images on disk: " . count(glob($skinsDir . '/*.png')) . "\n";
