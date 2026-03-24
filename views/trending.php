<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/SkinImageHelper.php';
require_once __DIR__ . '/../api/RarityHelper.php';

$db = getDB();

// Most tracked skins
$stmtTracked = $db->query("
    SELECT market_hash_name, COUNT(DISTINCT user_id) AS tracker_count
    FROM tracked_items
    GROUP BY market_hash_name
    ORDER BY tracker_count DESC
    LIMIT 10
");
$mostTracked = $stmtTracked->fetchAll(PDO::FETCH_ASSOC);

// Most deals in 7 days
$stmtDeals = $db->query("
    SELECT market_hash_name, COUNT(*) AS deal_count, MIN(price) AS best_price, MAX(discount) AS best_discount
    FROM deals
    WHERE found_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY market_hash_name
    ORDER BY deal_count DESC
    LIMIT 10
");
$biggestDeals = $stmtDeals->fetchAll(PDO::FETCH_ASSOC);

// Price movers — simplified query that works even without ROW_NUMBER
$stmtMovers = $db->query("
    SELECT
        a.market_hash_name,
        a.avg_price AS current_price,
        b.avg_price AS old_price,
        ROUND(((a.avg_price - b.avg_price) / b.avg_price) * 100, 2) AS change_pct
    FROM (
        SELECT market_hash_name, AVG(avg_price) AS avg_price
        FROM price_history
        WHERE tracked_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
        GROUP BY market_hash_name
    ) a
    INNER JOIN (
        SELECT market_hash_name, AVG(avg_price) AS avg_price
        FROM price_history
        WHERE tracked_at >= DATE_SUB(NOW(), INTERVAL 8 DAY)
          AND tracked_at <= DATE_SUB(NOW(), INTERVAL 6 DAY)
        GROUP BY market_hash_name
    ) b ON a.market_hash_name = b.market_hash_name
    WHERE b.avg_price > 0
    ORDER BY ABS(((a.avg_price - b.avg_price) / b.avg_price) * 100) DESC
    LIMIT 10
");
$priceMovers = $stmtMovers->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = __('nav_trending');
$pageSubtitle = __('trending_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Trending Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Most Tracked -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('most_tracked') ?></h2>
            </div>
            <span class="text-[10px] text-gray-400 uppercase tracking-wider"><?= __('by_users') ?></span>
        </div>
        <div class="divide-y divide-light-500/20 dark:divide-dark-500/20">
            <?php if (empty($mostTracked)): ?>
                <div class="px-5 py-8 text-center text-xs text-gray-400"><?= __('no_trending_data') ?></div>
            <?php else: ?>
                <?php foreach ($mostTracked as $i => $skin): ?>
                <div class="flex items-center gap-3 px-5 py-3 hover:bg-light-700/30 dark:hover:bg-dark-600/20 transition-colors">
                    <span class="w-5 text-center text-xs font-bold <?= $i < 3 ? 'text-accent' : 'text-gray-400' ?>">#<?= $i + 1 ?></span>
                    <div class="relative flex-shrink-0">
                        <?= SkinImageHelper::img($skin['market_hash_name'], '64x64', 'w-8 h-8 rounded-lg object-contain') ?>
                        <span class="absolute -bottom-0.5 -right-0.5"><?= RarityHelper::dot($skin['market_hash_name']) ?></span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <a href="/FloatSniper/views/tracker.php?search=<?= urlencode($skin['market_hash_name']) ?>" class="text-xs font-medium text-gray-800 dark:text-gray-200 truncate block hover:text-accent transition-colors">
                            <?= htmlspecialchars($skin['market_hash_name']) ?>
                        </a>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <svg class="w-3 h-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400"><?= $skin['tracker_count'] ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Best Deals This Week -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('hot_deals_week') ?></h2>
            </div>
            <span class="text-[10px] text-gray-400 uppercase tracking-wider"><?= __('last_7_days') ?></span>
        </div>
        <div class="divide-y divide-light-500/20 dark:divide-dark-500/20">
            <?php if (empty($biggestDeals)): ?>
                <div class="px-5 py-8 text-center text-xs text-gray-400"><?= __('no_deals_yet') ?></div>
            <?php else: ?>
                <?php foreach ($biggestDeals as $i => $skin): ?>
                <div class="flex items-center gap-3 px-5 py-3 hover:bg-light-700/30 dark:hover:bg-dark-600/20 transition-colors">
                    <span class="w-5 text-center text-xs font-bold <?= $i < 3 ? 'text-success' : 'text-gray-400' ?>">#<?= $i + 1 ?></span>
                    <div class="relative flex-shrink-0">
                        <?= SkinImageHelper::img($skin['market_hash_name'], '64x64', 'w-8 h-8 rounded-lg object-contain') ?>
                        <span class="absolute -bottom-0.5 -right-0.5"><?= RarityHelper::dot($skin['market_hash_name']) ?></span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <a href="/FloatSniper/views/tracker.php?search=<?= urlencode($skin['market_hash_name']) ?>" class="text-xs font-medium text-gray-800 dark:text-gray-200 truncate block hover:text-accent transition-colors">
                            <?= htmlspecialchars($skin['market_hash_name']) ?>
                        </a>
                    </div>
                    <div class="text-right">
                        <span class="text-xs font-semibold text-success"><?= $skin['deal_count'] ?> deals</span>
                        <p class="text-[10px] text-gray-400">-<?= number_format($skin['best_discount'], 1) ?>% max</p>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Price Movers -->
    <div data-animate class="lg:col-span-2 bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('price_movers') ?></h2>
            </div>
            <span class="text-[10px] text-gray-400 uppercase tracking-wider"><?= __('vs_7_days_ago') ?></span>
        </div>
        <?php if (empty($priceMovers)): ?>
            <div class="px-5 py-8 text-center text-xs text-gray-400"><?= __('no_price_data') ?></div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-light-500/30 dark:border-dark-500/30">
                        <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 uppercase tracking-wider"><?= __('skin') ?></th>
                        <th class="text-right px-5 py-3 text-xs font-medium text-gray-400 uppercase tracking-wider"><?= __('current_price_short') ?></th>
                        <th class="text-right px-5 py-3 text-xs font-medium text-gray-400 uppercase tracking-wider"><?= __('7d_ago') ?></th>
                        <th class="text-right px-5 py-3 text-xs font-medium text-gray-400 uppercase tracking-wider"><?= __('change') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-500/20 dark:divide-dark-500/20">
                    <?php foreach ($priceMovers as $skin):
                        $isUp = $skin['change_pct'] >= 0;
                    ?>
                    <tr class="hover:bg-light-700/30 dark:hover:bg-dark-600/20 transition-colors">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="relative flex-shrink-0">
                                    <?= SkinImageHelper::img($skin['market_hash_name'], '64x64', 'w-8 h-8 rounded-lg object-contain') ?>
                                    <span class="absolute -bottom-0.5 -right-0.5"><?= RarityHelper::dot($skin['market_hash_name']) ?></span>
                                </div>
                                <a href="/FloatSniper/views/tracker.php?search=<?= urlencode($skin['market_hash_name']) ?>" class="text-xs font-medium text-gray-800 dark:text-gray-200 hover:text-accent transition-colors truncate">
                                    <?= htmlspecialchars($skin['market_hash_name']) ?>
                                </a>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-right text-xs font-semibold text-gray-900 dark:text-white"><?= formatSkinPrice($skin['current_price']) ?></td>
                        <td class="px-5 py-3 text-right text-xs text-gray-500"><?= formatSkinPrice($skin['old_price']) ?></td>
                        <td class="px-5 py-3 text-right">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-semibold <?= $isUp ? 'bg-red-500/10 text-red-400' : 'bg-green-500/10 text-green-400' ?>">
                                <?php if ($isUp): ?>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                <?php else: ?>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                <?php endif; ?>
                                <?= ($isUp ? '+' : '') . $skin['change_pct'] ?>%
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
