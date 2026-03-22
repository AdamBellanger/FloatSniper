<?php
/**
 * Upload avatar API
 * POST /api/upload_avatar.php
 */
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

verifyCsrf();

if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['avatar'];
$maxSize = 2 * 1024 * 1024; // 2MB

if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['error' => 'File too large (max 2MB)']);
    exit;
}

// Validate image type
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);

if (!in_array($mimeType, $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid file type. Allowed: JPG, PNG, WebP, GIF']);
    exit;
}

// Generate unique filename
$ext = match ($mimeType) {
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
    default => 'jpg',
};

$userId = $_SESSION['user_id'];
$filename = 'avatar_' . $userId . '_' . time() . '.' . $ext;
$uploadDir = __DIR__ . '/../public/uploads/avatars/';

// Create directory if it doesn't exist
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$uploadPath = $uploadDir . $filename;

// Delete old avatar if exists
$db = getDB();
$stmt = $db->prepare("SELECT avatar FROM users WHERE id = :id");
$stmt->execute([':id' => $userId]);
$oldAvatar = $stmt->fetchColumn();

if ($oldAvatar) {
    $oldPath = $uploadDir . $oldAvatar;
    if (file_exists($oldPath)) {
        unlink($oldPath);
    }
}

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save file']);
    exit;
}

// Update database
$stmt = $db->prepare("UPDATE users SET avatar = :avatar WHERE id = :id");
$stmt->execute([':avatar' => $filename, ':id' => $userId]);

// Clear cached user
$_SESSION['avatar_updated'] = true;

echo json_encode([
    'success' => true,
    'avatar' => $filename,
    'url' => '/FloatSniper/public/uploads/avatars/' . $filename,
]);
