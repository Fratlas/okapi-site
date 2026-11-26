<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'nom',
        'est_personnalisee',
        'usage_count',
    ];

    protected $casts = [
        'est_personnalisee' => 'boolean',
        'usage_count' => 'integer',
    ];

    /**
     * Trouver ou créer une catégorie
     */
    public static function trouverOuCreer(string $nom, bool $estPersonnalisee = true): self
    {
        $categorie = self::where('nom', $nom)->first();
        
        if (!$categorie) {
            $categorie = self::create([
                'nom' => $nom,
                'est_personnalisee' => $estPersonnalisee,
                'usage_count' => 1,
            ]);
        } else {
            // Incrémenter le compteur d'utilisation
            $categorie->increment('usage_count');
        }
        
        return $categorie;
    }

    /**
     * Obtenir toutes les catégories triées par usage
     */
    public static function obtenirToutes(): array
    {
        return self::orderBy('usage_count', 'desc')
            ->orderBy('nom', 'asc')
            ->pluck('nom')
            ->toArray();
    }
}
