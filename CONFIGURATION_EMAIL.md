# Configuration Email pour FINTRACK

## Variables d'environnement requises (.env)

Pour activer l'envoi d'emails de validation, configurez les variables suivantes dans votre fichier `.env` :

```env
# Configuration Mail
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=votre_username
MAIL_PASSWORD=votre_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@fondsokapi.com
MAIL_FROM_NAME="Fonds Okapi"
```

## Exemples de configuration pour différents fournisseurs

### Gmail
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=votre_email@gmail.com
MAIL_PASSWORD=votre_mot_de_passe_app
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=votre_email@gmail.com
MAIL_FROM_NAME="Fonds Okapi"
```

### Mailtrap (pour tests)
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=votre_username_mailtrap
MAIL_PASSWORD=votre_password_mailtrap
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=test@mailtrap.io
MAIL_FROM_NAME="Fonds Okapi"
```

### SendGrid
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=votre_api_key_sendgrid
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@votredomaine.com
MAIL_FROM_NAME="Fonds Okapi"
```

## Fonctionnalités implémentées

1. **Email professionnel** : Les utilisateurs peuvent renseigner un email professionnel dans leur profil
2. **Envoi automatique** : Lors de la soumission d'un bon de paiement, un email est envoyé à tous les validateurs
3. **Validation par email** : Les validateurs peuvent valider/rejeter directement depuis l'email via des liens sécurisés
4. **Token unique** : Chaque demande de validation génère un token unique et sécurisé

## Utilisation

1. Configurez les variables SMTP dans `.env`
2. Les utilisateurs peuvent renseigner leur email professionnel dans **Mon Profil**
3. Lorsqu'un bon de paiement est soumis, les validateurs reçoivent un email avec deux boutons :
   - **Valider** : Approuve le bon de paiement
   - **Rejeter** : Rejette le bon de paiement
4. Les validateurs peuvent aussi cliquer sur le lien pour voir les détails dans l'application

## Mise en queue (optionnel)

Pour mettre les emails en queue (recommandé en production), modifiez dans `FactureController.php` :

```php
// Au lieu de :
Mail::to($email)->send(new ValidationMail($facture, $validation));

// Utilisez :
Mail::to($email)->queue(new ValidationMail($facture, $validation));
```

N'oubliez pas de configurer une queue (Redis, Database, etc.) et de lancer le worker :
```bash
php artisan queue:work
```
