<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
$pageTitle = __('deals_history');
$pageSubtitle = __('history_subtitle');
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$userId = $_SESSION['user_id'];

// Stats globales
$stmt = $db->prepare("SELECT COUNT(*) as total_deals, COALESCE(SUM(savings), 0) as total_savings, COALESCE(AVG(savings), 0) as avg_savings FROM user_deal_history WHERE user_id = :uid");
$stmt->execute([':uid' => $userId]);
$stats = $stmt->fetch();

// Historique
$stmt = $db->prepare("SELECT * FROM user_deal_history WHERE user_id = :uid ORDER BY bought_at DESC LIMIT 50");
$stmt->execute([':uid' => $userId]);
$history = $stmt->fetchAll();
?>

<!-- Stats -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('total_sniped_deals') ?></span>
        <div class="text-2xl font-bold text-gray-900 dark:text-white mt-2"><?= $stats['total_deals'] ?></div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('total_savings') ?></span>
        <div class="text-2xl font-bold text-success mt-2"><?= formatSkinPrice($stats['total_savings']) ?></div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('avg_saving') ?></span>
        <div class="text-2xl font-bold text-accent mt-2"><?= formatSkinPrice($stats['avg_savings']) ?></div>
    </div>
</div>

<!-- Tableau d'historique -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
    <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('deals_history') ?></h2>
    </div>

    <?php if (empty($history)): ?>
        <div class="flex flex-col items-center justify-center py-16 text-center">
            <div class="w-16 h-16 bg-light-600 dark:bg-dark-600 rounded-2xl flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1"><?= __('no_deals_recorded') ?></h3>
            <p class="text-xs text-gray-400 dark:text-gray-600 max-w-sm"><?= __('no_deals_recorded_desc') ?></p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-light-500/30 dark:border-dark-500/30">
                        <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('skin') ?></th>
                        <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('buy_price') ?></th>
                        <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('avg_price') ?></th>
                        <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('saving') ?></th>
                        <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('source') ?></th>
                        <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase"><?= __('date') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                    <tr class="border-b border-light-500/20 dark:border-dark-500/20 hover:bg-light-700/30 dark:hover:bg-dark-600/20 transition-colors">
                        <td class="px-5 py-3 font-medium text-gray-800 dark:text-gray-200"><?= htmlspecialchars($h['market_hash_name']) ?></td>
                        <td class="px-5 py-3 font-semibold text-gray-900 dark:text-white"><?= formatSkinPrice($h['buy_price']) ?></td>
                        <td class="px-5 py-3 text-gray-500 dark:text-gray-400"><?= formatSkinPrice($h['market_avg_price']) ?></td>
                        <td class="px-5 py-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-success/10 text-success">
                                +<?= formatSkinPrice($h['savings']) ?>
                            </span>
                        </td>
                        <td class="px-5 py-3 text-gray-500 dark:text-gray-400 capitalize"><?= htmlspecialchars($h['source']) ?></td>
                        <td class="px-5 py-3 text-xs text-gray-400 dark:text-gray-500"><?= date('d/m/Y H:i', strtotime($h['bought_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
