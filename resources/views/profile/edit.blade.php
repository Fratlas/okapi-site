@extends('layouts.app')

@section('title', 'Mon Profil')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0 animate-in">
        <i class="bi bi-person-circle me-2"></i>Mon Profil
    </h2>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card animate-in stagger-1">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Informations personnelles</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label">Nom complet <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email_pro" class="form-label">Email professionnel</label>
                        <input type="email" class="form-control @error('email_pro') is-invalid @enderror" id="email_pro" name="email_pro" value="{{ old('email_pro', $user->email_pro) }}" placeholder="email@entreprise.com">
                        <small class="form-text text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Si renseigné, les notifications de validation seront envoyées à cette adresse.
                        </small>
                        @error('email_pro')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Nouveau mot de passe</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Laisser vide pour ne pas changer">
                        <small class="form-text text-muted">Minimum 8 caractères</small>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirmer le mot de passe</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Confirmer le nouveau mot de passe">
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('profile.show') }}" class="btn btn-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Retour
                        </a>
                        <button type="submit" class="btn btn-primary" onclick="playClick()">
                            <i class="bi bi-save me-1"></i> Enregistrer les modifications
                        </button>
                    </div>
                </form>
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
                    <strong>Email utilisé pour les notifications :</strong><br>
                    <small class="text-muted">{{ $user->getEmailForValidation() }}</small>
                </div>
                <div class="mb-3">
                    <strong>Membre depuis :</strong><br>
                    <small class="text-muted">{{ $user->created_at->format('d/m/Y') }}</small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
