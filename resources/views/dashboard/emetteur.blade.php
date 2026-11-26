@extends('layouts.app')

@section('title', 'Dashboard - Émetteur')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1 animate-in">
            <i class="bi bi-speedometer2 me-2"></i>Bonjour, {{ auth()->user()->name }} 👋
        </h2>
        <p class="text-muted mb-0 animate-in stagger-1">Gérez vos bons de paiement facilement</p>
    </div>
    <div class="animate-in stagger-2">
        <a href="{{ route('factures.create') }}" class="btn btn-primary btn-lg" onclick="playClick()">
            <i class="bi bi-plus-circle me-2"></i>Nouveau Bon
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4 g-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card animate-in stagger-1">
            <div class="stat-icon orange">
                <i class="bi bi-send"></i>
            </div>
            <div class="stat-value counter" data-target="{{ $totalSoumises }}">0</div>
            <div class="stat-label">Soumises en attente</div>
            <div class="mt-3">
                <small class="text-warning"><i class="bi bi-hourglass-split me-1"></i>En cours de validation</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card animate-in stagger-2">
            <div class="stat-icon green">
                <i class="bi bi-check-circle"></i>
            </div>
            <div class="stat-value counter" data-target="{{ $totalValidees }}">0</div>
            <div class="stat-label">Validées</div>
            <div class="mt-3">
                <small class="text-success"><i class="bi bi-graph-up me-1"></i>Approuvées</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card animate-in stagger-3">
            <div class="stat-icon red">
                <i class="bi bi-x-circle"></i>
            </div>
            <div class="stat-value counter" data-target="{{ $totalRejetees }}">0</div>
            <div class="stat-label">Rejetées</div>
            <div class="mt-3">
                <small class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i>À corriger</small>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card animate-in stagger-4">
            <div class="stat-icon blue">
                <i class="bi bi-file-earmark"></i>
            </div>
            <div class="stat-value counter" data-target="{{ $totalBrouillons }}">0</div>
            <div class="stat-label">Brouillons</div>
            <div class="mt-3">
                <small class="text-info"><i class="bi bi-pencil me-1"></i>À finaliser</small>
            </div>
        </div>
    </div>
</div>

<!-- Amount Cards -->
<div class="row mb-4 g-4">
    <div class="col-md-4">
        <div class="card animate-in stagger-3">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2"><i class="bi bi-currency-dollar me-2"></i>Vos Montants Validés (USD)</p>
                        <h2 class="mb-0 text-success amount-animate">{{ \App\Models\Facture::formatMontant($montantTotalValideesUSD ?? 0, 'USD') }}</h2>
                    </div>
                    <div class="stat-icon gold" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card animate-in stagger-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2"><i class="bi bi-currency-exchange me-2"></i>Vos Montants Validés (CDF)</p>
                        <h2 class="mb-0 text-warning amount-animate">{{ \App\Models\Facture::formatMontant($montantTotalValideesCDF ?? 0, 'CDF') }}</h2>
                    </div>
                    <div class="stat-icon purple" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card animate-in stagger-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2"><i class="bi bi-currency-euro me-2"></i>Vos Montants Validés (EUR)</p>
                        <h2 class="mb-0 text-info amount-animate">{{ \App\Models\Facture::formatMontant($montantTotalValideesEUR ?? 0, 'EUR') }}</h2>
                    </div>
                    <div class="stat-icon blue" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-currency-euro"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row mb-4 g-4">
    <div class="col-lg-8">
        <div class="card animate-in stagger-5">
            <div class="card-header text-center">
                <h5 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Vos Dépenses par Catégorie</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="250"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card animate-in stagger-6">
            <div class="card-header text-center">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Statut de vos Bons</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="statusChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Table -->
