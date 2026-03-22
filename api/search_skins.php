<?php
/**
 * Endpoint d'autocomplétion de noms de skins CS2
 * GET /api/search_skins.php?q=redline
 * Retourne un JSON avec les noms de skins correspondants
 */

require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

$query = trim($_GET['q'] ?? '');
if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

// Charger ou créer le cache de noms de skins
$cacheFile = __DIR__ . '/../cache/skin_names.json';
$cacheDir = dirname($cacheFile);
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}

$skinNames = [];
$cacheMaxAge = 604800; // 7 days

if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheMaxAge) {
    $skinNames = json_decode(file_get_contents($cacheFile), true) ?? [];
}

// Si le cache est vide ou expiré, tenter de rafraîchir
// Skinport exige Brotli — PHP curl ne le supporte pas toujours, on utilise le script CLI en fallback
if (empty($skinNames)) {
    $scriptPath = __DIR__ . '/../scripts/refresh_skin_cache.php';
    if (file_exists($scriptPath)) {
        $phpBin = PHP_BINARY ?: 'php';
        exec('"' . $phpBin . '" "' . $scriptPath . '"', $output, $exitCode);
        if ($exitCode === 0 && file_exists($cacheFile)) {
            $skinNames = json_decode(file_get_contents($cacheFile), true) ?? [];
        }
    }
}

// Si toujours vide (API down), retourner vide
if (empty($skinNames)) {
    echo json_encode([]);
    exit;
}

// Recherche fuzzy : séparer les mots de la requête, chaque mot doit matcher
$queryWords = preg_split('/\s+/', mb_strtolower($query));
$results = [];
$count = 0;

foreach ($skinNames as $name) {
    $nameLower = mb_strtolower($name);
    $match = true;
    foreach ($queryWords as $word) {
        if (mb_strpos($nameLower, $word) === false) {
            $match = false;
            break;
        }
    }
    if ($match) {
        $results[] = $name;
        $count++;
        if ($count >= 15) break;
    }
}

echo json_encode($results, JSON_UNESCAPED_UNICODE);
