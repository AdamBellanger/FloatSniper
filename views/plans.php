<?php
require_once __DIR__ . '/../config/app.php';
requireAuth();
require_once __DIR__ . '/../api/StripeClient.php';

$db = getDB();
$userId = $_SESSION['user_id'];
$currentUser = currentUser();
$userPlan = $currentUser['plan'] ?? 'free';
$paymentStatus = $_GET['payment'] ?? '';
$isDesktopReturn = !empty($_GET['desktop']);

// Si retour depuis paiement dans l'app desktop → afficher page de retour standalone
if ($isDesktopReturn && in_array($paymentStatus, ['success', 'cancel', 'upgraded'])) {
    $isSuccess = $paymentStatus !== 'cancel';
    $msg = $isSuccess
        ? (getLang() === 'fr' ? 'Paiement effectué !' : 'Payment successful!')
        : (getLang() === 'fr' ? 'Paiement annulé' : 'Payment cancelled');
    $desc = $isSuccess
        ? (getLang() === 'fr' ? 'Votre plan a été mis à jour. Retournez dans l\'application FloatSniper pour continuer.' : 'Your plan has been updated. Return to the FloatSniper app to continue.')
        : (getLang() === 'fr' ? 'Votre paiement a été annulé. Aucun montant n\'a été débité.' : 'Your payment was cancelled. No amount was charged.');
    ?>
<!DOCTYPE html>
<html lang="<?= getLang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FloatSniper</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: { extend: { colors: {
                dark: { 900: '#0a0a0f', 800: '#0f0f17', 700: '#161622', 600: '#1e1e2e', 500: '#2a2a3d' },
                accent: { DEFAULT: '#6c5ce7', dark: '#5a4bd1' },
                success: '#00b894', warning: '#fdcb6e',
            }}}
        }
    </script>
    <script>(function(){const s=localStorage.getItem('theme');if(s==='dark'||(!s&&window.matchMedia('(prefers-color-scheme: dark)').matches)){document.documentElement.classList.add('dark');}})()</script>
    <link rel="icon" type="image/x-icon" href="/public/favicon.ico">
    <style>
        *{font-family:'Inter',system-ui,sans-serif;}
        @keyframes float{0%,100%{transform:translateY(0)}50%{transform:translateY(-10px)}}
        @keyframes crosshairSpin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}
        .float-animation{animation:float 3s ease-in-out infinite}
        .logo-crosshair{animation:crosshairSpin 8s linear infinite;transform-origin:20px 20px}
    </style>
</head>
<body class="bg-light-900 dark:bg-dark-900 min-h-screen flex items-center justify-center p-6">
    <div class="text-center max-w-lg mx-auto">
        <div class="mx-auto mb-8 float-animation" style="width:56px;height:56px;">
            <svg viewBox="0 0 40 40" fill="none" style="width:56px;height:56px;">
                <circle cx="20" cy="20" r="13" stroke="#6c5ce7" stroke-width="2" opacity="0.5"/>
                <circle cx="20" cy="20" r="4" fill="#6c5ce7"/>
                <g class="logo-crosshair">
                    <line x1="20" y1="2" x2="20" y2="10" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/>
                    <line x1="20" y1="30" x2="20" y2="38" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/>
                    <line x1="2" y1="20" x2="10" y2="20" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/>
                    <line x1="30" y1="20" x2="38" y2="20" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/>
                </g>
                <circle cx="20" cy="20" r="1.5" fill="#00cec9"/>
            </svg>
        </div>
        <div class="w-14 h-14 mx-auto mb-5 rounded-xl flex items-center justify-center <?= $isSuccess ? 'bg-green-500/20' : 'bg-yellow-500/20' ?>">
            <?php if ($isSuccess): ?>
                <svg class="w-7 h-7 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <?php else: ?>
                <svg class="w-7 h-7 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            <?php endif; ?>
        </div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-3"><?= $msg ?></h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-8 max-w-sm mx-auto leading-relaxed"><?= $desc ?></p>
        <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="https://floatsniper.app" class="px-6 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-xl transition-all hover:shadow-lg hover:shadow-accent/20">
                <?= getLang() === 'fr' ? 'Ouvrir FloatSniper' : 'Open FloatSniper' ?>
            </a>
            <button onclick="window.close()" class="px-6 py-2.5 bg-gray-100 dark:bg-dark-700 hover:bg-gray-200 dark:hover:bg-dark-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-xl border border-gray-200 dark:border-dark-500 transition-all">
                <?= getLang() === 'fr' ? 'Fermer cet onglet' : 'Close this tab' ?>
            </button>
        </div>
    </div>
