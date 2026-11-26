<?php
/**
 * Script pour vider tous les caches sur le serveur Hostinger
 * 
 * IMPORTANT: Exécutez ce script sur le serveur Hostinger via SSH ou Terminal
 * 
 * Utilisation:
 *   php clear-all-cache.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║  NETTOYAGE COMPLET DES CACHES - FINTRACK                    ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

$commands = [
    'route:clear' => 'Cache des routes',
    'config:clear' => 'Cache de configuration',
    'cache:clear' => 'Cache applicatif',
    'view:clear' => 'Cache des vues',
    'event:clear' => 'Cache des événements',
];

foreach ($commands as $command => $description) {
    try {
        echo "🔄 Nettoyage: $description...\n";
        Artisan::call($command);
        echo "   ✅ $description vidé\n\n";
    } catch (\Exception $e) {
        echo "   ⚠️  Erreur: " . $e->getMessage() . "\n\n";
    }
}

echo "📋 Vérification des routes profile...\n\n";

try {
    $routes = Artisan::call('route:list', ['--name' => 'profile']);
    $output = Artisan::output();
    
    if (strpos($output, 'profile.show') !== false) {
        echo "✅ Route profile.show trouvée\n";
    } else {
        echo "❌ Route profile.show NON trouvée\n";
        echo "\nRoutes profile disponibles:\n";
        echo $output;
    }
} catch (\Exception $e) {
    echo "⚠️  Impossible de lister les routes: " . $e->getMessage() . "\n";
}

echo "\n╔══════════════════════════════════════════════════════════════╗\n";
echo "║  ✅ NETTOYAGE TERMINÉ                                        ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

echo "📝 Si le problème persiste:\n";
echo "   1. Vérifiez que routes/web.php contient bien la route profile.show\n";
echo "   2. Vérifiez les permissions des fichiers\n";
echo "   3. Redémarrez le serveur web si possible\n\n";
