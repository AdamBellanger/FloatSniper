<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/SkinImageHelper.php';

$db = getDB();
$userId = $_SESSION['user_id'];
$limits = getUserLimits();
$success = '';
$error = '';

// Ajout d'un skin
if ($_SERVER['REQUEST_METHOD'] === 'POST') verifyCsrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $name = trim($_POST['market_hash_name'] ?? '');
        $target = ($_POST['target_price'] ?? '') !== '' ? (float)$_POST['target_price'] : null;

        if ($name === '') {
            $error = __('all_fields_required');
        } else {
            // Vérifier la limite du plan
            $stmt = $db->prepare("SELECT COUNT(*) FROM tracked_items WHERE user_id = :uid");
            $stmt->execute([':uid' => $userId]);
            $count = (int)$stmt->fetchColumn();
            $maxItems = $limits['max_tracked_items'];

            if ($maxItems !== -1 && $count >= $maxItems) {
                $error = __('watchlist_limit_reached', $maxItems);
            } else {
                try {
                    $stmt = $db->prepare("INSERT INTO tracked_items (user_id, market_hash_name, target_price) VALUES (:uid, :name, :target)");
                    $stmt->execute([':uid' => $userId, ':name' => $name, ':target' => $target]);
                    $success = __('skin_added');
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) {
                        $error = __('skin_already_tracked');
                    } else {
                        throw $e;
                    }
                }
            }
        }
    }

    if ($_POST['action'] === 'delete') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM tracked_items WHERE id = :id AND user_id = :uid");
        $stmt->execute([':id' => $itemId, ':uid' => $userId]);
        $success = __('skin_removed');
    }
}

// Charger les skins suivis
$stmt = $db->prepare("SELECT * FROM tracked_items WHERE user_id = :uid ORDER BY created_at DESC");
$stmt->execute([':uid' => $userId]);
$items = $stmt->fetchAll();
$itemCount = count($items);
$maxItems = $limits['max_tracked_items'];

