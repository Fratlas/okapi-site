<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
class ExchangeRatePeriod extends Model
{
    protected $table = 'exchange_rate_periods';
    protected $fillable = [
        'annee',
        'mois',
        'period_type',
        'period_value',
        'date_debut',
        'date_fin',
        'nom_periode',
        'currency',
        'rate_to_cdf',
    ];
    protected $casts = [
        'annee' => 'integer',
        'mois' => 'integer',
        'rate_to_cdf' => 'decimal:4',
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];
    /**
     * Récupère le taux mensuel pour une année, un mois et une devise.
     *
     * @param int $annee
     * @param int $mois
     * @param string $currency
     * @return float|null
     */
    public static function getRateForPeriod(int $annee, int $mois, string $currency): ?float
    {
        $periodValue = sprintf('%04d-%02d', $annee, $mois);
        $row = self::where('period_type', 'month')
            ->where(function ($query) use ($annee, $mois, $periodValue) {
                $query->where('period_value', $periodValue)
                      ->orWhere(function ($q) use ($annee, $mois) {
                          $q->where('annee', $annee)->where('mois', $mois);
                      });
            })
            ->where('currency', $currency)
            ->first();
        return $row ? (float) $row->rate_to_cdf : null;
    }
    /**
     * Récupère le taux pour une période personnalisée contenant la date donnée.
     *
     * @param Carbon|string $date
     * @param string $currency
     * @return float|null
     */
    public static function getRateForCustomPeriodContainingDate($date, string $currency): ?float
    {
        $dateStr = $date instanceof Carbon ? $date->toDateString() : $date;
        $row = self::where('period_type', 'custom')
            ->where('currency', $currency)
            ->where('date_debut', '<=', $dateStr)
            ->where('date_fin', '>=', $dateStr)
            ->first();
        return $row ? (float) $row->rate_to_cdf : null;
    }
    /**
     * Récupère le taux pour un type de période, une valeur de période et une devise spécifique.
     *
     * @param string $periodType
     * @param string $periodValue
     * @param string $currency
     * @return float|null
     */
    public static function getRateForPeriodType(string $periodType, string $periodValue, string $currency): ?float
    {
        $row = self::where('period_type', $periodType)
            ->where('period_value', $periodValue)
            ->where('currency', $currency)
            ->first();
        return $row ? (float) $row->rate_to_cdf : null;
    }
}