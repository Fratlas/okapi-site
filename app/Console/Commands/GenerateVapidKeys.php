<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateVapidKeys extends Command
{
    protected $signature = 'webpush:generate-vapid-keys';
    protected $description = 'Génère les clés VAPID pour les notifications Web Push';

    public function handle()
    {
        $this->info('Génération des clés VAPID...');

        try {
            // Générer une paire de clés EC (Elliptic Curve) P-256
            $config = [
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name' => 'prime256v1',
            ];

            $res = openssl_pkey_new($config);
            if (!$res) {
                throw new \Exception('Impossible de générer les clés');
            }

            // Extraire la clé privée
            openssl_pkey_export($res, $privateKey);

            // Extraire la clé publique
            $publicKeyDetails = openssl_pkey_get_details($res);
            $publicKey = $publicKeyDetails['key'];

            // Convertir en format VAPID (base64 URL-safe)
            $publicKeyPem = $publicKeyDetails['ec']['pub_key'];
            $publicKeyBase64 = $this->base64UrlEncode($publicKeyPem);

            // Extraire la clé privée en format brut
            $privateKeyResource = openssl_pkey_get_private($privateKey);
            $privateKeyDetails = openssl_pkey_get_details($privateKeyResource);
            $privateKeyRaw = $privateKeyDetails['ec']['d'];
            $privateKeyBase64 = $this->base64UrlEncode($privateKeyRaw);

            $this->info('Clés VAPID générées avec succès !');
            $this->newLine();
            $this->line('Ajoutez ces lignes à votre fichier .env :');
            $this->newLine();
            $this->line('VAPID_PUBLIC_KEY=' . $publicKeyBase64);
            $this->line('VAPID_PRIVATE_KEY=' . $privateKeyBase64);
            $this->line('VAPID_SUBJECT=mailto:admin@fintrack.com');
            $this->newLine();
            $this->info('N\'oubliez pas de redémarrer votre serveur après avoir modifié le .env !');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Erreur lors de la génération des clés : ' . $e->getMessage());
            $this->warn('Note: Assurez-vous que OpenSSL est installé et activé dans PHP.');
            return Command::FAILURE;
        }
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
