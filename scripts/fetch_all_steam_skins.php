<?php
/**
 * Fetch ALL CS2 skin names from Steam Market API
 * Steam Market has every item that exists, not just those with active listings
 * Paginates through all results (100 per page)
 */
set_time_limit(0);

$cacheFile = __DIR__ . '/../cache/skin_names.json';
$allNames = [];
$start = 0;
$count = 100;
$page = 0;

echo "Fetching all CS2 items from Steam Market...\n";

while (true) {
    $page++;
    $url = "https://steamcommunity.com/market/search/render/?query=&start=$start&count=$count&appid=730&norender=1&sort_column=name&sort_dir=asc";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 429) {
        echo "  Rate limited at page $page (start=$start) - waiting 60s...\n";
        sleep(60);
        continue; // Retry same page
    }

    if ($httpCode !== 200 || !$response) {
        echo "  HTTP $httpCode at page $page - stopping.\n";
        break;
    }

    $data = json_decode($response, true);
    if (!$data || empty($data['results'])) {
        echo "  No more results at page $page (start=$start)\n";
        break;
    }

    $totalCount = $data['total_count'] ?? 0;
    $resultCount = count($data['results']);

    foreach ($data['results'] as $item) {
        $name = $item['hash_name'] ?? $item['name'] ?? '';
        if ($name !== '') {
            $allNames[$name] = true;
        }
    }

    echo "  Page $page: got $resultCount items (start=$start, total=$totalCount, unique=" . count($allNames) . ")\n";

    $start += $count;

    if ($start >= $totalCount) {
        echo "  Reached end ($start >= $totalCount)\n";
        break;
    }

    // Rate limiting: Steam allows ~20 requests/min for this endpoint
    sleep(3);
}

// Merge with existing cache (keep anything we already had)
$existing = [];
if (file_exists($cacheFile)) {
    $existing = json_decode(file_get_contents($cacheFile), true) ?? [];
    foreach ($existing as $name) {
        $allNames[$name] = true;
    }
}

$finalNames = array_keys($allNames);
sort($finalNames);

file_put_contents($cacheFile, json_encode($finalNames, JSON_UNESCAPED_UNICODE));

echo "\n=== DONE ===\n";
echo "Previously in cache: " . count($existing) . "\n";
echo "Total unique names: " . count($finalNames) . "\n";
