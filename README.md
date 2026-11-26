# FINTRACK — Fonds Okapi

Application Laravel 12 de gestion des factures : saisie, validation, archives, budgets, charges mensuelles, taux de change, notifications web push et exports PDF.

## Rôles
- **Admin** : utilisateurs, budgets, taux de change, journal d'activité
- **Validateur** : validation ou rejet des factures
- **Émetteur** : création et suivi des factures

## Installation
```bash
composer install
npm install && npm run build
cp .env.example .env    # puis renseigner DB_*, MAIL_*, VAPID_*
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan webpush:generate-vapid-keys # clés web push (voir NOTIFICATIONS_WEBPUSH.md)
```

## Documentation
- `CONFIGURATION_HOSTINGER.md` — déploiement sur Hostinger
- `GUIDE_BASE_DE_DONNEES.md`, `README_MYSQL.md` — base de données
- `CONFIGURATION_EMAIL.md` — envoi d'e-mails
- `NOTIFICATIONS_WEBPUSH.md` — notifications push

> Ne jamais versionner `.env`, la base SQLite ni les fichiers de `storage/app/public/factures`.
