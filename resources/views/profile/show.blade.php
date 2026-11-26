@extends('layouts.app')

@section('title', 'Mon Profil')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0 animate-in">
        <i class="bi bi-person-circle me-2"></i>Mon Profil
    </h2>
    <a href="{{ route('profile.edit') }}" class="btn btn-primary animate-in stagger-1" onclick="playClick()">
        <i class="bi bi-pencil me-1"></i> Modifier
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card animate-in stagger-1">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Informations personnelles</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4"><strong>Nom complet:</strong></div>
                    <div class="col-md-8">{{ $user->name }}</div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4"><strong>Email:</strong></div>
                    <div class="col-md-8">{{ $user->email }}</div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4"><strong>Email professionnel:</strong></div>
                    <div class="col-md-8">
                        @if($user->email_pro)
                            {{ $user->email_pro }}
                            <small class="text-muted d-block">Les notifications de validation seront envoyées à cette adresse</small>
                        @else
                            <span class="text-muted">Non renseigné</span>
                            <small class="text-muted d-block">Les notifications seront envoyées à votre email principal</small>
                        @endif
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4"><strong>Email utilisé pour les notifications:</strong></div>
                    <div class="col-md-8">
                        <span class="badge bg-info">{{ $user->getEmailForValidation() }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card animate-in stagger-2">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-shield-check me-2"></i>Informations</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Rôle :</strong><br>
                    <span class="badge bg-primary">{{ ucfirst($user->role) }}</span>
                </div>
                <div class="mb-3">
                    <strong>Membre depuis :</strong><br>
                    <small class="text-muted">{{ $user->created_at->format('d/m/Y') }}</small>
                </div>
                <div class="mb-3">
                    <strong>Dernière mise à jour :</strong><br>
                    <small class="text-muted">{{ $user->updated_at->format('d/m/Y à H:i') }}</small>
                </div>
                <hr>
                <div class="d-grid">
                    <a href="{{ route('profile.edit') }}" class="btn btn-primary" onclick="playClick()">
                        <i class="bi bi-pencil me-1"></i> Modifier mon profil
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
