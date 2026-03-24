<?php
/**
 * Fetch missing knife/glove skins from Steam Market
 * Searches by knife type + finish name to find items not in cache
 */
set_time_limit(0);

$cacheFile = __DIR__ . '/../cache/skin_names.json';
$existing = json_decode(file_get_contents($cacheFile), true);
$existingMap = array_flip($existing);

// All knife types
$knifeTypes = [
    'Karambit', 'M9 Bayonet', 'Bayonet', 'Butterfly Knife', 'Flip Knife',
    'Gut Knife', 'Huntsman Knife', 'Falchion Knife', 'Shadow Daggers',
    'Bowie Knife', 'Navaja Knife', 'Stiletto Knife', 'Talon Knife',
    'Ursus Knife', 'Classic Knife', 'Paracord Knife', 'Survival Knife',
    'Nomad Knife', 'Skeleton Knife', 'Kukri Knife'
];

// All known knife finishes
$knifeFinishes = [
    'Autotronic', 'Black Laminate', 'Blue Steel', 'Boreal Forest', 'Bright Water',
    'Case Hardened', 'Crimson Web', 'Damascus Steel', 'Doppler', 'Fade',
    'Forest DDPAT', 'Freehand', 'Gamma Doppler', 'Lore', 'Marble Fade',
    'Night', 'Night Stripe', 'Rust Coat', 'Safari Mesh', 'Scorched',
    'Slaughter', 'Stained', 'Tiger Tooth', 'Ultraviolet', 'Urban Masked',
    'Vanilla', 'Rust Coat', 'Doppler Phase 1', 'Doppler Phase 2',
    'Doppler Phase 3', 'Doppler Phase 4', 'Doppler Ruby', 'Doppler Sapphire',
    'Doppler Black Pearl', 'Gamma Doppler Phase 1', 'Gamma Doppler Phase 2',
    'Gamma Doppler Phase 3', 'Gamma Doppler Phase 4', 'Gamma Doppler Emerald',
];

$conditions = ['Factory New', 'Minimal Wear', 'Field-Tested', 'Well-Worn', 'Battle-Scarred'];

// Build list of missing knife entries
$missing = [];
foreach ($knifeTypes as $knife) {
    foreach ($knifeFinishes as $finish) {
        foreach ($conditions as $cond) {
            $name = "★ $knife | $finish ($cond)";
            if (!isset($existingMap[$name])) {
                $missing[$name] = true;
            }
        }
    }
    // Also check Vanilla (no finish name, no condition)
    $vanilla = "★ $knife";
    if (!isset($existingMap[$vanilla])) {
        $missing[$vanilla] = true;
    }
}

echo "Missing knife entries to check: " . count($missing) . "\n";

// Now search Steam Market for each knife type to find what actually exists
$newNames = [];
$totalSearches = count($knifeTypes);

foreach ($knifeTypes as $i => $knife) {
    echo "[" . ($i + 1) . "/$totalSearches] Searching: $knife ... ";

    $start = 0;
    $knifeResults = 0;
    $maxPages = 50; // Safety limit
    $page = 0;

    while ($page < $maxPages) {
        $url = "https://steamcommunity.com/market/search/render/?query=" . urlencode("★ $knife")
            . "&start=$start&count=100&appid=730&norender=1&sort_column=name&sort_dir=asc";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $r = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 429) {
            echo "RATE LIMITED - waiting 60s\n";
            sleep(60);
            continue;
        }

        if ($code !== 200 || !$r) {
            echo "HTTP $code\n";
            break;
        }

        $data = json_decode($r, true);
        $results = $data['results'] ?? [];
        $total = $data['total_count'] ?? 0;

        foreach ($results as $item) {
            $name = $item['hash_name'] ?? $item['name'] ?? '';
            if ($name !== '' && !isset($existingMap[$name])) {
                $newNames[$name] = true;
                $knifeResults++;
            }
        }

        $start += 10; // Steam returns max 10 per page
        $page++;

        if ($start >= $total || count($results) === 0) break;

        usleep(500000); // 0.5s between pages of same knife
    }

    echo "$knifeResults new entries (total=$total)\n";
    sleep(2); // 2s between different knife types
}

// Also search for glove types
$gloveTypes = ['Sport Gloves', 'Specialist Gloves', 'Driver Gloves', 'Hand Wraps', 'Moto Gloves', 'Hydra Gloves', 'Broken Fang Gloves', 'Bloodhound Gloves'];
echo "\nSearching gloves...\n";

foreach ($gloveTypes as $i => $glove) {
    echo "[" . ($i + 1) . "/" . count($gloveTypes) . "] Searching: $glove ... ";

    $start = 0;
    $gloveResults = 0;
    $page = 0;

    while ($page < 30) {
        $url = "https://steamcommunity.com/market/search/render/?query=" . urlencode("★ $glove")
            . "&start=$start&count=100&appid=730&norender=1&sort_column=name&sort_dir=asc";

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $r = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 429) { sleep(60); continue; }
        if ($code !== 200 || !$r) break;

        $data = json_decode($r, true);
        $results = $data['results'] ?? [];
        $total = $data['total_count'] ?? 0;

        foreach ($results as $item) {
            $name = $item['hash_name'] ?? $item['name'] ?? '';
            if ($name !== '' && !isset($existingMap[$name])) {
                $newNames[$name] = true;
                $gloveResults++;
            }
        }

        $start += 10;
        $page++;
        if ($start >= $total || count($results) === 0) break;
        usleep(500000);
    }

    echo "$gloveResults new entries (total=$total)\n";
    sleep(2);
}

// Merge and save
echo "\n=== MERGING ===\n";
echo "New items found: " . count($newNames) . "\n";

$finalNames = $existing;
foreach (array_keys($newNames) as $name) {
    $finalNames[] = $name;
}
$finalNames = array_unique($finalNames);
sort($finalNames);

file_put_contents($cacheFile, json_encode($finalNames, JSON_UNESCAPED_UNICODE));
echo "Total cache size: " . count($finalNames) . "\n";
echo "Done!\n";
