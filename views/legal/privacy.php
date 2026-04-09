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

    <nav class="border-b border-light-500/20 dark:border-dark-500/20 bg-light-800/80 dark:bg-dark-800/80 backdrop-blur-xl sticky top-0 z-50">
        <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
            <a href="/" class="flex items-center gap-2">
                <svg class="w-7 h-7" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="18" stroke="#6c5ce7" stroke-width="2" opacity="0.3"/><circle cx="20" cy="20" r="13" stroke="#6c5ce7" stroke-width="2" opacity="0.5"/><circle cx="20" cy="20" r="4" fill="#6c5ce7"/><line x1="20" y1="2" x2="20" y2="10" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/><line x1="20" y1="30" x2="20" y2="38" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/><line x1="2" y1="20" x2="10" y2="20" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/><line x1="30" y1="20" x2="38" y2="20" stroke="#6c5ce7" stroke-width="2" stroke-linecap="round"/></svg>
                <span class="text-lg font-extrabold text-gray-900 dark:text-white">Float</span><span class="text-lg font-extrabold text-accent">Sniper</span>
            </a>
            <a href="/" class="text-sm text-accent hover:text-accent-light transition-colors">&larr; <?= getLang() === 'fr' ? 'Retour' : 'Back' ?></a>
        </div>
    </nav>

    <main class="max-w-4xl mx-auto px-6 py-12">

