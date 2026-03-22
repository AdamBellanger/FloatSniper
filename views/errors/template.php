<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $errorCode ?> - FloatSniper</title>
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
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:ital,wght@1,700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-10px); } }
        @keyframes crosshairSpin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .float-animation { animation: float 3s ease-in-out infinite; }
        .logo-crosshair { animation: crosshairSpin 8s linear infinite; transform-origin: 20px 20px; }
    </style>
</head>
<body class="bg-light-900 dark:bg-dark-900 min-h-screen flex items-center justify-center p-6">
    <div class="text-center max-w-lg mx-auto">

        <!-- Crosshair logo (same as landing/dashboard) -->
        <div class="mx-auto mb-8 float-animation" style="width: 56px; height: 56px;">
            <svg viewBox="0 0 40 40" fill="none" style="width: 56px; height: 56px;">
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

        <!-- Error code -->
        <div class="mb-6">
            <span class="text-8xl md:text-9xl font-black bg-gradient-to-b from-accent to-accent-dark bg-clip-text text-transparent leading-none">
                <?= $errorCode ?>
            </span>
        </div>

        <!-- Error icon -->
        <div class="w-14 h-14 mx-auto mb-5 bg-light-700 dark:bg-dark-700 border border-light-500/30 dark:border-dark-500/30 rounded-xl flex items-center justify-center">
            <svg class="w-7 h-7 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <?= $errorIcon ?>
            </svg>
        </div>

        <!-- Error message -->
        <h1 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white mb-3">
            <?= $errorTitle ?>
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-8 max-w-sm mx-auto leading-relaxed">
            <?= $errorDesc ?>
        </p>

        <!-- Actions -->
        <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="/FloatSniper/" class="px-6 py-2.5 bg-accent hover:bg-accent-dark text-white text-sm font-medium rounded-xl transition-all hover:shadow-lg hover:shadow-accent/20">
                Go to Dashboard
            </a>
            <button onclick="history.back()" class="px-6 py-2.5 bg-light-700 dark:bg-dark-700 hover:bg-light-600 dark:hover:bg-dark-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-xl border border-light-500/30 dark:border-dark-500/30 transition-all">
                Go Back
            </button>
        </div>

        <!-- Tagline -->
        <div class="mt-12">
            <p class="text-sm tracking-tight" style="font-family: 'Playfair Display', serif; font-style: italic;">
                <span class="text-accent font-bold">Strike First.</span>
                <span class="text-gray-400 dark:text-gray-500 font-bold">Save More.</span>
            </p>
        </div>
    </div>
</body>
</html>
