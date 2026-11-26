<?php

namespace App\Notifications;

use App\Models\Facture;
use App\Services\WebPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FactureValideeNotification extends Notification
{
    use Queueable;

    public function __construct(public Facture $facture)
    {
        //
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $devise = $this->facture->devise ?? 'USD';
        $montantFormate = Facture::formatMontant($this->facture->montant, $devise);
        $validateur = $this->facture->validateur->name ?? 'Validateur';
        $dateValidation = $this->facture->date_validation 
            ? $this->facture->date_validation->format('d/m/Y à H:i') 
            : now()->format('d/m/Y à H:i');

        return (new MailMessage)
            ->subject('Bon de paiement validé - #' . $this->facture->numero)
            ->greeting('Bonjour ' . $notifiable->name . ',')
            ->line('Votre bon de paiement a été **validé** avec succès.')
            ->line('**Détails du bon de paiement :**')
            ->line('- Numéro : #' . $this->facture->numero)
            ->line('- Montant : ' . $montantFormate)
            ->line('- Date de dépense : ' . $this->facture->date_depense->format('d/m/Y'))
            ->line('- Validé par : ' . $validateur)
            ->line('- Date de validation : ' . $dateValidation)
            ->when($this->facture->commentaire_validation, function ($mail) {
                return $mail->line('**Commentaire :** ' . $this->facture->commentaire_validation);
            })
            ->action('Voir le bon de paiement', route('factures.show', $this->facture->id))
            ->line('Merci d\'utiliser FINTRACK !');
    }

    public function toArray(object $notifiable): array
    {
        $devise = $this->facture->devise ?? 'USD';
        $montantFormate = Facture::formatMontant($this->facture->montant, $devise);
        
        $data = [
            'title' => 'Bon de paiement validé',
            'message' => "Votre bon de paiement #{$this->facture->numero} ({$montantFormate}) a été validé",
            'facture_id' => $this->facture->id,
            'facture_numero' => $this->facture->numero,
            'montant' => $this->facture->montant,
            'devise' => $devise,
            'validateur' => $this->facture->validateur->name ?? 'Validateur',
            'date_validation' => $this->facture->date_validation,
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
