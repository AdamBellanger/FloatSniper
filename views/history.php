<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/SkinImageHelper.php';
require_once __DIR__ . '/../api/RarityHelper.php';

$db = getDB();
$userId = $_SESSION['user_id'];

// Global stats
$stmt = $db->prepare("SELECT COUNT(*) as total_deals, COALESCE(SUM(savings), 0) as total_savings, COALESCE(AVG(savings), 0) as avg_savings, COALESCE(SUM(buy_price), 0) as total_spent FROM user_deal_history WHERE user_id = :uid");
$stmt->execute([':uid' => $userId]);
$stats = $stmt->fetch();

// Best single deal
$stmt = $db->prepare("SELECT market_hash_name, savings FROM user_deal_history WHERE user_id = :uid ORDER BY savings DESC LIMIT 1");
$stmt->execute([':uid' => $userId]);
$bestDeal = $stmt->fetch();

// Savings by source
$stmt = $db->prepare("SELECT source, COUNT(*) as count, SUM(savings) as total_savings, AVG(savings) as avg_savings FROM user_deal_history WHERE user_id = :uid GROUP BY source ORDER BY total_savings DESC");
$stmt->execute([':uid' => $userId]);
$bySource = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Savings over time (last 30 days, grouped by day)
$stmt = $db->prepare("
    SELECT DATE(bought_at) as day, SUM(savings) as daily_savings, COUNT(*) as daily_count
    FROM user_deal_history
    WHERE user_id = :uid AND bought_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(bought_at)
    ORDER BY day ASC
");
$stmt->execute([':uid' => $userId]);
$dailySavings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly savings (last 6 months)
$stmt = $db->prepare("
    SELECT DATE_FORMAT(bought_at, '%Y-%m') as month, SUM(savings) as monthly_savings, COUNT(*) as monthly_count
    FROM user_deal_history
    WHERE user_id = :uid AND bought_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(bought_at, '%Y-%m')
    ORDER BY month ASC
");
$stmt->execute([':uid' => $userId]);
$monthlySavings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top skins by savings
$stmt = $db->prepare("
    SELECT market_hash_name, COUNT(*) as times, SUM(savings) as total_savings
    FROM user_deal_history
    WHERE user_id = :uid
    GROUP BY market_hash_name
    ORDER BY total_savings DESC
    LIMIT 5
");
$stmt->execute([':uid' => $userId]);
$topSkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Full history
$stmt = $db->prepare("SELECT id, deal_id, market_hash_name, buy_price, market_avg_price, savings, source, bought_at FROM user_deal_history WHERE user_id = :uid ORDER BY bought_at DESC LIMIT 50");
$stmt->execute([':uid' => $userId]);
$history = $stmt->fetchAll();

// ROI calculation
$roi = $stats['total_spent'] > 0 ? round(($stats['total_savings'] / $stats['total_spent']) * 100, 1) : 0;

$pageTitle = __('deals_history');
$pageSubtitle = __('history_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Stats Cards -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('total_sniped_deals') ?></span>
        <div class="text-2xl font-bold text-gray-900 dark:text-white mt-2"><?= $stats['total_deals'] ?></div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('total_savings') ?></span>
        <div class="text-2xl font-bold text-success mt-2"><?= formatSkinPrice($stats['total_savings']) ?></div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('avg_saving') ?></span>
        <div class="text-2xl font-bold text-accent mt-2"><?= formatSkinPrice($stats['avg_savings']) ?></div>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('best_snipe') ?></span>
        <div class="text-2xl font-bold text-warning mt-2"><?= $bestDeal ? formatSkinPrice($bestDeal['savings']) : '-' ?></div>
        <?php if ($bestDeal): ?>
            <p class="text-[10px] text-gray-400 mt-1 truncate"><?= htmlspecialchars($bestDeal['market_hash_name']) ?></p>
        <?php endif; ?>
    </div>
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
        <span class="text-[10px] font-medium text-gray-400 uppercase tracking-wider"><?= __('roi') ?></span>
        <div class="text-2xl font-bold <?= $roi > 0 ? 'text-success' : 'text-gray-400' ?> mt-2"><?= $roi ?>%</div>
    </div>
</div>

<?php if (!empty($history)): ?>
<!-- Charts Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

    <!-- Savings Over Time Chart -->
    <div data-animate class="lg:col-span-2 bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('savings_over_time') ?></h2>
            </div>
            <span class="text-[10px] text-gray-400 uppercase tracking-wider"><?= __('last_30_days') ?></span>
        </div>
        <div class="p-5">
            <canvas id="savingsChart" height="200"></canvas>
        </div>
    </div>

    <!-- Savings by Marketplace -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('by_marketplace') ?></h2>
            </div>
        </div>
        <div class="p-5">
            <canvas id="sourceChart" height="200"></canvas>
        </div>
        <?php if (!empty($bySource)): ?>
        <div class="px-5 pb-4 space-y-2">
            <?php
            $sourceColors = ['csfloat' => '#6366f1', 'skinport' => '#f59e0b', 'dmarket' => '#10b981', 'waxpeer' => '#ef4444', 'steam' => '#3b82f6'];
            foreach ($bySource as $s):
                $color = $sourceColors[strtolower($s['source'])] ?? '#6b7280';
            ?>
            <div class="flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full" style="background: <?= $color ?>"></span>
                    <span class="text-gray-600 dark:text-gray-300 capitalize"><?= htmlspecialchars($s['source']) ?></span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-gray-400"><?= $s['count'] ?> deals</span>
                    <span class="font-semibold text-success"><?= formatSkinPrice($s['total_savings']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Monthly + Top Skins Row -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">

    <!-- Monthly Savings -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('monthly_savings') ?></h2>
            </div>
            <span class="text-[10px] text-gray-400 uppercase tracking-wider"><?= __('last_6_months') ?></span>
        </div>
        <div class="p-5">
            <canvas id="monthlyChart" height="180"></canvas>
        </div>
    </div>

    <!-- Top Skins by Savings -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
        <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                </svg>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('top_skins_savings') ?></h2>
            </div>
        </div>
        <div class="divide-y divide-light-500/20 dark:divide-dark-500/20">
            <?php if (empty($topSkins)): ?>
                <div class="px-5 py-8 text-center text-xs text-gray-400"><?= __('no_deals_recorded') ?></div>
            <?php else: ?>
                <?php foreach ($topSkins as $i => $skin): ?>
                <div class="flex items-center gap-3 px-5 py-3 hover:bg-light-700/30 dark:hover:bg-dark-600/20 transition-colors">
                    <span class="w-5 text-center text-xs font-bold <?= $i < 3 ? 'text-accent' : 'text-gray-400' ?>">#<?= $i + 1 ?></span>
                    <div class="relative flex-shrink-0">
                        <?= SkinImageHelper::img($skin['market_hash_name'], '64x64', 'w-8 h-8 rounded-lg object-contain') ?>
                        <span class="absolute -bottom-0.5 -right-0.5"><?= RarityHelper::dot($skin['market_hash_name']) ?></span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <span class="text-xs font-medium text-gray-800 dark:text-gray-200 truncate block"><?= htmlspecialchars($skin['market_hash_name']) ?></span>
                        <span class="text-[10px] text-gray-400"><?= $skin['times'] ?>x <?= __('sniped') ?></span>
                    </div>
                    <span class="text-xs font-semibold text-success"><?= formatSkinPrice($skin['total_savings']) ?></span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Deal History Table -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
    <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('deals_history') ?></h2>
        <?php if (!empty($history)): ?>
            <span class="text-[10px] text-gray-400 uppercase tracking-wider"><?= count($history) ?> <?= __('latest') ?></span>
        <?php endif; ?>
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
                        <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 uppercase"><?= __('skin') ?></th>
                        <th class="text-right px-5 py-3 text-xs font-medium text-gray-400 uppercase"><?= __('buy_price') ?></th>
                        <th class="text-right px-5 py-3 text-xs font-medium text-gray-400 uppercase"><?= __('avg_price') ?></th>
                        <th class="text-right px-5 py-3 text-xs font-medium text-gray-400 uppercase"><?= __('saving') ?></th>
                        <th class="text-center px-5 py-3 text-xs font-medium text-gray-400 uppercase"><?= __('source') ?></th>
                        <th class="text-right px-5 py-3 text-xs font-medium text-gray-400 uppercase"><?= __('date') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-500/20 dark:divide-dark-500/20">
                    <?php foreach ($history as $h): ?>
                    <tr class="hover:bg-light-700/30 dark:hover:bg-dark-600/20 transition-colors">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="relative flex-shrink-0">
                                    <?= SkinImageHelper::img($h['market_hash_name'], '64x64', 'w-8 h-8 rounded-lg object-contain') ?>
                                    <span class="absolute -bottom-0.5 -right-0.5"><?= RarityHelper::dot($h['market_hash_name']) ?></span>
                                </div>
                                <span class="text-xs font-medium text-gray-800 dark:text-gray-200 truncate max-w-[200px]"><?= htmlspecialchars($h['market_hash_name']) ?></span>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-right text-xs font-semibold text-gray-900 dark:text-white"><?= formatSkinPrice($h['buy_price']) ?></td>
                        <td class="px-5 py-3 text-right text-xs text-gray-500"><?= formatSkinPrice($h['market_avg_price']) ?></td>
                        <td class="px-5 py-3 text-right">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-success/10 text-success">
                                +<?= formatSkinPrice($h['savings']) ?>
                            </span>
                        </td>
                        <td class="px-5 py-3 text-center">
                            <span class="text-[10px] font-medium px-2 py-0.5 rounded-full bg-light-600 dark:bg-dark-500 text-gray-500 dark:text-gray-400 capitalize"><?= htmlspecialchars($h['source']) ?></span>
                        </td>
                        <td class="px-5 py-3 text-right text-xs text-gray-400"><time class="local-time" datetime="<?= date('c', strtotime($h['bought_at'])) ?>"></time></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($history)): ?>
<script>
document.querySelectorAll('time.local-time').forEach(el => {
    const d = new Date(el.getAttribute('datetime'));
    el.textContent = d.toLocaleDateString([], {day:'2-digit', month:'2-digit', year:'numeric'}) + ' ' + d.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
});

document.addEventListener('DOMContentLoaded', function() {
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
    const textColor = isDark ? '#9ca3af' : '#6b7280';

    const chartDefaults = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { ticks: { color: textColor, font: { size: 10 } }, grid: { display: false } },
            y: { ticks: { color: textColor, font: { size: 10 }, callback: v => '$' + v.toFixed(2) }, grid: { color: gridColor } }
        }
    };

    // Savings over time (line chart)
    const dailyData = <?= json_encode($dailySavings) ?>;
    if (dailyData.length > 0) {
        let cumulative = 0;
        const cumulativeData = dailyData.map(d => { cumulative += parseFloat(d.daily_savings); return { x: d.day, y: cumulative }; });

        new Chart(document.getElementById('savingsChart'), {
            type: 'line',
            data: {
                labels: dailyData.map(d => { const dt = new Date(d.day); return dt.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }); }),
                datasets: [{
                    label: 'Cumulative savings',
                    data: cumulativeData.map(d => d.y),
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16,185,129,0.1)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointBackgroundColor: '#10b981'
                }, {
                    label: 'Daily savings',
                    data: dailyData.map(d => parseFloat(d.daily_savings)),
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99,102,241,0.15)',
                    fill: true,
                    tension: 0.3,
                    borderWidth: 2,
                    pointRadius: 2,
                    pointBackgroundColor: '#6366f1'
                }]
            },
            options: {
                ...chartDefaults,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: { color: textColor, font: { size: 10 }, boxWidth: 12, padding: 15 }
                    }
                }
            }
        });
    }

    // Source doughnut chart
    const sourceData = <?= json_encode($bySource) ?>;
    const sourceColors = { csfloat: '#6366f1', skinport: '#f59e0b', dmarket: '#10b981', waxpeer: '#ef4444', steam: '#3b82f6' };
    if (sourceData.length > 0) {
        new Chart(document.getElementById('sourceChart'), {
            type: 'doughnut',
            data: {
                labels: sourceData.map(s => s.source),
                datasets: [{
                    data: sourceData.map(s => parseFloat(s.total_savings)),
                    backgroundColor: sourceData.map(s => sourceColors[s.source.toLowerCase()] || '#6b7280'),
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: { label: ctx => ctx.label + ': $' + ctx.parsed.toFixed(2) }
                    }
                }
            }
        });
    }

    // Monthly bar chart
    const monthlyData = <?= json_encode($monthlySavings) ?>;
    if (monthlyData.length > 0) {
        new Chart(document.getElementById('monthlyChart'), {
            type: 'bar',
            data: {
                labels: monthlyData.map(m => {
                    const [y, mo] = m.month.split('-');
                    return new Date(y, mo - 1).toLocaleDateString(undefined, { month: 'short', year: '2-digit' });
                }),
                datasets: [{
                    label: 'Monthly savings',
                    data: monthlyData.map(m => parseFloat(m.monthly_savings)),
                    backgroundColor: '#6366f1',
                    borderRadius: 6,
                    barThickness: 32
                }]
            },
            options: chartDefaults
        });
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
