<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../api/SkinImageHelper.php';
?>
<!DOCTYPE html>
<html lang="<?= getLang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('landing_title') ?></title>
    <link rel="icon" type="image/x-icon" href="/public/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="/public/favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/public/favicon-16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/public/apple-touch-icon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        dark: { 900: '#0a0a0f', 800: '#0f0f17', 700: '#161622', 600: '#1e1e2e', 500: '#2a2a3d' },
                        light: { 900: '#f8f9fb', 800: '#ffffff', 700: '#f1f3f8', 600: '#e8ebf2', 500: '#d1d5e0' },
                        accent: { DEFAULT: '#6c5ce7', light: '#a29bfe', dark: '#5a4bd1' },
                        success: '#00cec9',
                        warning: '#fdcb6e',
                        danger: '#ff7675',
                    }
                }
            }
        }
    </script>
    <script>
        (function() {
            const saved = localStorage.getItem('theme');
            if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
            const lang = localStorage.getItem('lang');
            if (lang && !new URLSearchParams(window.location.search).has('lang')) {
                const serverLang = '<?= getLang() ?>';
                if (lang !== serverLang) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('lang', lang);
                    window.location.replace(url.toString());
                }
            }
        })();
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        html { scroll-behavior: smooth; }
        /* Sponsor icons — gris par défaut, couleur au hover */
        .sponsor-icon { filter: grayscale(1) brightness(0.3) opacity(0.6); color: #374151; }
        .dark .sponsor-icon { filter: grayscale(1) brightness(2) opacity(0.5); color: #9ca3af; }
        .sponsor-card:hover .sponsor-icon { filter: grayscale(0) brightness(1) opacity(1); color: var(--brand-color); }
        .sponsor-card.skinbaron-card:hover .sponsor-icon { filter: grayscale(0) brightness(0.6) opacity(1) sepia(1) saturate(3) hue-rotate(100deg); }
        html.theme-transition, html.theme-transition *, html.theme-transition *::before, html.theme-transition *::after {
            transition: background-color 500ms ease, border-color 500ms ease, color 400ms ease !important;
        }

        /* Logo crosshair animation */
        .logo-crosshair { transition: transform 0.3s ease; }
        .logo-group:hover .logo-crosshair { transform: rotate(90deg); }

        /* Gradient text */
        .gradient-text {
            background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 40%, #00cec9 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Hero glow */
        .hero-glow {
            position: absolute;
            width: 600px;
            height: 600px;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.12;
            pointer-events: none;
        }

        /* Scroll animations */
        .reveal { opacity: 0; transform: translateY(40px); transition: opacity 0.7s cubic-bezier(0.16, 1, 0.3, 1), transform 0.7s cubic-bezier(0.16, 1, 0.3, 1); }
        .reveal.visible { opacity: 1; transform: translateY(0); }
        .reveal-delay-1 { transition-delay: 0.1s; }
        .reveal-delay-2 { transition-delay: 0.2s; }
        .reveal-delay-3 { transition-delay: 0.3s; }
        .reveal-delay-4 { transition-delay: 0.4s; }
        .reveal-delay-5 { transition-delay: 0.5s; }

        /* Card hover */
        .feature-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
        }
        .feature-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(108, 92, 231, 0.08);
        }

        /* Stat counter animation */
        .stat-number { font-variant-numeric: tabular-nums; }


        /* Pricing highlight */
        .pricing-popular {
            background: linear-gradient(135deg, rgba(108,92,231,0.05) 0%, rgba(0,206,201,0.03) 100%);
        }
        .dark .pricing-popular {
            background: linear-gradient(135deg, rgba(108,92,231,0.1) 0%, rgba(0,206,201,0.05) 100%);
        }

        /* Floating dots background */
        .dot-pattern {
            background-image: radial-gradient(circle, rgba(108,92,231,0.08) 1px, transparent 1px);
            background-size: 24px 24px;
        }
        .dark .dot-pattern {
            background-image: radial-gradient(circle, rgba(108,92,231,0.12) 1px, transparent 1px);
        }

        /* Shine effect */
        .btn-shine { position: relative; overflow: hidden; }
        .btn-shine::before {
            content: "";
            position: absolute;
            top: 0;
            left: -150%;
            width: 60%;
            height: 100%;
            background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.4) 50%, rgba(255,255,255,0) 100%);
            transform: skewX(-25deg);
            pointer-events: none;
        }
        .btn-shine:hover::before { animation: shine 0.7s ease-in-out; }
        @keyframes shine { 0% { left: -150%; } 100% { left: 150%; } }

        /* Bullet traces */
        .bullet-canvas {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            pointer-events: none;
            z-index: 0;
            opacity: 0.22;
        }

/* Scrollbar hidden */
        ::-webkit-scrollbar { width: 0; background: transparent; }
        * { scrollbar-width: none; }

        /* Step connector line */
        .step-connector {
            position: absolute;
            top: 32px;
            left: calc(50% + 40px);
            width: calc(100% - 80px);
            height: 2px;
            background: linear-gradient(90deg, #6c5ce7, #a29bfe);
            opacity: 0.3;
        }

        /* Scroll indicator mouse dot */
        .scroll-dot {
            animation: scrollPulse 2s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }
        @keyframes scrollPulse {
            0% { transform: translateY(0); opacity: 1; }
            50% { transform: translateY(12px); opacity: 0.3; }
            100% { transform: translateY(0); opacity: 1; }
        }
        #scrollHint {
            transition: opacity 0.5s ease, transform 0.5s ease;
        }
        #scrollHint.hidden-scroll {
            opacity: 0 !important;
            transform: translateY(10px);
            pointer-events: none;
        }

        /* Pill navbar */
        .pill-nav > div {
            transition: box-shadow 0.3s ease;
        }
        .pill-nav.nav-scrolled > div {
            box-shadow: 0 8px 32px rgba(0,0,0,0.08), 0 2px 8px rgba(0,0,0,0.04);
        }
        .dark .pill-nav.nav-scrolled > div {
            box-shadow: 0 8px 32px rgba(0,0,0,0.3), 0 2px 8px rgba(0,0,0,0.2);
        }
    </style>
