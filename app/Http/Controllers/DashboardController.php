<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\ActivityLog as ActivityLogModel;
use App\Services\ExchangeRateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return $this->dashboardAdmin($user);
        }

        if ($user->isValidateur()) {
            return $this->dashboardValidateur($user);
        }

        return $this->dashboardEmetteur($user);
    }

    private function dashboardEmetteur($user)
    {
        $totalSoumises = Facture::where('emetteur_id', $user->id)
            ->where('statut', 'soumise')
            ->count();

        $totalValidees = Facture::where('emetteur_id', $user->id)
            ->where('statut', 'validée')
            ->count();

        $totalRejetees = Facture::where('emetteur_id', $user->id)
            ->where('statut', 'rejetée')
            ->count();

        $totalBrouillons = Facture::where('emetteur_id', $user->id)
            ->where('statut', 'brouillon')
            ->count();

        // Montants séparés par devise
        $montantTotalValideesUSD = Facture::where('emetteur_id', $user->id)
            ->where('statut', 'validée')
            ->where('devise', 'USD')
            ->sum('montant');
        
        $montantTotalValideesCDF = Facture::where('emetteur_id', $user->id)
            ->where('statut', 'validée')
            ->where('devise', 'CDF')
            ->sum('montant');

        $montantTotalValideesEUR = Facture::where('emetteur_id', $user->id)
            ->where('statut', 'validée')
            ->where('devise', 'EUR')
            ->sum('montant');

        $facturesRecentes = Facture::where('emetteur_id', $user->id)
            ->with(['validateur'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.emetteur', compact(
            'totalSoumises',
            'totalValidees',
            'totalRejetees',
            'totalBrouillons',
            'montantTotalValideesUSD',
            'montantTotalValideesCDF',
            'montantTotalValideesEUR',
            'facturesRecentes'
        ));
    }

    private function dashboardValidateur($user)
    {
        $facturesEnAttente = Facture::where('statut', 'soumise')
            ->with(['emetteur'])
            ->count();

        $facturesValidees = Facture::where('validateur_id', $user->id)
            ->where('statut', 'validée')
            ->count();

        $facturesRejetees = Facture::where('validateur_id', $user->id)
            ->where('statut', 'rejetée')
            ->count();

        // Montants séparés par devise
        $montantTotalValideesUSD = Facture::where('validateur_id', $user->id)
            ->where('statut', 'validée')
            ->where('devise', 'USD')
            ->sum('montant');
        
        $montantTotalValideesCDF = Facture::where('validateur_id', $user->id)
            ->where('statut', 'validée')
            ->where('devise', 'CDF')
            ->sum('montant');

        $montantTotalValideesEUR = Facture::where('validateur_id', $user->id)
            ->where('statut', 'validée')
            ->where('devise', 'EUR')
            ->sum('montant');

        $facturesRecentes = Facture::where('statut', 'soumise')
            ->with(['emetteur'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.validateur', compact(
            'facturesEnAttente',
            'facturesValidees',
            'facturesRejetees',
            'montantTotalValideesUSD',
            'montantTotalValideesCDF',
            'montantTotalValideesEUR',
            'facturesRecentes'
        ));
    }

    private function dashboardAdmin($user)
    {
        $totalFactures = Facture::count();
        $facturesEnAttente = Facture::where('statut', 'soumise')->count();
        $facturesValidees = Facture::where('statut', 'validée')->count();
        $facturesRejetees = Facture::where('statut', 'rejetée')->count();
        // Montants séparés par devise
        $montantTotalValideesUSD = Facture::where('statut', 'validée')
            ->where('devise', 'USD')
            ->sum('montant');
        
        $montantTotalValideesCDF = Facture::where('statut', 'validée')
            ->where('devise', 'CDF')
            ->sum('montant');

        $montantTotalValideesEUR = Facture::where('statut', 'validée')
            ->where('devise', 'EUR')
            ->sum('montant');

        $facturesRecentes = Facture::with(['emetteur', 'validateur'])
            ->latest()
            ->take(10)
            ->get();

        $logsRecents = ActivityLogModel::with('user')->latest()->take(10)->get();

        return view('dashboard.admin', compact(
            'totalFactures',
            'facturesEnAttente',
            'facturesValidees',
            'facturesRejetees',
            'montantTotalValideesUSD',
            'montantTotalValideesCDF',
            'montantTotalValideesEUR',
            'facturesRecentes',
            'logsRecents'
        ));
    }

    /**
     * Convertit le total des factures validées en EUR (USD + CDF convertis).
     */
    private function convertirTotalEnEur(?int $userId, ?int $validateurId, string $contexte): float
    {
        $query = Facture::where('statut', 'validée');
        if ($contexte === 'emetteur' && $userId) {
            $query->where('emetteur_id', $userId);
        } elseif ($contexte === 'validateur' && $userId) {
            $query->where('validateur_id', $userId);
        }

        $totalEur = 0;
        foreach ($query->get() as $f) {
            $devise = $f->devise ?? 'USD';
            $dateRef = $f->date_depense ?? now();

            // Source : taux du bon si figé, sinon taux période/date
            $rateSource = $f->taux_vers_cdf !== null
                ? (float) $f->taux_vers_cdf
                : ExchangeRateService::getRateForDate($devise, $dateRef);

            // Cible EUR : toujours taux période/date pour cohérence du reporting
            $rateEur = ExchangeRateService::getRateForDate('EUR', $dateRef);
            $totalEur += $rateEur > 0 ? (float) $f->montant * $rateSource / $rateEur : 0;
        }
        return round($totalEur, 2);
    }
}