<?php if (getLang() === 'fr'): ?>

        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">Politique de Confidentialité</h1>
        <p class="text-sm text-gray-400 mb-2">Dernière mise à jour : 9 avril 2026 — Conforme au RGPD (Règlement UE 2016/679)</p>
        <p class="text-xs text-gray-400 mb-10">FloatSniper s'engage à protéger votre vie privée. Cette politique décrit quelles données nous collectons, pourquoi, comment nous les utilisons et vos droits à cet égard.</p>

        <div class="space-y-8 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">1. Responsable du Traitement</h2>
                <p><strong>Adam Bellanger</strong>, entrepreneur individuel, exploitant le service FloatSniper accessible à l'adresse <strong>floatsniper.app</strong>, est responsable du traitement des données personnelles collectées via ce service.</p>
                <ul class="list-disc list-inside mt-2 space-y-1 text-gray-500 dark:text-gray-400">
                    <li>Contact DPO / RGPD : <strong>support@floatsniper.app</strong></li>
                    <li>SIRET : en cours d'immatriculation</li>
                    <li>Hébergeur des données : Hetzner Online GmbH, Allemagne (UE)</li>
                </ul>
                <p class="mt-3 text-xs text-gray-400">En tant qu'entreprise établie en France traitant des données de résidents de l'UE, FloatSniper est soumis au Règlement Général sur la Protection des Données (RGPD) et à la loi Informatique et Libertés modifiée.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">2. Données Personnelles Collectées</h2>
                <p>Nous collectons uniquement les données strictement nécessaires au fonctionnement du service (principe de minimisation des données, art. 5 RGPD).</p>
                <div class="mt-3 space-y-3">
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-2">Données de compte (collectées à l'inscription)</p>
                        <ul class="text-gray-500 dark:text-gray-400 space-y-1 list-disc list-inside">
                            <li>Adresse email (identifiant principal)</li>
                            <li>Nom d'utilisateur choisi</li>
                            <li>Mot de passe (haché avec bcrypt, jamais stocké en clair)</li>
                            <li><em>Via Steam OpenID :</em> SteamID64, nom public Steam, URL d'avatar (données publiques Steam)</li>
                            <li><em>Via Google OAuth :</em> Adresse email, prénom et nom (tels que fournis par Google)</li>
                        </ul>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-2">Données d'utilisation du service</p>
                        <ul class="text-gray-500 dark:text-gray-400 space-y-1 list-disc list-inside">
                            <li>Liste des skins suivis et alertes configurées</li>
                            <li>Historique des deals consultés</li>
                            <li>Préférences d'affichage (thème clair/sombre, langue)</li>
                            <li>Paramètres d'abonnement et plan actif</li>
                            <li>SteamID64 (si synchronisation du portefeuille activée)</li>
                            <li>URL de webhook Discord (si configuré par l'utilisateur)</li>
                        </ul>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-2">Données de paiement et de facturation</p>
                        <ul class="text-gray-500 dark:text-gray-400 space-y-1 list-disc list-inside">
                            <li>Historique des transactions (date, montant, plan souscrit)</li>
                            <li>Identifiant de transaction Stripe/PayPal/Coinbase (référence externe uniquement)</li>
                            <li>Plan d'abonnement actif et date d'expiration</li>
                        </ul>
                        <p class="mt-2 text-xs text-gray-400">⚠ Les données bancaires et de carte sont gérées <strong>exclusivement</strong> par Stripe, PayPal ou Coinbase Commerce. FloatSniper n'y a jamais accès et ne les stocke jamais.</p>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-2">Données techniques et de sécurité</p>
                        <ul class="text-gray-500 dark:text-gray-400 space-y-1 list-disc list-inside">
                            <li>Adresse IP (pour la limitation de taux et la détection de fraude)</li>
                            <li>User-Agent du navigateur (pour la sécurité de session)</li>
                            <li>Date et heure de connexion</li>
                            <li>Logs d'actions administratives (admin uniquement)</li>
                        </ul>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-400">Nous ne collectons pas de données de localisation précise, de données biométriques, de données de santé, ni aucune catégorie de données sensibles au sens de l'article 9 du RGPD.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">3. Finalités et Bases Légales du Traitement</h2>
                <div class="overflow-x-auto mt-2">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-light-500/20 dark:border-dark-500/20">
                                <th class="text-left py-2 pr-4 font-semibold text-gray-400 uppercase">Finalité</th>
                                <th class="text-left py-2 pr-4 font-semibold text-gray-400 uppercase">Données concernées</th>
                                <th class="text-left py-2 font-semibold text-gray-400 uppercase">Base légale (RGPD art. 6)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-light-500/10 dark:divide-dark-500/10">
                            <tr><td class="py-2 pr-4">Création et gestion du compte</td><td class="py-2 pr-4">Email, nom, mot de passe</td><td class="py-2 text-gray-400">Exécution du contrat (art. 6.1.b)</td></tr>
                            <tr><td class="py-2 pr-4">Fourniture du service de tracking</td><td class="py-2 pr-4">Skins suivis, alertes, préférences</td><td class="py-2 text-gray-400">Exécution du contrat (art. 6.1.b)</td></tr>
                            <tr><td class="py-2 pr-4">Gestion des abonnements et facturation</td><td class="py-2 pr-4">Email, données de transaction</td><td class="py-2 text-gray-400">Exécution du contrat (art. 6.1.b)</td></tr>
                            <tr><td class="py-2 pr-4">Envoi d'alertes prix (email, Discord)</td><td class="py-2 pr-4">Email, webhook Discord</td><td class="py-2 text-gray-400">Exécution du contrat (art. 6.1.b)</td></tr>
                            <tr><td class="py-2 pr-4">Synchronisation du portefeuille Steam</td><td class="py-2 pr-4">SteamID64</td><td class="py-2 text-gray-400">Consentement explicite (art. 6.1.a)</td></tr>
                            <tr><td class="py-2 pr-4">Sécurité, anti-fraude, rate limiting</td><td class="py-2 pr-4">IP, User-Agent, logs</td><td class="py-2 text-gray-400">Intérêt légitime (art. 6.1.f)</td></tr>
                            <tr><td class="py-2 pr-4">Conservation des données comptables</td><td class="py-2 pr-4">Données de facturation</td><td class="py-2 text-gray-400">Obligation légale (art. 6.1.c)</td></tr>
                            <tr><td class="py-2 pr-4">Amélioration du service (statistiques anonymisées)</td><td class="py-2 pr-4">Données agrégées anonymes</td><td class="py-2 text-gray-400">Intérêt légitime (art. 6.1.f)</td></tr>
                            <tr><td class="py-2 pr-4">Authentification via Steam/Google</td><td class="py-2 pr-4">SteamID64, email Google</td><td class="py-2 text-gray-400">Exécution du contrat (art. 6.1.b)</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">4. Destinataires des Données — Partage et Sous-traitants</h2>
                <p>FloatSniper <strong>ne vend jamais, ne loue jamais et ne commercialise jamais</strong> vos données personnelles à des tiers.</p>
                <p class="mt-2">Vos données peuvent être transmises uniquement aux sous-traitants strictement nécessaires au fonctionnement du service, dans le cadre de contrats conformes au RGPD :</p>
                <div class="mt-3 space-y-2">
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg flex items-start gap-3">
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900 dark:text-white text-xs">Stripe Inc. (USA)</p>
                            <p class="text-xs text-gray-400 mt-0.5">Traitement des paiements par carte bancaire. Certifié PCI DSS. Transfert encadré par clauses contractuelles types UE.</p>
                        </div>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg flex items-start gap-3">
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900 dark:text-white text-xs">PayPal Holdings Inc. (USA)</p>
                            <p class="text-xs text-gray-400 mt-0.5">Traitement des paiements PayPal. Transfert encadré par clauses contractuelles types UE.</p>
                        </div>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg flex items-start gap-3">
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900 dark:text-white text-xs">Coinbase Inc. (USA)</p>
                            <p class="text-xs text-gray-400 mt-0.5">Traitement des paiements en cryptomonnaie via Coinbase Commerce. Transfert encadré par clauses contractuelles types UE.</p>
                        </div>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg flex items-start gap-3">
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900 dark:text-white text-xs">Hetzner Online GmbH (Allemagne — UE)</p>
                            <p class="text-xs text-gray-400 mt-0.5">Hébergement des serveurs et des données. Serveurs situés dans l'UE. Aucun transfert hors UE.</p>
                        </div>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg flex items-start gap-3">
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900 dark:text-white text-xs">Valve Corporation (USA) — Steam API</p>
                            <p class="text-xs text-gray-400 mt-0.5">Authentification Steam OpenID et récupération de données publiques de profil (SteamID64, avatar). Seules des données déjà publiques sur Steam sont transmises.</p>
                        </div>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg flex items-start gap-3">
                        <div class="flex-1">
                            <p class="font-semibold text-gray-900 dark:text-white text-xs">Google LLC (USA) — Google OAuth</p>
                            <p class="text-xs text-gray-400 mt-0.5">Authentification via compte Google. Seuls l'email et le nom public sont transmis à FloatSniper.</p>
                        </div>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-400">FloatSniper peut également divulguer vos données si la loi l'exige, en réponse à une demande judiciaire, une décision de justice, ou une injonction d'une autorité administrative compétente.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">5. Transferts Internationaux de Données</h2>
                <p>Les données transmises à Stripe, PayPal, Coinbase et Google peuvent être traitées aux États-Unis. Ces transferts hors de l'Espace Économique Européen (EEE) sont encadrés par :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Des <strong>clauses contractuelles types (CCT)</strong> adoptées par la Commission européenne (décision d'exécution 2021/914)</li>
                    <li>Et/ou le <strong>cadre EU-US Data Privacy Framework</strong> pour les entreprises certifiées</li>
                </ul>
                <p class="mt-2">L'hébergement principal des données de FloatSniper est assuré par Hetzner (Allemagne), <strong>au sein de l'UE</strong>, sans transfert hors EEE.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">6. Durée de Conservation</h2>
                <table class="w-full mt-2 text-xs">
                    <thead>
                        <tr class="border-b border-light-500/20 dark:border-dark-500/20">
                            <th class="text-left py-2 pr-4 font-semibold text-gray-400 uppercase">Catégorie de données</th>
                            <th class="text-left py-2 font-semibold text-gray-400 uppercase">Durée de conservation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-light-500/10 dark:divide-dark-500/10">
                        <tr><td class="py-2 pr-4">Données de compte (email, profil)</td><td class="py-2 text-gray-400">Durée d'activité du compte + 30 jours après suppression</td></tr>
                        <tr><td class="py-2 pr-4">Données d'utilisation (skins, alertes)</td><td class="py-2 text-gray-400">Durée d'activité du compte + 30 jours</td></tr>
                        <tr><td class="py-2 pr-4">Données de facturation et transactions</td><td class="py-2 text-gray-400">10 ans (obligation légale comptable — art. L123-22 Code de commerce)</td></tr>
                        <tr><td class="py-2 pr-4">Logs de sécurité (IP, connexions)</td><td class="py-2 text-gray-400">12 mois (art. R10-13 CPCE)</td></tr>
                        <tr><td class="py-2 pr-4">Logs administrateurs</td><td class="py-2 text-gray-400">12 mois</td></tr>
                        <tr><td class="py-2 pr-4">Données agrégées anonymisées</td><td class="py-2 text-gray-400">Durée illimitée (non-personnelles)</td></tr>
                    </tbody>
                </table>
                <p class="mt-3 text-xs text-gray-400">Après suppression du compte, toutes les données personnelles identifiables sont effacées dans un délai de 30 jours, à l'exception des données pour lesquelles une obligation légale de conservation s'applique.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">7. Vos Droits (RGPD)</h2>
                <p>Conformément au RGPD (articles 15 à 22), vous disposez des droits suivants sur vos données personnelles :</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Droit d'accès (art. 15)</p>
                        <p class="text-xs text-gray-400">Obtenir une copie de toutes vos données personnelles que nous traitons.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Droit de rectification (art. 16)</p>
                        <p class="text-xs text-gray-400">Corriger des données inexactes ou incomplètes vous concernant.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Droit à l'effacement (art. 17)</p>
                        <p class="text-xs text-gray-400">Demander la suppression de vos données (sous réserve des obligations légales de conservation).</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Droit à la portabilité (art. 20)</p>
                        <p class="text-xs text-gray-400">Recevoir vos données dans un format structuré et lisible par machine (JSON).</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Droit d'opposition (art. 21)</p>
                        <p class="text-xs text-gray-400">Vous opposer au traitement basé sur notre intérêt légitime (ex : statistiques).</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Droit à la limitation (art. 18)</p>
                        <p class="text-xs text-gray-400">Demander la suspension du traitement de vos données dans certains cas.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Retrait du consentement</p>
                        <p class="text-xs text-gray-400">Retirer à tout moment votre consentement (ex : synchronisation Steam) sans affecter les traitements antérieurs.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Directive en cas de décès</p>
                        <p class="text-xs text-gray-400">Définir des directives sur le traitement de vos données après votre décès (loi Informatique et Libertés art. 85).</p>
                    </div>
                </div>
                <div class="mt-4 p-4 bg-accent/5 border border-accent/20 rounded-xl">
                    <p class="font-semibold text-gray-900 dark:text-white text-xs mb-2">Comment exercer vos droits :</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Envoyez votre demande à <strong>support@floatsniper.app</strong> en précisant votre identité (email du compte) et le droit que vous souhaitez exercer. Nous répondrons dans un délai de <strong>30 jours</strong> (délai pouvant être prolongé à 90 jours en cas de demande complexe, avec notification).</p>
                    <p class="text-xs text-gray-400 mt-2">En cas de réponse insatisfaisante, vous pouvez introduire une réclamation auprès de la <strong>CNIL</strong> (Commission Nationale de l'Informatique et des Libertés) : <a href="https://www.cnil.fr" class="text-accent">cnil.fr</a> — 3 place de Fontenoy, TSA 80715, 75334 Paris Cedex 07.</p>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">8. Cookies et Technologies de Suivi</h2>
                <p>FloatSniper utilise <strong>uniquement des cookies strictement nécessaires</strong> au fonctionnement du service. Aucun cookie publicitaire, de tracking comportemental ou analytique tiers n'est utilisé.</p>
                <div class="mt-3 space-y-2">
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Cookie de session PHP (PHPSESSID)</p>
                        <p class="text-xs text-gray-400">Maintien de votre connexion entre les pages. Expire à la fermeture du navigateur. Strictement nécessaire — pas de consentement requis (directive ePrivacy art. 5.3).</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Token CSRF</p>
                        <p class="text-xs text-gray-400">Protection contre les attaques Cross-Site Request Forgery. Stocké en session, strictement nécessaire à la sécurité.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">localStorage — Préférences locales</p>
                        <p class="text-xs text-gray-400">Thème (clair/sombre) et langue préférée, stockés localement dans votre navigateur. Non transmis à nos serveurs. Ce n'est pas un cookie.</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-400">Nous n'utilisons <strong>aucun</strong> : Google Analytics, Facebook Pixel, Hotjar, Mixpanel, ou tout autre outil de tracking tiers. Aucun profil publicitaire n'est créé à partir de votre utilisation de FloatSniper.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">9. Sécurité des Données</h2>
                <p>FloatSniper met en œuvre des mesures techniques et organisationnelles appropriées pour protéger vos données contre tout accès non autorisé, perte, destruction ou divulgation :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Chiffrement des connexions via <strong>HTTPS/TLS</strong></li>
                    <li>Mots de passe hachés avec <strong>bcrypt</strong> (algorithme à coût adaptatif)</li>
                    <li>Protection CSRF sur tous les formulaires</li>
                    <li>Limitation de taux (rate limiting) par IP pour prévenir les attaques par force brute</li>
                    <li>Authentification à deux facteurs (TOTP 2FA) disponible pour les utilisateurs</li>
                    <li>Accès aux données restreint au personnel strictement nécessaire</li>
                    <li>Logs d'audit des actions administratives</li>
                    <li>Requêtes SQL préparées (protection contre les injections SQL)</li>
                </ul>
                <p class="mt-2 text-xs text-gray-400">Malgré ces mesures, aucun système n'est infaillible. En cas de violation de données susceptible d'engendrer un risque pour vos droits et libertés, FloatSniper s'engage à notifier la CNIL dans les 72 heures (art. 33 RGPD) et les personnes concernées dans les meilleurs délais (art. 34 RGPD).</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">10. Données des Mineurs</h2>
                <p>Le service FloatSniper n'est pas destiné aux personnes de moins de 18 ans. Nous ne collectons pas sciemment de données personnelles concernant des enfants de moins de 16 ans. Si vous êtes parent ou tuteur légal et avez connaissance que votre enfant nous a fourni des données personnelles sans votre consentement, contactez-nous à <strong>support@floatsniper.app</strong> pour demander leur suppression.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">11. Modifications de la Politique de Confidentialité</h2>
                <p>FloatSniper se réserve le droit de modifier la présente politique à tout moment pour refléter des évolutions légales, réglementaires ou techniques. En cas de modification substantielle, vous serez informé par email <strong>au moins 30 jours avant</strong> l'entrée en vigueur des changements.</p>
                <p class="mt-2">La version en vigueur est toujours accessible à l'adresse <strong>floatsniper.app/views/legal/privacy.php</strong> avec la date de dernière mise à jour.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">12. Contact et DPO</h2>
                <p>Pour toute question relative à cette politique ou à vos données personnelles :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Email : <strong>support@floatsniper.app</strong></li>
                    <li>Objet recommandé : « Demande RGPD — [votre email de compte] »</li>
                </ul>
                <p class="mt-2 text-xs text-gray-400">Nous nous engageons à répondre dans un délai de 30 jours calendaires à compter de la réception de votre demande.</p>
            </section>

        </div>

<?php else: ?>

        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">Privacy Policy</h1>
        <p class="text-sm text-gray-400 mb-2">Last updated: April 9, 2026 — GDPR Compliant (EU Regulation 2016/679)</p>
        <p class="text-xs text-gray-400 mb-10">FloatSniper is committed to protecting your privacy. This policy describes what data we collect, why, how we use it, and your rights.</p>

        <div class="space-y-8 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">1. Data Controller</h2>
                <p><strong>Adam Bellanger</strong>, sole trader (entrepreneur individuel under French law), operating the FloatSniper service at <strong>floatsniper.app</strong>, is the data controller for personal data collected through this service.</p>
                <ul class="list-disc list-inside mt-2 space-y-1 text-gray-500 dark:text-gray-400">
                    <li>Privacy contact: <strong>support@floatsniper.app</strong></li>
                    <li>SIRET: registration in progress</li>
                    <li>Data hosting: Hetzner Online GmbH, Germany (EU)</li>
                </ul>
                <p class="mt-3 text-xs text-gray-400">As a business established in France processing data of EU residents, FloatSniper is subject to the General Data Protection Regulation (GDPR) and the French Data Protection Act (loi Informatique et Libertés).</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">2. Personal Data We Collect</h2>
                <p>We collect only data strictly necessary for the service to function (data minimization principle, GDPR Art. 5).</p>
                <div class="mt-3 space-y-3">
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-2">Account data (collected at registration)</p>
                        <ul class="text-gray-500 dark:text-gray-400 space-y-1 list-disc list-inside">
                            <li>Email address (primary identifier)</li>
                            <li>Chosen username</li>
                            <li>Password (hashed with bcrypt, never stored in plain text)</li>
                            <li><em>Via Steam OpenID:</em> SteamID64, public Steam name, avatar URL (public Steam data)</li>
                            <li><em>Via Google OAuth:</em> Email address, first and last name (as provided by Google)</li>
                        </ul>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-2">Service usage data</p>
                        <ul class="text-gray-500 dark:text-gray-400 space-y-1 list-disc list-inside">
                            <li>Tracked skins list and configured alerts</li>
                            <li>Deal history</li>
                            <li>Display preferences (theme, language)</li>
                            <li>Subscription settings and active plan</li>
                            <li>SteamID64 (if portfolio sync enabled)</li>
                            <li>Discord webhook URL (if configured by user)</li>
                        </ul>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-2">Payment and billing data</p>
                        <ul class="text-gray-500 dark:text-gray-400 space-y-1 list-disc list-inside">
                            <li>Transaction history (date, amount, plan subscribed)</li>
                            <li>Stripe/PayPal/Coinbase transaction ID (external reference only)</li>
                            <li>Active subscription plan and expiry date</li>
                        </ul>
                        <p class="mt-2 text-xs text-gray-400">⚠ Banking and card data is handled <strong>exclusively</strong> by Stripe, PayPal, or Coinbase Commerce. FloatSniper never has access to or stores this data.</p>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-semibold text-gray-900 dark:text-white mb-2">Technical and security data</p>
                        <ul class="text-gray-500 dark:text-gray-400 space-y-1 list-disc list-inside">
                            <li>IP address (for rate limiting and fraud detection)</li>
                            <li>Browser User-Agent (for session security)</li>
                            <li>Login date and time</li>
                            <li>Admin action logs (admin only)</li>
                        </ul>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-400">We do not collect precise location data, biometric data, health data, or any special category of data under GDPR Article 9.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">3. Purposes and Legal Bases for Processing</h2>
                <div class="overflow-x-auto mt-2">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-light-500/20 dark:border-dark-500/20">
                                <th class="text-left py-2 pr-4 font-semibold text-gray-400 uppercase">Purpose</th>
                                <th class="text-left py-2 pr-4 font-semibold text-gray-400 uppercase">Data involved</th>
                                <th class="text-left py-2 font-semibold text-gray-400 uppercase">Legal basis (GDPR Art. 6)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-light-500/10 dark:divide-dark-500/10">
                            <tr><td class="py-2 pr-4">Account creation and management</td><td class="py-2 pr-4">Email, username, password</td><td class="py-2 text-gray-400">Contract performance (Art. 6.1.b)</td></tr>
                            <tr><td class="py-2 pr-4">Providing the tracking service</td><td class="py-2 pr-4">Tracked skins, alerts, preferences</td><td class="py-2 text-gray-400">Contract performance (Art. 6.1.b)</td></tr>
                            <tr><td class="py-2 pr-4">Subscription and billing management</td><td class="py-2 pr-4">Email, transaction data</td><td class="py-2 text-gray-400">Contract performance (Art. 6.1.b)</td></tr>
                            <tr><td class="py-2 pr-4">Sending price alerts (email, Discord)</td><td class="py-2 pr-4">Email, Discord webhook</td><td class="py-2 text-gray-400">Contract performance (Art. 6.1.b)</td></tr>
                            <tr><td class="py-2 pr-4">Steam portfolio synchronization</td><td class="py-2 pr-4">SteamID64</td><td class="py-2 text-gray-400">Explicit consent (Art. 6.1.a)</td></tr>
                            <tr><td class="py-2 pr-4">Security, anti-fraud, rate limiting</td><td class="py-2 pr-4">IP, User-Agent, logs</td><td class="py-2 text-gray-400">Legitimate interest (Art. 6.1.f)</td></tr>
                            <tr><td class="py-2 pr-4">Accounting data retention</td><td class="py-2 pr-4">Billing data</td><td class="py-2 text-gray-400">Legal obligation (Art. 6.1.c)</td></tr>
                            <tr><td class="py-2 pr-4">Service improvement (anonymized stats)</td><td class="py-2 pr-4">Aggregate anonymous data</td><td class="py-2 text-gray-400">Legitimate interest (Art. 6.1.f)</td></tr>
                            <tr><td class="py-2 pr-4">Authentication via Steam/Google</td><td class="py-2 pr-4">SteamID64, Google email</td><td class="py-2 text-gray-400">Contract performance (Art. 6.1.b)</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">4. Data Recipients — Sharing and Processors</h2>
                <p>FloatSniper <strong>never sells, rents, or commercializes</strong> your personal data to third parties.</p>
                <p class="mt-2">Your data may be shared only with processors strictly necessary for the service, under GDPR-compliant contracts:</p>
                <div class="mt-3 space-y-2">
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs">Stripe Inc. (USA)</p>
                        <p class="text-xs text-gray-400 mt-0.5">Credit card payment processing. PCI DSS certified. Transfer governed by EU Standard Contractual Clauses.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs">PayPal Holdings Inc. (USA)</p>
                        <p class="text-xs text-gray-400 mt-0.5">PayPal payment processing. Transfer governed by EU Standard Contractual Clauses.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs">Coinbase Inc. (USA)</p>
                        <p class="text-xs text-gray-400 mt-0.5">Cryptocurrency payment processing via Coinbase Commerce. Transfer governed by EU Standard Contractual Clauses.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs">Hetzner Online GmbH (Germany — EU)</p>
                        <p class="text-xs text-gray-400 mt-0.5">Server and data hosting. Servers located in the EU. No transfer outside the EEA.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs">Valve Corporation (USA) — Steam API</p>
                        <p class="text-xs text-gray-400 mt-0.5">Steam OpenID authentication and retrieval of public profile data (SteamID64, avatar). Only already-public Steam data is involved.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs">Google LLC (USA) — Google OAuth</p>
                        <p class="text-xs text-gray-400 mt-0.5">Authentication via Google account. Only email and public name are transmitted to FloatSniper.</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-400">FloatSniper may also disclose your data if required by law, in response to a court order, or at the request of a competent administrative authority.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">5. International Data Transfers</h2>
                <p>Data transmitted to Stripe, PayPal, Coinbase, and Google may be processed in the United States. These transfers outside the European Economic Area (EEA) are governed by:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li><strong>Standard Contractual Clauses (SCCs)</strong> adopted by the European Commission (Implementing Decision 2021/914)</li>
                    <li>And/or the <strong>EU-US Data Privacy Framework</strong> for certified companies</li>
                </ul>
                <p class="mt-2">FloatSniper's primary data hosting is provided by Hetzner (Germany), <strong>within the EU</strong>, with no transfer outside the EEA.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">6. Data Retention</h2>
                <table class="w-full mt-2 text-xs">
                    <thead>
                        <tr class="border-b border-light-500/20 dark:border-dark-500/20">
                            <th class="text-left py-2 pr-4 font-semibold text-gray-400 uppercase">Data Category</th>
                            <th class="text-left py-2 font-semibold text-gray-400 uppercase">Retention Period</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-light-500/10 dark:divide-dark-500/10">
                        <tr><td class="py-2 pr-4">Account data (email, profile)</td><td class="py-2 text-gray-400">Account lifetime + 30 days after deletion</td></tr>
                        <tr><td class="py-2 pr-4">Usage data (skins, alerts)</td><td class="py-2 text-gray-400">Account lifetime + 30 days</td></tr>
                        <tr><td class="py-2 pr-4">Billing and transaction data</td><td class="py-2 text-gray-400">10 years (French legal accounting obligation)</td></tr>
                        <tr><td class="py-2 pr-4">Security logs (IP, connections)</td><td class="py-2 text-gray-400">12 months</td></tr>
                        <tr><td class="py-2 pr-4">Admin audit logs</td><td class="py-2 text-gray-400">12 months</td></tr>
                        <tr><td class="py-2 pr-4">Anonymized aggregate data</td><td class="py-2 text-gray-400">Unlimited (non-personal)</td></tr>
                    </tbody>
                </table>
                <p class="mt-3 text-xs text-gray-400">After account deletion, all identifiable personal data is erased within 30 days, except data subject to legal retention obligations.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">7. Your Rights (GDPR)</h2>
                <p>Under GDPR Articles 15–22, you have the following rights regarding your personal data:</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Right of access (Art. 15)</p>
                        <p class="text-xs text-gray-400">Obtain a copy of all personal data we process about you.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Right to rectification (Art. 16)</p>
                        <p class="text-xs text-gray-400">Correct inaccurate or incomplete data about you.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Right to erasure (Art. 17)</p>
                        <p class="text-xs text-gray-400">Request deletion of your data (subject to legal retention obligations).</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Right to data portability (Art. 20)</p>
                        <p class="text-xs text-gray-400">Receive your data in a structured, machine-readable format (JSON).</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Right to object (Art. 21)</p>
                        <p class="text-xs text-gray-400">Object to processing based on our legitimate interest (e.g. statistics).</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Right to restriction (Art. 18)</p>
                        <p class="text-xs text-gray-400">Request suspension of processing of your data in certain circumstances.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Withdraw consent</p>
                        <p class="text-xs text-gray-400">Withdraw your consent at any time (e.g. Steam sync) without affecting prior processing.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">Post-mortem directives</p>
                        <p class="text-xs text-gray-400">Define instructions for the handling of your data after your death (French Data Protection Act Art. 85).</p>
                    </div>
                </div>
                <div class="mt-4 p-4 bg-accent/5 border border-accent/20 rounded-xl">
                    <p class="font-semibold text-gray-900 dark:text-white text-xs mb-2">How to exercise your rights:</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Send your request to <strong>support@floatsniper.app</strong>, specifying your identity (account email) and the right you wish to exercise. We will respond within <strong>30 days</strong> (extendable to 90 days for complex requests, with notification).</p>
                    <p class="text-xs text-gray-400 mt-2">If you are unsatisfied with our response, you may lodge a complaint with your local data protection authority. In France: <strong>CNIL</strong> — <a href="https://www.cnil.fr" class="text-accent">cnil.fr</a> — 3 place de Fontenoy, TSA 80715, 75334 Paris Cedex 07. For other EU countries, see: <a href="https://edpb.europa.eu/about-edpb/about-edpb/members_en" class="text-accent">edpb.europa.eu</a>.</p>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">8. Cookies and Tracking Technologies</h2>
                <p>FloatSniper uses <strong>only strictly necessary cookies</strong> for the service to function. No advertising, behavioral tracking, or third-party analytics cookies are used.</p>
                <div class="mt-3 space-y-2">
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">PHP session cookie (PHPSESSID)</p>
                        <p class="text-xs text-gray-400">Maintains your login between pages. Expires when the browser closes. Strictly necessary — no consent required (ePrivacy Directive Art. 5.3).</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">CSRF token</p>
                        <p class="text-xs text-gray-400">Protection against Cross-Site Request Forgery attacks. Stored in session, strictly necessary for security.</p>
                    </div>
                    <div class="p-3 bg-light-700/50 dark:bg-dark-600/50 rounded-lg">
                        <p class="font-semibold text-gray-900 dark:text-white text-xs mb-1">localStorage — Local preferences</p>
                        <p class="text-xs text-gray-400">Theme (light/dark) and preferred language, stored locally in your browser. Not transmitted to our servers. This is not a cookie.</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-400">We use <strong>none</strong> of the following: Google Analytics, Facebook Pixel, Hotjar, Mixpanel, or any other third-party tracking tool. No advertising profile is created from your use of FloatSniper.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">9. Data Security</h2>
                <p>FloatSniper implements appropriate technical and organizational measures to protect your data against unauthorized access, loss, destruction, or disclosure:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Encrypted connections via <strong>HTTPS/TLS</strong></li>
                    <li>Passwords hashed with <strong>bcrypt</strong> (adaptive cost algorithm)</li>
                    <li>CSRF protection on all forms</li>
                    <li>Rate limiting per IP to prevent brute-force attacks</li>
                    <li>Two-factor authentication (TOTP 2FA) available for users</li>
                    <li>Data access restricted to strictly necessary personnel</li>
                    <li>Admin action audit logs</li>
                    <li>Prepared SQL statements (protection against SQL injection)</li>
                </ul>
                <p class="mt-2 text-xs text-gray-400">Despite these measures, no system is infallible. In the event of a data breach likely to result in a risk to your rights and freedoms, FloatSniper will notify the CNIL within 72 hours (GDPR Art. 33) and affected individuals as soon as possible (GDPR Art. 34).</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">10. Children's Data</h2>
                <p>The FloatSniper service is not intended for persons under 18 years of age. We do not knowingly collect personal data from children under 16. If you are a parent or legal guardian and become aware that your child has provided us with personal data without your consent, please contact us at <strong>support@floatsniper.app</strong> to request its deletion.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">11. Changes to This Privacy Policy</h2>
                <p>FloatSniper reserves the right to modify this policy at any time to reflect legal, regulatory, or technical developments. For significant changes, you will be notified by email <strong>at least 30 days before</strong> the changes take effect.</p>
                <p class="mt-2">The current version is always available at <strong>floatsniper.app/views/legal/privacy.php</strong> with the last updated date.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">12. Contact</h2>
                <p>For any questions about this policy or your personal data:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Email: <strong>support@floatsniper.app</strong></li>
                    <li>Recommended subject: "Privacy Request — [your account email]"</li>
                </ul>
                <p class="mt-2 text-xs text-gray-400">We commit to responding within 30 calendar days of receiving your request.</p>
            </section>

        </div>

<?php endif; ?>

        <div class="mt-12 pt-8 border-t border-light-500/20 dark:border-dark-500/20 flex items-center justify-between">
            <a href="/" class="text-sm text-accent hover:text-accent-light transition-colors">&larr; <?= getLang() === 'fr' ? 'Retour à l\'accueil' : 'Back to home' ?></a>
            <a href="/views/legal/terms.php" class="text-sm text-gray-400 hover:text-accent transition-colors"><?= getLang() === 'fr' ? 'Conditions d\'utilisation' : 'Terms of Service' ?> &rarr;</a>
        </div>

    </main>

    <footer class="border-t border-light-500/10 dark:border-dark-500/10 py-6 mt-12">
        <p class="text-center text-xs text-gray-400/50">&copy; <?= date('Y') ?> FloatSniper — Adam Bellanger</p>
    </footer>

</body>
</html>
