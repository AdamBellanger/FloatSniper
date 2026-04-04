<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/SkinImageHelper.php';

$db = getDB();
$userId = $_SESSION['user_id'];

// Marquer tout comme lu
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all_read') {
    $stmt = $db->prepare("UPDATE alerts SET is_read = 1 WHERE user_id = :uid");
    $stmt->execute([':uid' => $userId]);
    header('Location: ' . APP_URL . '/views/alerts.php');
    exit;
}

// Marquer une alerte comme lue
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_read') {
    $alertId = (int)($_POST['alert_id'] ?? 0);
    $stmt = $db->prepare("UPDATE alerts SET is_read = 1 WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $alertId, ':uid' => $userId]);
    header('Location: ' . APP_URL . '/views/alerts.php');
    exit;
}

// Filtre
$filter = $_GET['filter'] ?? '';

// Stats
$stmtUnread = $db->prepare("SELECT COUNT(*) FROM alerts WHERE user_id = :uid AND is_read = 0");
$stmtUnread->execute([':uid' => $userId]);
$unreadCount = (int)$stmtUnread->fetchColumn();

$stmtDeals = $db->prepare("SELECT COUNT(*) FROM alerts WHERE user_id = :uid AND alert_type = 'deal'");
$stmtDeals->execute([':uid' => $userId]);
$dealAlerts = (int)$stmtDeals->fetchColumn();

$stmtTarget = $db->prepare("SELECT COUNT(*) FROM alerts WHERE user_id = :uid AND alert_type IN ('price_target', 'price_drop')");
$stmtTarget->execute([':uid' => $userId]);
$targetAlerts = (int)$stmtTarget->fetchColumn();

// Liste des alertes
$sql = "SELECT id, deal_id, market_hash_name, alert_type, message, is_read, created_at FROM alerts WHERE user_id = :uid";
$params = [':uid' => $userId];

if ($filter === 'unread') {
    $sql .= " AND is_read = 0";
} elseif ($filter === 'deal') {
    $sql .= " AND alert_type = 'deal'";
} elseif ($filter === 'target') {
    $sql .= " AND alert_type IN ('price_target', 'price_drop')";
}

$sql .= " ORDER BY created_at DESC LIMIT 50";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$alerts = $stmt->fetchAll();

