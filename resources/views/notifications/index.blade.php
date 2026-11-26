@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1 animate-in"><i class="bi bi-bell me-2"></i>Mes Notifications</h2>
        <p class="text-muted mb-0 animate-in stagger-1">Suivez l'état de vos bons de paiement</p>
    </div>
    @if(auth()->user()->unreadNotifications->count() > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}" class="animate-in stagger-2">
            @csrf
            <button type="submit" class="btn btn-primary" onclick="playClick()">
                <i class="bi bi-check-all me-1"></i> Tout marquer comme lu
            </button>
        </form>
    @endif
</div>

<div class="card animate-in stagger-2">
    <div class="card-body p-4">
        @forelse($notifications as $index => $notification)
            @php
                // Vérifier si la facture existe encore
                $factureExists = true;
                if (isset($notification->data['facture_id'])) {
                    $factureExists = \App\Models\Facture::find($notification->data['facture_id']) !== null;
                }
            @endphp
            <div class="notification-item mb-3 animate-in {{ !$notification->read_at ? 'unread' : '' }} {{ !$factureExists ? 'deleted' : '' }}" style="animation-delay: {{ 0.05 * $index }}s;">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            @if(!$notification->read_at)
                                <span class="badge bg-primary"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i>Nouveau</span>
                            @endif
                            @if(!$factureExists)
                                <span class="badge bg-danger"><i class="bi bi-trash me-1"></i>Supprimé</span>
                            @endif
                        </div>
                        <p class="mb-1 {{ !$factureExists ? 'text-decoration-line-through text-muted' : '' }}">
                            {{ $notification->data['message'] ?? '' }}
                        </p>
                        <small class="text-muted">
                            <i class="bi bi-clock me-1"></i>{{ $notification->created_at->diffForHumans() }}
                        </small>
                    </div>
                    <div class="d-flex gap-2">
                        @if(!$notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary" onclick="playClick()">
                                    <i class="bi bi-check"></i>
                                </button>
                            </form>
                        @endif
                        @if(isset($notification->data['url']) && $factureExists)
                            <a href="{{ route('notifications.view', $notification->id) }}" class="btn btn-sm btn-primary" onclick="playClick()">
                                <i class="bi bi-arrow-right me-1"></i>Voir
                            </a>
                        @elseif(!$factureExists)
                            <span class="btn btn-sm btn-secondary disabled">
                                <i class="bi bi-x-circle me-1"></i>Indisponible
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5">
                <i class="bi bi-bell-slash fs-1 text-muted"></i>
                <p class="text-muted mt-3 mb-0">Aucune notification</p>
                <small class="text-muted">Vous serez notifié des mises à jour de vos bons de paiement</small>
            </div>
        @endforelse
    </div>
    @if($notifications->hasPages())
        <div class="card-footer">
            {{ $notifications->links() }}
        </div>
    @endif
</div>

<style>
    .notification-item {
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid var(--border-color);
        border-radius: 12px;
        padding: 1.25rem;
        transition: all 0.3s ease;
    }
    
    .notification-item:hover {
        background: rgba(255, 255, 255, 0.05);
        transform: translateX(5px);
    }
    
    .notification-item.unread {
        border-left: 3px solid var(--okapi-green);
        background: rgba(56, 162, 56, 0.05);
    }
    
    .notification-item.deleted {
        opacity: 0.7;
        border-left: 3px solid #e74c3c;
        background: rgba(231, 76, 60, 0.05);
    }
</style>
@endsection
