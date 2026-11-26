<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class ExchangeRateDate extends Model
{
    protected $table = 'exchange_rate_dates';

    protected $fillable = [
        'date',
        'currency',
        'rate_to_cdf',
        'source',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'rate_to_cdf' => 'decimal:4',
    ];

    /**
     * Récupère le taux pour une devise à une date spécifique.
     * Retourne le taux exact si disponible, null sinon.
     *
     * @param Carbon|string $date La date exacte
     * @param string $currency La devise (USD, EUR, etc.)
     * @return float|null
     */
    public static function getRateForDate($date, string $currency): ?float
    {
        $date = $date instanceof Carbon ? $date->toDateString() : $date;
        
        $row = self::where('date', $date)
            ->where('currency', $currency)
            ->first();

        return $row ? (float) $row->rate_to_cdf : null;
    }

    /**
     * Récupère le taux le plus proche pour une devise avant une date donnée.
     * Utile si aucun taux n'existe pour la date exacte.
     *
     * @param Carbon|string $date Date de référence
     * @param string $currency La devise
     * @return float|null
     */
    public static function getRateBeforeDate($date, string $currency): ?float
    {
        $date = $date instanceof Carbon ? $date->toDateString() : $date;
        
        $row = self::where('currency', $currency)
            ->where('date', '<=', $date)
            ->orderBy('date', 'desc')
            ->first();

        return $row ? (float) $row->rate_to_cdf : null;
    }

    /**
     * Ajoute ou met à jour un taux pour une date spécifique.
     *
     * @param Carbon|string $date
     * @param string $currency
     * @param float $rate
     * @param string|null $source
     * @param string|null $notes
     */
    public static function setRateForDate($date, string $currency, float $rate, ?string $source = null, ?string $notes = null): self
    {
        $date = $date instanceof Carbon ? $date->toDateString() : $date;
        
        return self::updateOrCreate(
            ['date' => $date, 'currency' => $currency],
            [
                'rate_to_cdf' => $rate,
                'source' => $source,
                'notes' => $notes,
            ]
        );
    }
}