</body>
</html>
    <?php
    exit;
}

// Fallback: quand l'user revient de Stripe avec success, vérifier son abonnement via l'API
if ($paymentStatus === 'success' && $currentUser['stripe_customer_id']) {
    $stripe = new StripeClient();
    $subs = $stripe->listSubscriptions($currentUser['stripe_customer_id']);

    if (!empty($subs['data'])) {
        foreach ($subs['data'] as $sub) {
            if ($sub['status'] === 'active' || $sub['status'] === 'trialing') {
                $priceId = $sub['items']['data'][0]['price']['id'] ?? null;
                $newPlan = STRIPE_PRICE_TO_PLAN[$priceId] ?? null;

                if ($newPlan && $newPlan !== $userPlan) {
                    $stmt = $db->prepare("UPDATE users SET plan = :plan, stripe_subscription_id = :sid WHERE id = :uid");
                    $stmt->execute([':plan' => $newPlan, ':sid' => $sub['id'], ':uid' => $userId]);
                    // Redirect pour recharger avec le bon plan partout (header, sidebar, etc.)
                    header('Location: /FloatSniper/views/plans.php?payment=upgraded');
                    exit;
                }
                break;
            }
        }
    }
}

$pageTitle = __('plans_title');
$pageSubtitle = __('plans_subtitle');
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($paymentStatus === 'success' || $paymentStatus === 'upgraded'): ?>
    <div data-animate class="bg-green-500/10 border border-green-500/20 rounded-xl px-5 py-4 mb-6">
        <p class="text-sm text-green-400 font-medium"><?= __('payment_success') ?></p>
    </div>
<?php elseif ($paymentStatus === 'crypto_pending'): ?>
    <div data-animate class="bg-orange-500/10 border border-orange-500/20 rounded-xl px-5 py-4 mb-6">
        <p class="text-sm text-orange-400 font-medium">
            <svg class="w-4 h-4 inline -mt-0.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <?= getLang() === 'fr' ? 'Paiement crypto en attente de confirmation. Votre plan sera mis à jour automatiquement une fois la transaction confirmée sur la blockchain.' : 'Crypto payment pending confirmation. Your plan will be upgraded automatically once the transaction is confirmed on the blockchain.' ?>
        </p>
    </div>
