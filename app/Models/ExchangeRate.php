<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ExchangeRate extends Model
{
    protected $fillable = ['currency', 'rate_to_cdf'];

    protected $casts = [
        'rate_to_cdf' => 'decimal:4',
    ];

    /**
     * Récupère tous les taux (base CDF) avec cache.
     */
    public static function getRatesToCdf(): array
    {
        return Cache::remember('exchange_rates', 3600, function () {
            try {
                $rows = self::all();
                if ($rows->isEmpty()) {
                    return config('exchange_rates.rates_to_cdf', [
                        'CDF' => 1, 'USD' => 2778, 'EUR' => 3000,
                    ]);
                }
                return $rows->pluck('rate_to_cdf', 'currency')->map(fn ($v) => (float) $v)->toArray();
            } catch (\Throwable $e) {
                return config('exchange_rates.rates_to_cdf', [
                    'CDF' => 1, 'USD' => 2778, 'EUR' => 3000,
                ]);
            }
        });
    }

    /**
     * Récupère le taux pour une devise (1 unité = X CDF).
     */
    public static function getRate(string $currency): float
    {
        $rates = self::getRatesToCdf();
        return (float) ($rates[$currency] ?? 1);
    }

    public static function clearCache(): void
    {
        Cache::forget('exchange_rates');
    }
}
