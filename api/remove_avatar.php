<?php
/**
 * Remove avatar API
 * POST /api/remove_avatar.php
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

$db = getDB();
$userId = $_SESSION['user_id'];

// Get current avatar
$stmt = $db->prepare("SELECT avatar FROM users WHERE id = :id");
$stmt->execute([':id' => $userId]);
$avatar = $stmt->fetchColumn();

// Delete file
if ($avatar) {
    $path = __DIR__ . '/../public/uploads/avatars/' . $avatar;
    if (file_exists($path)) {
        unlink($path);
    }
}

// Clear in database
$stmt = $db->prepare("UPDATE users SET avatar = NULL WHERE id = :id");
$stmt->execute([':id' => $userId]);

echo json_encode(['success' => true]);
