<?php

namespace App\Services;

use App\Models\ExchangeRate;
use App\Models\ExchangeRateDate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ExchangeRateService
{
    private static function periodModelAvailable(): bool
    {
        return class_exists(\App\Models\ExchangeRatePeriod::class);
    }

    /**
     * Récupère le taux de change pour une devise à une date donnée.
     * 
     * Stratégie de recherche (par ordre de priorité) :
     * 1. Taux à date spécifique (exchange_rate_dates)
     * 2. Taux de période personnalisée (exchange_rate_periods, type=custom)
     * 3. Taux de période calendrier (semaine, mois, trimestre, année)
     * 4. Taux global (exchange_rates)
     * 5. Configuration par défaut
     *
     * @param string $currency Devise (USD, EUR, CDF, etc.)
     * @param Carbon|string|null $date Date de référence (null = aujourd'hui)
     * @return float Taux : 1 unité de devise = X CDF
     */
    public static function getRateForDate(string $currency, $date = null): float
    {
        // CDF est toujours 1
        if ($currency === 'CDF') {
            return 1.0;
        }

        $date = $date instanceof Carbon ? $date : Carbon::parse($date ?? now());
        $cacheKey = "exchange_rate.{$currency}.{$date->toDateString()}";

        return Cache::remember($cacheKey, 3600, function () use ($currency, $date) {
            // 1. Chercher un taux à la date spécifique
            $rate = ExchangeRateDate::getRateForDate($date, $currency);
            if ($rate !== null) {
                return (float) $rate;
            }

            // 2. Chercher un taux pour une période personnalisée contenant cette date
            if (self::periodModelAvailable()) {
                $rate = \App\Models\ExchangeRatePeriod::getRateForCustomPeriodContainingDate($date, $currency);
                if ($rate !== null) {
                    return (float) $rate;
                }
            }

            // 3. Chercher un taux pour les périodes calendrier (du plus spécifique au moins spécifique)
            if (self::periodModelAvailable()) {
                $periods = self::getPeriodHierarchyForDate($date);
                foreach ($periods as $periodType => $periodValue) {
                    $rate = \App\Models\ExchangeRatePeriod::getRateForPeriodType($periodType, $periodValue, $currency);
                    if ($rate !== null) {
                        return (float) $rate;
                    }
                }
            }

            // 4. Chercher le taux global
            $rate = ExchangeRate::getRate($currency);
            if ($rate !== null) {
                return (float) $rate;
            }

            // 5. Configuration par défaut
            $defaults = config('exchange_rates.rates_to_cdf', [
                'CDF' => 1,
                'USD' => 2778,
                'EUR' => 3000,
            ]);

            return (float) ($defaults[$currency] ?? 1.0);
        });
    }

    /**
     * Retourne la hiérarchie des périodes pour une date donnée,
     * du plus spécifique au moins spécifique.
     *
     * @param Carbon $date
     * @return array ['week' => '2026-W14', 'month' => '2026-04', 'quarter' => '2026-Q2', 'year' => '2026']
     */
    private static function getPeriodHierarchyForDate(Carbon $date): array
    {
        $year = $date->year;
        $month = $date->month;
        $week = $date->weekOfYear;
        $quarter = ceil($month / 3);

        return [
            'week' => sprintf('%04d-W%02d', $year, $week),
            'month' => sprintf('%04d-%02d', $year, $month),
            'quarter' => sprintf('%04d-Q%d', $year, $quarter),
            'year' => (string) $year,
        ];
    }

    /**
     * Obtient le taux le plus proche AVANT une date donnée (si aucun taux exact).
     * Utile pour remplir automatiquement le taux d'une facture.
     *
     * @param string $currency
     * @param Carbon|string|null $date
     * @return float
     */
    public static function getClosestRateBeforeDate(string $currency, $date = null): float
    {
        if ($currency === 'CDF') {
            return 1.0;
        }

        $date = $date instanceof Carbon ? $date : Carbon::parse($date ?? now());

        // Chercher un taux avant cette date
        $rate = ExchangeRateDate::getRateBeforeDate($date, $currency);
        if ($rate !== null) {
            return (float) $rate;
        }

        // Sinon, utiliser la stratégie habituelle
        return self::getRateForDate($currency, $date);
    }

    /**
     * Récupère les taux pour toutes les devises à une date donnée.
     *
     * @param Carbon|string|null $date
     * @return array ['USD' => 2778, 'EUR' => 3000, 'CDF' => 1]
     */
    public static function getAllRatesForDate($date = null): array
    {
        $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);
        $rates = [];

        foreach ($currencies as $currency) {
            $rates[$currency] = self::getRateForDate($currency, $date);
        }

        return $rates;
    }

    /**
     * Convertit un montant d'une devise à une autre à une date donnée.
     *
     * @param float $amount Montant à convertir
     * @param string $fromCurrency Devise source
     * @param string $toCurrency Devise cible
     * @param Carbon|string|null $date Date de conversion
     * @return float Montant converti
     */
    public static function convert(float $amount, string $fromCurrency, string $toCurrency, $date = null): float
    {
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }

        // Convertir en CDF puis en devise cible
        $rateToCdf = self::getRateForDate($fromCurrency, $date);
        $rateFromCdf = self::getRateForDate($toCurrency, $date);

        $amountInCdf = $amount * $rateToCdf;
        return $amountInCdf / $rateFromCdf;
    }

    /**
     * Charge tous les taux mensuels d'une année en une requête (performant).
     * Retourne [mois => ['USD' => x, 'EUR' => y, 'CDF' => 1], ...]
     */
    public static function loadMonthlyRatesMatrix(int $year): array
    {
        $cacheKey = "exchange_rates.monthly_matrix.{$year}";

        return Cache::remember($cacheKey, 3600, function () use ($year) {
            $currencies = config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']);
            $matrix = [];
            for ($m = 1; $m <= 12; $m++) {
                $matrix[$m] = ['CDF' => 1.0];
                foreach ($currencies as $c) {
                    if ($c !== 'CDF') {
                        $matrix[$m][$c] = null;
                    }
                }
            }

            if (self::periodModelAvailable()) {
                $rows = \App\Models\ExchangeRatePeriod::where('period_type', 'month')
                    ->where(function ($q) use ($year) {
                        $q->where('annee', $year)
                            ->orWhere('period_value', 'like', $year . '-%');
                    })
                    ->get();

                foreach ($rows as $row) {
                    $m = (int) ($row->mois ?? 0);
                    if ($m < 1 || $m > 12) {
                        if (preg_match('/^(\d{4})-(\d{2})$/', (string) $row->period_value, $matches)) {
                            $m = (int) $matches[2];
                        }
                    }
                    if ($m >= 1 && $m <= 12 && $row->currency) {
                        $matrix[$m][$row->currency] = (float) $row->rate_to_cdf;
                    }
                }
            }

            $globals = ExchangeRate::getRatesToCdf();
            $defaults = config('exchange_rates.rates_to_cdf', ['CDF' => 1, 'USD' => 2778, 'EUR' => 3000]);

            foreach ($matrix as $m => &$rates) {
                foreach ($currencies as $c) {
                    if ($c === 'CDF') {
                        continue;
                    }
                    if (empty($rates[$c]) || $rates[$c] <= 0) {
                        $rates[$c] = (float) ($globals[$c] ?? $defaults[$c] ?? 1);
                    }
                }
            }
            unset($rates);

            return $matrix;
        });
    }

    /**
     * Convertit un montant avec les taux mensuels (Admin → Taux par période → Mensuel).
     * Utilisé pour les colonnes MVT des charges mensuelles.
     */
    public static function convertWithMonthlyMatrix(
        float $amount,
        string $fromCurrency,
        string $toCurrency,
        int $year,
        int $month,
        ?array $matrix = null
    ): float {
        $from = strtoupper(trim($fromCurrency ?: 'USD'));
        $to = strtoupper(trim($toCurrency ?: 'USD'));

        if ($from === $to) {
            return round($amount, 2);
        }

        $month = max(1, min(12, $month));
        $matrix = $matrix ?? self::loadMonthlyRatesMatrix($year);
        $rates = $matrix[$month] ?? [];

        $rateFrom = $from === 'CDF' ? 1.0 : (float) ($rates[$from] ?? self::getMonthlyRate($year, $month, $from, $matrix));
        $rateTo = $to === 'CDF' ? 1.0 : (float) ($rates[$to] ?? self::getMonthlyRate($year, $month, $to, $matrix));

        if ($rateFrom <= 0 || $rateTo <= 0) {
            return round($amount, 2);
        }

        return round(($amount * $rateFrom) / $rateTo, 2);
    }

    /**
     * Taux mensuel configuré (Admin → Taux par période → Mensuel).
     */
    public static function getMonthlyRate(int $year, int $month, string $currency, ?array $matrix = null): float
    {
        if ($currency === 'CDF') {
            return 1.0;
        }

        $month = max(1, min(12, $month));
        $matrix = $matrix ?? self::loadMonthlyRatesMatrix($year);

        return (float) ($matrix[$month][$currency] ?? ExchangeRate::getRate($currency));
    }

    /**
     * Invalide le cache des taux mensuels pour une année.
     */
    public static function clearMonthlyMatrixCache(int $year): void
    {
        Cache::forget("exchange_rates.monthly_matrix.{$year}");
        for ($m = 1; $m <= 12; $m++) {
            foreach (config('exchange_rates.currencies', ['USD', 'CDF', 'EUR']) as $currency) {
                Cache::forget("exchange_rate.{$currency}.{$year}-" . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . '-15');
            }
        }
    }

    /**
     * Invalide le cache des taux.
     */
    public static function clearCache(): void
    {
        $year = (int) now()->year;
        for ($y = $year - 2; $y <= $year + 1; $y++) {
            self::clearMonthlyMatrixCache($y);
        }
    }
}
