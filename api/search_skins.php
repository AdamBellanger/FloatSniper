<?php
/**
 * Endpoint d'autocomplétion de noms de skins CS2
 * GET /api/search_skins.php?q=redline
 * Retourne un JSON avec les noms de skins correspondants
 */

require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

// Rate limit: 30 requests per 60 seconds per IP
if (!checkRateLimit('search_skins', 30, 60)) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many requests']);
    exit;
}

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

// Si le cache est vide ou expiré, régénérer via le script CLI (PHP_BINARY = xampp php)
if (empty($skinNames)) {
    $scriptPath = __DIR__ . '/../scripts/refresh_skin_cache.php';
    if (file_exists($scriptPath)) {
        // Sur Windows avec XAMPP, PHP_BINARY pointe vers le bon exécutable
        $phpBin = PHP_BINARY ?: 'C:/xampp/php/php.exe';
        $phpBin = str_replace('/', DIRECTORY_SEPARATOR, $phpBin);
        $scriptPath = str_replace('/', DIRECTORY_SEPARATOR, $scriptPath);
        exec('"' . $phpBin . '" "' . $scriptPath . '" 2>&1', $output, $exitCode);
        if (file_exists($cacheFile)) {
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
// Résultats triés par pertinence : armes/couteaux/gants en priorité
$queryWords = preg_split('/\s+/', mb_strtolower($query));
$category = $_GET['cat'] ?? '';

// Catégories de priorité
$priorityHigh = [];   // Armes, couteaux, gants (avec condition wear)
$priorityMed = [];    // Agents, stickers avec condition
$priorityLow = [];    // Graffiti, stickers, cases, keys, patches, etc.

foreach ($skinNames as $name) {
    $nameLower = mb_strtolower($name);
    $match = true;
    foreach ($queryWords as $word) {
        if (mb_strpos($nameLower, $word) === false) {
            $match = false;
            break;
        }
    }
    if (!$match) continue;

    // Filtrage par catégorie si demandé
    if ($category !== '') {
        $skip = true;
        $hasCond = preg_match('/\((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)/', $name);
        switch ($category) {
            case 'weapons':
                $skip = !$hasCond
                    || str_starts_with($name, 'Sealed Graffiti')
                    || str_starts_with($name, 'Sticker')
                    || str_starts_with($name, '★');
                break;
            case 'knives':
                $skip = !str_starts_with($name, '★') || str_contains($name, 'Gloves') || str_contains($name, 'Hand Wraps');
                break;
            case 'gloves':
                $skip = !(str_contains($name, 'Gloves') || str_contains($name, 'Hand Wraps'));
                break;
            case 'stickers':
                $skip = !str_starts_with($name, 'Sticker');
                break;
            case 'graffiti':
                $skip = !str_starts_with($name, 'Sealed Graffiti');
                break;
            case 'agents':
                // Agents have "Name | Faction" format but NO wear condition
                $skip = !str_contains($name, ' | ')
                    || $hasCond
                    || str_starts_with($name, 'Sticker')
                    || str_starts_with($name, 'Sealed Graffiti')
                    || str_starts_with($name, 'Patch')
                    || str_starts_with($name, 'Music Kit')
                    || str_starts_with($name, 'Charm')
                    || str_starts_with($name, '★');
                break;
            case 'containers':
                $skip = !(preg_match('/ Case$/', $name) || str_ends_with($name, ' Key')
                    || str_starts_with($name, 'Sticker Capsule') || str_contains($name, 'Souvenir Package')
                    || str_starts_with($name, 'Sealed Dead Hand') || str_starts_with($name, 'Autograph Capsule'));
                break;
            case 'keychains':
                $skip = !str_starts_with($name, 'Charm');
                break;
            case 'patches':
                $skip = !str_starts_with($name, 'Patch');
                break;
            case 'collectibles':
                $skip = !(str_contains($name, 'Collectible Pin') || str_contains($name, 'Medal')
                    || str_contains($name, 'Trophy') || str_contains($name, 'Pass'));
                break;
            case 'music':
                $skip = !str_starts_with($name, 'Music Kit');
                break;
        }
        if ($skip) continue;
    }

    // Classer par priorité
    $hasCondition = preg_match('/\((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)/', $name);
    $isGraffiti = str_starts_with($name, 'Sealed Graffiti');
    $isSticker = str_starts_with($name, 'Sticker');
    $isPatch = str_starts_with($name, 'Patch');
    $isMusicKit = str_starts_with($name, 'Music Kit');
    $isCase = preg_match('/ Case$/', $name) || str_contains($name, ' Key');

    if ($hasCondition && !$isGraffiti && !$isSticker) {
        $priorityHigh[] = $name;
    } elseif ($isSticker || $isGraffiti || $isPatch || $isMusicKit) {
        $priorityLow[] = $name;
    } else {
        $priorityMed[] = $name;
    }
}

// Assembler les résultats par priorité, max 25
$results = array_slice(array_merge($priorityHigh, $priorityMed, $priorityLow), 0, 25);

echo json_encode($results, JSON_UNESCAPED_UNICODE);
