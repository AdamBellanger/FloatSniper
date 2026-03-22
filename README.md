# FloatSniper

**CS2 Skin Deal Sniper & Price Tracker** - Une plateforme SaaS complète qui surveille plusieurs marchés de skins CS2 en temps réel, détecte les offres en dessous de la valeur du marché et vous alerte instantanément.

## Fonctionnalités

### Principales
- **Scan Multi-Marchés** - CSFloat, Skinport, DMarket, Waxpeer, Steam Market, SkinBaron, BitSkins
- **Détection des Offres** - Trouve automatiquement les skins dont le prix est inférieur à la moyenne du marché avec 3 niveaux (Bon -10%, Super -20%, Incroyable -30%)
- **Suivi des Prix** - Graphiques de l'historique des prix avec min/max/moyenne sur 7/30/90/180 jours
- **Comparateur de Prix** - Comparaison côte à côte sur tous les marchés avec calcul des frais
- **Liste de Suivi** - Suivez des skins spécifiques avec des alertes de prix cibles optionnelles
- **Alertes Intelligentes** - Notifications via E-mail + webhook Discord lorsque des offres sont trouvées

### Sécurité
- Protection CSRF sur tous les formulaires et les points de terminaison (endpoints) de l'API
- Validation d'état OAuth (Google, Steam)
- Limitation de taux (Rate limiting) pour la connexion/l'inscription (basée sur l'IP)
- Régénération des sessions après la connexion (anti-fixation)
- 2FA TOTP avec Google Authenticator
- Requêtes préparées pour l'intégralité du code (protection contre l'injection SQL)
- Protection XSS avec échappement de sortie `htmlspecialchars()`
- Variables d'environnement pour tous les secrets (`.env`)

### Authentification
- E-mail/mot de passe avec hachage bcrypt
- Google OAuth 2.0
- Steam OpenID
- Authentification à deux facteurs (TOTP)

### Paiements
- Stripe (abonnements)
- PayPal
- Coinbase Commerce (crypto : BTC, ETH, USDC, etc.)

### Forfaits
| Fonctionnalité | Gratuit | Pro (4.99/mois) | Premium (14.99/mois) |
|---|---|---|---|
| Marchés | CSFloat uniquement | Tous les 7 | Tous les 7 |
| Skins suivis | 5 | 25 | Illimité |
| Intervalle de scan | 5 min | 1 min | 15 sec |
| Filtre de float | Non | Oui | Oui |
| Alertes Discord | Non | Non | Oui |

### Autres
- Thème Sombre/Clair avec transitions fluides
- Multi-langue (EN/FR)
- 20+ devises avec conversion
- Images de skins locales (Plus de 1400 skins mis en cache à partir du CDN Steam)
- Design mobile réactif
- Saisie semi-automatique (autocomplete) pour la recherche de skins

## Stack Technique

- **Backend :** PHP 8+ avec PDO
- **Base de données :** MySQL 8 (utf8mb4)
- **Frontend :** TailwindCSS (CDN), JavaScript natif (vanilla), Chart.js
- **Serveur :** Apache (compatible XAMPP)

## Installation

### Prérequis
- PHP 8.0+
- MySQL 8.0+
- Apache avec `mod_rewrite`
- Extension PHP cURL
- Extension PHP mbstring

### Configuration

1. **Cloner le dépôt**
```bash
git clone https://github.com/AdamBellanger/FloatSniper.git
cd FloatSniper
```

2. **Configurer l'environnement**
```bash
cp .env.example .env
# Éditez .env avec vos identifiants
```

3. **Créer la base de données**
```bash
mysql -u root < database/schema.sql
```

4. **Configurer Apache**

Faites pointer votre vhost Apache ou placez le projet dans votre racine web (ex. : `htdocs/FloatSniper`).

Le fichier `.htaccess` gère le routage des URL.

5. **Télécharger les images des skins** (optionnel, pour la mise en cache locale)
```bash
php scripts/download_cached_skins.php     # Depuis le cache d'icônes (rapide, pas d'API)
php scripts/download_via_steam_v2.php     # Depuis le Steam Market (plus lent, complet)
php scripts/download_all_skins.php --resume  # Depuis l'API CSFloat (nécessite une clé API)
```

