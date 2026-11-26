<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\Validation;
use App\Models\ActivityLog;
use App\Notifications\FactureValideeNotification;
use App\Notifications\FactureRejeteeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class TokenValidationController extends Controller
{
    /**
     * Traiter la validation/rejet via token depuis l'email
     */
    public function handle(Request $request, string $token, string $action)
    {
        // Valider l'action
        if (!in_array($action, ['approve', 'reject'])) {
            return redirect()->route('dashboard')
                ->with('error', 'Action invalide');
        }

        // Trouver la validation par token
        $validation = Validation::where('token', $token)
            ->where('status', 'pending')
            ->with(['facture.emetteur', 'facture.validateur', 'validator'])
            ->firstOrFail();

        $facture = $validation->facture;
        
        // S'assurer que les relations sont chargées
        $facture->load(['emetteur', 'validateur']);

        // Vérifier que la facture est toujours en attente
        if ($facture->statut !== 'soumise') {
            return view('validation.token-result', [
                'success' => false,
                'message' => 'Ce bon de paiement a déjà été traité.',
                'facture' => $facture,
            ]);
        }

        // Traiter l'action dans une transaction
        DB::beginTransaction();
        try {
            if ($action === 'approve') {
                $facture->statut = 'validée';
                $facture->validateur_id = $validation->validator_id;
                $facture->date_validation = now();
                $validation->status = 'approved';
            } else {
                $facture->statut = 'rejetée';
                $facture->validateur_id = $validation->validator_id;
                $facture->date_validation = now();
                $facture->commentaire_validation = $request->input('comment') ?? 'Rejeté via email';
                $validation->status = 'rejected';
                $validation->comment = $request->input('comment');
            }

            $validation->validated_at = now();
            $validation->save();
            $facture->save();

            // Invalider les autres tokens pour cette facture
            Validation::where('facture_id', $facture->id)
                ->where('id', '!=', $validation->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'comment' => 'Invalidé par une autre action',
                    'validated_at' => now()
                ]);

            // Logger l'activité
            ActivityLog::log(
                $action === 'approve' ? 'validation_email' : 'rejet_email',
                $facture,
                "Bon de paiement #{$facture->numero} " . ($action === 'approve' ? 'validé' : 'rejeté') . " via email par " . $validation->validator->name
            );

            // Notifier l'émetteur par email
            try {
                if ($action === 'approve') {
                    $facture->emetteur->notify(new FactureValideeNotification($facture));
                } else {
                    $facture->emetteur->notify(new FactureRejeteeNotification($facture));
                }
            } catch (\Exception $e) {
                \Log::error('Erreur lors de l\'envoi de la notification email à l\'émetteur', [
                    'facture_id' => $facture->id,
                    'emetteur_id' => $facture->emetteur_id,
                    'error' => $e->getMessage()
                ]);
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Erreur lors de la validation par token', [
                'token' => $token,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
            
            return view('validation.token-result', [
                'success' => false,
                'message' => 'Une erreur est survenue lors du traitement de votre demande.',
                'facture' => $facture,
            ]);
        }

        return view('validation.token-result', [
            'success' => true,
            'message' => $action === 'approve' 
                ? 'Bon de paiement validé avec succès !' 
                : 'Bon de paiement rejeté.',
            'facture' => $facture,
            'action' => $action,
        ]);
    }
}
