<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class ChargesBudgetCurrencyService
{
    private const CACHE_KEY_USD_EUR = 'charges_mensuelles.usd_to_eur';

    /** Ancien cache (USD/EUR → CDF) — utilisé une fois pour déduire le taux croisé */
    private const CACHE_KEY_LEGACY_CDF = 'charges_mensuelles.final_rates_to_cdf';

    /**
     * Combien d'euros pour 1 dollar (ex. 0,92 → 1 USD = 0,92 EUR).
     */
    public static function usdToEur(): float
    {
        $saved = Cache::get(self::CACHE_KEY_USD_EUR);
        if (is_numeric($saved) && (float) $saved > 0) {
            return (float) $saved;
        }

        $legacy = self::deriveUsdToEurFromLegacyCache();
        if ($legacy !== null) {
            return $legacy;
        }

        $configured = (float) config('charges_mensuelles.usd_to_eur', 0.92);

        return $configured > 0 ? $configured : 0.92;
    }

    public static function saveUsdToEur(float $rate): float
    {
        $rate = max(0.0001, round($rate, 6));
        Cache::forever(self::CACHE_KEY_USD_EUR, $rate);

        return $rate;
    }

    /**
     * Conversion pour la colonne Budget annuel uniquement (taux USD/EUR en haut de page).
     */
    public static function convertBudget(float $amount, string $fromCurrency, string $toCurrency): float
    {
        return self::convert($amount, $fromCurrency, $toCurrency);
    }

    /**
     * @internal Préférer convertBudget() pour les budgets.
     */
    public static function convert(float $amount, string $fromCurrency, string $toCurrency): float
    {
        $from = strtoupper(trim($fromCurrency ?: 'USD'));
        $to = strtoupper(trim($toCurrency ?: 'USD'));

        if ($from === $to) {
            return round($amount, 2);
        }

        $amountUsd = self::toUsd($amount, $from);

        return self::fromUsd($amountUsd, $to);
    }

    private static function toUsd(float $amount, string $from): float
    {
        return match ($from) {
            'USD' => $amount,
            'EUR' => $amount / self::usdToEur(),
            'CDF' => $amount / self::globalRateToCdf('USD'),
            default => $amount,
        };
    }

    private static function fromUsd(float $amountUsd, string $to): float
    {
        return round(match ($to) {
            'USD' => $amountUsd,
            'EUR' => $amountUsd * self::usdToEur(),
            'CDF' => $amountUsd * self::globalRateToCdf('USD'),
            default => $amountUsd,
        }, 2);
    }

    private static function globalRateToCdf(string $currency): float
    {
        if ($currency === 'CDF') {
            return 1.0;
        }

        $rate = (float) config("exchange_rates.rates_to_cdf.{$currency}", 1);

        return $rate > 0 ? $rate : 1.0;
    }

    private static function deriveUsdToEurFromLegacyCache(): ?float
    {
        $old = Cache::get(self::CACHE_KEY_LEGACY_CDF);
        if (!is_array($old)) {
            return null;
        }

        $usdCdf = (float) ($old['USD'] ?? 0);
        $eurCdf = (float) ($old['EUR'] ?? 0);

        if ($usdCdf <= 0 || $eurCdf <= 0) {
            return null;
        }

        return round($usdCdf / $eurCdf, 6);
    }
}
