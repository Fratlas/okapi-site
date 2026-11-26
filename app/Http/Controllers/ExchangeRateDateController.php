<?php

namespace App\Http\Controllers;

use App\Models\ExchangeRateDate;
use App\Services\ExchangeRateService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ExchangeRateDateController extends Controller
{
    // ------------------- Méthodes web (CRUD) -------------------
    public function index(Request $request)
    {
        $query = ExchangeRateDate::query();

        if ($request->filled('currency')) {
            $query->where('currency', $request->currency);
        }
        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
        }

        $rates = $query->orderBy('date', 'desc')
            ->orderBy('currency')
            ->paginate(50);

        $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);

        return view('exchange-rates.dates.index', compact('rates', 'currencies'));
    }

    public function create()
    {
        $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);
        $currencies = array_filter($currencies, fn($c) => $c !== 'CDF');
        return view('exchange-rates.dates.create', compact('currencies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'currency' => 'required|in:' . implode(',', config('exchange_rates.currencies')),
            'rate_to_cdf' => 'required|numeric|min:0.0001',
            'source' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        ExchangeRateDate::setRateForDate(
            $validated['date'],
            $validated['currency'],
            (float) $validated['rate_to_cdf'],
            $validated['source'] ?? null,
            $validated['notes'] ?? null
        );

        return redirect()->route('exchange-rates.dates.index')
            ->with('success', "Taux de change enregistré pour le {$validated['date']} ({$validated['currency']})");
    }

    public function edit(ExchangeRateDate $exchangeRateDate)
    {
        $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);
        $currencies = array_filter($currencies, fn($c) => $c !== 'CDF');
        return view('exchange-rates.dates.edit', compact('exchangeRateDate', 'currencies'));
    }

    public function update(Request $request, ExchangeRateDate $exchangeRateDate)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'currency' => 'required|in:' . implode(',', config('exchange_rates.currencies')),
            'rate_to_cdf' => 'required|numeric|min:0.0001',
            'source' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $exchangeRateDate->update($validated);

        return redirect()->route('exchange-rates.dates.index')
            ->with('success', 'Taux de change mis à jour.');
    }

    public function destroy(ExchangeRateDate $exchangeRateDate)
    {
        $exchangeRateDate->delete();
        return redirect()->route('exchange-rates.dates.index')
            ->with('success', 'Taux de change supprimé.');
    }

    // ------------------- API endpoints -------------------
    public function getRate(Request $request)
    {
        try {
            $request->validate([
                'currency' => 'required|string',
                'date' => 'nullable|date',
            ]);

            $currency = $request->currency;
            $date = $request->date ?? now();
            $rate = \App\Services\ExchangeRateService::getRateForDate($currency, $date);

            return response()->json([
                'currency' => $currency,
                'date' => $date,
                'rate_to_cdf' => $rate,
            ]);
        } catch (\Exception $e) {
            Log::error('getRate error: ' . $e->getMessage());
            return response()->json(['error' => 'Erreur interne du serveur'], 500);
        }
    }

    public function getRatesForDate(Request $request)
    {
        try {
            $request->validate([
                'date' => 'nullable|date',
            ]);
            $date = $request->date ?? now();
            $rates = \App\Services\ExchangeRateService::getAllRatesForDate($date);
            return response()->json([
                'date' => $date,
                'rates' => $rates,
            ]);
        } catch (\Exception $e) {
            Log::error('getRatesForDate error: ' . $e->getMessage());
            return response()->json(['error' => 'Erreur interne du serveur'], 500);
        }
    }

    public function convert(Request $request)
    {
        try {
            $request->validate([
                'amount' => 'required|numeric|min:0',
                'from' => 'required|string',
                'to' => 'required|string',
                'date' => 'nullable|date',
            ]);

            $amount = (float) $request->amount;
            $fromCurrency = $request->from;
            $toCurrency = $request->to;
            $date = $request->date ?? now();

            $converted = \App\Services\ExchangeRateService::convert(
                $amount,
                $fromCurrency,
                $toCurrency,
                $date
            );

            return response()->json([
                'original_amount' => $amount,
                'from_currency' => $fromCurrency,
                'to_currency' => $toCurrency,
                'converted_amount' => round($converted, 4),
                'date' => $date,
            ]);
        } catch (\Exception $e) {
            Log::error('convert error: ' . $e->getMessage());
            return response()->json(['error' => 'Erreur interne du serveur'], 500);
        }
    }

    /**
     * API (ou route web) : taux mensuel avec fallback automatique.
     * Ne retourne JAMAIS 404 – toujours un taux (valeur par défaut en dernier recours).
     */
    public function getMonthlyRate(Request $request)
    {
        try {
            $request->validate([
                'currency' => 'required|in:USD,CDF,EUR',
                'date' => 'required|date',
            ]);

            $currency = $request->currency;
            $date = Carbon::parse($request->date);

            if ($currency === 'CDF') {
                return response()->json(['rate_to_cdf' => 1.0, 'source' => 'cdf']);
            }

            $rate = ExchangeRateService::getMonthlyRate(
                $date->year,
                $date->month,
                $currency
            );

            if ($rate <= 0) {
                $rate = ExchangeRateService::getRateForDate($currency, $date);
            }

            return response()->json([
                'rate_to_cdf' => $rate,
                'currency' => $currency,
                'year' => $date->year,
                'month' => $date->month,
                'source' => 'monthly',
            ]);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('getMonthlyRate fatal: ' . $e->getMessage());
            return response()->json(['error' => 'Erreur interne du serveur'], 500);
        }
    }
}