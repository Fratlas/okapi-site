<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'facture_id',
        'action',
        'description',
        'metadata',
        'ip_address',
        'user_agent',
        'route',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class);
    }

    public static function log(string $action, ?Facture $facture = null, ?string $description = null, ?array $metadata = null): self
    {
        return self::create([
            'user_id' => auth()->id(),
            'facture_id' => $facture?->id,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'route' => request()?->route()?->getName(),
        ]);
    }

    /**
     * Journaliser une connexion ou déconnexion.
     */
    public static function logConnection(string $action, ?int $userId = null, ?string $description = null): self
    {
        return self::create([
            'user_id' => $userId ?? auth()->id(),
            'facture_id' => null,
            'action' => $action,
            'description' => $description,
            'metadata' => null,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'route' => request()?->route()?->getName(),
        ]);
    }
}