$pageTitle = __('nav_alerts');
$pageSubtitle = __('alerts_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Résumé alertes -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-accent/10 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white"><?= $unreadCount ?></p>
                <p class="text-xs text-gray-400 dark:text-gray-500"><?= __('unread') ?></p>
            </div>
        </div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-success/10 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white"><?= $dealAlerts ?></p>
                <p class="text-xs text-gray-400 dark:text-gray-500"><?= __('deals_detected') ?></p>
            </div>
        </div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-warning/10 rounded-lg flex items-center justify-center">
                <svg class="w-5 h-5 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 dark:text-white"><?= $targetAlerts ?></p>
                <p class="text-xs text-gray-400 dark:text-gray-500"><?= __('target_reached') ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Filtres -->
<div data-animate class="flex items-center gap-3 mb-6">
    <a href="?" class="px-4 py-2 <?= !$filter ? 'bg-accent text-white' : 'bg-light-700 dark:bg-dark-600 text-gray-500 dark:text-gray-400 hover:bg-light-600 dark:hover:bg-dark-500' ?> text-xs font-medium rounded-lg transition-colors"><?= __('all_alerts') ?></a>
    <a href="?filter=unread" class="px-4 py-2 <?= $filter === 'unread' ? 'bg-accent text-white' : 'bg-light-700 dark:bg-dark-600 text-gray-500 dark:text-gray-400 hover:bg-light-600 dark:hover:bg-dark-500' ?> text-xs font-medium rounded-lg transition-colors"><?= __('unread_alerts') ?></a>
    <a href="?filter=deal" class="px-4 py-2 <?= $filter === 'deal' ? 'bg-accent text-white' : 'bg-light-700 dark:bg-dark-600 text-gray-500 dark:text-gray-400 hover:bg-light-600 dark:hover:bg-dark-500' ?> text-xs font-medium rounded-lg transition-colors"><?= __('deals_alerts') ?></a>
    <a href="?filter=target" class="px-4 py-2 <?= $filter === 'target' ? 'bg-accent text-white' : 'bg-light-700 dark:bg-dark-600 text-gray-500 dark:text-gray-400 hover:bg-light-600 dark:hover:bg-dark-500' ?> text-xs font-medium rounded-lg transition-colors"><?= __('target_alerts') ?></a>
    <div class="ml-auto">
        <?php if ($unreadCount > 0): ?>
        <form method="POST" class="inline">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="px-4 py-2 text-xs text-gray-400 hover:text-accent transition-colors"><?= __('mark_all_read') ?></button>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Liste des alertes -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
    <?php if (empty($alerts)): ?>
    <div class="flex flex-col items-center justify-center py-16 text-center">
        <div class="w-16 h-16 bg-light-600 dark:bg-dark-600 rounded-2xl flex items-center justify-center mb-4">
            <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
        </div>
        <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1"><?= __('no_alerts') ?></h3>
        <p class="text-xs text-gray-400 dark:text-gray-600 max-w-sm"><?= __('no_alerts_desc') ?></p>
    </div>
    <?php else: ?>
    <?php foreach ($alerts as $alert):
        $diff = time() - strtotime($alert['created_at']);
        if ($diff < 60) $timeAgo = $diff . 's';
        elseif ($diff < 3600) $timeAgo = floor($diff / 60) . ' min';
        elseif ($diff < 86400) $timeAgo = floor($diff / 3600) . 'h';
        else $timeAgo = floor($diff / 86400) . 'j';

        $isUnread = !$alert['is_read'];
        $isDeal = ($alert['alert_type'] === 'deal');
    ?>
    <div class="p-4 border-b border-light-500/20 dark:border-dark-500/20 hover:bg-light-700/30 dark:hover:bg-dark-600/20 transition-colors <?= $isUnread ? 'bg-accent/5' : '' ?>">
        <div class="flex items-start gap-4">
            <?= SkinImageHelper::img($alert['market_hash_name'], '128x128', 'w-10 h-10 rounded-lg object-contain flex-shrink-0 mt-0.5') ?>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-medium text-gray-800 dark:text-gray-200">
                        <?= $isDeal ? __('deal_detected') : __('target_price_reached') ?>
                    </h3>
                    <?php if ($isUnread): ?>
                        <span class="w-2 h-2 rounded-full bg-accent"></span>
                    <?php endif; ?>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1"><?= htmlspecialchars($alert['message']) ?></p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1.5"><?= $timeAgo ?></p>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                <?php
                $marketplaceUrls = [
                    'csfloat'   => 'https://csfloat.com/search?market_hash_name=' . rawurlencode($alert['market_hash_name']),
                    'skinport'  => 'https://skinport.com/market?search=' . rawurlencode($alert['market_hash_name']),
                    'dmarket'   => 'https://dmarket.com/ingame-items/item-list/csgo-skins?title=' . rawurlencode($alert['market_hash_name']),
                    'waxpeer'   => 'https://waxpeer.com/csgo?search=' . rawurlencode($alert['market_hash_name']),
                    'steam'     => 'https://steamcommunity.com/market/listings/730/' . rawurlencode($alert['market_hash_name']),
                    'skinbaron' => 'https://skinbaron.de/en/csgo?str=' . rawurlencode($alert['market_hash_name']),
                    'bitskins'  => 'https://bitskins.com/market/cs2?search=' . rawurlencode($alert['market_hash_name']),
                ];
                $marketplace = $alert['marketplace'];
                // Fallback : extraire le marketplace depuis le message pour les anciennes alertes
                if (!$marketplace && preg_match('/sur (\w+)$/i', $alert['message'], $m)) {
                    $marketplace = strtolower($m[1]);
                }
                $marketplace = $marketplace ?: 'csfloat';
                $viewUrl = $marketplaceUrls[$marketplace] ?? $marketplaceUrls['csfloat'];
                $marketplaceName = ucfirst($marketplace === 'csfloat' ? 'CSFloat' : $marketplace);
                ?>
                <?php if ($alert['market_hash_name']): ?>
                <a href="<?= $viewUrl ?>" target="_blank"
                   class="p-1.5 rounded-lg hover:bg-light-600 dark:hover:bg-dark-500 transition-colors text-gray-400 hover:text-accent"
                   title="<?= getLang() === 'fr' ? 'Voir sur ' . $marketplaceName : 'View on ' . $marketplaceName ?>">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                </a>
                <?php endif; ?>
                <?php if ($isUnread): ?>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="mark_read">
                    <input type="hidden" name="alert_id" value="<?= $alert['id'] ?>">
                    <button type="submit" class="p-1.5 rounded-lg hover:bg-light-600 dark:hover:bg-dark-500 transition-colors text-gray-400 hover:text-accent" title="<?= __('mark_read') ?>">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
