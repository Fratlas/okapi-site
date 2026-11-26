<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'email_pro',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function facturesEmetteur()
    {
        return $this->hasMany(Facture::class, 'emetteur_id');
    }

    public function facturesValidees()
    {
        return $this->hasMany(Facture::class, 'validateur_id');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function isEmetteur(): bool
    {
        return $this->role === 'emetteur';
    }

    public function isValidateur(): bool
    {
        return $this->role === 'validateur' || $this->role === 'admin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Accès au tableau de bord global et aux outils d'administration
     * (budgets, taux, journal, codes KfW, etc.).
     */
    public function canAccessAdminFeatures(): bool
    {
        return $this->isAdmin() || $this->isValidateur() || $this->isEmetteur();
    }

    /**
     * Création / modification / suppression des comptes utilisateurs.
     */
    public function canManageUsers(): bool
    {
        return $this->isAdmin();
    }

    /**
     * Obtenir l'email professionnel ou l'email par défaut
     */
    public function getEmailForValidation(): string
    {
        return $this->email_pro ?? $this->email;
    }

    /**
     * Route de notification pour les emails
     * Utilise l'email professionnel si défini, sinon l'email principal
     */
    public function routeNotificationForMail($notification): string
    {
        return $this->getEmailForValidation();
    }

    /**
     * Relations
     */
    public function validations()
    {
        return $this->hasMany(Validation::class, 'validator_id');
    }
}
