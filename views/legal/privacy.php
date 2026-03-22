<?php require_once __DIR__ . '/../../config/app.php'; ?>
<!DOCTYPE html>
<html lang="<?= getLang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= getLang() === 'fr' ? 'Politique de Confidentialité — FloatSniper' : 'Privacy Policy — FloatSniper' ?></title>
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>* { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-light-900 dark:bg-dark-900 min-h-screen">

    <!-- Header -->
    <nav class="border-b border-light-500/20 dark:border-dark-500/20 bg-light-800/80 dark:bg-dark-800/80 backdrop-blur-xl sticky top-0 z-50">
        <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="/FloatSniper/" class="flex items-center gap-2">
                <svg class="w-7 h-7" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="18" stroke="#6c5ce7" stroke-width="2" opacity="0.3"/><circle cx="20" cy="20" r="13" stroke="#6c5ce7" stroke-width="2" opacity="0.5"/><circle cx="20" cy="20" r="4" fill="#6c5ce7"/><line x1="20" y1="2" x2="20" y2="10" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/><line x1="20" y1="30" x2="20" y2="38" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/><line x1="2" y1="20" x2="10" y2="20" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/><line x1="30" y1="20" x2="38" y2="20" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/></svg>
                <span class="text-lg font-extrabold text-gray-900 dark:text-white">Float</span><span class="text-lg font-extrabold text-accent">Sniper</span>
            </a>
            <a href="/FloatSniper/" class="text-sm text-accent hover:text-accent-light transition-colors">&larr; <?= getLang() === 'fr' ? 'Retour' : 'Back' ?></a>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-6 py-12">

<?php if (getLang() === 'fr'): ?>

        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">Politique de Confidentialité</h1>
        <p class="text-sm text-gray-400 mb-10">Dernière mise à jour : 22 mars 2026 — Conforme au RGPD</p>

        <div class="space-y-8 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">1. Responsable du Traitement</h2>
                <p><strong>FloatSniper Corp</strong>, domiciliée au <strong>37 allée de la clairiere, Saint Martin du Vivier, 76160</strong>, France, est responsable du traitement des données personnelles collectées sur FloatSniper.</p>
                <p class="mt-2">Contact : <strong>[EMAIL_ADDRESS]</strong></p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">2. Données Collectées</h2>
                <div class="mt-3 space-y-3">
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-1">Données de compte</p>
                        <p class="text-gray-500 dark:text-gray-400">Nom d'utilisateur, adresse email, mot de passe (haché). En cas de connexion via Steam : SteamID64, nom public Steam, avatar. Via Google : email, nom.</p>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-1">Données de paiement</p>
                        <p class="text-gray-500 dark:text-gray-400">Historique des transactions et plan d'abonnement. Les données bancaires sont gérées exclusivement par Stripe, PayPal ou Coinbase Commerce et ne sont <strong>jamais stockées</strong> sur nos serveurs.</p>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-1">Données d'utilisation</p>
                        <p class="text-gray-500 dark:text-gray-400">Liste des skins suivis, alertes configurées, historique de deals, préférences (thème, langue).</p>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-1">Données techniques</p>
                        <p class="text-gray-500 dark:text-gray-400">Adresse IP, type de navigateur, cookies de session (à des fins de sécurité et de maintien de la connexion).</p>
                    </div>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">3. Finalités du Traitement</h2>
                <table class="w-full mt-2">
                    <thead>
                        <tr class="border-b border-light-500/20 dark:border-dark-500/20">
                            <th class="text-left py-2 text-xs font-semibold text-gray-400 uppercase">Finalité</th>
                            <th class="text-left py-2 text-xs font-semibold text-gray-400 uppercase">Base légale</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-light-500/10 dark:divide-dark-500/10">
                        <tr><td class="py-2">Fournir le service de tracking CS2</td><td class="py-2 text-gray-400">Exécution du contrat</td></tr>
                        <tr><td class="py-2">Gérer les abonnements et la facturation</td><td class="py-2 text-gray-400">Exécution du contrat</td></tr>
                        <tr><td class="py-2">Envoyer des alertes (email, Discord)</td><td class="py-2 text-gray-400">Exécution du contrat</td></tr>
                        <tr><td class="py-2">Sécuriser le site et prévenir la fraude</td><td class="py-2 text-gray-400">Intérêt légitime</td></tr>
                        <tr><td class="py-2">Améliorer le service via des statistiques</td><td class="py-2 text-gray-400">Intérêt légitime</td></tr>
                    </tbody>
                </table>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">4. Partage des Données</h2>
                <p>Nous <strong>ne vendons jamais</strong> vos données personnelles. Elles peuvent être partagées uniquement avec :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li><strong>Stripe, PayPal, Coinbase Commerce</strong> — traitement des paiements</li>
                    <li><strong>API Steam (Valve)</strong> — authentification et données publiques de profil</li>
                    <li><strong>Notre hébergeur</strong> — hébergement sécurisé des données</li>
                </ul>
                <p class="mt-2">Ces prestataires sont tenus de respecter la confidentialité conformément au RGPD.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">5. Transferts Hors UE</h2>
                <p>Certaines données peuvent transiter par des serveurs hors Union Européenne (Steam API, Stripe, etc.). Ces transferts sont encadrés par des clauses contractuelles types validées par la Commission européenne, garantissant un niveau de protection adéquat.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">6. Durée de Conservation</h2>
                <ul class="list-disc list-inside space-y-1">
                    <li><strong>Données de compte</strong> — conservées tant que le compte est actif, supprimées sous 30 jours après suppression du compte</li>
                    <li><strong>Données de facturation</strong> — conservées 10 ans (obligation légale comptable française)</li>
                    <li><strong>Logs de sécurité</strong> — conservés 12 mois</li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">7. Vos Droits (RGPD)</h2>
                <p>Vous disposez des droits suivants :</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Droit d'accès à vos données</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Droit de rectification</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Droit à l'effacement (droit à l'oubli)</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Droit à la portabilité</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Droit d'opposition</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Retrait du consentement</span>
                    </div>
                </div>
                <p class="mt-3">Pour exercer vos droits : <strong>contact@floatsniper.com</strong></p>
                <p class="mt-1 text-gray-400">Vous pouvez également déposer une réclamation auprès de la <strong>CNIL</strong> (cnil.fr) si vous résidez en France.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">8. Cookies</h2>
                <p>FloatSniper utilise uniquement des <strong>cookies essentiels</strong> :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li><strong>Cookie de session PHP</strong> — maintien de votre connexion (expire à la fermeture du navigateur)</li>
                    <li><strong>Préférences locales</strong> — thème (clair/sombre) et langue, stockés via localStorage (pas de cookie)</li>
                </ul>
                <p class="mt-2">Nous n'utilisons <strong>aucun cookie de tracking, publicitaire ou analytique tiers</strong> (pas de Google Analytics, pas de pixels de suivi).</p>
            </section>

        </div>

<?php else: ?>

        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">Privacy Policy</h1>
        <p class="text-sm text-gray-400 mb-10">Last updated: March 22, 2026 — GDPR Compliant</p>

        <div class="space-y-8 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">1. Data Controller</h2>
                <p><strong>[Your company name]</strong>, located at <strong>[Address]</strong>, France, is responsible for the processing of personal data collected on FloatSniper.</p>
                <p class="mt-2">Contact: <strong>contact@floatsniper.com</strong></p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">2. Data We Collect</h2>
                <div class="mt-3 space-y-3">
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-1">Account data</p>
                        <p class="text-gray-500 dark:text-gray-400">Username, email address, password (hashed). When signing in via Steam: SteamID64, public Steam name, avatar. Via Google: email, name.</p>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-1">Payment data</p>
                        <p class="text-gray-500 dark:text-gray-400">Transaction history and subscription plan. Payment card details are handled exclusively by Stripe, PayPal, or Coinbase Commerce and are <strong>never stored</strong> on our servers.</p>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-1">Usage data</p>
                        <p class="text-gray-500 dark:text-gray-400">Tracked skins list, configured alerts, deal history, preferences (theme, language).</p>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-1">Technical data</p>
                        <p class="text-gray-500 dark:text-gray-400">IP address, browser type, session cookies (for security and maintaining your login).</p>
                    </div>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">3. Purpose of Processing</h2>
                <table class="w-full mt-2">
                    <thead>
                        <tr class="border-b border-light-500/20 dark:border-dark-500/20">
                            <th class="text-left py-2 text-xs font-semibold text-gray-400 uppercase">Purpose</th>
                            <th class="text-left py-2 text-xs font-semibold text-gray-400 uppercase">Legal basis</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-light-500/10 dark:divide-dark-500/10">
                        <tr><td class="py-2">Provide the CS2 tracking service</td><td class="py-2 text-gray-400">Contract performance</td></tr>
                        <tr><td class="py-2">Manage subscriptions and billing</td><td class="py-2 text-gray-400">Contract performance</td></tr>
                        <tr><td class="py-2">Send alerts (email, Discord)</td><td class="py-2 text-gray-400">Contract performance</td></tr>
                        <tr><td class="py-2">Secure the site and prevent fraud</td><td class="py-2 text-gray-400">Legitimate interest</td></tr>
                        <tr><td class="py-2">Improve service via analytics</td><td class="py-2 text-gray-400">Legitimate interest</td></tr>
                    </tbody>
                </table>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">4. Data Sharing</h2>
                <p>We <strong>never sell</strong> your personal data. It may only be shared with:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li><strong>Stripe, PayPal, Coinbase Commerce</strong> — payment processing</li>
                    <li><strong>Steam API (Valve)</strong> — authentication and public profile data</li>
                    <li><strong>Our hosting provider</strong> — secure data hosting</li>
                </ul>
                <p class="mt-2">These providers are required to respect data confidentiality in accordance with GDPR.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">5. International Transfers</h2>
                <p>Some data may transit through servers outside the European Union (Steam API, Stripe, etc.). These transfers are governed by Standard Contractual Clauses approved by the European Commission, ensuring an adequate level of protection.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">6. Data Retention</h2>
                <ul class="list-disc list-inside space-y-1">
                    <li><strong>Account data</strong> — retained while the account is active, deleted within 30 days after account deletion</li>
                    <li><strong>Billing data</strong> — retained for 10 years (French legal accounting obligation)</li>
                    <li><strong>Security logs</strong> — retained for 12 months</li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">7. Your Rights (GDPR)</h2>
                <p>You have the following rights:</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Right to access your data</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Right to rectification</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Right to erasure (right to be forgotten)</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Right to data portability</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Right to object</span>
                    </div>
                    <div class="flex items-center gap-2 p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <svg class="w-4 h-4 text-accent flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Withdraw consent</span>
                    </div>
                </div>
                <p class="mt-3">To exercise your rights: <strong>contact@floatsniper.com</strong></p>
                <p class="mt-1 text-gray-400">You may also file a complaint with the <strong>CNIL</strong> (cnil.fr) if you reside in France, or your local data protection authority.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">8. Cookies</h2>
                <p>FloatSniper only uses <strong>essential cookies</strong>:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li><strong>PHP session cookie</strong> — maintains your login session (expires when browser closes)</li>
                    <li><strong>Local preferences</strong> — theme (light/dark) and language, stored via localStorage (not cookies)</li>
                </ul>
                <p class="mt-2">We do <strong>not use any tracking, advertising, or third-party analytics cookies</strong> (no Google Analytics, no tracking pixels).</p>
            </section>

        </div>

<?php endif; ?>

        <!-- Back link -->
        <div class="mt-12 pt-8 border-t border-light-500/20 dark:border-dark-500/20 flex items-center justify-between">
            <a href="/FloatSniper/" class="text-sm text-accent hover:text-accent-light transition-colors">&larr; <?= getLang() === 'fr' ? 'Retour à l\'accueil' : 'Back to home' ?></a>
            <a href="/FloatSniper/views/legal/terms.php" class="text-sm text-gray-400 hover:text-accent transition-colors"><?= getLang() === 'fr' ? 'Conditions d\'utilisation' : 'Terms of Service' ?> &rarr;</a>
        </div>

    </main>

    <footer class="border-t border-light-500/10 dark:border-dark-500/10 py-6 mt-12">
        <p class="text-center text-xs text-gray-400/50">&copy; <?= date('Y') ?> FloatSniper</p>
    </footer>

</body>
</html>
