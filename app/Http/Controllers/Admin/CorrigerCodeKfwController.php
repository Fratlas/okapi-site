<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Facture;
use App\Models\ActivityLog;
use App\Models\ExchangeRate;
use App\Models\ExchangeRatePeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Renseigner le code KfW (et optionnellement le taux) des bons qui en sont dépourvus,
 * sans modifier les bons déjà correctement renseignés. Permet un bon filtrage des charges mensuelles.
 */
class CorrigerCodeKfwController extends Controller
{
    public function index(Request $request)
    {
        $query = Facture::whereNull('code_kfw')->with('emetteur')->orderBy('date_depense', 'desc');

        if ($request->filled('statut')) {
            $query->where('statut', $request->get('statut'));
        }
        if ($request->filled('annee')) {
            $query->whereYear('date_depense', $request->get('annee'));
        }

        $factures = $query->paginate(50)->withQueryString();
        $kfwCodes = $this->getKfwCodesForSelect();
        $kfwMapping = config('kfw_categories.mapping', []);

        return view('admin.corriger-code-kfw.index', compact('factures', 'kfwCodes', 'kfwMapping'));
    }

    /**
     * Enregistrer les codes KfW choisis (uniquement pour les bons dont code_kfw est encore null).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'codes' => 'nullable|array',
            'codes.*' => 'nullable|string|max:10',
        ]);

        $codes = $validated['codes'] ?? [];
        $kfwMapping = config('kfw_categories.mapping', []);
        $updated = 0;

        foreach ($codes as $factureId => $codeKfw) {
            if ($codeKfw === '' || $codeKfw === null) {
                continue;
            }
            $facture = Facture::find($factureId);
            if (!$facture || $facture->code_kfw !== null) {
                continue; // Ne pas écraser un code déjà renseigné
            }
            $codeKfw = trim((string) $codeKfw);
            if ($codeKfw === '') {
                continue;
            }
            $facture->code_kfw = $codeKfw;
            $facture->categorie_auto = $kfwMapping[$codeKfw] ?? null;
            $facture->save();
            $updated++;
        }

        if ($updated > 0) {
            ActivityLog::log('correction_code_kfw', null, "Codes KfW renseignés pour {$updated} bon(s)");
        }

        return redirect()->route('admin.corriger-code-kfw.index')
            ->with('success', $updated > 0 ? "{$updated} bon(s) mis à jour avec un code compte." : 'Aucune modification (seuls les bons sans code ont été pris en compte).');
    }

    /**
     * Remplir les taux_vers_cdf manquants à partir des taux de période ou des taux globaux.
     * Ne modifie que les factures où taux_vers_cdf est null.
     */
    public function remplirTaux(Request $request)
    {
        $query = Facture::whereNull('taux_vers_cdf')->whereNotNull('date_depense');
        if ($request->filled('annee')) {
            $query->whereYear('date_depense', $request->get('annee'));
        }
        $factures = $query->get();
        $rates = ExchangeRate::getRatesToCdf();
        $updated = 0;

        foreach ($factures as $facture) {
            $devise = $facture->devise ?? 'USD';
            $annee = (int) $facture->date_depense->format('Y');
            $mois = (int) $facture->date_depense->format('n');
            $taux = ExchangeRatePeriod::getRateForPeriod($annee, $mois, $devise);
            if ($taux === null) {
                $taux = (float) ($rates[$devise] ?? 1);
            }
            $facture->taux_vers_cdf = $taux;
            $facture->save();
            $updated++;
        }

        if ($updated > 0) {
            ActivityLog::log('remplir_taux_cdf', null, "Taux CDF renseignés pour {$updated} bon(s)");
        }

        return redirect()->route('admin.corriger-code-kfw.index')
            ->with('success', $updated > 0 ? "Taux de conversion renseignés pour {$updated} bon(s)." : 'Aucun bon avec taux manquant.');
    }

    /**
     * Mettre à jour les taux_vers_cdf existants par rapport aux taux actuels (globaux ou de période).
     * Utile pour appliquer rétroactivement les nouveaux taux aux bons existants.
     */
    public function mettreAJourTaux(Request $request)
    {
        $query = Facture::whereNotNull('taux_vers_cdf')->whereNotNull('date_depense');
        
        // Filtres optionnels
        if ($request->filled('annee')) {
            $query->whereYear('date_depense', $request->get('annee'));
        }
        if ($request->filled('devise')) {
            $query->where('devise', $request->get('devise'));
        }
        if ($request->filled('statut')) {
            $query->where('statut', $request->get('statut'));
        }

        $factures = $query->get();
        $rates = ExchangeRate::getRatesToCdf();
        $updated = 0;

        foreach ($factures as $facture) {
            $devise = $facture->devise ?? 'USD';
            $annee = (int) $facture->date_depense->format('Y');
            $mois = (int) $facture->date_depense->format('n');
            
            // Récupérer le taux actuel selon la hiérarchie
            $nouveauTaux = ExchangeRatePeriod::getRateForPeriod($annee, $mois, $devise);
            if ($nouveauTaux === null) {
                $nouveauTaux = (float) ($rates[$devise] ?? 1);
            }

            // Ne mettre à jour que si le taux a changé
            if (abs($facture->taux_vers_cdf - $nouveauTaux) > 0.0001) {
                $ancienTaux = $facture->taux_vers_cdf;
                $facture->taux_vers_cdf = $nouveauTaux;
                $facture->save();
                $updated++;
                
                ActivityLog::log('mise_a_jour_taux', $facture, 
                    "Taux mis à jour de {$ancienTaux} à {$nouveauTaux} pour le bon #{$facture->numero}");
            }
        }

        return redirect()->route('admin.corriger-code-kfw.index')
            ->with('success', $updated > 0 ? "Taux de conversion mis à jour pour {$updated} bon(s)." : 'Aucun taux à mettre à jour.');
    }

    /**
     * Normaliser les codes KfW en base : trim des espaces, vides → null.
     * À lancer une fois si des codes ont été enregistrés avec espaces (pour que les charges mensuelles se séparent bien).
     */
    public function normaliser(Request $request)
    {
        $updated = 0;
        $factures = Facture::whereNotNull('code_kfw')->get();
        $kfwMapping = config('kfw_categories.mapping', []);

        foreach ($factures as $f) {
            $raw = (string) ($f->getRawOriginal('code_kfw') ?? '');
            $trimmed = trim($raw);
            if ($trimmed === $raw) {
                continue;
            }
            $f->code_kfw = $trimmed === '' ? null : $trimmed;
            if ($f->code_kfw !== null) {
                $f->categorie_auto = $kfwMapping[$f->code_kfw] ?? null;
            } else {
                $f->categorie_auto = null;
            }
            $f->save();
            $updated++;
        }

        if ($updated > 0) {
            ActivityLog::log('normalisation_code_kfw', null, "Codes KfW normalisés pour {$updated} bon(s)");
        }

        return redirect()->route('admin.corriger-code-kfw.index')
            ->with('success', $updated > 0 ? "{$updated} code(s) KfW normalisés (espaces supprimés). Les charges mensuelles devraient maintenant se séparer correctement." : 'Aucun code à normaliser.');
    }

    private function getKfwCodesForSelect(): array
    {
        $codes = config('kfw_categories.codes', []);
        $titles = config('kfw_categories.titles', ['1','2','3','4','5','6','7','8']);
        $codes = array_diff_key($codes, array_flip($titles));
        return $codes;
    }
}
