# Configuration MySQL Hostinger

## Configuration actuelle dans .env

```
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u223322817_finmon
DB_USERNAME=u223322817_finmon
DB_PASSWORD=votre_mot_de_passe
```

## ⚠️ Important : Connexion depuis votre PC local

Pour vous connecter à MySQL Hostinger depuis votre PC Windows, vous devez :

### 1. Activer l'accès distant MySQL dans Hostinger

- Connectez-vous à votre **cPanel Hostinger**
- Allez dans **Bases de données MySQL** ou **Remote MySQL**
- Ajoutez votre **adresse IP publique** dans la liste des hôtes autorisés
- Ou autorisez `%` pour toutes les IP (moins sécurisé)

### 2. Obtenir le vrai hôte MySQL

Dans Hostinger cPanel, vérifiez :
- Le **nom d'hôte MySQL** pour les connexions distantes
- Il peut être différent de `midnightblue-wombat-995146.hostingersite.com`
- Cherchez dans : **Bases de données MySQL** > **Détails de la base de données**

### 3. Vérifier le nom d'utilisateur

- Le nom d'utilisateur peut être :
  - `u223322817_finmon` (avec suffixe)
  - `u223322817` (sans suffixe)
- Vérifiez dans cPanel > **Bases de données MySQL** > **Utilisateurs MySQL**

### 4. Mettre à jour le .env

Une fois que vous avez les bonnes informations, mettez à jour :

```env
DB_HOST=<hôte_mysql_distant_hostinger>
DB_USERNAME=<nom_utilisateur_exact>
DB_DATABASE=u223322817_finmon
DB_PASSWORD=votre_mot_de_passe
```

## 🔧 Alternative : Utiliser localhost (si app sur serveur)

Si vous déployez l'application **sur le serveur Hostinger**, utilisez :

```env
DB_HOST=localhost
DB_USERNAME=u223322817_finmon
DB_DATABASE=u223322817_finmon
DB_PASSWORD=votre_mot_de_passe
```

## 🧪 Tester la connexion

Exécutez :
```bash
php check-db-config.php
```

Ou testez directement :
```bash
php artisan tinker
>>> DB::connection()->getDatabaseName();
```

## 📞 Support Hostinger

Si vous avez des difficultés, contactez le support Hostinger pour :
- Activer l'accès distant MySQL
- Obtenir le nom d'hôte MySQL exact
- Vérifier les permissions de l'utilisateur MySQL
