<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Auth::user()->notifications()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead($id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect()->back()->with('success', 'Notification marquée comme lue');
    }

    /**
     * Marquer une notification comme lue et rediriger vers l'URL associée
     */
    public function markAsReadAndRedirect($id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        // Vérifier si la notification concerne une facture
        if (isset($notification->data['facture_id'])) {
            $facture = Facture::find($notification->data['facture_id']);
            
            // Si la facture n'existe plus (supprimée)
            if (!$facture) {
                return redirect()->route('notifications.index')
                    ->with('error', 'Ce bon de paiement a été supprimé et n\'existe plus.');
            }
        }

        // Récupérer l'URL de la notification ou rediriger vers le dashboard
        $url = $notification->data['url'] ?? route('dashboard');

        return redirect($url);
    }

    public function markAllAsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();

        return redirect()->back()->with('success', 'Toutes les notifications ont été marquées comme lues');
    }
}
