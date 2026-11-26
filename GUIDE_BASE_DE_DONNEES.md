# Guide de Configuration des Bases de Données

## 📊 Options disponibles

### 1. SQLite (Développement local - ACTUEL)
**Avantages** : Simple, pas besoin de serveur, parfait pour le développement
**Configuration actuelle** : ✅ Activée

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

### 2. MySQL Local (XAMPP)
**Avantages** : Similaire à la production, bon pour tester
**Configuration** :
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fintrackmode
DB_USERNAME=root
DB_PASSWORD=
```

**Pour activer** :
```bash
php artisan config:clear
# Modifiez manuellement le .env avec les valeurs ci-dessus
```

### 3. MySQL Hostinger (Production)
**Avantages** : Base de données en production
**Configuration** :
```env
DB_CONNECTION=mysql
DB_HOST=<hôte_mysql_hostinger>  # À obtenir dans cPanel
DB_PORT=3306
DB_DATABASE=u223322817_finmon
DB_USERNAME=<utilisateur_mysql>  # À vérifier dans cPanel
DB_PASSWORD=votre_mot_de_passe
```

**⚠️ Important pour connexion distante** :
- Activer l'accès distant MySQL dans Hostinger cPanel
- Ajouter votre IP dans "Remote MySQL"
- Obtenir le vrai hôte MySQL (peut être différent de l'URL du site)

## 🔄 Changer de base de données

### Basculer vers SQLite
1. Ouvrez `.env`
2. Modifiez :
   ```env
   DB_CONNECTION=sqlite
   DB_DATABASE=database/database.sqlite
   ```
3. Commentez les lignes MySQL :
   ```env
   # DB_HOST=...
   # DB_PORT=...
   # DB_USERNAME=...
   # DB_PASSWORD=...
   ```
4. Exécutez :
   ```bash
   php artisan config:clear
   ```

### Basculer vers MySQL Local (XAMPP)
1. Assurez-vous que XAMPP MySQL est démarré
2. Créez la base `fintrackmode` dans phpMyAdmin
3. Modifiez `.env` :
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=fintrackmode
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Exécutez :
   ```bash
   php artisan config:clear
   php artisan migrate
   ```

### Basculer vers MySQL Hostinger
1. Obtenez les informations dans Hostinger cPanel
2. Modifiez `.env` avec les bonnes valeurs
3. Exécutez :
   ```bash
   php artisan config:clear
   php artisan migrate
   ```

## 🧪 Tester la connexion

```bash
php artisan tinker
>>> DB::connection()->getDatabaseName();
```

## 📝 Notes

- **Développement local** : Utilisez SQLite ou MySQL local (XAMPP)
- **Production** : Utilisez MySQL Hostinger
- Toujours exécuter `php artisan config:clear` après modification du `.env`
- Les migrations sont déjà exécutées dans SQLite
