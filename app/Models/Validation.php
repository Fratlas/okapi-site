<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Validation extends Model
{
    protected $fillable = [
        'facture_id',
        'validator_id',
        'status',
        'token',
        'validated_at',
        'comment',
    ];

    protected $casts = [
        'validated_at' => 'datetime',
    ];

    /**
     * Générer un token unique pour la validation
     */
    public static function generateToken(): string
    {
        do {
            $token = Str::random(64);
        } while (self::where('token', $token)->exists());

        return $token;
    }

    /**
     * Relations
     */
    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validator_id');
    }

    /**
     * Vérifier si la validation est en attente
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Vérifier si la validation est approuvée
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Vérifier si la validation est rejetée
     */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
