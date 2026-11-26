<?php
/**
 * Script de test d'envoi d'email pour FINTRACK
 * 
 * Utilisation: php test-email.php [email_destinataire]
 * Exemple: php test-email.php test@example.com
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "╔══════════════════════════════════════════════════════════════╗\n";
echo "║  TEST D'ENVOI D'EMAIL - FINTRACK                            ║\n";
echo "╚══════════════════════════════════════════════════════════════╝\n\n";

// Email destinataire
$toEmail = $argv[1] ?? 'test@example.com';

echo "📧 Configuration Mail:\n";
echo "   MAIL_MAILER: " . config('mail.default') . "\n";
echo "   MAIL_HOST: " . config('mail.mailers.smtp.host') . "\n";
echo "   MAIL_PORT: " . config('mail.mailers.smtp.port') . "\n";
echo "   MAIL_USERNAME: " . config('mail.mailers.smtp.username') . "\n";
echo "   MAIL_ENCRYPTION: " . config('mail.mailers.smtp.encryption') . "\n";
echo "   MAIL_FROM_ADDRESS: " . config('mail.from.address') . "\n";
echo "   MAIL_FROM_NAME: " . config('mail.from.name') . "\n";
echo "\n";

// Vérifier la configuration
$mailHost = config('mail.mailers.smtp.host');
$mailPort = config('mail.mailers.smtp.port');
$mailUsername = config('mail.mailers.smtp.username');
$mailPassword = config('mail.mailers.smtp.password');

if (empty($mailHost) || empty($mailPort)) {
    echo "❌ ERREUR: Configuration mail incomplète dans .env\n";
    echo "   Vérifiez que MAIL_HOST et MAIL_PORT sont définis\n";
    exit(1);
}

echo "📤 Envoi d'un email de test à: $toEmail\n";
echo "   (Modifiez le script ou passez l'email en paramètre)\n\n";

try {
    // Test 1: Email simple
    echo "Test 1: Email simple...\n";
    Mail::raw('Ceci est un email de test depuis FINTRACK. Si vous recevez ce message, la configuration email fonctionne correctement.', function ($message) use ($toEmail) {
        $message->to($toEmail)
                ->subject('Test Email FINTRACK');
    });
    echo "✅ Email simple envoyé avec succès\n\n";

    // Test 2: Email avec Mailable (comme ValidationMail)
    echo "Test 2: Création d'un email de validation factice...\n";
    
    // Créer une facture et validation factices pour le test
    $user = \App\Models\User::first();
    if (!$user) {
        echo "⚠️  Aucun utilisateur trouvé dans la base. Création d'un utilisateur factice...\n";
        $user = \App\Models\User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'role' => 'emetteur',
        ]);
    }

    $facture = \App\Models\Facture::first();
    if (!$facture) {
        echo "⚠️  Aucune facture trouvée. Impossible de tester ValidationMail.\n";
        echo "   Créez d'abord une facture dans l'application.\n\n";
    } else {
        $validation = \App\Models\Validation::create([
            'facture_id' => $facture->id,
            'validator_id' => $user->id,
            'status' => 'pending',
            'token' => \App\Models\Validation::generateToken(),
        ]);

        try {
            Mail::to($toEmail)->send(new \App\Mail\ValidationMail($facture, $validation));
            echo "✅ Email de validation envoyé avec succès\n\n";
        } catch (\Exception $e) {
            echo "❌ Erreur lors de l'envoi de l'email de validation:\n";
            echo "   " . $e->getMessage() . "\n\n";
        }
    }

    echo "╔══════════════════════════════════════════════════════════════╗\n";
    echo "║  ✅ TEST TERMINÉ                                            ║\n";
    echo "╚══════════════════════════════════════════════════════════════╝\n\n";
    
    echo "📝 Vérifications:\n";
    echo "   1. Vérifiez votre boîte de réception (et les spams)\n";
    echo "   2. Si vous utilisez Mailtrap, vérifiez votre inbox: https://mailtrap.io\n";
    echo "   3. Si aucun email n'est reçu, vérifiez:\n";
    echo "      - Les identifiants SMTP dans .env\n";
    echo "      - Que le serveur peut se connecter au serveur SMTP\n";
    echo "      - Les logs Laravel: storage/logs/laravel.log\n\n";

} catch (\Exception $e) {
    echo "╔══════════════════════════════════════════════════════════════╗\n";
    echo "║  ❌ ERREUR LORS DE L'ENVOI                                   ║\n";
    echo "╚══════════════════════════════════════════════════════════════╝\n\n";
    
    echo "Message d'erreur: " . $e->getMessage() . "\n\n";
    
    echo "🔍 Diagnostic:\n";
    
    if (strpos($e->getMessage(), 'Connection') !== false || strpos($e->getMessage(), 'Could not connect') !== false) {
        echo "   ❌ Problème de connexion au serveur SMTP\n";
        echo "   Vérifiez:\n";
        echo "   - MAIL_HOST est correct\n";
        echo "   - MAIL_PORT est correct\n";
        echo "   - Le serveur peut accéder à Internet\n";
        echo "   - Aucun firewall ne bloque le port SMTP\n";
    } elseif (strpos($e->getMessage(), 'Authentication') !== false || strpos($e->getMessage(), '535') !== false) {
        echo "   ❌ Problème d'authentification SMTP\n";
        echo "   Vérifiez:\n";
        echo "   - MAIL_USERNAME est correct\n";
        echo "   - MAIL_PASSWORD est correct\n";
        echo "   - Pour Gmail: utilisez un mot de passe d'application\n";
    } elseif (strpos($e->getMessage(), 'TLS') !== false || strpos($e->getMessage(), 'SSL') !== false) {
        echo "   ❌ Problème de chiffrement\n";
        echo "   Vérifiez:\n";
        echo "   - MAIL_ENCRYPTION (tls ou ssl)\n";
        echo "   - Le port correspond au chiffrement (587 pour TLS, 465 pour SSL)\n";
    } else {
        echo "   ❌ Erreur inconnue\n";
        echo "   Consultez les logs: storage/logs/laravel.log\n";
    }
    
    echo "\n📋 Configuration actuelle dans .env:\n";
    echo "   MAIL_MAILER=" . env('MAIL_MAILER', 'non défini') . "\n";
    echo "   MAIL_HOST=" . env('MAIL_HOST', 'non défini') . "\n";
    echo "   MAIL_PORT=" . env('MAIL_PORT', 'non défini') . "\n";
    echo "   MAIL_USERNAME=" . env('MAIL_USERNAME', 'non défini') . "\n";
    echo "   MAIL_PASSWORD=" . (env('MAIL_PASSWORD') ? '[DÉFINI]' : 'non défini') . "\n";
    echo "   MAIL_ENCRYPTION=" . env('MAIL_ENCRYPTION', 'non défini') . "\n";
    echo "   MAIL_FROM_ADDRESS=" . env('MAIL_FROM_ADDRESS', 'non défini') . "\n";
    
    exit(1);
}

echo "\n";
