<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();

// Check admin BEFORE any HTML output
$currentUser = currentUser();
if (empty($currentUser['is_admin'])) {
    header('Location: /FloatSniper/');
    exit;
}

$pageTitle = __('admin_dashboard') ?? 'Admin Dashboard';
$pageSubtitle = __('admin_subtitle') ?? 'Platform statistics and user management';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();

// ── Stats queries ──

// Total users
$totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();

// Pro users
$proUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE plan = 'pro'")->fetchColumn();

// Premium users
$premiumUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE plan = 'premium'")->fetchColumn();

// Total estimated monthly revenue
$totalRevenue = ($premiumUsers * 15.99) + ($proUsers * 7.99);

// Active deals (last 24h)
$activeDeals = (int)$db->query("SELECT COUNT(*) FROM deals WHERE found_at >= NOW() - INTERVAL 24 HOUR")->fetchColumn();

// Total scans today
$totalScansToday = (int)$db->query("SELECT COUNT(*) FROM price_history WHERE tracked_at >= CURDATE()")->fetchColumn();

// ── API usage stats from scan_cache ──
$apiStats = $db->query("
    SELECT source,
           SUM(CASE WHEN cached_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END) as calls_24h,
           SUM(CASE WHEN cached_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as calls_7d,
           SUM(CASE WHEN cached_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as calls_30d,
           MAX(cached_at) as last_call
    FROM scan_cache
    GROUP BY source
    ORDER BY calls_24h DESC
")->fetchAll();

// ── Recent users (last 20) ──
$recentUsers = $db->query("SELECT id, username, email, plan, steam_id, created_at FROM users ORDER BY created_at DESC LIMIT 20")->fetchAll();
?>

<!-- Stats Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">

    <!-- Total Users -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/20 dark:border-dark-500/20 rounded-2xl p-5 hover:border-accent/30 transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 rounded-xl bg-accent/10 flex items-center justify-center">
                <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Total Users</span>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white"><?= number_format($totalUsers) ?></p>
    </div>

    <!-- Pro Users -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/20 dark:border-dark-500/20 rounded-2xl p-5 hover:border-accent/30 transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 rounded-xl bg-accent/10 flex items-center justify-center">
                <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider plan-badge-pro text-white">Pro</span>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white"><?= number_format($proUsers) ?></p>
    </div>

    <!-- Premium Users -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/20 dark:border-dark-500/20 rounded-2xl p-5 hover:border-accent/30 transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 rounded-xl bg-warning/10 flex items-center justify-center">
                <svg class="w-5 h-5 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3l3.057-3L12 3.5 15.943 0 19 3l-1.5 5.5L21 12l-3.5 3.5L19 21l-3.057-1.5L12 21l-3.943-1.5L5 21l1.5-5.5L3 12l3.5-3.5L5 3z"/>
                </svg>
            </div>
            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider plan-badge-premium text-white">Premium</span>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white"><?= number_format($premiumUsers) ?></p>
    </div>

    <!-- Total Revenue -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/20 dark:border-dark-500/20 rounded-2xl p-5 hover:border-success/30 transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 rounded-xl bg-success/10 flex items-center justify-center">
                <svg class="w-5 h-5 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Est. Monthly</span>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white">$<?= number_format($totalRevenue, 2) ?></p>
        <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1"><?= $proUsers ?> Pro x $7.99 + <?= $premiumUsers ?> Premium x $15.99</p>
    </div>

    <!-- Active Deals (24h) -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/20 dark:border-dark-500/20 rounded-2xl p-5 hover:border-accent/30 transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 rounded-xl bg-danger/10 flex items-center justify-center">
                <svg class="w-5 h-5 text-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                </svg>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Deals 24h</span>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white"><?= number_format($activeDeals) ?></p>
    </div>

    <!-- Total Scans Today -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/20 dark:border-dark-500/20 rounded-2xl p-5 hover:border-accent/30 transition-all">
        <div class="flex items-center justify-between mb-3">
            <div class="w-10 h-10 rounded-xl bg-accent/10 flex items-center justify-center">
                <svg class="w-5 h-5 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Scans Today</span>
        </div>
        <p class="text-2xl font-extrabold text-gray-900 dark:text-white"><?= number_format($totalScansToday) ?></p>
    </div>

</div>

<!-- API Consumption Chart -->
<?php if (!empty($apiStats)): ?>
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/20 dark:border-dark-500/20 rounded-2xl overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-light-500/20 dark:border-dark-500/20 flex items-center justify-between">
        <div>
            <h2 class="text-sm font-bold text-gray-900 dark:text-white">API Consumption</h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Calls per marketplace (scan cache)</p>
        </div>
        <div class="flex gap-1">
            <button onclick="switchPeriod('24h')" id="btn-24h" class="api-period-btn px-3 py-1 text-[11px] font-semibold rounded-lg bg-accent text-white transition-colors">24h</button>
            <button onclick="switchPeriod('7d')"  id="btn-7d"  class="api-period-btn px-3 py-1 text-[11px] font-semibold rounded-lg bg-light-600 dark:bg-dark-500 text-gray-400 hover:text-gray-200 transition-colors">7j</button>
            <button onclick="switchPeriod('30d')" id="btn-30d" class="api-period-btn px-3 py-1 text-[11px] font-semibold rounded-lg bg-light-600 dark:bg-dark-500 text-gray-400 hover:text-gray-200 transition-colors">30j</button>
        </div>
    </div>
    <div class="p-6 grid grid-cols-1 lg:grid-cols-2 gap-6 items-center">
        <!-- Chart horizontal -->
        <div class="relative" style="height:<?= max(160, count($apiStats) * 42) ?>px">
            <canvas id="apiChart"></canvas>
        </div>
        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-light-500/20 dark:border-dark-500/20">
                        <th class="text-left pb-2 text-[10px] font-bold uppercase tracking-wider text-gray-400">Marketplace</th>
                        <th class="text-right pb-2 text-[10px] font-bold uppercase tracking-wider text-gray-400">24h</th>
                        <th class="text-right pb-2 text-[10px] font-bold uppercase tracking-wider text-gray-400">7j</th>
                        <th class="text-right pb-2 text-[10px] font-bold uppercase tracking-wider text-gray-400">30j</th>
                        <th class="text-right pb-2 text-[10px] font-bold uppercase tracking-wider text-gray-400">Dernier appel</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-light-500/10 dark:divide-dark-500/10">
                    <?php foreach ($apiStats as $row): ?>
                    <tr>
                        <td class="py-2 font-medium text-gray-800 dark:text-gray-200 capitalize"><?= htmlspecialchars($row['source']) ?></td>
                        <td class="py-2 text-right font-semibold text-gray-900 dark:text-white"><?= (int)$row['calls_24h'] ?></td>
                        <td class="py-2 text-right text-gray-500 dark:text-gray-400"><?= (int)$row['calls_7d'] ?></td>
                        <td class="py-2 text-right text-gray-500 dark:text-gray-400"><?= (int)$row['calls_30d'] ?></td>
                        <td class="py-2 text-right text-[11px] text-gray-400"><?= $row['last_call'] ? date('M j H:i', strtotime($row['last_call'])) : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const apiData = {
        labels: <?= json_encode(array_map(fn($r) => ucfirst($r['source']), $apiStats)) ?>,
        '24h': <?= json_encode(array_map(fn($r) => (int)$r['calls_24h'], $apiStats)) ?>,
        '7d':  <?= json_encode(array_map(fn($r) => (int)$r['calls_7d'],  $apiStats)) ?>,
        '30d': <?= json_encode(array_map(fn($r) => (int)$r['calls_30d'], $apiStats)) ?>,
    };
    const palette = ['#6366f1','#22d3ee','#f59e0b','#10b981','#f43f5e','#a78bfa','#34d399','#fb923c'];
    const isDark   = document.documentElement.classList.contains('dark');
    const gridColor  = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(0,0,0,0.06)';
    const labelColor = isDark ? '#9ca3af' : '#6b7280';

    const chart = new Chart(document.getElementById('apiChart'), {
        type: 'bar',
        data: {
            labels: apiData.labels,
            datasets: [{
                label: '24h',
                data: apiData['24h'],
                backgroundColor: palette.slice(0, apiData.labels.length).map(c => c + 'bb'),
                borderColor:     palette.slice(0, apiData.labels.length),
                borderWidth: 1.5,
                borderRadius: 5,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.x + ' appels' } }
            },
            scales: {
                x: { beginAtZero: true, ticks: { color: labelColor, font: { size: 11 }, precision: 0 }, grid: { color: gridColor } },
                y: { ticks: { color: labelColor, font: { size: 12, weight: '500' } }, grid: { display: false } }
            }
        }
    });

    window.switchPeriod = function(period) {
        chart.data.datasets[0].data  = apiData[period];
        chart.data.datasets[0].label = period;
        chart.update();
        document.querySelectorAll('.api-period-btn').forEach(b => {
            b.classList.remove('bg-accent','text-white');
            b.classList.add('bg-light-600','dark:bg-dark-500','text-gray-400');
        });
        const active = document.getElementById('btn-' + period);
        active.classList.add('bg-accent','text-white');
        active.classList.remove('bg-light-600','dark:bg-dark-500','text-gray-400');
    };
});
</script>
<?php endif; ?>

