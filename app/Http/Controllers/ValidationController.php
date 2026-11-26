<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\ActivityLog;
use App\Notifications\FactureValideeNotification;
use App\Notifications\FactureRejeteeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ValidationController extends Controller
{
    /**
     * Valider la pièce jointe d'une facture (preuve de paiement ou ratification)
     */
    public function validerPieceJointe(Request $request, Facture $facture)
    {
        Gate::authorize('validerPieceJointe', $facture);

        // Ici, on peut soit ajouter un champ piece_jointe_validee sur la facture, soit utiliser la table validations
        // Pour simplicité, on ajoute un champ piece_jointe_validee (à ajouter dans la migration si besoin)
        $facture->piece_jointe_validee = true;
        $facture->save();

        \App\Models\ActivityLog::log('validation_piece_jointe', $facture, "Pièce jointe validée pour la facture #{$facture->numero}");

        return redirect()->route('factures.show', $facture)
            ->with('success', 'La pièce jointe a été validée comme preuve de paiement ou ratification.');
    }

    public function index(Request $request)
    {
        $user = auth()->user();

        if (!$user->isValidateur()) {
            abort(403);
        }

        $facturesEnAttente = Facture::where('statut', 'soumise')
            ->with(['emetteur'])
            ->latest()
            ->get();

        // Récupérer les bons validés ET rejetés par ce validateur
        $query = Facture::whereIn('statut', ['validée', 'rejetée'])
            ->where('validateur_id', $user->id)
            ->with(['emetteur']);

        // Filtrer par statut si demandé
        if ($request->filled('filtre')) {
            $query->where('statut', $request->filtre);
        }

        $facturesValidees = $query->latest()->take(50)->get();

        return view('validation.index', compact('facturesEnAttente', 'facturesValidees'));
    }

    public function valider(Request $request, Facture $facture)
    {
        Gate::authorize('valider', $facture);

        $validated = $request->validate([
            'commentaire_validation' => 'nullable|string|max:1000',
        ]);

        $facture->statut = 'validée';
        $facture->validateur_id = auth()->id();
        $facture->date_validation = now();
        $facture->commentaire_validation = $validated['commentaire_validation'] ?? null;
        $facture->save();

        // Charger les relations nécessaires pour les notifications
        $facture->load(['emetteur', 'validateur']);

        ActivityLog::log('validation', $facture, "Bon de paiement #{$facture->numero} validé par " . auth()->user()->name);

        // Notifier l'émetteur
        try {
            $facture->emetteur->notify(new FactureValideeNotification($facture));
        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'envoi de la notification email à l\'émetteur', [
                'facture_id' => $facture->id,
                'emetteur_id' => $facture->emetteur_id,
                'error' => $e->getMessage()
            ]);
        }

        return redirect()->route('validation.index')
            ->with('success', 'Bon de paiement validé avec succès');
    }

    public function rejeter(Request $request, Facture $facture)
    {
        Gate::authorize('rejeter', $facture);

        $validated = $request->validate([
            'commentaire_validation' => 'required|string|max:1000',
        ]);

        $facture->statut = 'rejetée';
        $facture->validateur_id = auth()->id();
        $facture->date_validation = now();
        $facture->commentaire_validation = $validated['commentaire_validation'];
        $facture->save();

        // Charger les relations nécessaires pour les notifications
        $facture->load(['emetteur', 'validateur']);

        ActivityLog::log('rejet', $facture, "Bon de paiement #{$facture->numero} rejeté par " . auth()->user()->name . " : " . $validated['commentaire_validation']);

        // Notifier l'émetteur
        try {
            $facture->emetteur->notify(new FactureRejeteeNotification($facture));
        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'envoi de la notification email à l\'émetteur', [
                'facture_id' => $facture->id,
                'emetteur_id' => $facture->emetteur_id,
                'error' => $e->getMessage()
            ]);
        }

        return redirect()->route('validation.index')
            ->with('success', 'Bon de paiement rejeté');
    }
}
