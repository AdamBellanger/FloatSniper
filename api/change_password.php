<?php
/**
 * Change password API
 * POST /api/change_password.php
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

$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
    echo json_encode(['error' => 'all_fields_required']);
    exit;
}

if (strlen($newPassword) < 8) {
    echo json_encode(['error' => 'password_min']);
    exit;
}

if ($newPassword !== $confirmPassword) {
    echo json_encode(['error' => 'password_mismatch']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT password_hash FROM users WHERE id = :id");
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
    echo json_encode(['error' => 'wrong_current_password']);
    exit;
}

$newHash = password_hash($newPassword, PASSWORD_BCRYPT);
$stmt = $db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
$stmt->execute([':hash' => $newHash, ':id' => $userId]);

echo json_encode(['success' => true]);
