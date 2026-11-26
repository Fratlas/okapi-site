<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRatePeriod;
use App\Services\ExchangeRateService;
use Illuminate\Http\Request;

class ExchangeRatePeriodController extends Controller
{
    private const MOIS_LABELS = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];

    public function index(Request $request)
    {
        $periodType = $request->get('period_type', 'month');
        $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);

        if ($periodType === 'custom') {
            // Pour les périodes personnalisées, afficher les devises par période avec collapse
            $customPeriods = ExchangeRatePeriod::where('period_type', 'custom')
                ->orderBy('date_debut', 'desc')
                ->get()
                ->groupBy('period_value');

            $periodTypes = [
                'month' => 'Mensuel',
                'quarter' => 'Trimestriel',
                'year' => 'Annuel',
                'week' => 'Hebdomadaire',
                'custom' => 'Personnalisé',
            ];

            return view('admin.exchange-rate-periods.index', compact('periodType', 'currencies', 'customPeriods', 'periodTypes'));
        }

        // Logique existante pour les autres types
        $annee = (int) ($request->get('annee') ?? now()->year);

        $query = ExchangeRatePeriod::where('period_type', $periodType);

        if ($periodType === 'month') {
            $query->where('annee', $annee);
            $existing = $query->get()->groupBy('mois');
            $periods = range(1, 12);
            $periodLabels = self::MOIS_LABELS;
        } elseif ($periodType === 'quarter') {
            $query->where('annee', $annee);
            $existing = $query->get()->groupBy(function($item) {
                return (int) str_replace($item->annee . '-Q', '', $item->period_value);
            });
            $periods = range(1, 4);
            $periodLabels = [1 => 'Q1', 2 => 'Q2', 3 => 'Q3', 4 => 'Q4'];
        } elseif ($periodType === 'year') {
            $existing = $query->get()->groupBy('period_value');
            $periods = [$annee];
            $periodLabels = [$annee => $annee];
        } elseif ($periodType === 'week') {
            $query->where('period_value', 'LIKE', $annee . '-W%');
            $existing = $query->get()->groupBy(function($item) {
                return (int) str_replace($item->annee . '-W', '', $item->period_value);
            });
            $periods = range(1, 53); // ISO weeks
            $periodLabels = array_combine($periods, array_map(fn($w) => "W{$w}", $periods));
        }

        $ratesByPeriod = [];
        foreach ($periods as $period) {
            $ratesByPeriod[$period] = [];
            foreach ($currencies as $cur) {
                $row = null;
                if ($periodType === 'month') {
                    $row = $existing->get($period)?->firstWhere('currency', $cur);
                } elseif ($periodType === 'quarter') {
                    $row = $existing->get($period)?->firstWhere('currency', $cur);
                } elseif ($periodType === 'year') {
                    $row = $existing->get($period)?->firstWhere('currency', $cur);
                } elseif ($periodType === 'week') {
                    $row = $existing->get($period)?->firstWhere('currency', $cur);
                }
                $ratesByPeriod[$period][$cur] = $row ? (float) $row->rate_to_cdf : '';
            }
        }

        $periodTypes = [
            'month' => 'Mensuel',
            'quarter' => 'Trimestriel',
            'year' => 'Annuel',
            'week' => 'Hebdomadaire',
            'custom' => 'Personnalisé',
        ];

        return view('admin.exchange-rate-periods.index', compact('annee', 'periodType', 'currencies', 'ratesByPeriod', 'periodLabels', 'periodTypes', 'periods'));
    }

    public function store(Request $request)
    {
        $periodType = $request->input('period_type', 'month');

        if ($periodType === 'custom') {
            return $this->storeCustomPeriod($request);
        }

        // Logique existante pour les autres types
        $annee = (int) $request->input('annee');
        $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);

        $request->validate([
            'annee' => 'required|integer|min:2000|max:2100',
            'period_type' => 'required|in:month,quarter,year,week',
            'rates' => 'nullable|array',
            'rates.*' => 'nullable|array',
        ]);

        $rates = $request->input('rates', []);

        if ($periodType === 'month') {
            $periods = range(1, 12);
            $periodLabels = self::MOIS_LABELS;
        } elseif ($periodType === 'quarter') {
            $periods = range(1, 4);
            $periodLabels = [1 => 'Q1', 2 => 'Q2', 3 => 'Q3', 4 => 'Q4'];
        } elseif ($periodType === 'year') {
            $periods = [$annee];
            $periodLabels = [$annee => $annee];
        } elseif ($periodType === 'week') {
            $periods = range(1, 53);
            $periodLabels = array_combine($periods, array_map(fn($w) => "W{$w}", $periods));
        }

        foreach ($periods as $period) {
            foreach ($currencies as $cur) {
                $val = $rates[$period][$cur] ?? null;
                $periodValue = $this->getPeriodValue($periodType, $annee, $period);

                if ($val !== null && $val !== '' && (float) $val > 0) {
                    ExchangeRatePeriod::updateOrCreate(
                        ['period_type' => $periodType, 'period_value' => $periodValue, 'currency' => $cur],
                        ['rate_to_cdf' => $val, 'annee' => $periodType === 'year' ? null : $annee, 'mois' => $periodType === 'month' ? $period : null]
                    );
                } else {
                    ExchangeRatePeriod::where('period_type', $periodType)
                        ->where('period_value', $periodValue)
                        ->where('currency', $cur)
                        ->delete();
                }
            }
        }

        if ($periodType === 'month') {
            ExchangeRateService::clearMonthlyMatrixCache($annee);
        }

        return redirect()
            ->route('admin.exchange-rate-periods.index', ['annee' => $annee, 'period_type' => $periodType])
            ->with('success', "Taux {$periodType} pour {$annee} enregistrés.");
    }

    private function storeCustomPeriod(Request $request)
    {
        $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);

        $rules = [
            'nom_periode' => 'required|string|max:255',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'rates' => 'required|array',
        ];

        foreach ($currencies as $currency) {
            $rules["rates.{$currency}"] = 'required|numeric|min:0';
        }

        $request->validate($rules);

        $periodValue = 'custom';

        foreach ($currencies as $currency) {
            $rate = $request->input("rates.{$currency}");

            ExchangeRatePeriod::updateOrCreate([
                'period_type' => 'custom',
                'period_value' => $periodValue,
                'currency' => $currency,
            ], [
                'nom_periode' => $request->nom_periode,
                'date_debut' => $request->date_debut,
                'date_fin' => $request->date_fin,
                'rate_to_cdf' => $rate,
            ]);
        }

        return redirect()
            ->route('admin.exchange-rate-periods.index', ['period_type' => 'custom'])
            ->with('success', 'Période personnalisée créée avec succès pour toutes les devises.');
    }

    public function update(Request $request)
    {
        $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);

        $request->validate([
            'period_value' => 'required|string',
            'nom_periode' => 'required|string|max:255',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'rates' => 'required|array',
        ]);

        foreach ($currencies as $currency) {
            $request->validate([
                "rates.{$currency}" => 'required|numeric|min:0',
            ]);
        }

        $periodValue = $request->input('period_value');

        foreach ($currencies as $currency) {
            $rate = $request->input("rates.{$currency}");

            ExchangeRatePeriod::updateOrCreate([
                'period_type' => 'custom',
                'period_value' => $periodValue,
                'currency' => $currency,
            ], [
                'nom_periode' => $request->input('nom_periode'),
                'date_debut' => $request->input('date_debut'),
                'date_fin' => $request->input('date_fin'),
                'rate_to_cdf' => $rate,
            ]);
        }

        return redirect()
            ->route('admin.exchange-rate-periods.index', ['period_type' => 'custom'])
            ->with('success', 'Période personnalisée mise à jour avec succès.');
    }

    public function destroy(ExchangeRatePeriod $exchangeRatePeriod)
    {
        if ($exchangeRatePeriod->period_type !== 'custom') {
            abort(403, 'Seules les périodes personnalisées peuvent être supprimées individuellement.');
        }

        $exchangeRatePeriod->delete();

        return redirect()
            ->route('admin.exchange-rate-periods.index', ['period_type' => 'custom'])
            ->with('success', 'Période personnalisée supprimée avec succès.');
    }

    private function getPeriodValue(string $periodType, int $annee, int $period): string
    {
        if ($periodType === 'month') {
            return sprintf('%04d-%02d', $annee, $period);
        } elseif ($periodType === 'quarter') {
            return sprintf('%04d-Q%d', $annee, $period);
        } elseif ($periodType === 'year') {
            return (string) $annee;
        } elseif ($periodType === 'week') {
            return sprintf('%04d-W%02d', $annee, $period);
        }
        return '';
    }
}
