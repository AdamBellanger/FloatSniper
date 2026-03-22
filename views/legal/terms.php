<?php require_once __DIR__ . '/../../config/app.php'; ?>
<!DOCTYPE html>
<html lang="<?= getLang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= getLang() === 'fr' ? 'Conditions Générales — FloatSniper' : 'Terms of Service — FloatSniper' ?></title>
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

        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">Conditions Générales d'Utilisation et de Vente</h1>
        <p class="text-sm text-gray-400 mb-10">Dernière mise à jour : 22 mars 2026</p>

        <div class="space-y-8 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">1. Mentions Légales</h2>
                <p>Le site <strong>FloatSniper</strong> (ci-après « le Site ») est édité par <strong>FloatSniper Corp</strong>, domiciliée au <strong>Sur demande</strong>, France.</p>
                <ul class="list-disc list-inside mt-2 space-y-1 text-gray-500 dark:text-gray-400">
                    <li>SIRET : <strong>[Votre numéro SIRET]</strong></li>
                    <li>Email : <strong>[EMAIL_ADDRESS]</strong></li>
                    <li>Directeur de la publication : <strong>Adam Bellanger</strong></li>
                    <li>Hébergeur : <strong>[Nom et adresse de l'hébergeur]</strong></li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">2. Description du Service</h2>
                <p>FloatSniper est une plateforme de suivi et d'analyse de skins CS2 (Counter-Strike 2). Le service permet de :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Suivre les prix de skins sur plusieurs marketplaces (CSFloat, Skinport, Steam Market)</li>
                    <li>Détecter automatiquement les deals intéressants en comparant les prix actuels aux prix moyens du marché</li>
                    <li>Recevoir des alertes par email ou webhook Discord lorsqu'un skin atteint un prix cible</li>
                    <li>Analyser les valeurs de float pour identifier les skins à forte valeur</li>
                </ul>
                <p class="mt-3 p-3 bg-yellow-500/10 border border-yellow-500/20 rounded-lg text-yellow-600 dark:text-yellow-400">
                    <strong>Important :</strong> FloatSniper n'est en aucun cas affilié, associé ou approuvé par Valve Corporation. Counter-Strike 2, Steam, et les skins sont des marques de Valve Corporation. FloatSniper ne constitue pas un conseil en investissement.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">3. Inscription et Compte</h2>
                <p>L'utilisation du Site nécessite la création d'un compte. L'inscription est possible via :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Email et mot de passe</li>
                    <li>Connexion via Google OAuth</li>
                    <li>Connexion via Steam OpenID</li>
                </ul>
                <p class="mt-2">L'utilisateur doit avoir au moins <strong>18 ans</strong> ou l'accord d'un représentant légal. L'utilisateur est responsable de la confidentialité de ses identifiants. FloatSniper ne demandera <strong>jamais</strong> votre mot de passe Steam.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">4. Abonnements et Tarifs</h2>
                <p>FloatSniper propose trois niveaux de service :</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-bold text-gray-900 dark:text-white">Free</p>
                        <p class="text-accent font-bold mt-1">0 €/mois</p>
                        <p class="text-xs text-gray-400 mt-1">5 skins suivis, scan toutes les 5 min</p>
                    </div>
                    <div class="p-3 bg-accent/5 rounded-xl border border-accent/20">
                        <p class="font-bold text-accent">Pro</p>
                        <p class="text-accent font-bold mt-1">4,99 €/mois</p>
                        <p class="text-xs text-gray-400 mt-1">25 skins, scan toutes les minutes, multi-marketplace</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-bold text-gray-900 dark:text-white">Premium</p>
                        <p class="text-accent font-bold mt-1">14,99 €/mois</p>
                        <p class="text-xs text-gray-400 mt-1">Skins illimités, scan 15s, webhook Discord</p>
                    </div>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">5. Paiements</h2>
                <p>Les paiements sont traités de manière sécurisée par nos prestataires :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li><strong>Stripe</strong> — Carte bancaire (Visa, Mastercard, Amex)</li>
                    <li><strong>PayPal</strong> — Compte PayPal</li>
                    <li><strong>Coinbase Commerce</strong> — Cryptomonnaies (BTC, ETH, USDT, USDC)</li>
                </ul>
                <p class="mt-2">FloatSniper ne stocke aucune donnée bancaire. L'abonnement est renouvelé automatiquement chaque mois. L'utilisateur peut annuler à tout moment depuis ses paramètres ; l'annulation prend effet à la fin de la période en cours.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">6. Droit de Rétractation</h2>
                <p>Conformément à l'article L221-28 du Code de la consommation, l'utilisateur renonce expressément à son droit de rétractation de 14 jours dès lors qu'il accède aux fonctionnalités premium immédiatement après le paiement. Une case à cocher lors du paiement confirme cet accord.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">7. Limites de Responsabilité</h2>
                <ul class="list-disc list-inside space-y-2">
                    <li><strong>Prix des skins :</strong> Les prix affichés sont des estimations basées sur les données des marketplaces tierces. FloatSniper ne garantit pas leur exactitude en temps réel et ne donne aucun conseil financier ou d'investissement.</li>
                    <li><strong>Disponibilité :</strong> Le service dépend des APIs Steam, CSFloat et Skinport. En cas de panne ou modification de ces APIs, FloatSniper ne peut être tenu responsable des interruptions.</li>
                    <li><strong>Achats de skins :</strong> FloatSniper est un outil de veille. Toute décision d'achat ou de vente est de la seule responsabilité de l'utilisateur.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">8. Utilisation Acceptable</h2>
                <p>Il est interdit de :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Tenter de pirater, scraper ou abuser de l'API du Site</li>
                    <li>Utiliser des bots non autorisés pour automatiser des actions</li>
                    <li>Partager son compte avec des tiers</li>
                    <li>Revendre l'accès au service</li>
                </ul>
                <p class="mt-2">Le non-respect de ces règles peut entraîner la suspension ou suppression du compte sans remboursement.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">9. Propriété Intellectuelle</h2>
                <p>Le contenu du Site (design, code, logo, nom « FloatSniper ») est protégé par le droit de la propriété intellectuelle. Toute reproduction sans autorisation est interdite. Les images de skins CS2 appartiennent à Valve Corporation.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">10. Droit Applicable</h2>
                <p>Les présentes CGU/CGV sont soumises au droit français. En cas de litige, et après tentative de résolution amiable, les tribunaux français seront compétents. Les consommateurs européens peuvent également saisir la plateforme de résolution en ligne des litiges de la Commission européenne.</p>
            </section>

        </div>

<?php else: ?>

        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">Terms of Service</h1>
        <p class="text-sm text-gray-400 mb-10">Last updated: March 22, 2026</p>

        <div class="space-y-8 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">1. Legal Information</h2>
                <p>The website <strong>FloatSniper</strong> (hereinafter "the Site") is published by <strong>[Your company name]</strong>, located at <strong>[Address]</strong>, France.</p>
                <ul class="list-disc list-inside mt-2 space-y-1 text-gray-500 dark:text-gray-400">
                    <li>SIRET: <strong>[Your SIRET number]</strong></li>
                    <li>Email: <strong>contact@floatsniper.com</strong></li>
                    <li>Publication director: <strong>[Your name]</strong></li>
                    <li>Hosting provider: <strong>[Name and address of host]</strong></li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">2. Service Description</h2>
                <p>FloatSniper is a CS2 (Counter-Strike 2) skin tracking and analysis platform. The service allows you to:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Track skin prices across multiple marketplaces (CSFloat, Skinport, Steam Market)</li>
                    <li>Automatically detect good deals by comparing current prices to market averages</li>
                    <li>Receive alerts via email or Discord webhook when a skin reaches a target price</li>
                    <li>Analyze float values to identify high-value skins</li>
                </ul>
                <p class="mt-3 p-3 bg-yellow-500/10 border border-yellow-500/20 rounded-lg text-yellow-600 dark:text-yellow-400">
                    <strong>Important:</strong> FloatSniper is not affiliated with, associated with, or endorsed by Valve Corporation. Counter-Strike 2, Steam, and skins are trademarks of Valve Corporation. FloatSniper does not provide investment advice.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">3. Account Registration</h2>
                <p>Using the Site requires creating an account. Registration is available via:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Email and password</li>
                    <li>Google OAuth sign-in</li>
                    <li>Steam OpenID sign-in</li>
                </ul>
                <p class="mt-2">Users must be at least <strong>18 years old</strong> or have parental consent. Users are responsible for keeping their credentials secure. FloatSniper will <strong>never</strong> ask for your Steam password.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">4. Plans and Pricing</h2>
                <p>FloatSniper offers three service tiers:</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-bold text-gray-900 dark:text-white">Free</p>
                        <p class="text-accent font-bold mt-1">$0/month</p>
                        <p class="text-xs text-gray-400 mt-1">5 tracked skins, scan every 5 min</p>
                    </div>
                    <div class="p-3 bg-accent/5 rounded-xl border border-accent/20">
                        <p class="font-bold text-accent">Pro</p>
                        <p class="text-accent font-bold mt-1">$4.99/month</p>
                        <p class="text-xs text-gray-400 mt-1">25 skins, scan every minute, multi-marketplace</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-bold text-gray-900 dark:text-white">Premium</p>
                        <p class="text-accent font-bold mt-1">$14.99/month</p>
                        <p class="text-xs text-gray-400 mt-1">Unlimited skins, 15s scan, Discord webhook</p>
                    </div>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">5. Payments</h2>
                <p>Payments are securely processed by our providers:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li><strong>Stripe</strong> — Credit/debit cards (Visa, Mastercard, Amex)</li>
                    <li><strong>PayPal</strong> — PayPal account</li>
                    <li><strong>Coinbase Commerce</strong> — Cryptocurrency (BTC, ETH, USDT, USDC)</li>
                </ul>
                <p class="mt-2">FloatSniper does not store any payment card data. Subscriptions renew automatically each month. Users can cancel anytime from their settings; cancellation takes effect at the end of the current billing period.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">6. Right of Withdrawal</h2>
                <p>In accordance with French Consumer Code Article L221-28, users expressly waive their 14-day right of withdrawal once they access premium features immediately after payment. A checkbox during payment confirms this agreement.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">7. Limitation of Liability</h2>
                <ul class="list-disc list-inside space-y-2">
                    <li><strong>Skin prices:</strong> Displayed prices are estimates based on third-party marketplace data. FloatSniper does not guarantee real-time accuracy and does not provide financial or investment advice.</li>
                    <li><strong>Availability:</strong> The service depends on Steam, CSFloat, and Skinport APIs. FloatSniper cannot be held responsible for disruptions caused by third-party API outages or changes.</li>
                    <li><strong>Skin purchases:</strong> FloatSniper is a monitoring tool. All buying or selling decisions are the sole responsibility of the user.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">8. Acceptable Use</h2>
                <p>The following is prohibited:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Attempting to hack, scrape, or abuse the Site's API</li>
                    <li>Using unauthorized bots to automate actions</li>
                    <li>Sharing your account with third parties</li>
                    <li>Reselling access to the service</li>
                </ul>
                <p class="mt-2">Violation of these rules may result in account suspension or deletion without refund.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">9. Intellectual Property</h2>
                <p>The Site's content (design, code, logo, "FloatSniper" name) is protected by intellectual property law. Reproduction without authorization is prohibited. CS2 skin images are property of Valve Corporation.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">10. Governing Law</h2>
                <p>These Terms are governed by French law. In the event of a dispute, after attempting amicable resolution, French courts shall have jurisdiction. European consumers may also use the European Commission's online dispute resolution platform.</p>
            </section>

        </div>

<?php endif; ?>

        <!-- Back link -->
        <div class="mt-12 pt-8 border-t border-light-500/20 dark:border-dark-500/20 flex items-center justify-between">
            <a href="/FloatSniper/" class="text-sm text-accent hover:text-accent-light transition-colors">&larr; <?= getLang() === 'fr' ? 'Retour à l\'accueil' : 'Back to home' ?></a>
            <a href="/FloatSniper/views/legal/privacy.php" class="text-sm text-gray-400 hover:text-accent transition-colors"><?= getLang() === 'fr' ? 'Politique de confidentialité' : 'Privacy Policy' ?> &rarr;</a>
        </div>

    </main>

    <footer class="border-t border-light-500/10 dark:border-dark-500/10 py-6 mt-12">
        <p class="text-center text-xs text-gray-400/50">&copy; <?= date('Y') ?> FloatSniper</p>
    </footer>

</body>
</html>
