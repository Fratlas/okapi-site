# 📱 Système de Notifications Web Push - Guide Complet

## ✅ Fonctionnalités Implémentées

### 🎯 Notifications Web Push
- ✅ Support Desktop (Chrome, Edge, Firefox)
- ✅ Support Mobile Android (Chrome, Edge)
- ✅ Fonctionne même lorsque l'application est fermée
- ✅ Notifications avec actions (bouton "Voir la facture")
- ✅ Redirection automatique au clic
- ✅ Icône et badge personnalisés

### 🔔 Événements Notifiés
1. **Facture soumise** → Notifie tous les validateurs
2. **Facture validée** → Notifie l'émetteur
3. **Facture rejetée** → Notifie l'émetteur avec le motif

### 🛠️ Composants Créés

#### Backend
- ✅ Migration `push_subscriptions` (table pour stocker les abonnements)
- ✅ Modèle `PushSubscription` (relation avec User)
- ✅ Service `WebPushService` (envoi des notifications)
- ✅ Contrôleur `PushSubscriptionController` (gestion des abonnements)
- ✅ Notifications modifiées pour supporter Web Push
- ✅ Commande `webpush:generate-vapid-keys` (génération des clés)

#### Frontend
- ✅ Service Worker (`public/sw.js`)
- ✅ Manifest PWA (`public/manifest.json`)
- ✅ Script JavaScript dans le layout (activation/désactivation)
- ✅ Boutons dans le menu utilisateur
- ✅ Gestion automatique des abonnements

#### Configuration
- ✅ Fichier de config `config/webpush.php`
- ✅ Routes pour les abonnements push
- ✅ Intégration dans les notifications Laravel

## 🚀 Installation

### 1. Installer le Package

```bash
composer require minishlink/web-push
```

Si vous avez des problèmes SSL avec Composer, ajoutez manuellement dans `composer.json` :

```json
{
    "require": {
        "minishlink/web-push": "^10.0"
    }
}
```

Puis exécutez :
```bash
composer update minishlink/web-push --no-scripts
```

### 2. Générer les Clés VAPID

```bash
php artisan webpush:generate-vapid-keys
```

**Alternative** : Utiliser Node.js
```bash
npm install -g web-push
web-push generate-vapid-keys
```

**Alternative** : Générateur en ligne
https://web-push-codelab.glitch.me/

### 3. Configurer le .env

Ajoutez les clés générées dans votre `.env` :

```env
VAPID_PUBLIC_KEY=votre_cle_publique_base64
VAPID_PRIVATE_KEY=votre_cle_privee_base64
VAPID_SUBJECT=mailto:admin@fintrack.com
```

### 4. Créer les Icônes PWA

Ouvrez `public/create-icons.html` dans votre navigateur et téléchargez les icônes :
- `icon-192x192.png`
- `icon-512x512.png`

Placez-les dans le dossier `public/`.

### 5. Migrer la Base de Données

```bash
php artisan migrate
```

### 6. Vider le Cache

```bash
php artisan config:clear
php artisan cache:clear
```

## 🧪 Test des Notifications

### 1. Activer les Notifications

1. Connectez-vous à l'application
2. Cliquez sur votre nom dans le menu (en haut à droite)
3. Cliquez sur "Activer les notifications"
4. Autorisez les notifications dans la popup du navigateur

### 2. Tester une Notification

1. Connectez-vous en tant qu'**émetteur** (emetteur1@fintrack.com)
2. Créez une facture
3. Soumettez-la pour validation
4. Les **validateurs** recevront une notification push

### 3. Tester la Validation

1. Connectez-vous en tant que **validateur** (validateur@fintrack.com)
2. Validez ou rejetez une facture
3. L'**émetteur** recevra une notification push

## 📱 Support Mobile

### Android
- ✅ Chrome Android
- ✅ Edge Android
- ✅ Fonctionne en arrière-plan
- ✅ Peut être ajouté à l'écran d'accueil (PWA)

### iOS
- ⚠️ Support limité (Safari ne supporte pas Web Push)
- Utilisez Chrome ou Edge sur iOS pour un meilleur support

## 🔧 Dépannage

### Les notifications ne s'affichent pas

1. **Vérifier le Service Worker** :
   - Ouvrez la console du navigateur (F12)
   - Allez dans l'onglet "Application" > "Service Workers"
   - Vérifiez que le Service Worker est actif

2. **Vérifier les clés VAPID** :
   ```bash
   php artisan tinker
   >>> config('webpush.vapid.public_key')
   ```
   Doit retourner une clé (pas vide)

3. **Vérifier les logs** :
   ```bash
   tail -f storage/logs/laravel.log
   ```

4. **Vérifier HTTPS** :
   - Les notifications Web Push nécessitent HTTPS
   - Exception : localhost fonctionne sans HTTPS

### Erreur "Service Worker registration failed"

1. Vérifiez que `public/sw.js` existe
2. Vérifiez les permissions du fichier
3. Vérifiez la console du navigateur pour les erreurs

### Les notifications ne fonctionnent pas sur mobile

1. Assurez-vous d'utiliser HTTPS
2. Vérifiez que le manifest.json est chargé
3. Testez sur Chrome/Edge Android (meilleur support)

## 📊 Structure des Données

### Table `push_subscriptions`
- `id` : ID de l'abonnement
- `user_id` : ID de l'utilisateur
- `endpoint` : URL unique de l'abonnement
- `public_key` : Clé publique du client
- `auth_token` : Token d'authentification
- `content_encoding` : Encodage (aesgcm)
- `created_at` / `updated_at` : Timestamps

## 🔒 Sécurité

- ✅ Les abonnements sont liés aux utilisateurs authentifiés
- ✅ Validation des données d'abonnement
- ✅ Suppression automatique des abonnements invalides
- ✅ Protection CSRF sur toutes les routes
- ✅ Clés VAPID stockées de manière sécurisée

## 📝 Notes Importantes

1. **HTTPS requis** : Les notifications Web Push nécessitent HTTPS en production (localhost est une exception)

2. **Abonnements multiples** : Un utilisateur peut avoir plusieurs abonnements (différents appareils/navigateurs)

3. **Nettoyage automatique** : Les abonnements invalides (410, expired) sont automatiquement supprimés

4. **Notifications doubles** : Les notifications sont envoyées via Web Push ET stockées en base de données

5. **Compatibilité** : Meilleur support sur Chrome/Edge (Desktop et Mobile)

## 🎯 Prochaines Améliorations Possibles

- [ ] Support des notifications groupées
- [ ] Personnalisation des sons de notification
- [ ] Statistiques d'envoi des notifications
- [ ] Gestion des préférences de notification par utilisateur
- [ ] Support iOS via APNs (nécessite une app native)

## 📚 Ressources

- [Web Push Protocol](https://datatracker.ietf.org/doc/html/rfc8030)
- [Service Workers](https://developer.mozilla.org/en-US/docs/Web/API/Service_Worker_API)
- [PWA Documentation](https://web.dev/progressive-web-apps/)
- [minishlink/web-push](https://github.com/web-push-libs/web-push-php)
