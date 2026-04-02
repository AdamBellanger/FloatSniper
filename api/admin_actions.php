<?php
require_once __DIR__ . '/../config/app.php';

// Require authentication
requireAuth();

// Require admin
$currentUser = currentUser();
if (empty($currentUser['is_admin'])) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Forbidden']);
    exit;
}

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Verify CSRF
verifyCsrf();

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'change_plan':
        $userId = (int)($_POST['user_id'] ?? 0);
        $plan = $_POST['plan'] ?? '';

        if ($userId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
            exit;
        }

        if (!in_array($plan, ['free', 'pro', 'premium'], true)) {
            echo json_encode(['success' => false, 'error' => 'Invalid plan. Must be free, pro, or premium.']);
            exit;
        }

        $db = getDB();

        // Verify user exists
        $stmt = $db->prepare("SELECT id, username FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $targetUser = $stmt->fetch();

        if (!$targetUser) {
            echo json_encode(['success' => false, 'error' => 'User not found']);
            exit;
        }

        // Get old plan for audit
        $stmt = $db->prepare("SELECT plan FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $oldPlan = $stmt->fetchColumn();

        // Update plan
        $stmt = $db->prepare("UPDATE users SET plan = :plan WHERE id = :id");
        $stmt->execute([':plan' => $plan, ':id' => $userId]);

        // Audit log
        $stmt = $db->prepare("INSERT INTO admin_audit_log (admin_user_id, action, target_user_id, details) VALUES (:admin, :action, :target, :details)");
        $stmt->execute([
            ':admin' => $currentUser['id'],
            ':action' => 'change_plan',
            ':target' => $userId,
            ':details' => "Plan changed from '{$oldPlan}' to '{$plan}' for {$targetUser['username']}",
        ]);

        echo json_encode([
            'success' => true,
            'message' => "Plan updated to '{$plan}' for user #{$userId} ({$targetUser['username']})"
        ]);
        break;

    case 'delete_user':
        $userId = (int)($_POST['user_id'] ?? 0);

        if ($userId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
            exit;
        }

        // Prevent self-deletion
        if ($userId === (int)$currentUser['id']) {
            echo json_encode(['success' => false, 'error' => 'Cannot delete your own account']);
            exit;
        }

        $db = getDB();
        $stmt = $db->prepare("SELECT id, username FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $targetUser = $stmt->fetch();

        if (!$targetUser) {
            echo json_encode(['success' => false, 'error' => 'User not found']);
            exit;
        }

        // Delete user and related data
        foreach (['tracked_items', 'alerts', 'user_settings', 'user_inventory', 'portfolio_snapshots', 'user_deal_history'] as $table) {
            $db->prepare("DELETE FROM {$table} WHERE user_id = :id")->execute([':id' => $userId]);
        }
        $db->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $userId]);

        // Audit log
        $stmt = $db->prepare("INSERT INTO admin_audit_log (admin_user_id, action, target_user_id, details) VALUES (:admin, :action, :target, :details)");
        $stmt->execute([
            ':admin' => $currentUser['id'],
            ':action' => 'delete_user',
            ':target' => $userId,
            ':details' => "User #{$userId} ({$targetUser['username']}) deleted",
        ]);

        echo json_encode(['success' => true, 'message' => "User #{$userId} deleted"]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
        break;
}