<!-- Recent Users Table -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/20 dark:border-dark-500/20 rounded-2xl overflow-hidden">
    <div class="px-6 py-4 border-b border-light-500/20 dark:border-dark-500/20">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Recent Users</h2>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Last 20 registered users</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="border-b border-light-500/20 dark:border-dark-500/20">
                    <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">ID</th>
                    <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Username</th>
                    <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Email</th>
                    <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Plan</th>
                    <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Steam</th>
                    <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Registered</th>
                    <th class="px-4 py-3 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-light-500/10 dark:divide-dark-500/10">
                <?php foreach ($recentUsers as $user): ?>
                <tr class="hover:bg-light-700/50 dark:hover:bg-dark-600/50 transition-colors" id="user-row-<?= $user['id'] ?>">
                    <td class="px-4 py-3 text-xs font-mono text-gray-500 dark:text-gray-400">#<?= $user['id'] ?></td>
                    <td class="px-4 py-3 text-sm font-semibold text-gray-800 dark:text-gray-200"><?= htmlspecialchars($user['username']) ?></td>
                    <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400"><?= htmlspecialchars($user['email']) ?></td>
                    <td class="px-4 py-3">
                        <?php
                        $uPlan = $user['plan'] ?? 'free';
                        $badgeClass = $uPlan === 'premium' ? 'plan-badge-premium text-white' : ($uPlan === 'pro' ? 'plan-badge-pro text-white' : 'bg-gray-400/20 text-gray-500');
                        ?>
                        <span id="plan-badge-<?= $user['id'] ?>" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider <?= $badgeClass ?>">
                            <?= $uPlan ?>
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <?php if (!empty($user['steam_id'])): ?>
                            <span class="inline-flex items-center gap-1 text-success text-xs font-medium">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Yes
                            </span>
                        <?php else: ?>
                            <span class="text-xs text-gray-400 dark:text-gray-500">No</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-500 dark:text-gray-400"><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1">
                            <select id="plan-select-<?= $user['id'] ?>" class="text-[11px] bg-light-700 dark:bg-dark-600 border border-light-500/30 dark:border-dark-500/30 rounded-lg px-2 py-1 text-gray-700 dark:text-gray-300 focus:outline-none focus:border-accent/40">
                                <option value="free" <?= $uPlan === 'free' ? 'selected' : '' ?>>Free</option>
                                <option value="pro" <?= $uPlan === 'pro' ? 'selected' : '' ?>>Pro</option>
                                <option value="premium" <?= $uPlan === 'premium' ? 'selected' : '' ?>>Premium</option>
                            </select>
                            <button onclick="changePlan(<?= $user['id'] ?>)" class="px-2.5 py-1 bg-accent hover:bg-accent-dark text-white text-[11px] font-medium rounded-lg transition-colors btn-shine">
                                Save
                            </button>
                            <button onclick="deleteUser(<?= $user['id'] ?>, '<?= htmlspecialchars(addslashes($user['username'])) ?>')" class="flex items-center justify-center w-6 h-6 bg-danger/10 hover:bg-danger text-danger hover:text-white rounded-lg transition-colors ml-1" title="Supprimer">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
