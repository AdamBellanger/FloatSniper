<?php
require_once __DIR__ . '/../config/app.php';
$currentUser = currentUser();
?>
<!DOCTYPE html>
<html lang="<?= getLang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?= csrfMeta() ?>
    <title><?= $pageTitle ?? 'FloatSniper' ?></title>
    <link rel="icon" type="image/x-icon" href="/public/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/public/favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/public/favicon-16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/public/apple-touch-icon.png">
    <!-- ↓ DOIT être avant tailwind pour éviter le flash blanc au chargement -->
    <script>
        (function() {
            var d = document.documentElement;
            var saved = localStorage.getItem('theme');
            var isDark = saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches);
            if (isDark) {
                d.classList.add('dark');
                d.style.backgroundColor = '#0a0a0f';
            } else {
                d.style.backgroundColor = '#f8f9fb';
            }
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        dark: {
                            900: '#0a0a0f',
                            800: '#0f0f17',
                            700: '#161622',
                            600: '#1e1e2e',
                            500: '#2a2a3d',
                        },
                        light: {
                            900: '#f8f9fb',
                            800: '#ffffff',
                            700: '#f1f3f8',
                            600: '#e8ebf2',
                            500: '#d1d5e0',
                        },
                        accent: {
                            DEFAULT: '#6c5ce7',
                            light: '#a29bfe',
                            dark: '#5a4bd1',
                        },
                        success: '#00cec9',
                        warning: '#fdcb6e',
                        danger: '#ff7675',
                    }
                }
            }
        }
    </script>
    <!-- Sync langue localStorage → session si besoin -->
    <script>
        (function() {
            var lang = localStorage.getItem('lang');
            if (lang && !new URLSearchParams(window.location.search).has('lang')) {
                var serverLang = '<?= getLang() ?>';
                if (lang !== serverLang) {
                    var url = new URL(window.location.href);
                    url.searchParams.set('lang', lang);
                    window.location.replace(url.toString());
                }
            }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }

        /* Transition globale douce pour le changement de thème */
        html.theme-transition,
        html.theme-transition *,
        html.theme-transition *::before,
        html.theme-transition *::after {
            transition: background-color 500ms ease,
                        border-color 500ms ease,
                        color 400ms ease,
                        box-shadow 500ms ease !important;
        }

        /* Shine effect on accent buttons */
        .btn-shine {
            position: relative;
            overflow: hidden;
        }
        .btn-shine::before {
            content: "";
            position: absolute;
            top: 0;
            left: -150%;
            width: 60%;
            height: 100%;
            background: linear-gradient(
                to right,
                rgba(255, 255, 255, 0) 0%,
                rgba(255, 255, 255, 0.5) 50%,
                rgba(255, 255, 255, 0) 100%
            );
            transform: skewX(-25deg);
            pointer-events: none;
        }
        .btn-shine:hover::before {
            animation: shine 0.6s ease-in-out;
        }
        .btn-shine-wide:hover::before {
            animation: shine 1s ease-in-out;
        }
        @keyframes shine {
            0% { left: -150%; }
            100% { left: 150%; }
        }

        /* Scrollbar dark */
        .dark ::-webkit-scrollbar { width: 6px; }
        .dark ::-webkit-scrollbar-track { background: #0f0f17; }
        .dark ::-webkit-scrollbar-thumb { background: #2a2a3d; border-radius: 3px; }
        .dark ::-webkit-scrollbar-thumb:hover { background: #6c5ce7; }

        /* Scrollbar light */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f1f3f8; }
        ::-webkit-scrollbar-thumb { background: #d1d5e0; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #6c5ce7; }

        /* Hide scrollbar on autocomplete dropdowns while keeping scroll */
        .ac-results::-webkit-scrollbar,
        [id$="-dropdown"]::-webkit-scrollbar { width: 0; display: none; }
        .ac-results,
        [id$="-dropdown"] { -ms-overflow-style: none; scrollbar-width: none; }

        /* Sidebar nav link */
        .sidebar-link {
            position: relative;
            transition: all 0.2s ease;
        }
        .sidebar-link::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 0;
            background: #6c5ce7;
            border-radius: 0 4px 4px 0;
            transition: height 0.2s ease;
        }
        .sidebar-link:hover::before,
        .sidebar-link.active::before {
            height: 60%;
        }
        .sidebar-link.active {
            background: linear-gradient(90deg, rgba(108, 92, 231, 0.12) 0%, transparent 100%);
        }

        /* Logo crosshair rotation */
        .logo-group:hover .logo-crosshair {
            animation: crosshairSpin 0.8s ease-in-out;
        }
        @keyframes crosshairSpin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(90deg); }
        }

        /* Plan badge glow */
        .plan-badge-pro {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            box-shadow: 0 0 12px rgba(99, 102, 241, 0.35);
        }
        .plan-badge-premium {
            background: linear-gradient(135deg, #f59e0b, #ef4444);
            box-shadow: 0 0 12px rgba(245, 158, 11, 0.35);
        }

        /* Mobile sidebar overlay */
        .sidebar-overlay {
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }
        .sidebar-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }
    </style>
</head>
<body class="bg-light-900 dark:bg-dark-900 text-gray-700 dark:text-gray-200 min-h-screen">

    <!-- Mobile overlay -->
    <div id="sidebar-overlay" class="sidebar-overlay fixed inset-0 bg-black/50 backdrop-blur-sm z-40 lg:hidden" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed top-0 left-0 h-full w-60 bg-light-800/95 dark:bg-dark-800/95 backdrop-blur-xl border-r border-light-500/20 dark:border-dark-500/20 z-50 flex flex-col -translate-x-full lg:translate-x-0 transition-transform duration-300">

        <!-- Logo -->
        <div class="px-5 py-4">
            <a href="/FloatSniper/" class="flex items-center gap-2.5 logo-group">
                <svg class="w-8 h-8 flex-shrink-0" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="20" cy="20" r="18" stroke="#6c5ce7" stroke-width="2" opacity="0.3"/>
                    <circle cx="20" cy="20" r="13" stroke="#6c5ce7" stroke-width="2" opacity="0.5"/>
                    <circle cx="20" cy="20" r="4" fill="#6c5ce7"/>
                    <g class="logo-crosshair" style="transform-origin: 20px 20px">
                        <line x1="20" y1="2" x2="20" y2="10" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/>
                        <line x1="20" y1="30" x2="20" y2="38" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/>
                        <line x1="2" y1="20" x2="10" y2="20" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/>
                        <line x1="30" y1="20" x2="38" y2="20" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/>
                    </g>
                    <circle cx="20" cy="20" r="1.5" fill="#00cec9"/>
                </svg>
                <div>
                    <span class="text-base font-extrabold text-gray-900 dark:text-white">Float</span><span class="text-base font-extrabold text-accent">Sniper</span>
                </div>
            </a>
        </div>

        <!-- Section label -->
        <div class="px-5 mb-1.5">
            <span class="text-[10px] font-bold uppercase tracking-[0.15em] text-gray-400/60 dark:text-gray-600"><?= getLang() === 'fr' ? 'Menu' : 'Menu' ?></span>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-2.5 space-y-0.5 overflow-y-auto">
            <?php
            $navItems = [
                ['url' => '/FloatSniper/', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'label' => __('nav_dashboard')],
                ['url' => '/FloatSniper/views/tracker.php', 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'label' => __('nav_tracker')],
                ['url' => '/FloatSniper/views/deals.php', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'label' => __('nav_deals')],
                ['url' => '/FloatSniper/views/alerts.php', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'label' => __('nav_alerts')],
                ['url' => '/FloatSniper/views/watchlist.php', 'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z', 'label' => __('nav_watchlist')],
                ['url' => '/FloatSniper/views/compare.php', 'icon' => 'M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3', 'label' => __('nav_compare')],
                ['url' => '/FloatSniper/views/trending.php', 'icon' => 'M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z', 'label' => __('nav_trending')],
            ];

            // Portfolio — only visible if user has Steam linked
            if ($currentUser && !empty($currentUser['steam_id'])) {
                $navItems[] = ['url' => '/FloatSniper/views/portfolio.php', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'label' => __('nav_portfolio')];
            }

            // Admin — only visible for admins
            if ($currentUser && !empty($currentUser['is_admin'])) {
                $navItems[] = ['url' => '/FloatSniper/views/admin.php', 'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', 'label' => __('nav_admin') ?? 'Admin'];
            }

            $currentPage = $_SERVER['REQUEST_URI'];
            foreach ($navItems as $item):
                $isActive = ($currentPage === $item['url'] ||
                            ($item['url'] === '/FloatSniper/' && $currentPage === '/FloatSniper/index.php'));
            ?>
                <a href="<?= $item['url'] ?>" class="sidebar-link <?= $isActive ? 'active text-accent' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200' ?> flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium">
                    <div class="w-7 h-7 rounded-lg flex items-center justify-center <?= $isActive ? 'bg-accent/15' : 'bg-light-600/40 dark:bg-dark-600/40' ?> transition-colors">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="<?= $item['icon'] ?>"/>
                        </svg>
                    </div>
                    <?= $item['label'] ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Bottom section -->
        <div class="p-3 space-y-2">
            <!-- Settings link -->
            <?php $isSettings = strpos($currentPage, 'settings') !== false; ?>
            <a href="/FloatSniper/views/settings.php" class="sidebar-link <?= $isSettings ? 'active text-accent' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200' ?> flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-medium">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center <?= $isSettings ? 'bg-accent/15' : 'bg-light-600/40 dark:bg-dark-600/40' ?> transition-colors">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <?= __('nav_settings') ?>
            </a>

            <!-- Theme + Lang buttons on same line -->
            <div class="flex items-center gap-1.5 px-1">
                <button id="themeToggle" class="flex-1 flex items-center justify-center gap-1.5 px-2 py-1.5 rounded-lg text-[11px] font-medium text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 bg-light-600/30 dark:bg-dark-600/30 hover:bg-light-600/60 dark:hover:bg-dark-600/60 transition-all" title="<?= __('dark_mode') ?>">
                    <svg class="w-3.5 h-3.5 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <svg class="w-3.5 h-3.5 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    <span class="dark:hidden"><?= __('dark_mode') ?></span>
                    <span class="hidden dark:inline"><?= __('light_mode') ?></span>
                </button>

                <?php $otherLang = getLang() === 'fr' ? 'en' : 'fr'; ?>
                <a href="?lang=<?= $otherLang ?>" id="langToggle" class="flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-lg text-[11px] font-bold text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 bg-light-600/30 dark:bg-dark-600/30 hover:bg-light-600/60 dark:hover:bg-dark-600/60 transition-all uppercase">
                    <?= strtoupper($otherLang) ?>
                </a>
            </div>

            <!-- User card -->
            <?php if ($currentUser): ?>
                <div class="bg-light-700/50 dark:bg-dark-700/50 rounded-xl p-3 border border-light-500/20 dark:border-dark-500/20">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center overflow-hidden ring-2 ring-accent/20 <?= !empty($currentUser['avatar']) ? '' : 'bg-gradient-to-br from-accent/20 to-accent/5' ?>">
                            <?php if (!empty($currentUser['avatar'])): ?>
                                <img src="/FloatSniper/public/uploads/avatars/<?= htmlspecialchars($currentUser['avatar']) ?>" alt="Avatar" class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="text-xs font-bold text-accent"><?= strtoupper(substr($currentUser['username'], 0, 2)) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-semibold text-gray-800 dark:text-gray-100 truncate"><?= htmlspecialchars($currentUser['username']) ?></p>
                            <?php
                            $plan = $currentUser['plan'] ?? 'free';
                            $planClass = $plan === 'premium' ? 'plan-badge-premium' : ($plan === 'pro' ? 'plan-badge-pro' : 'bg-gray-400/20 text-gray-500');
                            $planTextClass = $plan !== 'free' ? 'text-white' : '';
                            ?>
                            <span class="inline-flex items-center gap-0.5 px-1.5 py-px rounded text-[9px] font-bold uppercase tracking-wider <?= $planClass ?> <?= $planTextClass ?>">
                                <?php if ($plan === 'pro'): ?>
                                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <?php elseif ($plan === 'premium'): ?>
                                    <svg class="w-2.5 h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 9l4-5h10l4 5-9 13L3 9z"/></svg>
                                <?php endif; ?>
                                <?= $plan ?>
                            </span>
                        </div>
                        <a href="/FloatSniper/views/auth/logout.php" class="p-1.5 rounded-md hover:bg-light-600/50 dark:hover:bg-dark-500/50 text-gray-400 hover:text-danger transition-all" title="<?= __('logout') ?>">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a href="/FloatSniper/views/auth/login.php" class="flex items-center justify-center gap-2 w-full px-4 py-2 bg-accent hover:bg-accent-dark text-white text-xs font-medium rounded-xl transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <?= __('login') ?>
                </a>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Main content -->
    <main class="lg:ml-60 min-h-screen">
        <!-- Top bar -->
        <header class="sticky top-0 z-30 bg-light-900/80 dark:bg-dark-900/80 backdrop-blur-xl border-b border-light-500/20 dark:border-dark-500/20">
            <div class="flex items-center px-6 lg:px-8 py-3">
                <!-- Left: hamburger + title -->
                <div class="flex items-center gap-4 min-w-0 shrink-0">
                    <!-- Mobile hamburger -->
                    <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg hover:bg-light-600/50 dark:hover:bg-dark-600/50 text-gray-500 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <div>
                        <h1 class="text-lg font-bold text-gray-900 dark:text-white"><?= $pageTitle ?? 'Dashboard' ?></h1>
                        <?php if (isset($pageSubtitle)): ?>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5"><?= $pageSubtitle ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Center: Search bar -->
                <div class="flex-1 flex justify-center px-4">
                    <div class="relative hidden md:block w-full max-w-md" id="global-search">
                        <input type="text" id="global-search-input" autocomplete="off" placeholder="<?= __('search_skin') ?>"
                               class="w-full bg-light-700/60 dark:bg-dark-700/60 border border-light-500/30 dark:border-dark-500/30 rounded-xl px-4 py-2 pl-10 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:border-accent/40 focus:ring-2 focus:ring-accent/10 transition-all">
                        <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <div id="global-search-dropdown" class="hidden absolute z-50 w-full mt-1 bg-light-700 dark:bg-dark-600 border border-light-500/50 dark:border-dark-500/50 rounded-xl shadow-xl max-h-80 overflow-y-auto"></div>
                    </div>
                </div>

                <!-- Right: Notifications -->
                <div class="flex items-center gap-3 shrink-0">
                    <?php
                    $unreadAlertCount = 0;
                    if (isLoggedIn()) {
                        $stmtBell = getDB()->prepare("SELECT COUNT(*) FROM alerts WHERE user_id = :uid AND is_read = 0");
                        $stmtBell->execute([':uid' => $_SESSION['user_id']]);
                        $unreadAlertCount = (int)$stmtBell->fetchColumn();
                    }
                    ?>
                    <a href="/FloatSniper/views/alerts.php" class="relative p-2 rounded-xl hover:bg-light-600/50 dark:hover:bg-dark-600/50 transition-colors" title="<?= __('nav_alerts') ?>">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <?php if ($unreadAlertCount > 0): ?>
                        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-accent text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1 animate-pulse"><?= $unreadAlertCount > 99 ? '99+' : $unreadAlertCount ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </header>

        <!-- Page content -->
        <div class="p-6 lg:p-8">