<?php elseif ($paymentStatus === 'cancel'): ?>
    <div data-animate class="bg-yellow-500/10 border border-yellow-500/20 rounded-xl px-5 py-4 mb-6">
        <p class="text-sm text-yellow-400 font-medium"><?= __('payment_cancelled') ?></p>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-5xl mx-auto">

    <!-- FREE -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border <?= $userPlan === 'free' ? 'border-accent' : 'border-light-500/30 dark:border-dark-500/30' ?> rounded-2xl p-6 relative flex flex-col">
        <?php if ($userPlan === 'free'): ?>
            <div class="absolute -top-2.5 left-1/2 -translate-x-1/2 px-3 py-0.5 bg-accent text-white text-[10px] font-bold rounded-full uppercase"><?= __('current_plan') ?></div>
        <?php endif; ?>

        <div class="text-center mb-6">
            <div class="w-10 h-10 bg-gray-100 dark:bg-dark-600 rounded-xl flex items-center justify-center mx-auto mb-3">
                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Free</h3>
            <div class="mt-3">
                <span class="text-3xl font-bold text-gray-900 dark:text-white"><?= formatPrice(0) ?></span>
                <span class="text-sm text-gray-400"><?= __('per_month') ?></span>
            </div>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-2"><?= __('free_plan_desc') ?></p>
        </div>

        <ul class="space-y-3 flex-1 mb-6">
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('tracked_skins_count', 5) ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('scan_5min') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('email_alerts_plan') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('csfloat_only') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-400">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <span class="line-through"><?= __('advanced_float') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-400">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <span class="line-through"><?= __('multi_marketplace') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-400">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <span class="line-through"><?= __('discord_webhook_plan') ?></span>
            </li>
        </ul>

        <button disabled class="w-full py-2.5 bg-light-600 dark:bg-dark-500 text-gray-400 text-sm font-medium rounded-lg cursor-default">
            <?= $userPlan === 'free' ? __('current_plan') : __('free_label') ?>
        </button>
    </div>

    <!-- PRO -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border-2 <?= $userPlan === 'pro' ? 'border-accent' : 'border-accent/50' ?> rounded-2xl p-6 relative flex flex-col scale-[1.02] shadow-xl shadow-accent/5">
        <?php if ($userPlan === 'pro'): ?>
            <div class="absolute -top-2.5 left-1/2 -translate-x-1/2 px-3 py-0.5 bg-accent text-white text-[10px] font-bold rounded-full uppercase"><?= __('current_plan') ?></div>
        <?php else: ?>
            <div class="absolute -top-2.5 left-1/2 -translate-x-1/2 px-3 py-0.5 bg-accent text-white text-[10px] font-bold rounded-full uppercase"><?= __('popular') ?></div>
        <?php endif; ?>

        <div class="text-center mb-6">
            <div class="w-10 h-10 bg-gradient-to-br from-blue-500/15 to-indigo-500/10 rounded-xl flex items-center justify-center mx-auto mb-3">
                <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
            <h3 class="text-lg font-bold bg-gradient-to-r from-blue-500 to-indigo-500 bg-clip-text text-transparent">Pro</h3>
            <div class="mt-3">
                <span class="text-3xl font-bold text-gray-900 dark:text-white"><?= planPrice('pro') ?></span>
                <span class="text-sm text-gray-400"><?= __('per_month') ?></span>
            </div>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-2"><?= __('pro_plan_desc') ?></p>
        </div>

        <ul class="space-y-3 flex-1 mb-6">
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('tracked_skins_count', 25) ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('scan_1min') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('email_alerts_plan') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><strong><?= __('advanced_float') ?></strong></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><strong><?= __('multi_marketplace') ?></strong> (CSFloat, Skinport, DMarket, Waxpeer, Steam)</span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-400">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <span class="line-through"><?= getLang() === 'fr' ? 'Marketplaces exclusives (SkinBaron, BitSkins, Buff Market)' : 'Exclusive marketplaces (SkinBaron, BitSkins, Buff Market)' ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-400">
                <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <span class="line-through"><?= __('discord_webhook_plan') ?></span>
            </li>
        </ul>

        <?php if ($userPlan === 'pro'): ?>
            <a href="/FloatSniper/api/stripe_portal.php" class="block w-full py-2.5 bg-accent/20 text-accent text-sm font-medium rounded-lg text-center hover:bg-accent/30 transition-colors"><?= __('manage_subscription') ?></a>
        <?php else: ?>
            <button onclick="checkout('pro')" class="stripe-btn w-full py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-lg transition-colors">
                <?= __('upgrade_pro') ?>
            </button>
        <?php endif; ?>
    </div>

    <!-- PREMIUM -->
    <div data-animate class="bg-light-800 dark:bg-dark-700 border <?= $userPlan === 'premium' ? 'border-accent' : 'border-light-500/30 dark:border-dark-500/30' ?> rounded-2xl p-6 relative flex flex-col">
        <?php if ($userPlan === 'premium'): ?>
            <div class="absolute -top-2.5 left-1/2 -translate-x-1/2 px-3 py-0.5 bg-accent text-white text-[10px] font-bold rounded-full uppercase"><?= __('current_plan') ?></div>
        <?php endif; ?>

        <div class="text-center mb-6">
            <div class="w-10 h-10 bg-gradient-to-br from-amber-500/15 to-red-500/10 rounded-xl flex items-center justify-center mx-auto mb-3">
                <svg class="w-5 h-5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9l4-5h10l4 5-9 13L3 9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9h18M8 4l-1 5 5 13M16 4l1 5-5 13"/></svg>
            </div>
            <h3 class="text-lg font-bold bg-gradient-to-r from-amber-500 to-red-500 bg-clip-text text-transparent">Premium</h3>
            <div class="mt-3">
                <span class="text-3xl font-bold text-gray-900 dark:text-white"><?= planPrice('premium') ?></span>
                <span class="text-sm text-gray-400"><?= __('per_month') ?></span>
            </div>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-2"><?= __('premium_plan_desc') ?></p>
        </div>

        <ul class="space-y-3 flex-1 mb-6">
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('unlimited_tracked') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('scan_15sec') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('email_alerts_plan') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('advanced_float') ?></span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= __('multi_marketplace') ?> (CSFloat, Skinport, DMarket, Waxpeer, Steam)</span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-amber-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><strong><?= getLang() === 'fr' ? 'Marketplaces exclusives' : 'Exclusive marketplaces' ?></strong> (SkinBaron, BitSkins, Buff Market)</span>
            </li>
            <li class="flex items-center gap-2.5 text-sm text-gray-600 dark:text-gray-300">
                <svg class="w-4 h-4 text-warning flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><strong><?= __('discord_webhook_plan') ?></strong></span>
            </li>
        </ul>

        <?php if ($userPlan === 'premium'): ?>
            <a href="/FloatSniper/api/stripe_portal.php" class="block w-full py-2.5 bg-accent/20 text-accent text-sm font-medium rounded-lg text-center hover:bg-accent/30 transition-colors"><?= __('manage_subscription') ?></a>
        <?php else: ?>
            <button onclick="checkout('premium')" class="stripe-btn w-full py-2.5 bg-gray-800 dark:bg-white hover:bg-gray-700 dark:hover:bg-gray-100 text-white dark:text-gray-900 text-sm font-medium rounded-lg transition-colors">
                <?= __('upgrade_premium') ?>
            </button>
        <?php endif; ?>
    </div>