async function changePlan(userId) {
    const select = document.getElementById('plan-select-' + userId);
    const newPlan = select.value;
    const btn = select.nextElementSibling;

    btn.disabled = true;
    btn.textContent = '...';

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const formData = new FormData();
        formData.append('action', 'change_plan');
        formData.append('user_id', userId);
        formData.append('plan', newPlan);
        formData.append('csrf_token', csrfToken);

        const res = await fetch('/FloatSniper/api/admin_actions.php', {
            method: 'POST',
            body: formData
        });

        const data = await res.json();

        if (data.success) {
            // Update the badge
            const badge = document.getElementById('plan-badge-' + userId);
            badge.textContent = newPlan;
            badge.className = 'inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider ';
            if (newPlan === 'premium') {
                badge.className += 'plan-badge-premium text-white';
            } else if (newPlan === 'pro') {
                badge.className += 'plan-badge-pro text-white';
            } else {
                badge.className += 'bg-gray-400/20 text-gray-500';
            }

            btn.textContent = 'Done';
            btn.classList.remove('bg-accent', 'hover:bg-accent-dark');
            btn.classList.add('bg-success');
            setTimeout(() => {
                btn.textContent = 'Save';
                btn.classList.add('bg-accent', 'hover:bg-accent-dark');
                btn.classList.remove('bg-success');
            }, 1500);
        } else {
            alert('Error: ' + (data.error || 'Unknown error'));
            btn.textContent = 'Save';
        }
    } catch (err) {
        alert('Network error: ' + err.message);
        btn.textContent = 'Save';
    }

    btn.disabled = false;
}

async function deleteUser(userId, username) {
    if (!confirm('Supprimer le compte de ' + username + ' ? Cette action est irréversible.')) return;

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const formData = new FormData();
        formData.append('action', 'delete_user');
        formData.append('user_id', userId);
        formData.append('csrf_token', csrfToken);

        const res = await fetch('/api/admin_actions.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            const row = document.getElementById('user-row-' + userId);
            if (row) row.remove();
        } else {
            alert('Erreur : ' + (data.error || 'Unknown error'));
        }
    } catch (err) {
        alert('Erreur réseau : ' + err.message);
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
