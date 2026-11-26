<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;

// Utilisation conditionnelle du package web-push
if (class_exists(\Minishlink\WebPush\WebPush::class)) {
    class_alias(\Minishlink\WebPush\WebPush::class, 'App\Services\WebPush');
    class_alias(\Minishlink\WebPush\Subscription::class, 'App\Services\PushSubscription');
}

class WebPushService
{
    private $webPush = null;

    public function __construct()
    {
        if (!class_exists(WebPush::class)) {
            Log::warning('Le package minishlink/web-push n\'est pas installé. Les notifications Web Push ne fonctionneront pas.');
            return;
        }

        $vapidPublicKey = config('webpush.vapid.public_key');
        $vapidPrivateKey = config('webpush.vapid.private_key');
        $vapidSubject = config('webpush.vapid.subject');

        if (empty($vapidPublicKey) || empty($vapidPrivateKey)) {
            Log::warning('Les clés VAPID ne sont pas configurées. Configurez-les dans le fichier .env');
            return;
        }

        $auth = [
            'VAPID' => [
                'subject' => $vapidSubject,
                'publicKey' => $vapidPublicKey,
                'privateKey' => $vapidPrivateKey,
            ],
        ];

        if (class_exists(\Minishlink\WebPush\WebPush::class)) {
            $this->webPush = new \Minishlink\WebPush\WebPush($auth);
        }
    }

    /**
     * Envoyer une notification push à un utilisateur
     */
    public function sendToUser(User $user, array $payload): void
    {
        if (!isset($this->webPush) || !$this->webPush) {
            Log::warning('WebPush non initialisé - vérifiez les clés VAPID');
            return;
        }

        $subscriptions = PushSubscription::where('user_id', $user->id)->get();
        
        Log::info('Tentative d\'envoi de notification Web Push', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'subscriptions_count' => $subscriptions->count(),
        ]);

        foreach ($subscriptions as $subscription) {
            try {
                if (!class_exists(\Minishlink\WebPush\Subscription::class)) {
                    continue;
                }
                
                $pushSubscription = \Minishlink\WebPush\Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding,
                ]);

                $this->webPush->queueNotification(
                    $pushSubscription,
                    json_encode($payload)
                );
            } catch (\Exception $e) {
                Log::error('Erreur lors de l\'envoi de la notification push', [
                    'user_id' => $user->id,
                    'subscription_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);

                // Si l'abonnement est invalide, le supprimer
                if (str_contains($e->getMessage(), '410') || str_contains($e->getMessage(), 'expired')) {
                    $subscription->delete();
                }
            }
        }

        // Envoyer toutes les notifications en file d'attente
        if (isset($this->webPush)) {
            foreach ($this->webPush->flush() as $report) {
                if (!$report->isSuccess()) {
                    Log::error('Échec de l\'envoi de notification push', [
                        'endpoint' => $report->getEndpoint(),
                        'reason' => $report->getReason(),
                    ]);
                }
            }
        }
    }

    /**
     * Envoyer une notification push à plusieurs utilisateurs
     */
    public function sendToUsers(array $users, array $payload): void
    {
        foreach ($users as $user) {
            $this->sendToUser($user, $payload);
        }
    }
}
