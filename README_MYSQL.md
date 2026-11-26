# 🗄️ Configuration MySQL avec XAMPP - Guide Rapide

## ✅ Configuration Automatique

Un script a été créé pour configurer automatiquement MySQL. Il a déjà été exécuté !

## 📋 Étapes Manuelles Requises

### 1. Démarrer MySQL dans XAMPP

1. Ouvrez le **Panneau de contrôle XAMPP**
2. Cliquez sur **"Start"** pour le service **MySQL**
3. Vérifiez que le bouton devient vert (MySQL est démarré)

### 2. Créer la Base de Données

**Option A : Via phpMyAdmin (Recommandé)**
1. Allez sur http://localhost/phpmyadmin
2. Cliquez sur l'onglet **"Bases de données"**
3. Nom de la base : `fintrack`
4. Interclassement : `utf8mb4_unicode_ci`
5. Cliquez sur **"Créer"**

**Option B : Via SQL**
1. Ouvrez phpMyAdmin
2. Cliquez sur l'onglet **"SQL"**
3. Copiez-collez le contenu du fichier `create-database.sql`
4. Cliquez sur **"Exécuter"**

**Option C : Via Ligne de Commande**
```bash
mysql -u root -p
CREATE DATABASE fintrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

### 3. Tester la Connexion

```bash
php test-mysql-connection.php
```

Si vous voyez "✅ Connexion MySQL réussie !", tout est bon !

### 4. Exécuter les Migrations

```bash
php artisan migrate
```

Cela créera toutes les tables nécessaires dans la base de données.

### 5. Charger les Données de Test (Optionnel)

```bash
php artisan db:seed
```

Cela créera les utilisateurs de test :
- Admin : admin@fintrack.com / password
- Validateur : validateur@fintrack.com / password
- Émetteur 1 : emetteur1@fintrack.com / password
- Émetteur 2 : emetteur2@fintrack.com / password

## 🔧 Configuration Actuelle

Le fichier `.env` a été configuré avec :

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fintrack
DB_USERNAME=root
DB_PASSWORD=
```

**Note** : Si vous avez modifié le mot de passe root de MySQL, modifiez `DB_PASSWORD` dans le fichier `.env`.

## 🐛 Dépannage

### Erreur "Access denied for user 'root'@'localhost'"

1. Vérifiez que MySQL est démarré dans XAMPP
2. Vérifiez le mot de passe dans `.env`
3. Par défaut, XAMPP n'a pas de mot de passe pour root (laissez vide)

### Erreur "Unknown database 'fintrack'"

Créez la base de données (voir étape 2)

### Erreur "SQLSTATE[HY000] [2002] No connection could be made"

1. Vérifiez que MySQL est démarré dans XAMPP
2. Vérifiez que le port 3306 n'est pas utilisé
3. Vérifiez que `DB_HOST=127.0.0.1` dans `.env`

### Réinitialiser la Configuration

Si vous voulez reconfigurer MySQL :

```bash
php setup-mysql.php
```

## 📊 Vérifier les Tables

Après les migrations, vous pouvez vérifier dans phpMyAdmin que les tables suivantes existent :

- `users`
- `factures`
- `activity_logs`
- `notifications`
- `push_subscriptions`
- `migrations`

## ✅ Vérification Finale

Pour vérifier que tout fonctionne :

```bash
php artisan tinker
>>> DB::table('users')->count();
```

Si vous voyez un nombre (0 ou plus), la connexion fonctionne parfaitement !