</head>
<body class="bg-light-900 dark:bg-dark-900 text-gray-700 dark:text-gray-200 min-h-screen overflow-x-hidden">
<canvas id="bullet-canvas" class="bullet-canvas"></canvas>
<script>
(function() {
    const canvas = document.getElementById('bullet-canvas');
    const ctx = canvas.getContext('2d');
    const isDark = () => document.documentElement.classList.contains('dark');

    function resize() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    resize();
    window.addEventListener('resize', resize);

    const bullets = Array.from({ length: 40 }, () => createBullet());

    function createBullet(fromScratch = false) {
        const angle = (Math.random() * 30 - 15) * Math.PI / 180;
        const speed = 0.8 + Math.random() * 1.4;
        return {
            x: fromScratch ? -300 : Math.random() * window.innerWidth,
            y: fromScratch ? Math.random() * window.innerHeight : Math.random() * window.innerHeight,
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed,
            length: 220 + Math.random() * 320,
            width: 3 + Math.random() * 3.5,
            alpha: 0.15 + Math.random() * 0.25,
        };
    }

    function draw() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        const color = isDark() ? '108,92,231' : '108,92,231';

        bullets.forEach((b, i) => {
            b.x += b.vx;
            b.y += b.vy;

            // Reset si hors écran
            if (b.x > canvas.width + 200 || b.y < -200 || b.y > canvas.height + 200) {
                bullets[i] = createBullet(true);
                return;
            }

            const speed = Math.sqrt(b.vx * b.vx + b.vy * b.vy);
            const grad = ctx.createLinearGradient(b.x, b.y, b.x - (b.vx / speed) * b.length, b.y - (b.vy / speed) * b.length);
            grad.addColorStop(0, `rgba(${color},${b.alpha})`);
            grad.addColorStop(1, `rgba(${color},0)`);

            ctx.beginPath();
            ctx.moveTo(b.x, b.y);
            ctx.lineTo(b.x - (b.vx / speed) * b.length, b.y - (b.vy / speed) * b.length);
            ctx.strokeStyle = grad;
            ctx.lineWidth = b.width;
            ctx.lineCap = 'round';
            ctx.stroke();

            // Balle — ellipse orientée dans la direction du tir
            const angle = Math.atan2(b.vy, b.vx);
            ctx.save();
            ctx.translate(b.x, b.y);
            ctx.rotate(angle);
            ctx.beginPath();
            ctx.ellipse(0, 0, b.width * 1.8, b.width * 0.55, 0, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(255,255,240,${Math.min(1, b.alpha * 4)})`;
            ctx.fill();
            ctx.restore();
        });

        requestAnimationFrame(draw);
    }

    draw();
})();
</script>

    <!-- ==================== PILL NAVBAR ==================== -->
    <?php $otherLang = getLang() === 'fr' ? 'en' : 'fr'; ?>
    <nav class="fixed top-5 left-1/2 -translate-x-1/2 z-50 pill-nav" id="pillNav">
        <div class="flex items-center gap-2 px-3 py-2 bg-white/80 dark:bg-dark-700/80 backdrop-blur-2xl border border-gray-200/60 dark:border-dark-500/40 rounded-full shadow-lg shadow-black/5 dark:shadow-black/20">
            <!-- Logo -->
            <a href="/" class="flex items-center gap-2 pl-2 pr-3 logo-group">
                <svg class="w-7 h-7" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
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
                <span class="text-base font-extrabold text-gray-900 dark:text-white tracking-tight">Float<span class="text-accent">Sniper</span></span>
            </a>

            <!-- Divider -->
            <div class="w-px h-5 bg-gray-200 dark:bg-dark-500"></div>

            <!-- Lang toggle -->
            <a href="?lang=<?= $otherLang ?>" id="langToggle" class="px-2.5 py-1.5 rounded-full text-xs font-bold text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-dark-500 transition-all uppercase"><?= strtoupper($otherLang) ?></a>

            <!-- Theme toggle -->
            <button id="themeToggle" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-dark-500 transition-all text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <svg class="w-4 h-4 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <svg class="w-4 h-4 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                </svg>
            </button>

            <!-- Divider -->
            <div class="w-px h-5 bg-gray-200 dark:bg-dark-500"></div>

            <!-- Auth buttons -->
            <a href="/views/auth/login.php" class="px-4 py-1.5 text-sm font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white rounded-full hover:bg-gray-100 dark:hover:bg-dark-500 transition-all"><?= __('login') ?></a>
            <a href="/public/downloads/FloatSniper-Setup.exe" title="<?= getLang() === 'fr' ? 'Télécharger l\'app Windows' : 'Download Windows App' ?>" class="flex items-center justify-center w-8 h-8 text-gray-500 dark:text-gray-400 hover:text-accent transition-all rounded-full hover:bg-accent/10">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            </a>
            <a href="/views/auth/register.php" class="btn-shine px-5 py-2 bg-accent hover:bg-accent-dark text-white text-sm font-bold rounded-full transition-all shadow-md shadow-accent/25"><?= __('start_free') ?></a>
        </div>
    </nav>

    <!-- ==================== HERO ==================== -->
    <section class="relative pt-40 overflow-hidden min-h-screen flex flex-col justify-center">
        <!-- Background glows -->
        <div class="hero-glow bg-accent" style="top: -100px; left: -200px;"></div>
        <div class="hero-glow bg-success" style="top: 100px; right: -200px; width: 400px; height: 400px; opacity: 0.06;"></div>

        <div class="max-w-7xl mx-auto w-full px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-16 items-center">
                <!-- Left: Text -->
                <div class="reveal">
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-accent/5 dark:bg-accent/10 border border-accent/15 dark:border-accent/20 rounded-full text-sm font-semibold text-accent mb-8">
                        <span class="w-2.5 h-2.5 bg-success rounded-full animate-pulse"></span>
                        <?= __('realtime_badge') ?>
                    </div>
                    <h1 class="text-4xl lg:text-5xl xl:text-6xl font-black text-gray-900 dark:text-white leading-[1.05] tracking-tight mb-6">
                        <?= __('hero_line1') ?><br>
                        <span class="gradient-text"><?= __('hero_line2') ?></span>
                    </h1>
                    <p class="text-base lg:text-lg text-gray-500 dark:text-gray-400 max-w-xl leading-relaxed mb-8">
                        <?= __('hero_desc') ?>
                    </p>
                    <div class="flex flex-col sm:flex-row items-start gap-4">
                        <a href="/views/auth/register.php" class="btn-shine group inline-flex items-center gap-3 px-8 py-4 bg-accent hover:bg-accent-dark text-white font-bold rounded-2xl transition-all shadow-xl shadow-accent/25 text-base">
                            <?= __('create_free') ?>
                            <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </a>
                        <a href="#features" class="inline-flex items-center gap-3 px-8 py-4 bg-gray-100 dark:bg-dark-600 hover:bg-gray-200 dark:hover:bg-dark-500 text-gray-700 dark:text-gray-300 font-semibold rounded-2xl transition-all text-base">
                            <?= __('see_features') ?>
                        </a>
                    </div>

                    <!-- Quick stats -->
                    <div class="flex items-center gap-8 mt-10 pt-8 border-t border-gray-200/50 dark:border-dark-500/30">
                        <div>
                            <p class="text-3xl font-black text-gray-900 dark:text-white stat-number">500K+</p>
                            <p class="text-xs text-gray-400 mt-1 font-medium uppercase tracking-wider"><?= getLang() === 'fr' ? 'Transactions CS2/jour' : 'CS2 trades/day' ?></p>
                        </div>
                        <div class="w-px h-12 bg-gray-200 dark:bg-dark-500"></div>
                        <div>
                            <p class="text-3xl font-black text-success stat-number">-40%</p>
                            <p class="text-xs text-gray-400 mt-1 font-medium uppercase tracking-wider"><?= getLang() === 'fr' ? 'Sous le prix marché' : 'Below market price' ?></p>
                        </div>
                        <div class="w-px h-12 bg-gray-200 dark:bg-dark-500"></div>
                        <div>
                            <p class="text-3xl font-black text-accent stat-number">15s</p>
                            <p class="text-xs text-gray-400 mt-1 font-medium uppercase tracking-wider"><?= __('scan_interval') ?></p>
                        </div>
                    </div>
                </div>

                <!-- Right: Dashboard mockup -->
                <div class="reveal reveal-delay-2 relative" style="margin-right: -160px;">
                    <div class="relative">
                        <!-- Glow behind card -->
                        <div class="absolute -inset-4 bg-gradient-to-br from-accent/10 via-transparent to-success/5 rounded-3xl blur-xl"></div>

                        <div class="relative bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/40 rounded-2xl shadow-2xl shadow-gray-900/5 dark:shadow-black/30 overflow-hidden">
                            <!-- Window header -->
                            <div class="flex items-center gap-2 px-7 py-5 bg-gray-50 dark:bg-dark-800 border-b border-gray-200/50 dark:border-dark-500/30">
                                <div class="flex gap-2">
                                    <div class="w-4 h-4 rounded-full bg-red-400/70"></div>
                                    <div class="w-4 h-4 rounded-full bg-yellow-400/70"></div>
                                    <div class="w-4 h-4 rounded-full bg-green-400/70"></div>
                                </div>
                                <div class="flex-1 flex justify-center">
                                    <div class="px-5 py-2 bg-gray-200/50 dark:bg-dark-600 rounded-md text-sm text-gray-400 font-mono">floatsniper.app/dashboard</div>
                                </div>
                            </div>

                            <!-- Stats row -->
                            <div class="p-8">
                                <div class="grid grid-cols-3 gap-4 mb-6">
                                    <div class="bg-gray-50 dark:bg-dark-600 rounded-xl p-5 text-center">
                                        <p class="text-3xl font-extrabold text-accent">500K+</p>
                                        <p class="text-xs text-gray-400 mt-1.5 uppercase tracking-widest font-semibold"><?= getLang() === 'fr' ? 'Trades/jour' : 'Trades/day' ?></p>
                                    </div>
                                    <div class="bg-gray-50 dark:bg-dark-600 rounded-xl p-5 text-center">
                                        <p class="text-3xl font-extrabold text-success">-40%</p>
                                        <p class="text-xs text-gray-400 mt-1.5 uppercase tracking-widest font-semibold"><?= getLang() === 'fr' ? 'Sous le marché' : 'Below market' ?></p>
                                    </div>
                                    <div class="bg-gray-50 dark:bg-dark-600 rounded-xl p-5 text-center">
                                        <p class="text-3xl font-extrabold text-gray-900 dark:text-white">7</p>
                                        <p class="text-xs text-gray-400 mt-1.5 uppercase tracking-widest font-semibold"><?= __('marketplaces') ?></p>
                                    </div>
                                </div>

                                <!-- Deal rows -->
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between bg-gray-50/80 dark:bg-dark-600/50 rounded-xl px-5 py-4 border border-transparent hover:border-success/20 transition-colors">
                                        <div class="flex items-center gap-4">
                                            <div class="w-14 h-14 bg-gradient-to-br from-orange-500/20 to-red-500/10 rounded-lg flex items-center justify-center overflow-hidden"><?= SkinImageHelper::img('AK-47 | Redline (Field-Tested)', '256x256', 'w-14 h-14 object-contain') ?></div>
                                            <div>
                                                <p class="text-base font-semibold text-gray-800 dark:text-gray-200">AK-47 | Redline</p>
                                                <p class="text-sm text-gray-400 font-medium mt-0.5">FT &middot; 0.1542 &middot; CSFloat</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="text-lg font-bold text-gray-900 dark:text-white">$8.50</span>
                                            <span class="px-3 py-1.5 bg-success/10 text-success text-sm font-bold rounded-lg">-24%</span>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between bg-gray-50/80 dark:bg-dark-600/50 rounded-xl px-5 py-4 border border-transparent hover:border-warning/20 transition-colors">
                                        <div class="flex items-center gap-4">
                                            <div class="w-14 h-14 bg-gradient-to-br from-blue-500/20 to-cyan-500/10 rounded-lg flex items-center justify-center overflow-hidden"><?= SkinImageHelper::img('AWP | Asiimov (Field-Tested)', '256x256', 'w-14 h-14 object-contain') ?></div>
                                            <div>
                                                <p class="text-base font-semibold text-gray-800 dark:text-gray-200">AWP | Asiimov</p>
                                                <p class="text-sm text-gray-400 font-medium mt-0.5">FT &middot; 0.2801 &middot; Skinport</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="text-lg font-bold text-gray-900 dark:text-white">$24.30</span>
                                            <span class="px-3 py-1.5 bg-warning/10 text-warning text-sm font-bold rounded-lg">-18%</span>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between bg-gray-50/80 dark:bg-dark-600/50 rounded-xl px-5 py-4 border border-transparent hover:border-danger/20 transition-colors">
                                        <div class="flex items-center gap-4">
                                            <div class="w-14 h-14 bg-gradient-to-br from-purple-500/20 to-pink-500/10 rounded-lg flex items-center justify-center overflow-hidden"><?= SkinImageHelper::img('Glock-18 | Fade (Factory New)', '256x256', 'w-14 h-14 object-contain') ?></div>
                                            <div>
                                                <p class="text-base font-semibold text-gray-800 dark:text-gray-200">Glock-18 | Fade</p>
                                                <p class="text-sm text-gray-400 font-medium mt-0.5">FN &middot; 0.0087 &middot; Steam</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="text-lg font-bold text-gray-900 dark:text-white">$185.00</span>
                                            <span class="px-3 py-1.5 bg-danger/10 text-danger text-sm font-bold rounded-lg">-32%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Scroll indicator -->
        <div class="flex justify-center mt-16" id="scrollHint">
            <a href="#" id="exploreBtn" class="group flex flex-col items-center gap-3 opacity-60 hover:opacity-100 transition-opacity">
                <span class="text-xs font-semibold uppercase tracking-[0.3em] text-gray-400 dark:text-gray-500"><?= getLang() === 'fr' ? 'Explorer' : 'Explore' ?></span>
                <div class="relative w-8 h-10 border-2 border-gray-300 dark:border-gray-600 rounded-full flex justify-center group-hover:border-accent transition-colors">
                    <div class="w-2 h-2 bg-accent rounded-full mt-2.5 scroll-dot"></div>
                </div>
            </a>
        </div>
    </section>

    <!-- ==================== TRUSTED BY / SPONSORS ==================== -->
    <section id="sponsors" class="py-10 border-y border-gray-200/50 dark:border-dark-500/20 bg-gray-50/50 dark:bg-dark-800/30 overflow-hidden">
        <p class="text-center text-xs font-semibold uppercase tracking-[0.2em] text-gray-400 dark:text-gray-500 mb-8"><?= getLang() === 'fr' ? 'Intégré aux plateformes et services que vous utilisez' : 'Integrated with the platforms and services you use' ?></p>
        <?php
        $sponsors = [
            ['icon' => '<i class="fa-brands fa-steam text-2xl"></i>',                                                                                                  'color' => '#4c6b8a'],
            ['icon' => '<img src="https://csfloat.com/assets/icons/favicon-32x32.png?v=2" class="w-10 h-10 rounded object-contain">',                                   'color' => '#4f9cf9'],
            ['icon' => '<img src="https://skinport.com/static/favicon-32x32.png" class="w-10 h-10 rounded object-contain">',                                            'color' => '#e8702a'],
            ['icon' => '<img src="https://cdn-mp.dmarket.com/prod/v2-67-4/assets/img/apple-touch-icon/Dmarket_icon_152x152px.png" class="w-10 h-10 rounded object-contain">', 'color' => '#53b374'],
            ['icon' => '<img src="https://waxpeer.com/apple-touch-icon.png" class="w-10 h-10 rounded object-contain">',                                                 'color' => '#00bcd4'],
            ['icon' => '<img src="https://bitskins.com/favicon/favicon-32x32.png" class="w-10 h-10 rounded object-contain">',                                           'color' => '#7c5af0'],
            ['icon' => '<img src="https://skinbaron.de/favicon.png" class="w-10 h-10 rounded object-contain">',                                                         'color' => '#1a7a4a', 'extra' => 'skinbaron-card'],
            ['icon' => '<i class="fa-brands fa-discord text-2xl"></i>',                                                                                                'color' => '#5865f2'],
            ['icon' => '<i class="fa-brands fa-stripe-s text-2xl"></i>',                                                                                               'color' => '#635bff'],
            ['icon' => '<i class="fa-brands fa-paypal text-2xl"></i>',                                                                                                 'color' => '#009cde'],
            ['icon' => '<i class="fa-brands fa-bitcoin text-2xl"></i>',                                                                                                'color' => '#f7931a'],
            ['icon' => '<span class="text-base font-black" style="font-family:\'Arial Black\',sans-serif">CS2</span>',                                                 'color' => '#f0b429'],
        ];
        ?>
        <div class="relative">
            <div class="absolute left-0 top-0 h-full w-24 bg-gradient-to-r from-gray-50 dark:from-dark-800 to-transparent z-10 pointer-events-none"></div>
            <div class="absolute right-0 top-0 h-full w-24 bg-gradient-to-l from-gray-50 dark:from-dark-800 to-transparent z-10 pointer-events-none"></div>
            <div id="sponsor-track" class="flex items-center justify-center gap-8 w-full px-10">
                <?php foreach ($sponsors as $s): ?>
                <div class="sponsor-card <?= $s['extra'] ?? '' ?> group flex items-center justify-center flex-shrink-0 w-24 h-24 rounded-2xl border border-gray-200/70 dark:border-dark-500/40 bg-white dark:bg-dark-700 cursor-default transition-all duration-300 hover:border-[var(--brand-color)] hover:bg-[var(--brand-color)]/5 hover:scale-110 hover:shadow-lg"
                     style="--brand-color:<?= $s['color'] ?>; opacity:0;">
                    <div class="sponsor-icon flex items-center justify-center text-5xl transition-all duration-300">
                        <?= $s['icon'] ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <script>
    (function() {
        const section = document.getElementById('sponsors');
        if (!section) return;
        const cards = Array.from(section.querySelectorAll('.sponsor-card'));
        const total = cards.length;
        const mid = total / 2;

        let currentProgress = 0;
        let targetProgress = 0;
        let rafId = null;

        function getTargetProgress() {
            const rect = section.getBoundingClientRect();
            const winH = window.innerHeight;
            // Démarre quand la section est encore 2 écrans plus bas, finit quand elle est visible
            return Math.min(1, Math.max(0, (winH * 2 - rect.top) / (winH * 1.8)));
        }

        function applyProgress(p) {
            cards.forEach((card, i) => {
                const isLeft = i < mid;
                const maxTranslate = window.innerWidth * 1.2 + i * 60;
                const translate = (1 - p) * (isLeft ? -maxTranslate : maxTranslate);
                card.style.transition = 'border-color 0.3s, background-color 0.3s, box-shadow 0.3s, filter 0.3s';
                card.style.transform = 'translateX(' + translate + 'px)';
                card.style.opacity = Math.min(1, p * 1.5);
            });
        }

        function animate() {
            currentProgress += (targetProgress - currentProgress) * 0.08;
            applyProgress(currentProgress);
            if (Math.abs(targetProgress - currentProgress) > 0.001) {
                rafId = requestAnimationFrame(animate);
            } else {
                applyProgress(targetProgress);
                rafId = null;
            }
        }

        window.addEventListener('scroll', function() {
            targetProgress = getTargetProgress();
            if (!rafId) rafId = requestAnimationFrame(animate);
        }, { passive: true });

        applyProgress(0);
    })();
    </script>

    <!-- ==================== FEATURES ==================== -->
    <section id="features" class="py-28 px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-20 reveal">
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-accent/5 dark:bg-accent/10 border border-accent/15 dark:border-accent/20 rounded-full text-xs font-semibold text-accent mb-6">
                    <?= getLang() === 'fr' ? 'Fonctionnalites' : 'Features' ?>
                </div>
                <h2 class="text-4xl lg:text-5xl font-black text-gray-900 dark:text-white mb-5 tracking-tight"><?= __('features_title') ?></h2>
                <p class="text-lg text-gray-500 dark:text-gray-400 max-w-2xl mx-auto"><?= __('features_desc') ?></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Feature 1: Deal Sniper -->
                <div class="reveal reveal-delay-1 feature-card bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl p-7 hover:border-accent/30">
                    <div class="w-12 h-12 bg-gradient-to-br from-accent/20 to-accent/5 rounded-2xl flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2"><?= __('feat_sniper') ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('feat_sniper_desc') ?></p>
                </div>

                <!-- Feature 2: Price Tracker -->
                <div class="reveal reveal-delay-2 feature-card bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl p-7 hover:border-success/30">
                    <div class="w-12 h-12 bg-gradient-to-br from-success/20 to-success/5 rounded-2xl flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2"><?= __('feat_tracker') ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('feat_tracker_desc') ?></p>
                </div>

                <!-- Feature 3: Comparator -->
                <div class="reveal reveal-delay-3 feature-card bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl p-7 hover:border-warning/30">
                    <div class="w-12 h-12 bg-gradient-to-br from-warning/20 to-warning/5 rounded-2xl flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2"><?= __('feat_compare') ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('feat_compare_desc') ?></p>
                </div>

                <!-- Feature 4: Smart Alerts -->
                <div class="reveal reveal-delay-1 feature-card bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl p-7 hover:border-danger/30">
                    <div class="w-12 h-12 bg-gradient-to-br from-danger/20 to-danger/5 rounded-2xl flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2"><?= __('feat_alerts') ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('feat_alerts_desc') ?></p>
                </div>

                <!-- Feature 5: Float Filter -->
                <div class="reveal reveal-delay-2 feature-card bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl p-7 hover:border-accent-light/30">
                    <div class="w-12 h-12 bg-gradient-to-br from-accent-light/20 to-accent-light/5 rounded-2xl flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-accent-light" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2"><?= __('feat_float') ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('feat_float_desc') ?></p>
                </div>

                <!-- Feature 6: Savings Tracker -->
                <div class="reveal reveal-delay-3 feature-card bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl p-7 hover:border-success/30">
                    <div class="w-12 h-12 bg-gradient-to-br from-success/20 to-success/5 rounded-2xl flex items-center justify-center mb-5">
                        <svg class="w-6 h-6 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-2"><?= __('feat_history') ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('feat_history_desc') ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== PRICING ==================== -->
    <section id="pricing" class="py-28 px-6 lg:px-8">
        <div class="max-w-6xl mx-auto">
            <div class="text-center mb-20 reveal">
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-accent/5 dark:bg-accent/10 border border-accent/15 dark:border-accent/20 rounded-full text-xs font-semibold text-accent mb-6">
                    <?= getLang() === 'fr' ? 'Tarifs' : 'Pricing' ?>
                </div>
                <h2 class="text-4xl lg:text-5xl font-black text-gray-900 dark:text-white mb-5 tracking-tight"><?= __('pricing_title') ?></h2>
                <p class="text-lg text-gray-500 dark:text-gray-400"><?= __('pricing_desc') ?></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8">
                <!-- Free -->
                <div class="reveal reveal-delay-1 bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl p-8 text-center hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-gray-100 dark:bg-dark-600 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">Free</h3>
                    <p class="text-sm text-gray-400 mt-1 mb-6"><?= __('free_plan_desc') ?></p>
                    <div class="mb-8">
                        <span class="text-5xl font-black text-gray-900 dark:text-white"><?= formatPrice(0) ?></span>
                        <span class="text-gray-400 ml-1"><?= __('per_month') ?></span>
                    </div>
                    <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-3 mb-8 text-left">
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('tracked_skins_count', 5) ?></li>
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('scan_5min') ?></li>
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('csfloat_only') ?></li>
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('email_alerts_plan') ?></li>
                    </ul>
                    <a href="/views/auth/register.php" class="block w-full py-3 bg-gray-100 dark:bg-dark-500 hover:bg-gray-200 dark:hover:bg-dark-400 text-gray-700 dark:text-gray-300 text-sm font-bold rounded-xl transition-colors"><?= __('start') ?></a>
                </div>

                <!-- Pro (Popular) -->
                <div class="reveal reveal-delay-2 pricing-popular border-2 border-accent/40 rounded-2xl p-8 text-center relative scale-[1.02] shadow-xl shadow-accent/5 hover:shadow-2xl transition-shadow">
                    <div class="absolute -top-3 left-1/2 -translate-x-1/2 px-4 py-1 bg-accent text-white text-[11px] font-bold rounded-full uppercase tracking-wider shadow-lg"><?= __('popular') ?></div>
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-500/15 to-indigo-500/10 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <h3 class="text-xl font-bold bg-gradient-to-r from-blue-500 to-indigo-500 bg-clip-text text-transparent">Pro</h3>
                    <p class="text-sm text-gray-400 mt-1 mb-6"><?= __('pro_plan_desc') ?></p>
                    <div class="mb-8">
                        <span class="text-5xl font-black text-gray-900 dark:text-white"><?= planPrice('pro') ?></span>
                        <span class="text-gray-400 ml-1"><?= __('per_month') ?></span>
                    </div>
                    <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-3 mb-8 text-left">
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('tracked_skins_count', 25) ?></li>
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('scan_1min') ?></li>
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('advanced_float') ?></li>
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('multi_marketplace') ?></li>
                    </ul>
                    <a href="/views/auth/register.php" class="btn-shine block w-full py-3 bg-accent hover:bg-accent-dark text-white text-sm font-bold rounded-xl transition-colors shadow-lg shadow-accent/20"><?= __('choose_pro') ?></a>
                </div>

                <!-- Premium -->
                <div class="reveal reveal-delay-3 bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl p-8 text-center hover:shadow-lg transition-shadow">
                    <div class="w-12 h-12 bg-gradient-to-br from-amber-500/15 to-red-500/10 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9l4-5h10l4 5-9 13L3 9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9h18M8 4l-1 5 5 13M16 4l1 5-5 13"/></svg>
                    </div>
                    <h3 class="text-xl font-bold bg-gradient-to-r from-amber-500 to-red-500 bg-clip-text text-transparent">Premium</h3>
                    <p class="text-sm text-gray-400 mt-1 mb-6"><?= __('premium_plan_desc') ?></p>
                    <div class="mb-8">
                        <span class="text-5xl font-black text-gray-900 dark:text-white"><?= planPrice('premium') ?></span>
                        <span class="text-gray-400 ml-1"><?= __('per_month') ?></span>
                    </div>
                    <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-3 mb-8 text-left">
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('unlimited_tracked') ?></li>
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('scan_15sec') ?></li>
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-success flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('all_pro_features') ?></li>
                        <li class="flex items-center gap-3"><svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><?= __('discord_webhook_plan') ?></li>
                    </ul>
                    <a href="/views/auth/register.php" class="block w-full py-3 bg-gray-900 dark:bg-white hover:bg-gray-800 dark:hover:bg-gray-100 text-white dark:text-gray-900 text-sm font-bold rounded-xl transition-colors"><?= __('choose_premium') ?></a>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== HOW IT WORKS ==================== -->
    <section id="how" class="py-28 px-6 lg:px-8 bg-gray-50/80 dark:bg-dark-800/50 dot-pattern">
        <div class="max-w-5xl mx-auto">
            <div class="text-center mb-20 reveal">
                <div class="inline-flex items-center gap-2 px-4 py-2 bg-accent/5 dark:bg-accent/10 border border-accent/15 dark:border-accent/20 rounded-full text-xs font-semibold text-accent mb-6">
                    <?= getLang() === 'fr' ? '3 etapes' : '3 steps' ?>
                </div>
                <h2 class="text-4xl lg:text-5xl font-black text-gray-900 dark:text-white mb-5 tracking-tight"><?= __('how_it_works') ?></h2>
                <p class="text-lg text-gray-500 dark:text-gray-400"><?= __('how_subtitle') ?></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-12 relative">
                <!-- Connector lines (desktop only) -->
                <div class="hidden md:block absolute top-14 left-[calc(16.67%+20px)] right-[calc(16.67%+20px)] h-0.5 bg-gradient-to-r from-accent/30 via-accent/20 to-accent/30"></div>

                <!-- Step 1 -->
                <div class="reveal reveal-delay-1 text-center">
                    <div class="relative inline-flex">
                        <div class="w-16 h-16 bg-white dark:bg-dark-700 border-2 border-accent/30 rounded-2xl flex items-center justify-center mx-auto shadow-lg shadow-accent/5">
                            <svg class="w-7 h-7 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <div class="absolute -top-2 -right-2 w-7 h-7 bg-accent text-white text-xs font-bold rounded-lg flex items-center justify-center shadow-md">1</div>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white mt-6 mb-2"><?= __('step1_title') ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('step1_desc') ?></p>
                </div>

                <!-- Step 2 -->
                <div class="reveal reveal-delay-2 text-center">
                    <div class="relative inline-flex">
                        <div class="w-16 h-16 bg-white dark:bg-dark-700 border-2 border-accent/30 rounded-2xl flex items-center justify-center mx-auto shadow-lg shadow-accent/5">
                            <svg class="w-7 h-7 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                        </div>
                        <div class="absolute -top-2 -right-2 w-7 h-7 bg-accent text-white text-xs font-bold rounded-lg flex items-center justify-center shadow-md">2</div>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white mt-6 mb-2"><?= __('step2_title') ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('step2_desc') ?></p>
                </div>

                <!-- Step 3 -->
                <div class="reveal reveal-delay-3 text-center">
                    <div class="relative inline-flex">
                        <div class="w-16 h-16 bg-white dark:bg-dark-700 border-2 border-accent/30 rounded-2xl flex items-center justify-center mx-auto shadow-lg shadow-accent/5">
                            <svg class="w-7 h-7 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <div class="absolute -top-2 -right-2 w-7 h-7 bg-accent text-white text-xs font-bold rounded-lg flex items-center justify-center shadow-md">3</div>
                    </div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white mt-6 mb-2"><?= __('step3_title') ?></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('step3_desc') ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== FAQ ==================== -->
    <section class="py-28 px-6 lg:px-8 bg-gray-50/80 dark:bg-dark-800/50">
        <div class="max-w-3xl mx-auto">
            <div class="text-center mb-16 reveal">
                <h2 class="text-3xl lg:text-4xl font-black text-gray-900 dark:text-white mb-4 tracking-tight"><?= __('faq_title') ?></h2>
            </div>

            <div class="space-y-4">
                <div class="reveal reveal-delay-1 bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl overflow-hidden">
                    <button class="faq-toggle w-full flex items-center justify-between px-7 py-5 text-left" onclick="toggleFaq(this)">
                        <span class="text-base font-semibold text-gray-900 dark:text-white"><?= __('faq_q1') ?></span>
                        <svg class="w-5 h-5 text-gray-400 transition-transform faq-icon flex-shrink-0 ml-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-7 pb-5">
                        <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('faq_a1') ?></p>
                    </div>
                </div>

                <div class="reveal reveal-delay-2 bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl overflow-hidden">
                    <button class="faq-toggle w-full flex items-center justify-between px-7 py-5 text-left" onclick="toggleFaq(this)">
                        <span class="text-base font-semibold text-gray-900 dark:text-white"><?= __('faq_q2') ?></span>
                        <svg class="w-5 h-5 text-gray-400 transition-transform faq-icon flex-shrink-0 ml-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-7 pb-5">
                        <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('faq_a2') ?></p>
                    </div>
                </div>

                <div class="reveal reveal-delay-3 bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl overflow-hidden">
                    <button class="faq-toggle w-full flex items-center justify-between px-7 py-5 text-left" onclick="toggleFaq(this)">
                        <span class="text-base font-semibold text-gray-900 dark:text-white"><?= __('faq_q3') ?></span>
                        <svg class="w-5 h-5 text-gray-400 transition-transform faq-icon flex-shrink-0 ml-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-7 pb-5">
                        <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('faq_a3') ?></p>
                    </div>
                </div>

                <div class="reveal reveal-delay-1 bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl overflow-hidden">
                    <button class="faq-toggle w-full flex items-center justify-between px-7 py-5 text-left" onclick="toggleFaq(this)">
                        <span class="text-base font-semibold text-gray-900 dark:text-white"><?= __('faq_q4') ?></span>
                        <svg class="w-5 h-5 text-gray-400 transition-transform faq-icon flex-shrink-0 ml-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-7 pb-5">
                        <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('faq_a4') ?></p>
                    </div>
                </div>

                <div class="reveal reveal-delay-2 bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl overflow-hidden">
                    <button class="faq-toggle w-full flex items-center justify-between px-7 py-5 text-left" onclick="toggleFaq(this)">
                        <span class="text-base font-semibold text-gray-900 dark:text-white"><?= __('faq_q5') ?></span>
                        <svg class="w-5 h-5 text-gray-400 transition-transform faq-icon flex-shrink-0 ml-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-7 pb-5">
                        <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('faq_a5') ?></p>
                    </div>
                </div>

                <div class="reveal reveal-delay-3 bg-white dark:bg-dark-700 border border-gray-200/80 dark:border-dark-500/30 rounded-2xl overflow-hidden">
                    <button class="faq-toggle w-full flex items-center justify-between px-7 py-5 text-left" onclick="toggleFaq(this)">
                        <span class="text-base font-semibold text-gray-900 dark:text-white"><?= __('faq_q6') ?></span>
                        <svg class="w-5 h-5 text-gray-400 transition-transform faq-icon flex-shrink-0 ml-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div class="faq-content hidden px-7 pb-5">
                        <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= __('faq_a6') ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== CTA ==================== -->
    <section class="py-28 px-6 lg:px-8">
        <div class="max-w-4xl mx-auto reveal">
            <div class="relative bg-gradient-to-br from-accent via-accent-dark to-accent rounded-3xl p-12 lg:p-16 text-center overflow-hidden">
                <!-- Background pattern -->
                <div class="absolute inset-0 opacity-10">
                    <div class="absolute top-6 left-8 w-20 h-20 border-2 border-white rounded-full"></div>
                    <div class="absolute bottom-10 right-12 w-32 h-32 border-2 border-white rounded-full"></div>
                    <div class="absolute top-1/2 left-1/4 w-8 h-8 bg-white rounded-full"></div>
                    <div class="absolute top-8 right-1/3 w-4 h-4 bg-white rounded-full"></div>
                </div>

                <div class="relative z-10">
                    <h2 class="text-3xl lg:text-4xl font-black text-white mb-4 tracking-tight">
                        <?= __('cta_title') ?>
                    </h2>
                    <p class="text-lg text-white/70 mb-10 max-w-xl mx-auto">
                        <?= __('cta_desc') ?>
                    </p>
                    <a href="/views/auth/register.php" class="inline-flex items-center gap-3 px-10 py-4 bg-white hover:bg-gray-100 text-accent font-bold rounded-2xl transition-all shadow-2xl shadow-black/20 text-base">
                        <?= __('cta_btn') ?>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== FOOTER ==================== -->
    <footer class="border-t border-gray-200/50 dark:border-dark-500/20 bg-gray-50/50 dark:bg-dark-800/30">
        <div class="max-w-7xl mx-auto px-6 lg:px-8 py-16">
            <!-- Tagline -->
            <div class="text-center mb-14">
                <p class="text-3xl md:text-4xl lg:text-5xl tracking-tight" style="font-family: 'Playfair Display', serif; font-style: italic;">
                    <span class="text-accent font-bold">Strike First.</span> <span class="text-gray-700 dark:text-gray-200 font-bold">Save More.</span>
                </p>
                <div class="w-16 h-0.5 bg-accent/30 mx-auto mt-5"></div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
                <!-- Brand -->
                <div class="md:col-span-1">
                    <a href="/" class="flex items-center gap-3 mb-4 logo-group">
                        <svg class="w-8 h-8" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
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
                            <span class="text-lg font-extrabold text-gray-900 dark:text-white">Float</span><span class="text-lg font-extrabold text-accent">Sniper</span>
                        </div>
                    </a>
                    <p class="text-sm text-gray-500 dark:text-gray-400 leading-relaxed"><?= getLang() === 'fr' ? 'La plateforme #1 pour sniper les meilleurs deals CS2 sur toutes les marketplaces.' : 'The #1 platform for sniping the best CS2 deals across all marketplaces.' ?></p>
                </div>

                <!-- Product -->
                <div>
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider mb-4"><?= getLang() === 'fr' ? 'Produit' : 'Product' ?></h4>
                    <ul class="space-y-3">
                        <li><a href="#features" class="text-sm text-gray-500 dark:text-gray-400 hover:text-accent transition-colors"><?= __('see_features') ?></a></li>
                        <li><a href="#pricing" class="text-sm text-gray-500 dark:text-gray-400 hover:text-accent transition-colors"><?= __('pricing_title') ?></a></li>
                        <li><a href="#how" class="text-sm text-gray-500 dark:text-gray-400 hover:text-accent transition-colors"><?= __('how_it_works') ?></a></li>
                    </ul>
                </div>

                <!-- Marketplaces -->
                <div>
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider mb-4">Marketplaces</h4>
                    <ul class="space-y-3">
                        <li><span class="text-sm text-gray-500 dark:text-gray-400">CSFloat</span></li>
                        <li><span class="text-sm text-gray-500 dark:text-gray-400">Skinport</span></li>
                        <li><span class="text-sm text-gray-500 dark:text-gray-400">DMarket</span></li>
                        <li><span class="text-sm text-gray-500 dark:text-gray-400">Waxpeer</span></li>
                        <li><span class="text-sm text-gray-500 dark:text-gray-400">BitSkins</span></li>
                        <li><span class="text-sm text-gray-500 dark:text-gray-400">SkinBaron</span></li>
                        <li><span class="text-sm text-gray-500 dark:text-gray-400">Steam Market</span></li>
                    </ul>
                </div>

                <!-- Legal -->
                <div>
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider mb-4"><?= getLang() === 'fr' ? 'Legal' : 'Legal' ?></h4>
                    <ul class="space-y-3">
                        <li><a href="/views/legal/terms.php" class="text-sm text-gray-500 dark:text-gray-400 hover:text-accent transition-colors"><?= getLang() === 'fr' ? 'Conditions d\'utilisation' : 'Terms of Service' ?></a></li>
                        <li><a href="/views/legal/privacy.php" class="text-sm text-gray-500 dark:text-gray-400 hover:text-accent transition-colors"><?= getLang() === 'fr' ? 'Politique de confidentialité' : 'Privacy Policy' ?></a></li>
                        <li><a href="mailto:support@floatsniper.app" class="text-sm text-gray-500 dark:text-gray-400 hover:text-accent transition-colors">Contact</a></li>
                    </ul>
                </div>
            </div>

            <!-- Bottom bar -->
            <div class="pt-8 border-t border-gray-200/50 dark:border-dark-500/20 flex flex-col md:flex-row items-center justify-between gap-4">
                <p class="text-xs text-gray-400"><?= __('footer_copy') ?></p>
                <div class="flex items-center gap-3 text-xs text-gray-400">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 bg-success rounded-full animate-pulse"></span>
                        <?= getLang() === 'fr' ? 'Tous les systemes operationnels' : 'All systems operational' ?>
                    </span>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Theme toggle
        document.getElementById('themeToggle')?.addEventListener('click', () => {
            document.documentElement.classList.add('theme-transition');
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
            setTimeout(() => document.documentElement.classList.remove('theme-transition'), 550);
        });

        // Language toggle
        const langToggle = document.getElementById('langToggle');
        if (langToggle) {
            langToggle.addEventListener('click', (e) => {
                e.preventDefault();
                const url = new URL(langToggle.href, window.location.origin);
                const newLang = url.searchParams.get('lang');
                localStorage.setItem('lang', newLang);
                const current = new URL(window.location.href);
                current.searchParams.set('lang', newLang);
                window.location.href = current.toString();
            });
        }

        // Scroll reveal animations
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });

        document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

        // FAQ toggle
        function toggleFaq(btn) {
            const content = btn.nextElementSibling;
            const icon = btn.querySelector('.faq-icon');
            const isOpen = !content.classList.contains('hidden');

            // Close all others
            document.querySelectorAll('.faq-content').forEach(c => c.classList.add('hidden'));
            document.querySelectorAll('.faq-icon').forEach(i => i.style.transform = '');

            if (!isOpen) {
                content.classList.remove('hidden');
                icon.style.transform = 'rotate(180deg)';
            }
        }

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Explore button — scroll jusqu'aux sponsors avec offset
        document.getElementById('exploreBtn')?.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.getElementById('sponsors');
            if (!target) return;
            const top = target.getBoundingClientRect().top + window.pageYOffset - 85;
            window.scrollTo({ top, behavior: 'smooth' });
        });

        // Hide scroll hint on scroll
        const scrollHint = document.getElementById('scrollHint');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 80) {
                scrollHint.classList.add('hidden-scroll');
            } else {
                scrollHint.classList.remove('hidden-scroll');
            }
        }, { passive: true });

        // Pill nav: add shadow on scroll
        const pillNav = document.getElementById('pillNav');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 100) {
                pillNav.classList.add('nav-scrolled');
            } else {
                pillNav.classList.remove('nav-scrolled');
            }
        }, { passive: true });
    </script>

</body>
</html>
