@extends('layouts.app')

@section('title', 'Validation des Bons de Paiement')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1 animate-in"><i class="bi bi-check-circle me-2"></i>Validation des Bons de Paiement</h2>
        <p class="text-muted mb-0 animate-in stagger-1">Examinez et traitez les demandes en attente</p>
    </div>
    @if($facturesEnAttente->count() > 0)
    <div class="animate-in stagger-2">
        <span class="badge bg-warning fs-6 px-3 py-2">
            <i class="bi bi-hourglass-split me-2"></i>{{ $facturesEnAttente->count() }} en attente
        </span>
    </div>
    @endif
</div>

<!-- Factures en attente -->
<div class="card mb-4 animate-in stagger-2">
    <div class="card-header" style="background: linear-gradient(135deg, #f39c12, #e67e22) !important;">
        <h5 class="mb-0 text-white"><i class="bi bi-hourglass-split me-2"></i>Bons en Attente de Validation</h5>
    </div>
    <div class="card-body p-4">
        @forelse($facturesEnAttente as $index => $facture)
            <div class="validation-card mb-3 animate-in" style="animation-delay: {{ 0.1 * $index }}s;">
                <div class="row align-items-center">
                    <div class="col-lg-2 col-md-6 mb-2 mb-lg-0">
                        <div class="d-flex align-items-center">
                            <div class="avatar-wrapper me-3">
                                {{ substr($facture->emetteur->name, 0, 1) }}
                            </div>
                            <div>
                                <strong class="text-white">#{{ $facture->numero }}</strong><br>
                                <small class="text-muted">{{ $facture->date_depense->format('d/m/Y') }}</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-6 mb-2 mb-lg-0">
                        <small class="text-muted">Émetteur</small><br>
                        <span class="text-white">{{ $facture->emetteur->name }}</span>
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2 mb-lg-0">
                        <small class="text-muted">Montant</small><br>
                        <strong class="text-success fs-5">
                            {{ \App\Models\Facture::formatMontant($facture->montant, $facture->devise ?? 'USD') }}
                        </strong>
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2 mb-lg-0">
                        <small class="text-muted">Catégorie</small><br>
                        <span class="badge bg-secondary">{{ $facture->categorie }}</span>
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2 mb-lg-0">
                        <small class="text-muted">Soumis</small><br>
                        <span class="text-info fw-bold" style="color: #17a2b8 !important;">{{ $facture->updated_at->diffForHumans() }}</span>
                    </div>
                    <div class="col-lg-2 text-lg-end">
                        <a href="{{ route('factures.show', $facture) }}" class="btn btn-success" onclick="playClick()">
                            <i class="bi bi-check2-square me-1"></i>Traiter
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-5">
                <div class="text-success">
                    <i class="bi bi-check-circle fs-1"></i>
                    <p class="mt-3 mb-0 text-white">Tout est à jour !</p>
                    <small class="text-muted">Aucun bon de paiement en attente de validation</small>
                </div>
            </div>
        @endforelse
    </div>
</div>

<!-- Historique -->
<div class="card animate-in stagger-3">
    <div class="card-header" style="background: linear-gradient(135deg, #2c3e50, #34495e) !important;">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 text-white"><i class="bi bi-clock-history me-2"></i>Historique des Validations</h5>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('validation.index', ['filtre' => '']) }}" 
                   class="btn btn-sm {{ !request('filtre') ? 'btn-light text-dark' : 'btn-outline-light' }}" onclick="playClick()">
                    <i class="bi bi-list-ul me-1"></i>Tous
                </a>
                <a href="{{ route('validation.index', ['filtre' => 'validée']) }}" 
                   class="btn btn-sm {{ request('filtre') == 'validée' ? 'btn-success' : 'btn-outline-success' }}" onclick="playClick()">
                    <i class="bi bi-check-circle me-1"></i>Validées
                </a>
                <a href="{{ route('validation.index', ['filtre' => 'rejetée']) }}" 
                   class="btn btn-sm {{ request('filtre') == 'rejetée' ? 'btn-danger' : 'btn-outline-danger' }}" onclick="playClick()">
                    <i class="bi bi-x-circle me-1"></i>Rejetées
                </a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Numéro</th>
                        <th>Émetteur</th>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Date Validation</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($facturesValidees as $index => $facture)
                        <tr class="animate-in" style="animation-delay: {{ 0.05 * $index }}s;">
                            <td><strong>{{ $facture->numero }}</strong></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm me-2">
                                        {{ substr($facture->emetteur->name, 0, 1) }}
                                    </div>
                                    {{ $facture->emetteur->name }}
                                </div>
                            </td>
                            <td>{{ $facture->date_depense->format('d/m/Y') }}</td>
                            <td>
                                <strong>{{ \App\Models\Facture::formatMontant($facture->montant, $facture->devise ?? 'USD') }}</strong>
                            </td>
                            <td>
                                @if($facture->statut === 'validée')
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Validée</span>
                                @else
                                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Rejetée</span>
                                @endif
                            </td>
                            <td>
                                <small>{{ $facture->date_validation ? $facture->date_validation->format('d/m/Y H:i') : '-' }}</small>
                            </td>
                            <td>
                                <a href="{{ route('factures.show', $facture) }}" class="btn btn-sm btn-primary" onclick="playClick()">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="bi bi-inbox text-muted fs-4"></i>
                                <p class="text-muted mt-2 mb-0">Aucun bon de paiement dans l'historique</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .validation-card {
        background: rgba(255, 255, 255, 0.02);
        border: 1px solid var(--border-color);
        border-left: 4px solid #f39c12;
        border-radius: 12px;
        padding: 1.25rem;
        transition: all 0.3s ease;
    }
    
    .validation-card:hover {
        background: rgba(243, 156, 18, 0.05);
        border-left-color: #e67e22;
        transform: translateX(5px);
    }
    
    .avatar-wrapper {
        width: 45px;
        height: 45px;
        background: linear-gradient(135deg, #f39c12, #e67e22);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 1.1rem;
    }
    
    .avatar-sm {
        width: 32px;
        height: 32px;
        background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark));
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 0.85rem;
    }
</style>
@endsection
