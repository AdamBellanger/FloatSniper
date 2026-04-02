<?php
require_once __DIR__ . '/../../config/app.php';
redirectIfAuth();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!checkRateLimit('register', 5, 600)) {
        $error = 'Too many registration attempts. Please wait 10 minutes.';
    } elseif (empty($username) || empty($email) || empty($password)) {
        $error = __('all_fields_required');
    } elseif (strlen($username) < 3 || strlen($username) > 30) {
        $error = __('username_length');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = __('invalid_email');
    } elseif (strlen($password) < 8) {
        $error = __('password_min');
    } elseif ($password !== $confirmPassword) {
        $error = __('password_mismatch');
    } else {
        $db = getDB();

        // Vérifier si l'email ou le username existe déjà
        $stmt = $db->prepare("SELECT id FROM users WHERE email = :email OR username = :username");
        $stmt->execute([':email' => $email, ':username' => $username]);

        if ($stmt->fetch()) {
            $error = __('email_taken');
        } else {
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("
                INSERT INTO users (username, email, password_hash, plan, created_at)
                VALUES (:username, :email, :password, 'free', NOW())
            ");
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password' => $passwordHash,
            ]);

            $success = __('account_created');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= getLang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('register_title') ?></title>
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/FloatSniper/public/css/waves.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .logo-group:hover .logo-crosshair { animation: crosshairSpin 0.8s ease-in-out; }
        @keyframes crosshairSpin { 0% { transform: rotate(0deg); } 100% { transform: rotate(90deg); } }
        .auth-input { transition: all 0.2s ease; }
        .auth-input:focus { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(108, 92, 231, 0.1); }
        .auth-btn { position: relative; overflow: hidden; }
        .auth-btn::before {
            content: ''; position: absolute; top: 0; left: -150%; width: 60%; height: 100%;
            background: linear-gradient(to right, transparent, rgba(255,255,255,0.3), transparent);
            transform: skewX(-25deg); pointer-events: none;
        }
        .auth-btn:hover::before { animation: btnShine 0.6s ease-in-out; }
        @keyframes btnShine { 0% { left: -150%; } 100% { left: 150%; } }

        /* Tooltip règles mdp */
        .pwd-tooltip {
            opacity: 0;
            transform: translateY(-6px) scaleY(0.97);
            transform-origin: top center;
            pointer-events: none;
            max-height: 0;
            overflow: hidden;
            transition: opacity 0.22s ease, transform 0.22s ease, max-height 0.25s ease;
        }
        .pwd-tooltip.visible {
            opacity: 1;
            transform: translateY(0) scaleY(1);
            max-height: 200px;
            pointer-events: auto;
        }
        .pwd-rule-item { transition: color 0.25s ease; }
        .pwd-rule-icon { transition: all 0.25s ease; }
        .pwd-rule-item.ok .pwd-rule-icon {
            color: #6c5ce7;
        }
        .pwd-rule-item.ok .pwd-rule-text {
            color: #a29bfe;
        }

        /* Barres palette site */
        .pwd-bar { transition: background 0.3s ease; }
    </style>
</head>
<body class="bg-light-900 dark:bg-dark-900 min-h-screen flex items-center justify-center p-4 overflow-hidden">

    <!-- Barre de progression globale (top) -->
    <div class="fixed top-0 left-0 right-0 z-50 h-1 bg-light-500/20 dark:bg-dark-500/30">
        <div id="reg-progress-bar" class="h-full bg-accent transition-all duration-500 ease-out rounded-r-full" style="width:0%"></div>
    </div>

    <!-- Animated waves -->
    <div class="auth-waves">
        <svg viewBox="0 0 800 400" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path class="auth-wave-path-3 auth-wave-fill-3" d="M220,400 C350,270 580,200 800,160 L800,400 Z" fill="rgba(108,92,231,0.05)"/>
            <path class="auth-wave-path-2 auth-wave-fill-2" d="M350,400 C450,300 640,250 800,210 L800,400 Z" fill="rgba(108,92,231,0.08)"/>
            <path class="auth-wave-path-1 auth-wave-fill-1" d="M500,400 C570,340 700,300 800,270 L800,400 Z" fill="rgba(108,92,231,0.12)"/>
        </svg>
    </div>
    <div class="auth-waves-tl">
        <svg viewBox="0 0 800 400" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path class="auth-wave-tl-2 auth-wave-tl-fill-2" d="M350,400 C450,300 640,250 800,210 L800,400 Z" fill="rgba(108,92,231,0.04)"/>
            <path class="auth-wave-tl-1 auth-wave-tl-fill-1" d="M500,400 C570,340 700,300 800,270 L800,400 Z" fill="rgba(108,92,231,0.07)"/>
        </svg>
    </div>

    <div class="w-full max-w-sm relative z-10">
        <!-- Logo + Tagline -->
        <div class="text-center mb-7">
            <a href="/FloatSniper/" class="inline-flex items-center gap-2.5 logo-group mb-3">
                <svg class="w-9 h-9" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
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
                    <span class="text-xl font-extrabold text-gray-900 dark:text-white">Float</span><span class="text-xl font-extrabold text-accent">Sniper</span>
                </div>
            </a>
            <p class="text-sm" style="font-family: 'Playfair Display', serif; font-style: italic;">
                <span class="text-accent font-bold">Strike First.</span> <span class="text-gray-500 dark:text-gray-400 font-bold">Save More.</span>
            </p>
        </div>

        <!-- Card -->
        <div class="bg-light-800/80 dark:bg-dark-700/80 backdrop-blur-xl border border-light-500/20 dark:border-dark-500/20 rounded-2xl p-7 shadow-xl shadow-black/5 dark:shadow-black/20">
            <h2 class="text-base font-bold text-gray-900 dark:text-white mb-0.5"><?= __('create_account') ?></h2>
            <p class="text-xs text-gray-400 dark:text-gray-500 mb-5"><?= __('create_account_desc') ?></p>

            <?php if ($error): ?>
                <div class="bg-red-500/10 border border-red-500/20 rounded-xl px-4 py-2.5 mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-red-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                    </svg>
                    <p class="text-xs text-red-400"><?= htmlspecialchars($error) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="bg-green-500/10 border border-green-500/20 rounded-xl px-4 py-2.5 mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-green-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <p class="text-xs text-green-400"><?= htmlspecialchars($success) ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-3">
                <?= csrfField() ?>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1 uppercase tracking-wider"><?= __('username') ?></label>
                    <input type="text" id="reg-username" name="username" value="<?= htmlspecialchars($username ?? '') ?>" required
                           class="auth-input w-full bg-light-700/60 dark:bg-dark-600/60 border border-light-500/30 dark:border-dark-500/30 rounded-xl px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400/60 dark:placeholder-gray-600 focus:outline-none focus:border-accent/50 focus:ring-2 focus:ring-accent/10"
                           placeholder="<?= __('username_placeholder') ?>">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1 uppercase tracking-wider"><?= __('email') ?></label>
                    <input type="email" id="reg-email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" required
                           class="auth-input w-full bg-light-700/60 dark:bg-dark-600/60 border border-light-500/30 dark:border-dark-500/30 rounded-xl px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400/60 dark:placeholder-gray-600 focus:outline-none focus:border-accent/50 focus:ring-2 focus:ring-accent/10"
                           placeholder="<?= __('email_placeholder') ?>">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1 uppercase tracking-wider"><?= __('password') ?></label>
                    <input type="password" id="reg-password" name="password" required minlength="8"
                           class="auth-input w-full bg-light-700/60 dark:bg-dark-600/60 border border-light-500/30 dark:border-dark-500/30 rounded-t-xl rounded-b-none border-b-0 px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400/60 dark:placeholder-gray-600 focus:outline-none focus:border-accent/50 focus:ring-2 focus:ring-accent/10"
                           placeholder="<?= __('password_placeholder') ?>">
                    <!-- Indicateur force mot de passe -->
                    <div class="mt-2 flex gap-1.5 px-0.5">
                        <div class="pwd-bar flex-1 h-[3px] rounded-full" style="background:rgba(255,255,255,0.08)"></div>
                        <div class="pwd-bar flex-1 h-[3px] rounded-full" style="background:rgba(255,255,255,0.08)"></div>
                        <div class="pwd-bar flex-1 h-[3px] rounded-full" style="background:rgba(255,255,255,0.08)"></div>
                        <div class="pwd-bar flex-1 h-[3px] rounded-full" style="background:rgba(255,255,255,0.08)"></div>
                    </div>
                    <!-- Tooltip règles (apparaît au focus, collé sous les barres) -->
                    <div id="pwd-tooltip" class="pwd-tooltip mt-1.5 bg-dark-700/98 dark:bg-dark-600/98 border border-accent/20 rounded-xl px-3.5 py-3 backdrop-blur-sm shadow-lg shadow-accent/5">
                        <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-2"><?= getLang() === 'fr' ? 'Votre mot de passe doit contenir' : 'Your password must include' ?></p>
                        <div class="space-y-1.5">
                            <div class="pwd-rule-item flex items-center gap-2" data-rule="length">
                                <svg class="pwd-rule-icon w-3.5 h-3.5 text-gray-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span class="pwd-rule-text text-[11px] text-gray-500"><?= getLang() === 'fr' ? '8 caractères minimum' : '8 characters minimum' ?></span>
                            </div>
                            <div class="pwd-rule-item flex items-center gap-2" data-rule="upper">
                                <svg class="pwd-rule-icon w-3.5 h-3.5 text-gray-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span class="pwd-rule-text text-[11px] text-gray-500"><?= getLang() === 'fr' ? 'Une lettre majuscule' : 'One uppercase letter' ?></span>
                            </div>
                            <div class="pwd-rule-item flex items-center gap-2" data-rule="lower">
                                <svg class="pwd-rule-icon w-3.5 h-3.5 text-gray-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span class="pwd-rule-text text-[11px] text-gray-500"><?= getLang() === 'fr' ? 'Une lettre minuscule' : 'One lowercase letter' ?></span>
                            </div>
                            <div class="pwd-rule-item flex items-center gap-2" data-rule="number">
                                <svg class="pwd-rule-icon w-3.5 h-3.5 text-gray-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span class="pwd-rule-text text-[11px] text-gray-500"><?= getLang() === 'fr' ? 'Un chiffre' : 'One number' ?></span>
                            </div>
                            <div class="pwd-rule-item flex items-center gap-2" data-rule="special">
                                <svg class="pwd-rule-icon w-3.5 h-3.5 text-gray-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span class="pwd-rule-text text-[11px] text-gray-500"><?= getLang() === 'fr' ? 'Un caractère spécial (!@#$...)' : 'One special character (!@#$...)' ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="relative">
                        <div class="absolute inset-x-0 top-0 h-px bg-light-500/20 dark:bg-dark-500/30"></div>
                        <input type="password" id="reg-confirm" name="confirm_password" required
                               class="auth-input w-full bg-light-700/60 dark:bg-dark-600/60 border border-light-500/30 dark:border-dark-500/30 border-t-0 rounded-t-none rounded-b-xl px-4 py-2.5 text-sm text-gray-700 dark:text-gray-300 placeholder-gray-400/60 dark:placeholder-gray-600 focus:outline-none focus:border-accent/50 focus:ring-2 focus:ring-accent/10"
                               placeholder="<?= __('confirm_placeholder') ?>">
                    </div>
                </div>
                <button type="submit"
                        class="auth-btn w-full py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-semibold rounded-xl transition-colors mt-1">
                    <?= __('create_btn') ?>
                </button>
            </form>

            <!-- Separator -->
            <div class="relative my-5">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-light-500/20 dark:border-dark-500/20"></div>
                </div>
                <div class="relative flex justify-center text-[10px] uppercase tracking-wider">
                    <span class="px-3 bg-light-800/80 dark:bg-dark-700/80 text-gray-400/60"><?= __('or_continue_with') ?></span>
                </div>
            </div>

            <!-- Google (popup) -->
            <button type="button" onclick="openGoogleAuth()"
               class="w-full flex items-center justify-center gap-2.5 py-2.5 bg-white dark:bg-white border border-gray-300 dark:border-white/10 rounded-xl text-sm font-medium text-gray-700 dark:text-gray-800 hover:bg-gray-50 dark:hover:bg-gray-100 shadow-sm shadow-black/10 dark:shadow-black/20 hover:shadow-md hover:shadow-black/15 dark:hover:shadow-black/30 transition-all cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24">
                    <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z" fill="#4285F4"/>
                    <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                    <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                    <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                </svg>
                <?= __('google_login') ?>
            </button>
            <script>
            function openGoogleAuth() {
                const w = 500, h = 600;
                const left = (screen.width - w) / 2;
                const top = (screen.height - h) / 2;
                const popup = window.open(
                    '/FloatSniper/views/auth/google.php?popup=1',
                    'google_auth',
                    `width=${w},height=${h},left=${left},top=${top},resizable=yes,scrollbars=yes`
                );
                const timer = setInterval(() => {
                    if (popup && popup.closed) { clearInterval(timer); window.location.reload(); }
                }, 500);
            }
            </script>

            <!-- Steam (popup) -->
            <button type="button" onclick="openSteamAuth()"
               class="w-full flex items-center justify-center gap-2.5 py-2.5 mt-2 bg-[#1b2838] hover:bg-[#2a475e] border border-[#2a475e]/40 rounded-xl text-sm font-medium text-[#c7d5e0] hover:text-white shadow-sm shadow-[#1b2838]/30 dark:shadow-[#1b2838]/50 hover:shadow-md hover:shadow-[#1b2838]/40 dark:hover:shadow-[#1b2838]/60 transition-all cursor-pointer">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M11.979 0C5.678 0 .511 4.86.022 10.96l6.432 2.658a3.387 3.387 0 0 1 1.912-.59c.064 0 .128.003.191.006l2.861-4.142V8.86c0-2.495 2.031-4.525 4.528-4.525 2.495 0 4.527 2.03 4.527 4.525 0 2.496-2.032 4.525-4.527 4.525h-.105l-4.076 2.911c0 .052.004.105.004.159 0 1.875-1.515 3.396-3.39 3.396-1.635 0-3.016-1.173-3.331-2.727L.436 15.27C1.862 20.307 6.486 24 11.979 24c6.627 0 12.001-5.373 12.001-12S18.606 0 11.979 0zM7.54 18.21l-1.473-.61c.262.543.714.985 1.3 1.2a2.263 2.263 0 0 0 2.898-1.37 2.253 2.253 0 0 0 .003-1.738 2.251 2.251 0 0 0-1.207-1.203 2.267 2.267 0 0 0-1.68-.098l1.523.63a1.665 1.665 0 0 1-.677 3.189 1.665 1.665 0 0 1-.687-.001zm8.407-5.463a3.019 3.019 0 0 1-3.015-3.015 3.019 3.019 0 0 1 3.015-3.015 3.019 3.019 0 0 1 3.015 3.015 3.019 3.019 0 0 1-3.015 3.015zm-.005-5.277a2.268 2.268 0 0 0-2.262 2.262 2.268 2.268 0 0 0 2.262 2.263 2.268 2.268 0 0 0 2.262-2.263 2.268 2.268 0 0 0-2.262-2.262z"/>
                </svg>
                <?= getLang() === 'fr' ? 'Continuer avec Steam' : 'Continue with Steam' ?>
            </button>
            <script>
            function openSteamAuth() {
                const w = 520, h = 680;
                const left = (screen.width - w) / 2;
                const top = (screen.height - h) / 2;
                const popup = window.open(
                    '/FloatSniper/views/auth/steam.php?popup=1',
                    'steam_auth',
                    `width=${w},height=${h},left=${left},top=${top},resizable=yes,scrollbars=yes`
                );
                const timer = setInterval(() => {
                    if (popup && popup.closed) { clearInterval(timer); window.location.reload(); }
                }, 500);
            }
            </script>

            <p class="text-center text-xs text-gray-400 dark:text-gray-500 mt-5">
                <?= __('already_account') ?>
                <a href="/FloatSniper/views/auth/login.php" class="text-accent hover:text-accent-light font-semibold transition-colors"><?= __('sign_in') ?></a>
            </p>
        </div>

        <!-- Footer -->
        <p class="text-center text-[10px] text-gray-400/50 mt-6">&copy; <?= date('Y') ?> FloatSniper</p>
    </div>

<script>
(function() {
    const progressBar = document.getElementById('reg-progress-bar');
    const username    = document.getElementById('reg-username');
    const email       = document.getElementById('reg-email');
    const password    = document.getElementById('reg-password');
    const confirm     = document.getElementById('reg-confirm');

    // ── Barre de progression globale ──
    function updateProgress() {
        let steps = 0;
        if (username.value.trim().length >= 3) steps++;
        if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) steps++;
        if (password.value.length >= 8) steps++;
        if (confirm.value.length > 0 && confirm.value === password.value) steps++;
        progressBar.style.width = (steps * 25) + '%';

        // Palette site : violet clair → violet → violet foncé → cyan accent
        const gradients = [
            'linear-gradient(90deg, #a29bfe, #6c5ce7)',
            'linear-gradient(90deg, #a29bfe, #6c5ce7, #5a4bd1)',
            'linear-gradient(90deg, #6c5ce7, #5a4bd1)',
            'linear-gradient(90deg, #6c5ce7, #00cec9)',
        ];
        progressBar.style.background = steps > 0 ? gradients[steps - 1] : '';
    }

    [username, email, password, confirm].forEach(el => el.addEventListener('input', updateProgress));

    // ── Indicateur force mot de passe ──
    const tooltip  = document.getElementById('pwd-tooltip');
    const bars     = document.querySelectorAll('.pwd-bar');
    // Couleur unie par niveau (1→4 règles satisfaites) — palette site
    const barPalette = ['#a29bfe', '#8b81f0', '#6c5ce7', '#00cec9'];
    const pwdRules = {
        length:  v => v.length >= 8,
        upper:   v => /[A-Z]/.test(v),
        lower:   v => /[a-z]/.test(v),
        number:  v => /[0-9]/.test(v),
        special: v => /[^A-Za-z0-9]/.test(v),
    };
    const barRules = ['upper', 'lower', 'number', 'special'];

    password.addEventListener('focus', () => tooltip.classList.add('visible'));
    password.addEventListener('blur',  () => { if (password.value === '') tooltip.classList.remove('visible'); });

    password.addEventListener('input', function() {
        const val   = this.value;
        const count = barRules.filter(k => pwdRules[k](val)).length;
        const color = count > 0 ? barPalette[count - 1] : null;

        // Toutes les barres actives reçoivent la MÊME couleur unie
        bars.forEach((bar, i) => {
            if (i < count && color) {
                bar.style.background = color;
            } else {
                bar.style.background = 'rgba(255,255,255,0.08)';
            }
        });

        // Tooltip : coche chaque règle individuellement
        document.querySelectorAll('.pwd-rule-item').forEach(item => {
            item.classList.toggle('ok', pwdRules[item.dataset.rule](val));
        });
    });
})();
</script>
</body>
</html>
