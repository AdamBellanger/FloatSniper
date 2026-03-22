<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/SkinImageHelper.php';

$db = getDB();
$userId = $_SESSION['user_id'];
$limits = getUserLimits();

// Filtres
$levelFilter = $_GET['level'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

$sql = "SELECT * FROM deals WHERE 1=1";
$params = [];

if ($levelFilter && in_array($levelFilter, ['good', 'great', 'insane'])) {
    $sql .= " AND deal_level = :level";
    $params[':level'] = $levelFilter;
}

switch ($sort) {
    case 'discount':
        $sql .= " ORDER BY discount DESC";
        break;
    case 'price':
        $sql .= " ORDER BY price ASC";
        break;
    default:
        $sql .= " ORDER BY found_at DESC";
}

$sql .= " LIMIT 50";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$deals = $stmt->fetchAll();

$pageTitle = __('nav_deals');
$pageSubtitle = __('deals_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Float filter avancé (Pro+) -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 mb-6">
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-2">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('advanced_filters') ?></h2>
            <?php if (!$limits['float_filter']): ?>
                <span class="px-2 py-0.5 bg-accent/10 text-accent text-[10px] font-semibold rounded-md uppercase">Pro</span>
            <?php endif; ?>
        </div>
    </div>
    <form method="GET" class="flex flex-wrap items-end gap-4 <?= !$limits['float_filter'] ? 'opacity-40 pointer-events-none' : '' ?>">
        <?php if ($levelFilter): ?><input type="hidden" name="level" value="<?= htmlspecialchars($levelFilter) ?>"><?php endif; ?>
        <?php if ($sort !== 'newest'): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>"><?php endif; ?>
        <div class="w-36">
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('float_min') ?></label>
            <input type="number" name="float_min" step="0.001" min="0" max="1" placeholder="0.000" value="<?= htmlspecialchars($_GET['float_min'] ?? '') ?>"
                   class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-3 py-2 text-sm text-gray-700 dark:text-gray-300 font-mono focus:outline-none focus:border-accent/50 transition-all">
        </div>
        <div class="w-36">
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('float_max') ?></label>
            <input type="number" name="float_max" step="0.001" min="0" max="1" placeholder="1.000" value="<?= htmlspecialchars($_GET['float_max'] ?? '') ?>"
                   class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-3 py-2 text-sm text-gray-700 dark:text-gray-300 font-mono focus:outline-none focus:border-accent/50 transition-all">
        </div>
        <div class="flex gap-2">
            <button type="button" class="px-3 py-2 bg-light-600 dark:bg-dark-500 text-xs text-gray-500 dark:text-gray-400 rounded-lg hover:bg-light-500 dark:hover:bg-dark-400 transition-colors" onclick="setFloat(0,0.07)">FN</button>
            <button type="button" class="px-3 py-2 bg-light-600 dark:bg-dark-500 text-xs text-gray-500 dark:text-gray-400 rounded-lg hover:bg-light-500 dark:hover:bg-dark-400 transition-colors" onclick="setFloat(0.07,0.15)">MW</button>
            <button type="button" class="px-3 py-2 bg-light-600 dark:bg-dark-500 text-xs text-gray-500 dark:text-gray-400 rounded-lg hover:bg-light-500 dark:hover:bg-dark-400 transition-colors" onclick="setFloat(0.15,0.38)">FT</button>
            <button type="button" class="px-3 py-2 bg-light-600 dark:bg-dark-500 text-xs text-gray-500 dark:text-gray-400 rounded-lg hover:bg-light-500 dark:hover:bg-dark-400 transition-colors" onclick="setFloat(0.38,0.45)">WW</button>
            <button type="button" class="px-3 py-2 bg-light-600 dark:bg-dark-500 text-xs text-gray-500 dark:text-gray-400 rounded-lg hover:bg-light-500 dark:hover:bg-dark-400 transition-colors" onclick="setFloat(0.45,1)">BS</button>
        </div>
        <button type="submit" class="btn-shine px-5 py-2 bg-accent hover:bg-accent-dark text-white text-xs font-medium rounded-lg transition-colors">
            <?= __('apply') ?>
        </button>
    </form>
</div>

<!-- Filtres rapides -->
<div data-animate class="flex flex-wrap items-center gap-3 mb-6">
    <a href="?sort=<?= htmlspecialchars($sort) ?>" class="px-4 py-2 <?= !$levelFilter ? 'bg-accent text-white' : 'bg-light-700 dark:bg-dark-600 text-gray-500 dark:text-gray-400 hover:bg-light-600 dark:hover:bg-dark-500' ?> text-xs font-medium rounded-lg transition-colors"><?= __('all') ?></a>
    <a href="?level=good&sort=<?= htmlspecialchars($sort) ?>" class="px-4 py-2 <?= $levelFilter === 'good' ? 'bg-accent text-white' : 'bg-light-700 dark:bg-dark-600 text-gray-500 dark:text-gray-400 hover:bg-light-600 dark:hover:bg-dark-500' ?> text-xs font-medium rounded-lg transition-colors">
        <span class="inline-block w-2 h-2 rounded-full bg-success mr-1.5"></span><?= __('good_deal') ?>
    </a>
    <a href="?level=great&sort=<?= htmlspecialchars($sort) ?>" class="px-4 py-2 <?= $levelFilter === 'great' ? 'bg-accent text-white' : 'bg-light-700 dark:bg-dark-600 text-gray-500 dark:text-gray-400 hover:bg-light-600 dark:hover:bg-dark-500' ?> text-xs font-medium rounded-lg transition-colors">
        <span class="inline-block w-2 h-2 rounded-full bg-warning mr-1.5"></span><?= __('great_deal') ?>
    </a>
    <a href="?level=insane&sort=<?= htmlspecialchars($sort) ?>" class="px-4 py-2 <?= $levelFilter === 'insane' ? 'bg-accent text-white' : 'bg-light-700 dark:bg-dark-600 text-gray-500 dark:text-gray-400 hover:bg-light-600 dark:hover:bg-dark-500' ?> text-xs font-medium rounded-lg transition-colors">
        <span class="inline-block w-2 h-2 rounded-full bg-danger mr-1.5"></span><?= __('insane_deal') ?>
    </a>
    <div class="ml-auto">
        <select onchange="window.location='?level=<?= htmlspecialchars($levelFilter) ?>&sort='+this.value" class="bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-3 py-2 text-xs text-gray-500 dark:text-gray-400 focus:outline-none">
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= __('most_recent') ?></option>
            <option value="discount" <?= $sort === 'discount' ? 'selected' : '' ?>><?= __('best_discount') ?></option>
            <option value="price" <?= $sort === 'price' ? 'selected' : '' ?>><?= __('lowest_price_sort') ?></option>
        </select>
    </div>
</div>

<!-- Deals Grid -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-light-500/30 dark:border-dark-500/30">
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('skin') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('listed_price') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('avg_price') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('discount') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('float') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('level') ?></th>
                    <th class="text-left px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('found') ?></th>
                    <th class="text-right px-5 py-3 text-xs font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wider"><?= __('action') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($deals)): ?>
                <tr>
                    <td colspan="8" class="px-5 py-16 text-center">
                        <div class="flex flex-col items-center">
                            <div class="w-16 h-16 bg-light-600 dark:bg-dark-600 rounded-2xl flex items-center justify-center mb-4">
                                <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1"><?= __('sniper_waiting') ?></h3>
                            <p class="text-xs text-gray-400 dark:text-gray-600"><?= __('sniper_waiting_desc') ?></p>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($deals as $deal):
                    // Temps relatif
                    $diff = time() - strtotime($deal['found_at']);
                    if ($diff < 60) $timeAgo = $diff . 's';
                    elseif ($diff < 3600) $timeAgo = floor($diff / 60) . 'min';
                    elseif ($diff < 86400) $timeAgo = floor($diff / 3600) . 'h';
                    else $timeAgo = floor($diff / 86400) . 'j';

                    // Couleurs par level
                    $levelColors = [
                        'good' => 'bg-success/10 text-success',
                        'great' => 'bg-warning/10 text-warning',
                        'insane' => 'bg-danger/10 text-danger',
                    ];
                    $levelLabels = ['good' => __('good'), 'great' => __('great'), 'insane' => __('insane')];
                    $dotColors = ['good' => 'bg-success', 'great' => 'bg-warning', 'insane' => 'bg-danger'];
                ?>
                <tr class="border-b border-light-500/20 dark:border-dark-500/20 hover:bg-light-700/50 dark:hover:bg-dark-600/30 transition-colors">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <?= SkinImageHelper::img($deal['market_hash_name'], '128x128', 'w-10 h-10 rounded-lg object-contain') ?>
                            <div>
                                <p class="text-sm font-medium text-gray-800 dark:text-gray-200"><?= htmlspecialchars($deal['market_hash_name']) ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4 text-sm font-semibold text-gray-900 dark:text-white"><?= formatSkinPrice($deal['price']) ?></td>
                    <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400"><?= formatSkinPrice($deal['avg_price']) ?></td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold <?= $levelColors[$deal['deal_level']] ?? 'bg-success/10 text-success' ?>">-<?= number_format($deal['discount'], 1) ?>%</span>
                    </td>
                    <td class="px-5 py-4 text-sm text-gray-500 dark:text-gray-400 font-mono"><?= $deal['float_value'] ? number_format($deal['float_value'], 4) : '—' ?></td>
                    <td class="px-5 py-4">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium <?= $levelColors[$deal['deal_level']] ?? '' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $dotColors[$deal['deal_level']] ?? 'bg-success' ?>"></span>
                            <?= $levelLabels[$deal['deal_level']] ?? ucfirst($deal['deal_level']) ?>
                        </span>
                    </td>
                    <td class="px-5 py-4 text-xs text-gray-400 dark:text-gray-500"><?= $timeAgo ?></td>
                    <td class="px-5 py-4 text-right">
                        <?php if ($deal['listing_id']): ?>
                        <a href="https://csfloat.com/item/<?= htmlspecialchars($deal['listing_id']) ?>" target="_blank" class="px-3 py-1.5 bg-accent hover:bg-accent-dark text-white text-xs font-medium rounded-lg transition-colors">
                            <?= __('view') ?>
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function setFloat(min, max) {
    document.querySelector('[name="float_min"]').value = min.toFixed(2);
    document.querySelector('[name="float_max"]').value = max.toFixed(2);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
