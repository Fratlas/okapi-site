<?php

namespace App\Notifications;

use App\Models\Facture;
use App\Services\WebPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FactureSoumiseNotification extends Notification
{
    use Queueable;

    public function __construct(public Facture $facture)
    {
        //
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $devise = $this->facture->devise ?? 'USD';
        $montantFormate = Facture::formatMontant($this->facture->montant, $devise);
        
        $data = [
            'title' => 'Nouveau bon de paiement soumis',
            'message' => "Un nouveau bon de paiement #{$this->facture->numero} ({$montantFormate}) a été soumis par {$this->facture->emetteur->name}",
            'facture_id' => $this->facture->id,
            'facture_numero' => $this->facture->numero,
            'montant' => $this->facture->montant,
            'devise' => $devise,
            'emetteur' => $this->facture->emetteur->name,
            'url' => route('factures.show', $this->facture->id),
            'icon' => '/icon-192x192.png',
        ];

        // Envoyer la notification Web Push
        $this->sendWebPush($notifiable, $data);

        return $data;
    }

    private function sendWebPush($notifiable, array $data): void
    {
        try {
            $webPushService = app(WebPushService::class);
            $webPushService->sendToUser($notifiable, [
                'title' => $data['title'],
                'body' => $data['message'],
                'icon' => url($data['icon']),
                'badge' => url('/icon-192x192.png'),
                'data' => [
                    'url' => $data['url'],
                    'facture_id' => $data['facture_id'],
                ],
                'actions' => [
                    [
                        'action' => 'view',
                        'title' => 'Voir le bon de paiement',
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'envoi de la notification Web Push', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
