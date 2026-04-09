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

        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">Conditions Générales d'Utilisation et de Vente</h1>
        <p class="text-sm text-gray-400 mb-2">Dernière mise à jour : 9 avril 2026</p>
        <p class="text-xs text-gray-400 mb-10">En accédant au Site ou en créant un compte, vous acceptez sans réserve l'intégralité des présentes conditions.</p>

        <div class="space-y-8 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">1. Mentions Légales</h2>
                <p>Le site <strong>FloatSniper</strong> (ci-après « le Site ») accessible à l'adresse <strong>floatsniper.app</strong> est édité par :</p>
                <ul class="list-disc list-inside mt-2 space-y-1 text-gray-500 dark:text-gray-400">
                    <li>Éditeur : <strong>Adam Bellanger</strong>, entrepreneur individuel</li>
                    <li>SIRET : <strong>en cours d'immatriculation</strong></li>
                    <li>Email de contact : <strong>support@floatsniper.app</strong></li>
                    <li>Directeur de la publication : <strong>Adam Bellanger</strong></li>
                    <li>Hébergeur : <strong>Hetzner Online GmbH</strong>, Industriestr. 25, 91710 Gunzenhausen, Allemagne — <a href="https://www.hetzner.com" class="text-accent">www.hetzner.com</a></li>
                </ul>
                <p class="mt-3 text-gray-400 text-xs">Conformément à la loi n°2004-575 du 21 juin 2004 pour la Confiance dans l'Économie Numérique (LCEN).</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">2. Description du Service</h2>
                <p>FloatSniper est une plateforme SaaS (Software as a Service) de surveillance et d'analyse de prix de skins CS2 (Counter-Strike 2). Le service permet notamment de :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Suivre les prix de skins sur plusieurs marketplaces tierces (CSFloat, Skinport, DMarket, Waxpeer, Steam Market, SkinBaron, BitSkins)</li>
                    <li>Détecter automatiquement des opportunités d'achat en comparant les prix actuels aux prix moyens du marché</li>
                    <li>Recevoir des alertes par email ou webhook Discord lorsqu'un skin atteint un prix cible défini par l'utilisateur</li>
                    <li>Analyser les valeurs de float et comparer les prix entre marketplaces</li>
                    <li>Synchroniser et valoriser son inventaire Steam CS2</li>
                </ul>
                <div class="mt-4 p-4 bg-yellow-500/10 border border-yellow-500/20 rounded-xl text-yellow-600 dark:text-yellow-400 space-y-2">
                    <p><strong>⚠ Avertissement important :</strong></p>
                    <p>FloatSniper est un <strong>outil de veille uniquement</strong>. Il ne constitue en aucun cas un conseil financier, un conseil en investissement, ni une recommandation d'achat ou de vente. Les skins CS2 sont des biens virtuels dont la valeur est volatile et peut évoluer significativement. FloatSniper décline toute responsabilité quant aux pertes financières résultant de décisions d'achat ou de vente prises par l'utilisateur.</p>
                    <p>FloatSniper n'est <strong>pas affilié, associé, autorisé, approuvé ou sponsorisé</strong> par Valve Corporation. Counter-Strike 2®, Steam® et les skins associés sont des marques déposées de Valve Corporation. Toutes les images de skins sont la propriété de Valve Corporation.</p>
                    <p>FloatSniper n'est pas non plus affilié aux marketplaces tierces (CSFloat, Skinport, DMarket, Waxpeer, SkinBaron, BitSkins). Les prix affichés proviennent des APIs publiques de ces plateformes et peuvent différer des prix réels disponibles à l'achat.</p>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">3. Conditions d'Accès — Âge Minimum</h2>
                <p>L'utilisation du Site est réservée aux personnes physiques ayant la capacité juridique de contracter, soit :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Les personnes <strong>majeures (18 ans et plus)</strong> selon la loi applicable dans leur pays de résidence</li>
                    <li>Les personnes mineures dûment autorisées par leur représentant légal, qui est responsable de l'utilisation faite du service</li>
                </ul>
                <p class="mt-2">En créant un compte, vous déclarez sur l'honneur avoir au moins 18 ans ou disposer de l'autorisation de votre représentant légal. FloatSniper se réserve le droit de suspendre tout compte pour lequel cette condition n'est pas respectée.</p>
                <p class="mt-2">Le service n'est pas conçu pour les mineurs et FloatSniper ne collecte pas sciemment de données personnelles relatives à des mineurs de moins de 16 ans.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">4. Création de Compte et Sécurité</h2>
                <p>L'inscription est possible via :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Email et mot de passe (haché en base de données, jamais stocké en clair)</li>
                    <li>Connexion via Google OAuth (données limitées à email et nom public)</li>
                    <li>Connexion via Steam OpenID (données limitées à SteamID64, nom public, avatar)</li>
                </ul>
                <p class="mt-3">L'utilisateur est seul responsable :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>De la confidentialité de ses identifiants de connexion</li>
                    <li>De toute activité effectuée depuis son compte, qu'il en soit l'auteur ou non</li>
                    <li>De la sécurité de son appareil et de sa connexion internet</li>
                </ul>
                <p class="mt-3">FloatSniper ne demandera <strong>jamais</strong> votre mot de passe Steam, votre mot de passe email ou vos informations bancaires par email ou messagerie. Tout message prétendant être FloatSniper et demandant ces informations doit être considéré comme frauduleux et signalé à support@floatsniper.app.</p>
                <p class="mt-2">Un seul compte par personne est autorisé. La création de comptes multiples dans le but de contourner les limitations du plan gratuit est interdite et peut entraîner la suppression de tous les comptes concernés.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">5. Plans et Tarification</h2>
                <p>FloatSniper propose trois niveaux de service :</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-bold text-gray-900 dark:text-white">Free</p>
                        <p class="text-accent font-bold mt-1">0 €/mois</p>
                        <ul class="text-xs text-gray-400 mt-2 space-y-1">
                            <li>5 skins suivis</li>
                            <li>Scan toutes les 5 minutes</li>
                            <li>Alertes email</li>
                            <li>1 marketplace (CSFloat)</li>
                        </ul>
                    </div>
                    <div class="p-4 bg-accent/5 rounded-xl border border-accent/20">
                        <p class="font-bold text-accent">Pro</p>
                        <p class="text-accent font-bold mt-1">4,99 €/mois</p>
                        <ul class="text-xs text-gray-400 mt-2 space-y-1">
                            <li>25 skins suivis</li>
                            <li>Scan toutes les minutes</li>
                            <li>Multi-marketplace</li>
                            <li>Filtres float avancés</li>
                        </ul>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-bold text-gray-900 dark:text-white">Premium</p>
                        <p class="text-accent font-bold mt-1">14,99 €/mois</p>
                        <ul class="text-xs text-gray-400 mt-2 space-y-1">
                            <li>Skins illimités</li>
                            <li>Scan toutes les 15 secondes</li>
                            <li>Webhook Discord</li>
                            <li>Toutes les fonctionnalités Pro</li>
                        </ul>
                    </div>
                </div>
                <p class="mt-4 text-gray-400 text-xs">Les tarifs sont affichés en euros TTC. FloatSniper se réserve le droit de modifier ses tarifs avec un préavis de <strong>30 jours</strong> par email. En cas de modification tarifaire, l'utilisateur peut résilier sans frais avant l'entrée en vigueur du nouveau tarif.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">6. Paiements et Facturation</h2>
                <p>Les paiements sont traités de manière sécurisée par des prestataires tiers :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li><strong>Stripe</strong> — Carte bancaire (Visa, Mastercard, American Express). Stripe est certifié PCI DSS niveau 1.</li>
                    <li><strong>PayPal</strong> — Compte PayPal ou carte via PayPal</li>
                    <li><strong>Coinbase Commerce</strong> — Cryptomonnaies (BTC, ETH, USDT, USDC, etc.)</li>
                </ul>
                <p class="mt-3"><strong>FloatSniper ne stocke, ne traite et n'a jamais accès à vos données bancaires ou de carte.</strong> Ces informations sont gérées exclusivement par les prestataires de paiement susmentionnés, soumis à leurs propres conditions générales et politiques de confidentialité.</p>
                <p class="mt-2">L'abonnement est <strong>renouvelé automatiquement</strong> chaque mois à la date anniversaire de souscription. Un email de confirmation de paiement est envoyé à chaque renouvellement. L'utilisateur peut annuler son abonnement à tout moment depuis la page Paramètres de son compte ; l'annulation prend effet à la fin de la période d'abonnement en cours, sans remboursement du mois entamé.</p>
                <p class="mt-2"><strong>Cryptomonnaies :</strong> Les paiements en cryptomonnaie sont <strong>non remboursables</strong> en raison de l'irréversibilité des transactions blockchain. L'utilisateur accepte expressément ce risque avant de procéder au paiement.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">7. Droit de Rétractation</h2>
                <p>Conformément à l'<strong>article L221-28 du Code de la consommation</strong>, le droit de rétractation de 14 jours ne s'applique pas aux contrats de fourniture de contenu numérique dont l'exécution a commencé avant l'expiration du délai de rétractation, avec l'accord exprès du consommateur.</p>
                <p class="mt-2">En souscrivant à un abonnement payant et en accédant immédiatement aux fonctionnalités premium, l'utilisateur :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Consent expressément à l'exécution immédiate du contrat</li>
                    <li>Reconnaît renoncer à son droit de rétractation</li>
                    <li>Confirme avoir été informé de cette renonciation avant la finalisation du paiement</li>
                </ul>
                <p class="mt-2 text-gray-400 text-xs">Cette renonciation est conforme à la directive européenne 2011/83/UE relative aux droits des consommateurs.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">8. Politique de Remboursement</h2>
                <p>En dehors des cas prévus par la loi, FloatSniper n'est pas tenu de procéder à des remboursements. Toutefois, FloatSniper pourra, à sa seule discrétion, accorder un avoir ou un remboursement partiel dans les cas suivants :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Interruption totale du service pendant plus de <strong>72 heures consécutives</strong> imputable à FloatSniper</li>
                    <li>Double facturation avérée</li>
                    <li>Erreur technique de paiement confirmée par le prestataire de paiement</li>
                </ul>
                <p class="mt-2">Toute demande de remboursement doit être adressée à <strong>support@floatsniper.app</strong> dans un délai de <strong>7 jours</strong> suivant le paiement concerné, avec les justificatifs nécessaires.</p>
                <p class="mt-2"><strong>Aucun remboursement ne sera accordé</strong> pour les motifs suivants : changement d'avis, non-utilisation du service, ban du compte pour violation des présentes CGU, indisponibilité d'une marketplace tierce.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">9. Disponibilité du Service et Limitations</h2>
                <p>FloatSniper s'efforce de maintenir le service disponible 24h/24 et 7j/7, mais <strong>ne garantit pas une disponibilité sans interruption</strong>. Des interruptions peuvent survenir pour :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Maintenance programmée (annoncée au préalable dans la mesure du possible)</li>
                    <li>Pannes techniques ou incidents de l'hébergeur</li>
                    <li>Indisponibilité, restriction ou modification des APIs tierces (Steam, CSFloat, Skinport, DMarket, Waxpeer, SkinBaron, BitSkins)</li>
                    <li>Blocage d'IP par des marketplaces tierces (rate limiting, ban temporaire ou permanent)</li>
                    <li>Cas de force majeure</li>
                </ul>
                <p class="mt-2">FloatSniper ne saurait être tenu responsable des dommages directs ou indirects résultant d'une indisponibilité du service, quelle qu'en soit la cause. La fonctionnalité de scan dépend des APIs tierces ; FloatSniper ne peut garantir l'exactitude ni la fraîcheur des données en cas de blocage ou de panne externe.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">10. Limitation de Responsabilité</h2>
                <p>Dans toute la mesure permise par la loi applicable :</p>
                <ul class="list-disc list-inside mt-2 space-y-2">
                    <li><strong>Absence de conseil financier :</strong> FloatSniper est un outil de veille de prix. Aucune information fournie par le service ne constitue un conseil financier, boursier ou d'investissement. L'utilisateur assume seul les risques liés à ses décisions d'achat ou de vente de skins.</li>
                    <li><strong>Exactitude des données :</strong> Les prix affichés sont des estimations issues d'APIs tierces pouvant comporter des délais, erreurs ou inexactitudes. FloatSniper ne garantit pas l'exactitude des données en temps réel.</li>
                    <li><strong>Pertes financières :</strong> FloatSniper ne saurait être tenu responsable des pertes financières, manques à gagner ou dommages indirects subis par l'utilisateur en relation avec l'utilisation du service.</li>
                    <li><strong>Marketplaces tierces :</strong> FloatSniper n'est pas responsable du fonctionnement, des conditions d'utilisation, des litiges ou des fraudes survenant sur les marketplaces tierces (CSFloat, Skinport, DMarket, Waxpeer, SkinBaron, BitSkins, Steam Market).</li>
                    <li><strong>Skins virtuels :</strong> Les skins CS2 sont des biens virtuels appartenant à Valve Corporation. Leur valeur peut varier ou être nulle à tout moment (modifications du jeu, fermeture d'un marketplace, etc.). FloatSniper n'est en aucun cas responsable de la dévaluation ou de la perte de skins virtuels.</li>
                    <li><strong>Compte Steam :</strong> FloatSniper n'est pas responsable des conséquences d'une utilisation du service sur le compte Steam de l'utilisateur, notamment en cas de ban Steam lié à une utilisation non conforme aux conditions d'utilisation de Valve.</li>
                </ul>
                <p class="mt-3">La responsabilité totale de FloatSniper, pour quelque motif que ce soit, est limitée au montant des sommes effectivement versées par l'utilisateur au cours des <strong>3 derniers mois</strong> précédant le fait générateur du dommage.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">11. Utilisation Acceptable — Interdictions</h2>
                <p>Il est strictement interdit d'utiliser le service pour :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Tenter de pirater, pénétrer ou porter atteinte aux systèmes informatiques du Site ou des marketplaces tierces</li>
                    <li>Scraper, aspirer ou copier en masse les données du Site ou de son API sans autorisation écrite préalable</li>
                    <li>Utiliser des bots, scripts ou moyens automatisés non autorisés pour accéder au service ou automatiser des achats</li>
                    <li>Partager son compte avec des tiers ou permettre un accès simultané depuis plusieurs personnes</li>
                    <li>Revendre, sous-licencier ou céder l'accès au service à des tiers</li>
                    <li>Créer plusieurs comptes dans le but de contourner les limitations du plan gratuit</li>
                    <li>Diffuser des informations fausses, trompeuses ou à caractère frauduleux</li>
                    <li>Utiliser le service à des fins illicites, notamment le blanchiment d'argent ou le financement d'activités illégales</li>
                    <li>Tenter de décompiler, désassembler ou effectuer de l'ingénierie inverse sur le code du Site</li>
                    <li>Nuire à l'image, à la réputation ou au bon fonctionnement de FloatSniper</li>
                </ul>
                <p class="mt-3">Tout manquement à ces règles peut entraîner, sans préavis ni remboursement : la suspension immédiate du compte, la résiliation de l'abonnement, et le cas échéant des poursuites judiciaires conformément aux lois françaises et européennes applicables (notamment la loi Godfrain du 5 janvier 1988 sur la fraude informatique).</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">12. Suspension et Résiliation du Compte</h2>
                <p>FloatSniper se réserve le droit de <strong>suspendre ou supprimer</strong> tout compte, avec ou sans préavis, en cas de :</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Violation des présentes CGU/CGV</li>
                    <li>Non-paiement de l'abonnement</li>
                    <li>Utilisation frauduleuse ou abusive du service</li>
                    <li>Demande d'autorités judiciaires ou administratives compétentes</li>
                    <li>Inactivité prolongée du compte (plus de 24 mois sans connexion)</li>
                </ul>
                <p class="mt-2">En cas de suppression pour violation des CGU, aucun remboursement ne sera effectué. L'utilisateur peut clôturer son compte à tout moment depuis ses paramètres. Après suppression, les données sont conservées conformément à la politique de confidentialité.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">13. Propriété Intellectuelle</h2>
                <p>L'ensemble des éléments du Site (design, interface, code source, logo, nom de marque « FloatSniper », textes, graphiques, algorithmes) est protégé par le droit de la propriété intellectuelle française et internationale. Toute reproduction, représentation, modification, publication ou adaptation, même partielle, sans autorisation écrite préalable de FloatSniper, est strictement interdite.</p>
                <p class="mt-2">Les images de skins CS2, les noms de skins et les marques « Counter-Strike 2 », « CS2 », « Steam » appartiennent à <strong>Valve Corporation</strong> et sont utilisés à titre informatif uniquement.</p>
                <p class="mt-2">Les marques et logos des marketplaces tierces (CSFloat, Skinport, DMarket, Waxpeer, SkinBaron, BitSkins) appartiennent à leurs propriétaires respectifs.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">14. Liens Externes</h2>
                <p>Le Site contient des liens vers des sites tiers (marketplaces, documentation, etc.). Ces liens sont fournis à titre purement informatif. FloatSniper n'exerce aucun contrôle sur ces sites tiers et décline toute responsabilité quant à leur contenu, leurs pratiques en matière de confidentialité ou leur disponibilité. La présence d'un lien ne constitue pas un endossement ou une recommandation de FloatSniper.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">15. Force Majeure</h2>
                <p>FloatSniper ne saurait être tenu responsable d'un manquement à ses obligations contractuelles résultant d'un événement de force majeure au sens de l'article 1218 du Code civil, notamment : catastrophes naturelles, guerres, pandémies, cyberattaques massives, pannes d'infrastructure internet, décisions gouvernementales, fermeture de plateformes tierces, ou toute autre circonstance échappant au contrôle raisonnable de FloatSniper.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">16. Modification des CGU</h2>
                <p>FloatSniper se réserve le droit de modifier les présentes CGU/CGV à tout moment. En cas de modification substantielle, l'utilisateur sera informé par email <strong>au moins 30 jours avant</strong> l'entrée en vigueur des nouvelles conditions. La poursuite de l'utilisation du service après ce délai vaut acceptation des nouvelles conditions.</p>
                <p class="mt-2">En cas de désaccord avec les nouvelles conditions, l'utilisateur dispose de la faculté de résilier son abonnement sans frais supplémentaires avant la date d'entrée en vigueur.</p>
                <p class="mt-2">La version en vigueur des CGU est toujours accessible à l'adresse <strong>floatsniper.app/views/legal/terms.php</strong>.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">17. Droit Applicable et Juridiction Compétente</h2>
                <p>Les présentes CGU/CGV sont soumises au <strong>droit français</strong>. En cas de litige relatif à la formation, l'interprétation ou l'exécution du présent contrat, les parties s'engagent à rechercher une solution amiable avant tout recours judiciaire.</p>
                <p class="mt-2">À défaut de résolution amiable dans un délai de <strong>30 jours</strong> à compter de la notification du litige par lettre recommandée avec accusé de réception, les <strong>tribunaux français compétents</strong> seront saisis.</p>
                <p class="mt-2">Conformément aux articles L612-1 et suivants du Code de la consommation, les consommateurs résidant en France ont le droit de recourir gratuitement à un médiateur de la consommation. Les consommateurs européens peuvent également utiliser la plateforme de règlement en ligne des litiges (RLL) de la Commission européenne accessible à : <a href="https://ec.europa.eu/consumers/odr" class="text-accent">ec.europa.eu/consumers/odr</a>.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">18. Divisibilité</h2>
                <p>Si l'une quelconque des dispositions des présentes CGU/CGV est déclarée nulle ou inapplicable par une juridiction compétente, les autres dispositions demeurent en vigueur et produisent leurs effets.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">19. Intégralité de l'Accord</h2>
                <p>Les présentes CGU/CGV, conjointement avec la Politique de Confidentialité, constituent l'intégralité de l'accord entre l'utilisateur et FloatSniper concernant l'utilisation du service et remplacent tout accord antérieur.</p>
                <p class="mt-2">Contact pour toute question relative aux présentes conditions : <strong>support@floatsniper.app</strong></p>
            </section>

        </div>

<?php else: ?>

        <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white mb-2">Terms of Service</h1>
        <p class="text-sm text-gray-400 mb-2">Last updated: April 9, 2026</p>
        <p class="text-xs text-gray-400 mb-10">By accessing the Site or creating an account, you unconditionally accept these Terms in their entirety.</p>

        <div class="space-y-8 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">1. Legal Information</h2>
                <p>The website <strong>FloatSniper</strong> (hereinafter "the Site") accessible at <strong>floatsniper.app</strong> is published by:</p>
                <ul class="list-disc list-inside mt-2 space-y-1 text-gray-500 dark:text-gray-400">
                    <li>Publisher: <strong>Adam Bellanger</strong>, sole trader (entrepreneur individuel)</li>
                    <li>SIRET: <strong>registration in progress</strong></li>
                    <li>Contact email: <strong>support@floatsniper.app</strong></li>
                    <li>Publication director: <strong>Adam Bellanger</strong></li>
                    <li>Hosting provider: <strong>Hetzner Online GmbH</strong>, Industriestr. 25, 91710 Gunzenhausen, Germany — <a href="https://www.hetzner.com" class="text-accent">www.hetzner.com</a></li>
                </ul>
                <p class="mt-3 text-gray-400 text-xs">In accordance with French Law No. 2004-575 of June 21, 2004 (LCEN).</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">2. Service Description</h2>
                <p>FloatSniper is a SaaS (Software as a Service) platform for CS2 (Counter-Strike 2) skin price monitoring and analysis. The service allows you to:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Track skin prices across multiple third-party marketplaces (CSFloat, Skinport, DMarket, Waxpeer, Steam Market, SkinBaron, BitSkins)</li>
                    <li>Automatically detect buying opportunities by comparing current prices to market averages</li>
                    <li>Receive alerts via email or Discord webhook when a skin reaches a user-defined target price</li>
                    <li>Analyze float values and compare prices across marketplaces</li>
                    <li>Sync and value your Steam CS2 inventory</li>
                </ul>
                <div class="mt-4 p-4 bg-yellow-500/10 border border-yellow-500/20 rounded-xl text-yellow-600 dark:text-yellow-400 space-y-2">
                    <p><strong>⚠ Important Disclaimer:</strong></p>
                    <p>FloatSniper is a <strong>monitoring tool only</strong>. It does not constitute financial advice, investment advice, or any recommendation to buy or sell. CS2 skins are virtual items with volatile value that can change significantly. FloatSniper disclaims all liability for financial losses resulting from buying or selling decisions made by the user.</p>
                    <p>FloatSniper is <strong>not affiliated with, associated with, authorized by, endorsed by, or sponsored by</strong> Valve Corporation. Counter-Strike 2®, Steam®, and related skins are trademarks of Valve Corporation. All skin images are the property of Valve Corporation.</p>
                    <p>FloatSniper is also not affiliated with any third-party marketplace (CSFloat, Skinport, DMarket, Waxpeer, SkinBaron, BitSkins). Prices displayed are sourced from these platforms' public APIs and may differ from actual available prices.</p>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">3. Access Conditions — Minimum Age</h2>
                <p>Use of the Site is reserved for individuals with legal capacity to contract:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Persons <strong>aged 18 or older</strong> under applicable law</li>
                    <li>Minors duly authorized by their legal guardian, who assumes full responsibility for use of the service</li>
                </ul>
                <p class="mt-2">By creating an account, you declare under penalty of perjury that you are at least 18 years old or have your legal guardian's authorization. FloatSniper reserves the right to suspend any account that does not meet this requirement.</p>
                <p class="mt-2">The service is not designed for minors and FloatSniper does not knowingly collect personal data from children under 16.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">4. Account Creation and Security</h2>
                <p>Registration is available via:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Email and password (hashed in the database, never stored in plain text)</li>
                    <li>Google OAuth (limited to email and public name)</li>
                    <li>Steam OpenID (limited to SteamID64, public name, avatar)</li>
                </ul>
                <p class="mt-3">Users are solely responsible for:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Keeping their login credentials confidential</li>
                    <li>All activity carried out from their account, whether authorized or not</li>
                    <li>The security of their device and internet connection</li>
                </ul>
                <p class="mt-3">FloatSniper will <strong>never</strong> ask for your Steam password, email password, or banking information via email or messaging. Any message claiming to be FloatSniper and requesting such information should be treated as fraudulent and reported to support@floatsniper.app.</p>
                <p class="mt-2">Only one account per person is allowed. Creating multiple accounts to bypass free plan limitations is prohibited and may result in all related accounts being deleted.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">5. Plans and Pricing</h2>
                <p>FloatSniper offers three service tiers:</p>
                <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-bold text-gray-900 dark:text-white">Free</p>
                        <p class="text-accent font-bold mt-1">$0/month</p>
                        <ul class="text-xs text-gray-400 mt-2 space-y-1">
                            <li>5 tracked skins</li>
                            <li>Scan every 5 minutes</li>
                            <li>Email alerts</li>
                            <li>1 marketplace (CSFloat)</li>
                        </ul>
                    </div>
                    <div class="p-4 bg-accent/5 rounded-xl border border-accent/20">
                        <p class="font-bold text-accent">Pro</p>
                        <p class="text-accent font-bold mt-1">$4.99/month</p>
                        <ul class="text-xs text-gray-400 mt-2 space-y-1">
                            <li>25 tracked skins</li>
                            <li>Scan every minute</li>
                            <li>Multi-marketplace</li>
                            <li>Advanced float filters</li>
                        </ul>
                    </div>
                    <div class="p-4 bg-light-700/50 dark:bg-dark-600/50 rounded-xl border border-light-500/20 dark:border-dark-500/20">
                        <p class="font-bold text-gray-900 dark:text-white">Premium</p>
                        <p class="text-accent font-bold mt-1">$14.99/month</p>
                        <ul class="text-xs text-gray-400 mt-2 space-y-1">
                            <li>Unlimited skins</li>
                            <li>Scan every 15 seconds</li>
                            <li>Discord webhook</li>
                            <li>All Pro features</li>
                        </ul>
                    </div>
                </div>
                <p class="mt-4 text-gray-400 text-xs">FloatSniper reserves the right to modify its pricing with <strong>30 days' notice</strong> by email. In case of price change, users may cancel without additional charges before the new pricing takes effect.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">6. Payments and Billing</h2>
                <p>Payments are securely processed by third-party providers:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li><strong>Stripe</strong> — Credit/debit cards (Visa, Mastercard, American Express). Stripe is PCI DSS Level 1 certified.</li>
                    <li><strong>PayPal</strong> — PayPal account or card via PayPal</li>
                    <li><strong>Coinbase Commerce</strong> — Cryptocurrency (BTC, ETH, USDT, USDC, etc.)</li>
                </ul>
                <p class="mt-3"><strong>FloatSniper does not store, process, or have access to your banking or card data.</strong> This information is handled exclusively by the above payment providers, subject to their own terms and privacy policies.</p>
                <p class="mt-2">Subscriptions <strong>automatically renew</strong> monthly on the anniversary date. A confirmation email is sent at each renewal. Users may cancel anytime from their account Settings; cancellation takes effect at the end of the current billing period with no refund for the remaining period.</p>
                <p class="mt-2"><strong>Cryptocurrency payments are non-refundable</strong> due to the irreversible nature of blockchain transactions. Users expressly accept this risk before proceeding with payment.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">7. Right of Withdrawal</h2>
                <p>Under <strong>French Consumer Code Article L221-28</strong> and EU Directive 2011/83/EU, the 14-day right of withdrawal does not apply to digital content contracts where performance has begun before the withdrawal period expires, with the consumer's express consent.</p>
                <p class="mt-2">By subscribing to a paid plan and immediately accessing premium features, the user:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Expressly consents to immediate performance of the contract</li>
                    <li>Acknowledges waiving their right of withdrawal</li>
                    <li>Confirms having been informed of this waiver before completing payment</li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">8. Refund Policy</h2>
                <p>Beyond what is required by law, FloatSniper is not obligated to issue refunds. However, FloatSniper may, at its sole discretion, grant a credit or partial refund in cases of:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Total service outage lasting more than <strong>72 consecutive hours</strong> attributable to FloatSniper</li>
                    <li>Proven double billing</li>
                    <li>Technical payment error confirmed by the payment provider</li>
                </ul>
                <p class="mt-2">Any refund request must be sent to <strong>support@floatsniper.app</strong> within <strong>7 days</strong> of the payment in question, with supporting evidence.</p>
                <p class="mt-2"><strong>No refunds will be granted</strong> for: change of mind, non-use of the service, account ban for CGU violation, or unavailability of a third-party marketplace.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">9. Service Availability and Limitations</h2>
                <p>FloatSniper strives to maintain the service 24/7 but <strong>does not guarantee uninterrupted availability</strong>. Outages may occur due to:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Scheduled maintenance (announced in advance where possible)</li>
                    <li>Technical failures or hosting provider incidents</li>
                    <li>Unavailability, restriction, or modification of third-party APIs (Steam, CSFloat, Skinport, DMarket, Waxpeer, SkinBaron, BitSkins)</li>
                    <li>IP blocks by third-party marketplaces (rate limiting, temporary or permanent ban)</li>
                    <li>Force majeure events</li>
                </ul>
                <p class="mt-2">FloatSniper shall not be liable for direct or indirect damages resulting from service unavailability, regardless of cause.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">10. Limitation of Liability</h2>
                <p>To the fullest extent permitted by applicable law:</p>
                <ul class="list-disc list-inside mt-2 space-y-2">
                    <li><strong>No financial advice:</strong> FloatSniper is a price monitoring tool. No information provided by the service constitutes financial, investment, or trading advice. Users assume all risks related to their skin buying or selling decisions.</li>
                    <li><strong>Data accuracy:</strong> Displayed prices are estimates from third-party APIs and may contain delays, errors, or inaccuracies. FloatSniper does not guarantee real-time data accuracy.</li>
                    <li><strong>Financial losses:</strong> FloatSniper shall not be liable for financial losses, lost profits, or indirect damages suffered by users in connection with use of the service.</li>
                    <li><strong>Third-party marketplaces:</strong> FloatSniper is not responsible for the operation, terms, disputes, or fraud occurring on third-party marketplaces.</li>
                    <li><strong>Virtual items:</strong> CS2 skins are virtual items owned by Valve Corporation. Their value may change or become zero at any time. FloatSniper is not responsible for the devaluation or loss of virtual skins.</li>
                    <li><strong>Steam account:</strong> FloatSniper is not responsible for any consequences on the user's Steam account, including Steam bans related to use inconsistent with Valve's terms of service.</li>
                </ul>
                <p class="mt-3">FloatSniper's total liability, for any reason, is limited to the amounts actually paid by the user in the <strong>3 months</strong> preceding the event giving rise to damages.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">11. Acceptable Use — Prohibited Activities</h2>
                <p>The following is strictly prohibited:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Attempting to hack, breach, or compromise the Site's or third-party marketplaces' computer systems</li>
                    <li>Scraping, bulk copying, or harvesting data from the Site or its API without prior written authorization</li>
                    <li>Using unauthorized bots, scripts, or automated means to access the service or automate purchases</li>
                    <li>Sharing your account with third parties or allowing simultaneous access by multiple people</li>
                    <li>Reselling, sublicensing, or transferring access to the service</li>
                    <li>Creating multiple accounts to bypass free plan limitations</li>
                    <li>Spreading false, misleading, or fraudulent information</li>
                    <li>Using the service for illegal purposes, including money laundering or financing illegal activities</li>
                    <li>Attempting to decompile, disassemble, or reverse-engineer the Site's code</li>
                    <li>Damaging FloatSniper's image, reputation, or operations</li>
                </ul>
                <p class="mt-3">Violations may result, without notice or refund, in immediate account suspension, subscription termination, and potential legal proceedings under applicable French and European law.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">12. Account Suspension and Termination</h2>
                <p>FloatSniper reserves the right to <strong>suspend or delete</strong> any account, with or without notice, in cases of:</p>
                <ul class="list-disc list-inside mt-2 space-y-1">
                    <li>Breach of these Terms</li>
                    <li>Non-payment of subscription</li>
                    <li>Fraudulent or abusive use of the service</li>
                    <li>Request from competent judicial or administrative authorities</li>
                    <li>Extended inactivity (more than 24 months without login)</li>
                </ul>
                <p class="mt-2">No refund will be issued upon termination for Terms violations. Users may close their account at any time from their settings.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">13. Intellectual Property</h2>
                <p>All elements of the Site (design, interface, source code, logo, "FloatSniper" brand name, text, graphics, algorithms) are protected by French and international intellectual property law. Any reproduction, representation, modification, publication, or adaptation, even partial, without prior written authorization from FloatSniper, is strictly prohibited.</p>
                <p class="mt-2">CS2 skin images, skin names, and the trademarks "Counter-Strike 2", "CS2", "Steam" belong to <strong>Valve Corporation</strong> and are used for informational purposes only.</p>
                <p class="mt-2">Third-party marketplace trademarks and logos (CSFloat, Skinport, DMarket, Waxpeer, SkinBaron, BitSkins) belong to their respective owners.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">14. External Links</h2>
                <p>The Site contains links to third-party websites (marketplaces, documentation, etc.). These links are provided for informational purposes only. FloatSniper has no control over these third-party sites and disclaims all liability for their content, privacy practices, or availability. The presence of a link does not constitute an endorsement or recommendation by FloatSniper.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">15. Force Majeure</h2>
                <p>FloatSniper shall not be liable for failure to fulfill its contractual obligations resulting from a force majeure event within the meaning of French Civil Code Article 1218, including: natural disasters, wars, pandemics, large-scale cyberattacks, internet infrastructure outages, government orders, third-party platform closures, or any other circumstances beyond FloatSniper's reasonable control.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">16. Amendments to Terms</h2>
                <p>FloatSniper reserves the right to modify these Terms at any time. For substantial changes, users will be notified by email <strong>at least 30 days before</strong> the new terms take effect. Continued use of the service after this period constitutes acceptance of the new terms.</p>
                <p class="mt-2">In case of disagreement with the new terms, users may cancel their subscription without additional charges before the effective date.</p>
                <p class="mt-2">The current version of these Terms is always available at <strong>floatsniper.app/views/legal/terms.php</strong>.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">17. Governing Law and Jurisdiction</h2>
                <p>These Terms are governed by <strong>French law</strong>. In the event of a dispute, the parties agree to seek an amicable resolution before any legal proceedings.</p>
                <p class="mt-2">Failing amicable resolution within <strong>30 days</strong> of written notice, the competent <strong>French courts</strong> shall have jurisdiction.</p>
                <p class="mt-2">French consumers have the right to use a free consumer mediator. European consumers may also use the European Commission's Online Dispute Resolution (ODR) platform at: <a href="https://ec.europa.eu/consumers/odr" class="text-accent">ec.europa.eu/consumers/odr</a>.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">18. Severability</h2>
                <p>If any provision of these Terms is found to be null or unenforceable by a court of competent jurisdiction, the remaining provisions shall remain in full force and effect.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3">19. Entire Agreement</h2>
                <p>These Terms, together with the Privacy Policy, constitute the entire agreement between the user and FloatSniper regarding use of the service and supersede all prior agreements.</p>
                <p class="mt-2">For any questions: <strong>support@floatsniper.app</strong></p>
            </section>

        </div>

<?php endif; ?>

        <div class="mt-12 pt-8 border-t border-light-500/20 dark:border-dark-500/20 flex items-center justify-between">
            <a href="/" class="text-sm text-accent hover:text-accent-light transition-colors">&larr; <?= getLang() === 'fr' ? 'Retour à l\'accueil' : 'Back to home' ?></a>
            <a href="/views/legal/privacy.php" class="text-sm text-gray-400 hover:text-accent transition-colors"><?= getLang() === 'fr' ? 'Politique de confidentialité' : 'Privacy Policy' ?> &rarr;</a>
        </div>

    </main>

    <footer class="border-t border-light-500/10 dark:border-dark-500/10 py-6 mt-12">
        <p class="text-center text-xs text-gray-400/50">&copy; <?= date('Y') ?> FloatSniper — Adam Bellanger</p>
    </footer>

</body>
</html>
