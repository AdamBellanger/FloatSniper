<?php
/**
 * Rebuild index.json to map ALL conditions (FN/MW/FT/WW/BS) and prefixes (StatTrak/Souvenir/★)
 * to the base skin image file. This way a single FN image serves all conditions.
 */

$skinsDir = __DIR__ . '/../assets/skins';
$indexFile = $skinsDir . '/index.json';
$skinNamesFile = __DIR__ . '/../cache/skin_names.json';

$oldIndex = file_exists($indexFile) ? json_decode(file_get_contents($indexFile), true) : [];
$allNames = file_exists($skinNamesFile) ? json_decode(file_get_contents($skinNamesFile), true) : [];

// Get all PNG files on disk
$files = glob($skinsDir . '/*.png');
echo "Found " . count($files) . " PNG files on disk\n";

// Build a lookup: base_name => filename
// Base name = skin name without condition, without StatTrak/Souvenir prefix, without ★
$baseToFile = [];
foreach ($files as $filePath) {
    $filename = basename($filePath);
    // Reverse engineer: filename is the safe version of the base name
    $baseToFile[$filename] = $filename;
}

// Also try to match by converting each known skin name to a filename
$conditions = ['Factory New', 'Minimal Wear', 'Field-Tested', 'Well-Worn', 'Battle-Scarred'];
$prefixes = ['', 'StatTrak™ ', 'Souvenir ', '★ ', '★ StatTrak™ '];

function toFilename(string $name): string {
    $safe = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $name);
    $safe = preg_replace('/_+/', '_', $safe);
    return trim($safe, '_') . '.png';
}

function stripAll(string $name): string {
    $base = preg_replace('/^(★ StatTrak™ |★ |StatTrak™ |Souvenir )/', '', $name);
    $base = preg_replace('/ \((Factory New|Minimal Wear|Field-Tested|Well-Worn|Battle-Scarred)\)$/', '', $base);
    return $base;
}

$newIndex = $oldIndex; // Start with existing index

// For each skin name, find its image file
$mapped = 0;
$skinBases = [];

// First, build a set of all base names from the skin names cache
foreach ($allNames as $name) {
    $base = stripAll($name);
    if (!isset($skinBases[$base])) {
        $skinBases[$base] = true;
    }
}

echo "Unique base skin names: " . count($skinBases) . "\n";

// For each base name, check if we have an image on disk
foreach (array_keys($skinBases) as $base) {
    // Try different filename patterns
    $possibleFiles = [
        toFilename($base),
        toFilename($base . ' (Factory New)'),
    ];

    $foundFile = null;
    foreach ($possibleFiles as $f) {
        if (file_exists($skinsDir . '/' . $f)) {
            $foundFile = $f;
            break;
        }
    }

    if (!$foundFile) continue;

    // Map all variants to this file
    foreach ($prefixes as $prefix) {
        $fullBase = $prefix . $base;
        $newIndex[$fullBase] = $foundFile;
        foreach ($conditions as $cond) {
            $fullName = $fullBase . ' (' . $cond . ')';
            $newIndex[$fullName] = $foundFile;
        }
    }
    $mapped++;
}

echo "Mapped $mapped base skins to all condition/prefix variants\n";
echo "Total index entries: " . count($newIndex) . "\n";

// Save
file_put_contents($indexFile, json_encode($newIndex, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo "Index saved to $indexFile\n";