<div class="card animate-in stagger-6">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Vos Bons de Paiement Récents</h5>
        <a href="{{ route('factures.index') }}" class="btn btn-sm btn-primary" onclick="playClick()">
            <i class="bi bi-list me-1"></i>Voir tout
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Numéro</th>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Catégorie</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($facturesRecentes as $index => $facture)
                        <tr class="animate-in" style="animation-delay: {{ 0.1 * $index }}s;">
                            <td><strong>{{ $facture->numero }}</strong></td>
                            <td>{{ $facture->date_depense->format('d/m/Y') }}</td>
                            <td><strong>{{ \App\Models\Facture::formatMontant($facture->montant, $facture->devise ?? 'USD') }}</strong></td>
                            <td><span class="badge bg-secondary">{{ $facture->categorie }}</span></td>
                            <td>
                                @if($facture->statut === 'validée')
                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Validée</span>
                                @elseif($facture->statut === 'rejetée')
                                    <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Rejetée</span>
                                @elseif($facture->statut === 'soumise')
                                    <span class="badge bg-warning"><i class="bi bi-hourglass-split me-1"></i>Soumise</span>
                                @else
                                    <span class="badge bg-secondary"><i class="bi bi-file-earmark me-1"></i>Brouillon</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('factures.show', $facture) }}" class="btn btn-sm btn-primary" onclick="playClick()">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @if($facture->statut === 'brouillon')
                                    <a href="{{ route('factures.edit', $facture) }}" class="btn btn-sm btn-warning" onclick="playClick()">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-inbox fs-1 text-muted"></i>
                                <p class="text-muted mt-2">Aucun bon de paiement</p>
                                <a href="{{ route('factures.create') }}" class="btn btn-primary" onclick="playClick()">
                                    <i class="bi bi-plus-circle me-1"></i>Créer votre premier bon
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Counter animation
function animateCounters() {
    const counters = document.querySelectorAll('.counter');
    counters.forEach(counter => {
        const target = parseInt(counter.getAttribute('data-target'));
        const duration = 2000;
        const step = target / (duration / 16);
        let current = 0;
        
        const updateCounter = () => {
            current += step;
            if (current < target) {
                counter.textContent = Math.floor(current);
                requestAnimationFrame(updateCounter);
            } else {
                counter.textContent = target;
            }
        };
        updateCounter();
    });
}

function initCharts() {
    // Category Chart
    const ctxCategory = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctxCategory, {
        type: 'bar',
        data: {
            labels: ['Fournitures', 'Services', 'Transport', 'Hébergement', 'Restauration', 'Autre'],
            datasets: [{
                label: 'Montant (USD)',
                data: [{{ rand(500, 3000) }}, {{ rand(1000, 5000) }}, {{ rand(200, 1500) }}, {{ rand(800, 2500) }}, {{ rand(300, 1200) }}, {{ rand(100, 800) }}],
                backgroundColor: [
                    'rgba(56, 162, 56, 0.8)',
                    'rgba(52, 152, 219, 0.8)',
                    'rgba(243, 156, 18, 0.8)',
                    'rgba(155, 89, 182, 0.8)',
                    'rgba(231, 76, 60, 0.8)',
                    'rgba(108, 117, 125, 0.8)'
                ],
                borderColor: [
                    '#38a238',
                    '#3498db',
                    '#f39c12',
                    '#9b59b6',
                    '#e74c3c',
                    '#6c757d'
                ],
                borderWidth: 2,
                borderRadius: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: { color: 'rgba(255,255,255,0.5)' }
                },
                y: {
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: { color: 'rgba(255,255,255,0.5)' }
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeInOutQuart'
            }
        }
    });
    
    // Status Chart
    const ctxStatus = document.getElementById('statusChart').getContext('2d');
    new Chart(ctxStatus, {
        type: 'doughnut',
        data: {
            labels: ['Validées', 'Soumises', 'Rejetées', 'Brouillons'],
            datasets: [{
                data: [{{ $totalValidees }}, {{ $totalSoumises }}, {{ $totalRejetees }}, {{ $totalBrouillons }}],
                backgroundColor: [
                    'rgba(39, 174, 96, 0.8)',
                    'rgba(243, 156, 18, 0.8)',
                    'rgba(231, 76, 60, 0.8)',
                    'rgba(108, 117, 125, 0.8)'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { 
                        color: 'rgba(255,255,255,0.7)',
                        padding: 10,
                        usePointStyle: true
                    }
                }
            },
            animation: {
                animateRotate: true,
                animateScale: true,
                duration: 2000
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    animateCounters();
    initCharts();
});
</script>
@endpush
