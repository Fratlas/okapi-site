<?php

namespace App\Policies;

use App\Models\Facture;
use App\Models\User;

class FacturePolicy
{
    public function viewAny(User $user): bool
    {
        return true; // Tous les utilisateurs authentifiés peuvent voir les bons de paiement
    }

    public function view(User $user, Facture $facture): bool
    {
        if ($user->isEmetteur()) {
            return $facture->emetteur_id === $user->id;
        }

        return $user->isValidateur() || $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isEmetteur() || $user->isAdmin();
    }

    public function update(User $user, Facture $facture): bool
    {
        // Seul l'émetteur peut modifier ses bons de paiement en brouillon
        return $facture->emetteur_id === $user->id && $facture->statut === 'brouillon';
    }

    public function updateTaux(User $user, Facture $facture): bool
    {
        // Permettre à l'admin et au validateur de mettre à jour le taux directement,
        // ainsi qu'à l'émetteur sur ses brouillons.
        if ($user->isAdmin() || $user->isValidateur()) {
            return true;
        }

        return $facture->emetteur_id === $user->id && $facture->statut === 'brouillon';
    }

    public function manageAttachments(User $user, Facture $facture): bool
    {
        if ($facture->statut === 'rejetée') {
            return false;
        }

        if ($user->isAdmin() || $user->isValidateur()) {
            return $facture->statut === 'validée';
        }

        return $facture->emetteur_id === $user->id
            && in_array($facture->statut, ['brouillon', 'soumise', 'validée'], true);
    }

    public function validerPieceJointe(User $user, Facture $facture): bool
    {
        return $user->isValidateur()
            && $facture->statut === 'validée'
            && (bool) $facture->piece_jointe
            && ! $facture->piece_jointe_validee;
    }

    public function delete(User $user, Facture $facture): bool
    {
        // L'admin peut supprimer n'importe quel bon de paiement
        if ($user->isAdmin()) {
            return true;
        }
        
        // L'émetteur peut supprimer ses bons de paiement en brouillon
        return $facture->emetteur_id === $user->id && $facture->statut === 'brouillon';
    }

    public function soumettre(User $user, Facture $facture): bool
    {
        // Seul l'émetteur peut soumettre ses bons de paiement en brouillon
        return $facture->emetteur_id === $user->id && $facture->statut === 'brouillon';
    }

    public function valider(User $user, Facture $facture): bool
    {
        // Seul le validateur/admin peut valider les bons de paiement soumis
        return $user->isValidateur() && $facture->statut === 'soumise';
    }

    public function rejeter(User $user, Facture $facture): bool
    {
        // Seul le validateur/admin peut rejeter les bons de paiement soumis
        return $user->isValidateur() && $facture->statut === 'soumise';
    }

    public function imprimer(User $user, Facture $facture): bool
    {
        // Vérifier d'abord que le bon de paiement peut être imprimé (validé)
        if (!$facture->canBePrinted()) {
            return false;
        }
        
        // L'émetteur peut imprimer ses propres bons de paiement validés
        // Les validateurs et admins peuvent imprimer tous les bons validés
        return $facture->emetteur_id === $user->id || $user->isValidateur() || $user->isAdmin();
    }

    /**
     * Ajouter ou modifier le code compte (KfW) sur un bon, y compris validé.
     * Permet de renseigner les bons validés avant l'introduction du code.
     */
    public function updateCodeKfw(User $user, Facture $facture): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        return $facture->emetteur_id === $user->id || $user->isValidateur();
    }
}