$pageTitle = __('nav_watchlist');
$pageSubtitle = __('watchlist_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($success): ?>
    <div data-animate class="bg-green-500/10 border border-green-500/20 rounded-xl px-5 py-4 mb-6">
        <p class="text-sm text-green-400 font-medium"><?= htmlspecialchars($success) ?></p>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div data-animate class="bg-red-500/10 border border-red-500/20 rounded-xl px-5 py-4 mb-6">
        <p class="text-sm text-red-400 font-medium"><?= htmlspecialchars($error) ?></p>
    </div>
<?php endif; ?>

<!-- Liste des skins suivis -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl mb-6">
    <div class="flex items-center justify-between p-5 border-b border-light-500/30 dark:border-dark-500/30">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('my_tracked') ?></h2>
        <span class="text-xs text-gray-400 dark:text-gray-500"><?= __('skin_count', $itemCount) ?></span>
    </div>

    <?php if (empty($items)): ?>
        <div class="flex flex-col items-center justify-center py-16 text-center">
            <div class="w-16 h-16 bg-light-600 dark:bg-dark-600 rounded-2xl flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
            </div>
            <h3 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1"><?= __('watchlist_empty') ?></h3>
            <p class="text-xs text-gray-400 dark:text-gray-600 max-w-sm"><?= __('watchlist_empty_desc') ?></p>
        </div>
    <?php else: ?>
        <?php foreach ($items as $item): ?>
        <div class="p-4 border-b border-light-500/20 dark:border-dark-500/20 hover:bg-light-700/30 dark:hover:bg-dark-600/20 transition-colors">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <?= SkinImageHelper::img($item['market_hash_name'], '128x128', 'w-12 h-12 rounded-lg object-contain') ?>
                    <div>
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-200"><?= htmlspecialchars($item['market_hash_name']) ?></p>
                        <p class="text-xs text-gray-400 dark:text-gray-500">
                            <?php if ($item['target_price']): ?>
                                <?= __('target_price_label') ?>: <?= formatSkinPrice($item['target_price']) ?>
                            <?php else: ?>
                                <?= __('no_target_price') ?>
                            <?php endif; ?>
                            &middot; <?= date('d/m/Y', strtotime($item['created_at'])) ?>
                        </p>
                    </div>
                </div>
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                    <button type="submit" class="p-2 rounded-lg hover:bg-danger/10 transition-colors text-gray-400 hover:text-danger" title="<?= __('remove') ?>">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Ajouter un skin -->
<div data-animate class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white"><?= __('add_skin_watch') ?></h2>
        <span class="text-xs text-gray-400 dark:text-gray-500">
            <?= $itemCount ?> / <?= $maxItems === -1 ? '∞' : $maxItems ?> <?= __('skins_max') ?>
        </span>
    </div>
    <form method="POST" class="flex flex-wrap items-end gap-4">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add">
        <div class="flex-1 min-w-[300px] relative" id="skin-autocomplete">
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('skin_market_name') ?></label>
            <input type="text" name="market_hash_name" id="skin-input" autocomplete="off"
                   placeholder="<?= __('skin_placeholder') ?>" required
                   class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all">
            <div id="skin-dropdown" class="hidden absolute z-50 w-full mt-1 bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg shadow-xl max-h-64 overflow-y-auto"></div>
        </div>
        <div class="w-40">
            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5"><?= __('target_price') ?></label>
            <input type="number" name="target_price" step="0.01" placeholder="$0.00"
                   class="w-full bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-lg px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:border-accent/50 focus:ring-1 focus:ring-accent/25 transition-all">
        </div>
        <button type="submit" class="btn-shine px-6 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            <?= __('add') ?>
        </button>
    </form>
</div>

<script>
(function() {
    const input = document.getElementById('skin-input');
    const dropdown = document.getElementById('skin-dropdown');
    let debounceTimer = null;
    let currentIndex = -1;

    function highlight(text, query) {
        const words = query.toLowerCase().split(/\s+/);
        let result = text;
        words.forEach(word => {
            if (!word) return;
            const regex = new RegExp('(' + word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
            result = result.replace(regex, '<mark class="bg-accent/30 text-inherit rounded px-0.5">$1</mark>');
        });
        return result;
    }

    function showResults(results, query) {
        if (!results.length) {
            dropdown.classList.add('hidden');
            return;
        }
        currentIndex = -1;
        dropdown.innerHTML = results.map((name, i) =>
            `<div class="autocomplete-item px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 hover:bg-accent/10 cursor-pointer transition-colors" data-index="${i}" data-value="${name.replace(/"/g, '&quot;')}">${highlight(name, query)}</div>`
        ).join('');
        dropdown.classList.remove('hidden');
    }

    input.addEventListener('input', function() {
        const q = this.value.trim();
        clearTimeout(debounceTimer);
        if (q.length < 2) {
            dropdown.classList.add('hidden');
            return;
        }
        debounceTimer = setTimeout(() => {
            fetch('/FloatSniper/api/search_skins.php?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(data => showResults(data, q))
                .catch(() => dropdown.classList.add('hidden'));
        }, 200);
    });

    dropdown.addEventListener('click', function(e) {
        const item = e.target.closest('.autocomplete-item');
        if (item) {
            input.value = item.dataset.value;
            dropdown.classList.add('hidden');
        }
    });

    input.addEventListener('keydown', function(e) {
        const items = dropdown.querySelectorAll('.autocomplete-item');
        if (!items.length || dropdown.classList.contains('hidden')) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            currentIndex = Math.min(currentIndex + 1, items.length - 1);
            items.forEach((el, i) => el.classList.toggle('bg-accent/10', i === currentIndex));
            items[currentIndex].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            currentIndex = Math.max(currentIndex - 1, 0);
            items.forEach((el, i) => el.classList.toggle('bg-accent/10', i === currentIndex));
            items[currentIndex].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter' && currentIndex >= 0) {
            e.preventDefault();
            input.value = items[currentIndex].dataset.value;
            dropdown.classList.add('hidden');
        } else if (e.key === 'Escape') {
            dropdown.classList.add('hidden');
        }
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#skin-autocomplete')) {
            dropdown.classList.add('hidden');
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
