<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\ExchangeRateService;

class Facture extends Model
{
    protected $fillable = [
        'numero',
        'date_depense',
        'montant',
        'devise',
        'taux_vers_cdf',
        'categorie',
        'categorie_personnalisee',
        'code_kfw',
        'categorie_auto',
        'description',
        'piece_jointe',
        'emetteur_id',
        'statut',
        'date_validation',
        'validateur_id',
        'commentaire_validation',
        'mode_paiement',
        'banque',
        'facture_origine_id',
        'piece_jointe_validee',
        'preuve_execution',
    ];

    protected $casts = [
        'date_depense' => 'date',
        'montant' => 'decimal:2',
        'taux_vers_cdf' => 'decimal:4',
        'date_validation' => 'datetime',
        'piece_jointe_validee' => 'boolean',
    ];

    /**
     * Normaliser le code KfW : trim, chaîne vide → null (pour cohérence charges mensuelles).
     */
    public function setCodeKfwAttribute(?string $value): void
    {
        $trimmed = $value !== null ? trim($value) : '';
        $this->attributes['code_kfw'] = $trimmed === '' ? null : $trimmed;
    }

    public function emetteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emetteur_id');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validateur_id');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function validations()
    {
        return $this->hasMany(Validation::class);
    }

    /** Bon validé dont ce bon est le retour d'argent non utilisé. */
    public function factureOrigine(): BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_origine_id');
    }

    /** Bons de retour créés à partir de ce bon (argent non utilisé). */
    public function bonsRetour()
    {
        return $this->hasMany(Facture::class, 'facture_origine_id');
    }

    /**
     * Limite la requête aux bons visibles par l'utilisateur connecté.
     */
    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isEmetteur()) {
            return $query->where('emetteur_id', $user->id);
        }

        return $query;
    }

    /**
     * Récupère l'enregistrement de taux de change spécifique à la date (s'il existe).
     * Cela crée une "piste d'audit" des taux utilisés.
     */
    public function exchangeRateDateEntry()
    {
        if (!$this->date_depense || !$this->devise || $this->devise === 'CDF') {
            return null;
        }

        return ExchangeRateDate::where('date', $this->date_depense->toDateString())
            ->where('currency', $this->devise)
            ->first();
    }

    public function isBonRetour(): bool
    {
        return $this->facture_origine_id !== null;
    }

    /**
     * Bons visibles dans les archives : soumis, validés, rejetés, ou avec document joint.
     */
    public function scopeArchivable($query)
    {
        return $query->where(function ($q) {
            $q->whereNotNull('piece_jointe')
                ->orWhereNotNull('preuve_execution')
                ->orWhereIn('statut', ['soumise', 'validée', 'rejetée']);
        });
    }

    public function hasArchivedDocument(): bool
    {
        return $this->piece_jointe !== null || $this->preuve_execution !== null;
    }

    public function canBePrinted(): bool
    {
        return $this->statut === 'validée';
    }

    public function isPending(): bool
    {
        return $this->statut === 'soumise';
    }

    public static function generateNumero(): string
    {
        $year = date('Y');
        $lastFacture = self::whereYear('created_at', $year)->latest()->first();
        $number = $lastFacture ? (int) substr($lastFacture->numero, -6) + 1 : 1;
        return 'FACT-' . $year . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Auto-remplit le taux de change basé sur la date et la devise.
     * Récupère le taux le plus approprié selon la date de dépense.
     * 
     * Priorité :
     * 1. Taux spécifique à la date
     * 2. Taux mensuel (année + mois)
     * 3. Taux global
     */
    public function fillTauxIfEmpty(): void
    {
        if ($this->taux_vers_cdf === null && $this->devise && $this->devise !== 'CDF' && $this->date_depense) {
            $this->taux_vers_cdf = ExchangeRateService::getClosestRateBeforeDate(
                $this->devise,
                $this->date_depense
            );
        }
    }

    /**
     * Récupère le taux utilisé pour cette facture.
     * Si taux_vers_cdf est nul, récupère le taux selon la date.
     */
    public function getTauxUtilise(): float
    {
        if ($this->taux_vers_cdf !== null) {
            return (float) $this->taux_vers_cdf;
        }

        if ($this->devise === 'CDF') {
            return 1.0;
        }

        return ExchangeRateService::getRateForDate($this->devise, $this->date_depense);
    }

    /**
     * Formater le montant avec la devise
     */
    public function getMontantFormateAttribute(): string
    {
        return $this->formatMontant($this->montant, $this->devise ?? 'USD');
    }

    /**
     * Formater un montant avec une devise
     */
    public static function formatMontant(float $montant, string $devise = 'USD'): string
    {
        $formatted = number_format($montant, 2, ',', ' ');
        
        switch ($devise) {
            case 'USD':
                return $formatted . ' $';
            case 'CDF':
                return $formatted . ' FC';
            case 'EUR':
                return $formatted . ' €';
            default:
                return $formatted . ' ' . $devise;
        }
    }

    /**
     * Libellé lisible d'une devise pour l'interface.
     */
    public static function deviseLabel(?string $devise): string
    {
        switch ($devise) {
            case 'USD':
                return 'USD ($)';
            case 'CDF':
                return 'CDF (FC)';
            case 'EUR':
                return 'EUR';
            default:
                return (string) ($devise ?? 'USD');
        }
    }
}