6. **Configurer les tâches cron** (optionnel)
```bash
# Scan automatique des offres chaque minute
* * * * * php /chemin/vers/FloatSniper/scripts/auto_scan.php

# Rafraîchissement hebdomadaire du cache des noms de skins
0 3 * * 0 php /chemin/vers/FloatSniper/scripts/refresh_skin_cache.php

# Collecte des relevés de prix toutes les 6 heures
0 */6 * * * php /chemin/vers/FloatSniper/scripts/collect_prices.php
```

## Variables d'Environnement

| Variable | Description |
|---|---|
| `APP_URL` | L'URL de base de l'application |
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Identifiants MySQL |
| `STRIPE_PUBLIC_KEY`, `STRIPE_SECRET_KEY` | Clés API Stripe |
| `STRIPE_PRICE_PRO`, `STRIPE_PRICE_PREMIUM` | ID des Prix Stripe |
| `STRIPE_WEBHOOK_SECRET` | Secret de signature du webhook Stripe |
| `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET` | Identifiants API PayPal |
| `PAYPAL_MODE` | `sandbox` (bac à sable) ou `live` (en direct) |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Identifiants OAuth Google |
| `GOOGLE_REDIRECT_URI` | URL de rappel (callback) OAuth Google |
| `STEAM_API_KEY` | Clé Web API Steam |
| `CSFLOAT_API_KEY` | Clé API CSFloat |
| `COINBASE_API_KEY` | Clé API Coinbase Commerce |

## Structure du Projet

```
FloatSniper/
├── api/                  # Points de terminaison de l'API & clients des marchés
│   ├── CsfloatClient.php
│   ├── SkinportClient.php
│   ├── SteamMarketClient.php
│   ├── DMarketClient.php
│   ├── WaxpeerClient.php
│   ├── BitSkinsClient.php
│   ├── SkinBaronClient.php
│   ├── PriceComparator.php
│   ├── MultiScanner.php
│   ├── DealSniper.php
│   ├── SkinImageHelper.php
│   ├── DiscordNotifier.php
│   └── ... (points de terminaison paiements & auth)
├── assets/skins/         # Images de skins mises en cache localement
├── cache/                # Caches d'exécution (noms de skins, icônes)
├── config/               # Fichiers de configuration
│   ├── env.php           # Chargeur de .env
│   ├── app.php           # Config globale, auth, CSRF, limitation de taux
│   ├── database.php
│   ├── stripe.php
│   ├── paypal.php
│   ├── coinbase.php
│   ├── google.php
│   ├── steam.php
│   ├── csfloat.php
│   ├── currency.php
│   └── lang.php
├── database/
│   └── schema.sql        # Schéma complet de la base de données
├── includes/
│   ├── header.php        # Navigation, barre latérale, recherche
│   └── footer.php        # Utilitaires JS, aide CSRF
├── lang/
│   ├── en.php
│   └── fr.php
├── public/
│   ├── css/waves.css
│   └── uploads/avatars/
├── scripts/              # Utilitaires en ligne de commande (CLI)
│   ├── auto_scan.php
│   ├── refresh_skin_cache.php
│   ├── collect_prices.php
│   ├── download_all_skins.php
│   ├── download_cached_skins.php
│   └── download_via_steam_v2.php
├── views/
│   ├── auth/             # Connexion, Inscription, callbacks OAuth
│   ├── errors/           # 404, 403, 500, 503
│   ├── legal/            # Confidentialité, Conditions
│   ├── tracker.php       # Suivi des prix & graphiques
│   ├── deals.php         # Recherche d'offres
│   ├── alerts.php        # Notifications
│   ├── watchlist.php     # Skins suivis
│   ├── compare.php       # Comparaison multi-marchés
│   ├── settings.php      # Préférences utilisateur, 2FA
│   ├── plans.php         # Gestion des abonnements
│   ├── history.php       # Historique des offres
│   └── landing.php       # Page d'accueil publique
├── index.php             # Tableau de bord
├── .htaccess
├── .env.example
└── .gitignore
```

## Captures d'écran

*À venir*

## Licence

Tous droits réservés. Ce projet est un logiciel propriétaire.

## Auteur

**Adam Bellanger** - [GitHub](https://github.com/AdamBellanger)
