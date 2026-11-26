<?php

namespace App\Mail;

use App\Models\Facture;
use App\Models\Validation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ValidationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $facture;
    public $validation;
    public $approveUrl;
    public $rejectUrl;

    /**
     * Create a new message instance.
     */
    public function __construct(Facture $facture, Validation $validation)
    {
        $this->facture = $facture;
        $this->validation = $validation;
        $this->approveUrl = route('validation.token', ['token' => $validation->token, 'action' => 'approve']);
        $this->rejectUrl = route('validation.token', ['token' => $validation->token, 'action' => 'reject']);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Demande de validation - Bon de Paiement #' . $this->facture->numero,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.validation',
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
