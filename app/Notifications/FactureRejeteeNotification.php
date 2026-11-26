<?php

namespace App\Notifications;

use App\Models\Facture;
use App\Services\WebPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FactureRejeteeNotification extends Notification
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

        $mail = (new MailMessage)
            ->subject('Bon de paiement rejeté - #' . $this->facture->numero)
            ->greeting('Bonjour ' . $notifiable->name . ',')
            ->line('Votre bon de paiement a été **rejeté**.')
            ->line('**Détails du bon de paiement :**')
            ->line('- Numéro : #' . $this->facture->numero)
            ->line('- Montant : ' . $montantFormate)
            ->line('- Date de dépense : ' . $this->facture->date_depense->format('d/m/Y'))
            ->line('- Rejeté par : ' . $validateur)
            ->line('- Date de rejet : ' . $dateValidation);

        if ($this->facture->commentaire_validation) {
            $mail->line('**Motif du rejet :**')
                 ->line($this->facture->commentaire_validation);
        }

        return $mail->action('Voir le bon de paiement', route('factures.show', $this->facture->id))
                    ->line('Merci d\'utiliser FINTRACK !');
    }

    public function toArray(object $notifiable): array
    {
        $devise = $this->facture->devise ?? 'USD';
        $montantFormate = Facture::formatMontant($this->facture->montant, $devise);
        
        $data = [
            'title' => 'Bon de paiement rejeté',
            'message' => "Votre bon de paiement #{$this->facture->numero} ({$montantFormate}) a été rejeté" . ($this->facture->commentaire_validation ? ': ' . $this->facture->commentaire_validation : ''),
            'facture_id' => $this->facture->id,
            'facture_numero' => $this->facture->numero,
            'montant' => $this->facture->montant,
            'devise' => $devise,
            'validateur' => $this->facture->validateur->name ?? 'Validateur',
            'commentaire' => $this->facture->commentaire_validation,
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
