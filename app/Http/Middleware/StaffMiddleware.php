<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class StaffMiddleware
{
    /**
     * Accès aux fonctions d'administration (budgets, taux, journal, etc.)
     * pour admin, validateur et émetteur.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user || !$user->canAccessAdminFeatures()) {
            abort(403, 'Accès non autorisé.');
        }

        return $next($request);
    }
}
