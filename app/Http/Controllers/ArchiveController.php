<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;

class ArchiveController extends Controller
{
    private function baseQuery()
    {
        $user = auth()->user();

        $query = Facture::archivable()
            ->with(['emetteur', 'validateur']);

        if ($user->isEmetteur()) {
            $query->where('emetteur_id', $user->id);
        } else {
            Gate::authorize('viewAny', Facture::class);
        }

        return $query;
    }

    public function index(Request $request)
    {
        $query = $this->baseQuery();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('categorie', 'like', "%{$search}%")
                    ->orWhere('categorie_personnalisee', 'like', "%{$search}%")
                    ->orWhereHas('emetteur', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        if ($request->filled('devise')) {
            $query->where('devise', $request->devise);
        }

        $statsQuery = fn () => $this->baseQuery();

        $totalArchives = $statsQuery()->count();
        $archivesValidees = $statsQuery()->where('statut', 'validée')->count();
        $archivesRejetees = $statsQuery()->where('statut', 'rejetée')->count();
        $archivesEnAttente = $statsQuery()->where('statut', 'soumise')->count();

        $factures = $query->latest()->paginate(20);

        return view('archives.index', compact(
            'factures',
            'totalArchives',
            'archivesValidees',
            'archivesRejetees',
            'archivesEnAttente'
        ));
    }

    public function download($factureId)
    {
        $facture = Facture::findOrFail($factureId);
        $user = auth()->user();

        if ($user->isEmetteur() && $facture->emetteur_id !== $user->id) {
            abort(403, 'Vous n\'avez pas accès à ce document.');
        }

        if (!$user->isEmetteur()) {
            Gate::authorize('view', $facture);
        }

        if ($facture->piece_jointe && Storage::disk('public')->exists($facture->piece_jointe)) {
            return Storage::disk('public')->download(
                $facture->piece_jointe,
                'document-' . $facture->numero . '.' . pathinfo($facture->piece_jointe, PATHINFO_EXTENSION)
            );
        }

        if ($facture->preuve_execution && Storage::disk('public')->exists($facture->preuve_execution)) {
            return Storage::disk('public')->download(
                $facture->preuve_execution,
                'preuve-' . $facture->numero . '.' . pathinfo($facture->preuve_execution, PATHINFO_EXTENSION)
            );
        }

        if ($facture->canBePrinted() && Gate::allows('imprimer', $facture)) {
            return redirect()->route('factures.telecharger', $facture);
        }

        return redirect()->route('archives.index')
            ->with('error', 'Aucun document disponible pour ce bon.');
    }
}
