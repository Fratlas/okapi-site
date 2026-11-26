<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            abort(403, 'Accès non autorisé.');
        }

        $allowed = method_exists($user, 'canAccessAdminFeatures')
            ? $user->canAccessAdminFeatures()
            : ($user->isAdmin() || $user->isValidateur() || $user->isEmetteur());

        if (!$allowed) {
            abort(403, 'Accès non autorisé.');
        }

        return $next($request);
    }
}