</div>

<!-- FAQ -->
<div data-animate class="mt-10 max-w-3xl mx-auto">
    <h2 class="text-lg font-semibold text-gray-900 dark:text-white text-center mb-6"><?= __('faq_title') ?></h2>
    <div class="space-y-3">
        <div class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
            <h3 class="text-sm font-medium text-gray-800 dark:text-gray-200"><?= __('faq_q1') ?></h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2"><?= __('faq_a1') ?></p>
        </div>
        <div class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
            <h3 class="text-sm font-medium text-gray-800 dark:text-gray-200"><?= __('faq_q2') ?></h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2"><?= __('faq_a2') ?></p>
        </div>
        <div class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl p-5">
            <h3 class="text-sm font-medium text-gray-800 dark:text-gray-200"><?= __('faq_q3') ?></h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2"><?= __('faq_a3') ?></p>
        </div>
    </div>
</div>

<!-- Payment Method Modal -->
<div id="payment-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="closePaymentModal()"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-sm">
        <div class="bg-light-800 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-2xl p-6 shadow-2xl">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-base font-bold text-gray-900 dark:text-white"><?= getLang() === 'fr' ? 'Méthode de paiement' : 'Payment method' ?></h3>
                <button onclick="closePaymentModal()" class="p-1 rounded-lg hover:bg-light-600/50 dark:hover:bg-dark-500/50 text-gray-400 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4" id="modal-plan-label"></p>

            <div class="space-y-2.5">
                <!-- Credit Card (Stripe) -->
                <button onclick="processPayment('stripe')" class="payment-method-btn w-full flex items-center gap-3 px-4 py-3 rounded-xl border border-light-500/30 dark:border-dark-500/30 hover:border-accent/50 hover:bg-accent/5 transition-all text-left group">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-100 group-hover:text-accent transition-colors"><?= getLang() === 'fr' ? 'Carte bancaire' : 'Credit Card' ?></p>
                        <p class="text-[11px] text-gray-400">Visa, Mastercard, Amex</p>
                    </div>
                    <svg class="w-4 h-4 text-gray-400 group-hover:text-accent transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>

                <!-- PayPal -->
                <button onclick="processPayment('paypal')" class="payment-method-btn w-full flex items-center gap-3 px-4 py-3 rounded-xl border border-light-500/30 dark:border-dark-500/30 hover:border-[#0070ba]/50 hover:bg-[#0070ba]/5 transition-all text-left group">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#003087] to-[#0070ba] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944 2.59A.859.859 0 0 1 5.79 1.9h5.765c2.725 0 4.763.726 5.528 2.782.324.87.41 1.83.272 2.847l-.013.07v.618l.455.258c.395.2.718.443.97.734.528.611.83 1.404.876 2.352.047.983-.13 2.146-.527 3.104-.461 1.112-1.136 2.024-2.006 2.71-.817.643-1.788 1.088-2.886 1.323-.568.122-1.186.182-1.84.19H11.83a1.072 1.072 0 0 0-1.058.907l-.025.135-.45 2.857-.017.1a.266.266 0 0 1-.263.227H7.076z"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-100 group-hover:text-[#0070ba] transition-colors">PayPal</p>
                        <p class="text-[11px] text-gray-400"><?= getLang() === 'fr' ? 'Paiement sécurisé' : 'Secure payment' ?></p>
                    </div>
                    <svg class="w-4 h-4 text-gray-400 group-hover:text-[#0070ba] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>

                <!-- Crypto (Coinbase Commerce) -->
                <button onclick="processPayment('crypto')" class="payment-method-btn w-full flex items-center gap-3 px-4 py-3 rounded-xl border border-light-500/30 dark:border-dark-500/30 hover:border-[#f7931a]/50 hover:bg-[#f7931a]/5 transition-all text-left group">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-[#f7931a] to-[#e8a838] flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12.5 2a10.5 10.5 0 1 0 0 21 10.5 10.5 0 0 0 0-21zm.68 15.67v1.15h-1.36v-1.12c-1.15-.08-2.28-.46-2.86-.93l.5-1.47c.64.44 1.54.8 2.5.8.86 0 1.45-.35 1.45-.92 0-.54-.49-.87-1.6-1.22-1.57-.5-2.68-1.16-2.68-2.55 0-1.22.87-2.18 2.37-2.48V7.78h1.36v1.05c.93.06 1.7.3 2.24.62l-.46 1.43c-.6-.34-1.35-.61-2.18-.61-.93 0-1.3.42-1.3.84 0 .5.53.78 1.78 1.2 1.7.57 2.52 1.3 2.52 2.6 0 1.27-.92 2.28-2.48 2.56z"/>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-100 group-hover:text-[#f7931a] transition-colors">Crypto</p>
                        <p class="text-[11px] text-gray-400">BTC, ETH, USDT, USDC...</p>
                    </div>
                    <svg class="w-4 h-4 text-gray-400 group-hover:text-[#f7931a] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            <p class="text-[10px] text-gray-400 dark:text-gray-500 text-center mt-4">
                <svg class="w-3 h-3 inline -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <?= getLang() === 'fr' ? 'Paiement 100% sécurisé et chiffré' : '100% secure & encrypted payment' ?>
            </p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
let selectedPlan = null;

function checkout(plan) {
    selectedPlan = plan;
    const planName = plan.charAt(0).toUpperCase() + plan.slice(1);
    const prices = { pro: '<?= planPrice('pro') ?>', premium: '<?= planPrice('premium') ?>' };
    document.getElementById('modal-plan-label').innerHTML = planName + ' — <strong>' + prices[plan] + '</strong><?= __('per_month') ?>';
    document.getElementById('payment-modal').classList.remove('hidden');
}

function closePaymentModal() {
    document.getElementById('payment-modal').classList.add('hidden');
    selectedPlan = null;
}

function processPayment(method) {
    if (!selectedPlan) return;

    // Disable all buttons in modal
    document.querySelectorAll('.payment-method-btn').forEach(b => {
        b.disabled = true;
        b.style.opacity = '0.5';
        b.style.pointerEvents = 'none';
    });

    const endpoints = {
        stripe: '/api/stripe_checkout.php',
        paypal: '/api/paypal_checkout.php',
        crypto: '/api/coinbase_checkout.php',
    };
    const endpoint = endpoints[method] || endpoints.stripe;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const formData = new FormData();
    formData.append('plan', selectedPlan);
    formData.append('csrf_token', csrfToken);

    fetch(endpoint, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
        if (data.url) {
            window.location.href = data.url;
            // In desktop app, the page doesn't navigate away (Electron intercepts
            // external URLs and opens them in the system browser), so re-enable buttons.
            setTimeout(resetModal, 300);
        } else {
            alert(data.error || 'Error');
            resetModal();
        }
    })
    .catch(() => {
        alert('<?= getLang() === 'fr' ? 'Erreur de connexion' : 'Connection error' ?>');
        resetModal();
    });
}

function resetModal() {
    document.querySelectorAll('.payment-method-btn').forEach(b => {
        b.disabled = false;
        b.style.opacity = '';
        b.style.pointerEvents = '';
    });
}

// Close modal on Escape
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') closePaymentModal();
});
</script>
