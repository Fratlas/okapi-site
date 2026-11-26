<?php
/**
 * Script de test de connexion MySQL
 * 
 * Usage: php test-mysql-connection.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "🔍 Test de connexion MySQL...\n\n";

try {
    $pdo = DB::connection()->getPdo();
    echo "✅ Connexion MySQL réussie !\n";
    echo "📊 Base de données: " . DB::connection()->getDatabaseName() . "\n";
    echo "🌐 Host: " . config('database.connections.mysql.host') . "\n";
    echo "🔌 Port: " . config('database.connections.mysql.port') . "\n\n";
    
    // Tester si la base de données existe
    $databaseName = config('database.connections.mysql.database');
    $databases = DB::select("SHOW DATABASES LIKE '{$databaseName}'");
    
    if (count($databases) > 0) {
        echo "✅ La base de données '{$databaseName}' existe\n";
    } else {
        echo "⚠️  La base de données '{$databaseName}' n'existe pas encore\n";
        echo "📝 Créez-la avec: CREATE DATABASE {$databaseName} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
    }
    
} catch (\Exception $e) {
    echo "❌ Erreur de connexion MySQL:\n";
    echo "   " . $e->getMessage() . "\n\n";
    echo "🔧 Vérifications:\n";
    echo "   1. MySQL est-il démarré dans XAMPP ?\n";
    echo "   2. La base de données 'fintrack' existe-t-elle ?\n";
    echo "   3. Les identifiants dans .env sont-ils corrects ?\n";
    exit(1);
}
