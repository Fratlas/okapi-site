<?php

namespace App\Http\Controllers;

use App\Models\ExchangeRate;
use App\Services\ExchangeRateService;
use App\Models\ExchangeRatePeriod;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TauxPeriodeController extends Controller
{
    /**
     * Retourne le taux vers CDF pour une période (année, mois) et une devise.
     * Utilisé pour préremplir le champ taux lors de la création d'un bon (date dépense).
     * Si aucun taux période n'est défini, retourne le taux global actuel.
     */
    public function show(Request $request): JsonResponse
    {
        $devise = strtoupper((string) $request->get('devise', 'USD'));
        $dateStr = (string) $request->get('date');
        $annee = (int) $request->get('annee');
        $mois = (int) $request->get('mois');

        $date = null;
        if ($dateStr !== '') {
            try {
                $date = Carbon::parse($dateStr);
            } catch (\Throwable $e) {
                $date = null;
            }
        }

        if (!$date && $annee && $mois >= 1 && $mois <= 12) {
            $date = Carbon::createFromDate($annee, $mois, 1);
        }

        if (!$date) {
            return response()->json(['rate_to_cdf' => null], 200);
        }

        $rate = ExchangeRateService::getRateForDate($devise, $date);

        return response()->json(['rate_to_cdf' => $rate]);
    }
}
