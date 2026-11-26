@extends('layouts.app')

@section('title', 'Résultat de la Validation')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card animate-in">
                <div class="card-header {{ $success ? 'bg-success' : 'bg-danger' }} text-white text-center">
                    <h3 class="mb-0">
                        @if($success)
                            <i class="bi bi-check-circle-fill me-2"></i>{{ $action === 'approve' ? 'Validation réussie' : 'Rejet effectué' }}
                        @else
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>Erreur
                        @endif
                    </h3>
                </div>
                <div class="card-body text-center py-5">
                    @if($success)
                        <div class="mb-4">
                            <i class="bi bi-{{ $action === 'approve' ? 'check-circle' : 'x-circle' }}-fill text-{{ $action === 'approve' ? 'success' : 'danger' }}" style="font-size: 4rem;"></i>
                        </div>
                        <h4 class="mb-3">{{ $message }}</h4>
                        <div class="alert alert-info">
                            <strong>Bon de Paiement #{{ $facture->numero }}</strong><br>
                            <small>Émetteur : {{ $facture->emetteur->name }}</small>
                        </div>
                    @else
                        <div class="mb-4">
                            <i class="bi bi-exclamation-triangle-fill text-warning" style="font-size: 4rem;"></i>
                        </div>
                        <h4 class="mb-3">{{ $message }}</h4>
                    @endif

                    <div class="mt-4">
                        <a href="{{ route('factures.show', $facture) }}" class="btn btn-primary me-2" onclick="playClick()">
                            <i class="bi bi-file-text me-1"></i> Voir le bon de paiement
                        </a>
                        <a href="{{ route('dashboard') }}" class="btn btn-secondary" onclick="playClick()">
                            <i class="bi bi-speedometer2 me-1"></i> Retour au dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
