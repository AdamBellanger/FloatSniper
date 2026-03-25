<?php
/**
 * Returns the image URL for a given skin name
 * GET /api/skin_image.php?name=AK-47 | Redline (Factory New)
 */
require_once __DIR__ . '/../api/SkinImageHelper.php';

header('Content-Type: application/json');
header('Cache-Control: public, max-age=86400');

$name = trim($_GET['name'] ?? '');
if ($name === '') {
    echo json_encode(['url' => null]);
    exit;
}

$url = SkinImageHelper::getImageUrl($name, '96x96');
echo json_encode(['url' => $url]);
