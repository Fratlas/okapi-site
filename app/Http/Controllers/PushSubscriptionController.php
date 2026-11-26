<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PushSubscriptionController extends Controller
{
    /**
     * Enregistrer un abonnement push
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'endpoint' => 'required|url',
            'keys.p256dh' => 'required|string',
            'keys.auth' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'Données invalides'], 400);
        }

        $user = Auth::user();

        // Vérifier si l'abonnement existe déjà
        $existing = PushSubscription::where('endpoint', $request->endpoint)->first();

        if ($existing) {
            // Mettre à jour l'abonnement existant
            $existing->update([
                'public_key' => $request->keys['p256dh'],
                'auth_token' => $request->keys['auth'],
                'user_id' => $user->id,
            ]);

            return response()->json(['message' => 'Abonnement mis à jour'], 200);
        }

        // Créer un nouvel abonnement
        PushSubscription::create([
            'user_id' => $user->id,
            'endpoint' => $request->endpoint,
            'public_key' => $request->keys['p256dh'],
            'auth_token' => $request->keys['auth'],
            'content_encoding' => 'aesgcm',
        ]);

        return response()->json(['message' => 'Abonnement enregistré'], 201);
    }

    /**
     * Supprimer un abonnement push
     */
    public function destroy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'endpoint' => 'required|url',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => 'Endpoint requis'], 400);
        }

        $user = Auth::user();

        PushSubscription::where('user_id', $user->id)
            ->where('endpoint', $request->endpoint)
            ->delete();

        return response()->json(['message' => 'Abonnement supprimé'], 200);
    }
}
