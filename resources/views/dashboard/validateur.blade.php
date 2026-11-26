@extends('layouts.app')

@section('title', 'Dashboard - Validateur')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1 animate-in">
            <i class="bi bi-shield-check me-2"></i>Espace Validateur
        </h2>
        <p class="text-muted mb-0 animate-in stagger-1">Gérez les validations des bons de paiement</p>
    </div>
    @if($facturesEnAttente > 0)
    <div class="animate-in stagger-2">
        <a href="{{ route('validation.index') }}" class="btn btn-warning btn-lg" onclick="playClick()">
            <i class="bi bi-hourglass-split me-2"></i>{{ $facturesEnAttente }} en attente
        </a>
    </div>
    @endif
</div>

<!-- Stats Cards -->
<div class="row mb-4 g-4">
    <div class="col-xl-4 col-md-6">
        <div class="stat-card animate-in stagger-1" style="border-left: 4px solid #f39c12;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label mb-2">En Attente de Validation</div>
                    <div class="stat-value counter" data-target="{{ $facturesEnAttente }}">0</div>
                </div>
                <div class="stat-icon orange">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
            <div class="mt-3">
                <a href="{{ route('validation.index') }}" class="btn btn-sm btn-outline-primary" onclick="playClick()">
                    <i class="bi bi-arrow-right me-1"></i>Voir les demandes
                </a>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="stat-card animate-in stagger-2" style="border-left: 4px solid #27ae60;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label mb-2">Validées par vous</div>
                    <div class="stat-value counter" data-target="{{ $facturesValidees }}">0</div>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>
            <div class="mt-3">
                <span class="text-success"><i class="bi bi-check2-all me-1"></i>Approuvées</span>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-md-6">
        <div class="stat-card animate-in stagger-3" style="border-left: 4px solid #e74c3c;">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="stat-label mb-2">Rejetées par vous</div>
                    <div class="stat-value counter" data-target="{{ $facturesRejetees }}">0</div>
                </div>
                <div class="stat-icon red">
                    <i class="bi bi-x-circle"></i>
                </div>
            </div>
            <div class="mt-3">
                <span class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Refusées</span>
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
                        <p class="text-muted mb-2"><i class="bi bi-currency-dollar me-2"></i>Total Validé (USD)</p>
                        <h2 class="mb-0 text-success">{{ \App\Models\Facture::formatMontant($montantTotalValideesUSD ?? 0, 'USD') }}</h2>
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
                        <p class="text-muted mb-2"><i class="bi bi-currency-exchange me-2"></i>Total Validé (CDF)</p>
                        <h2 class="mb-0 text-warning">{{ \App\Models\Facture::formatMontant($montantTotalValideesCDF ?? 0, 'CDF') }}</h2>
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
                        <p class="text-muted mb-2"><i class="bi bi-currency-euro me-2"></i>Total Validé (EUR)</p>
                        <h2 class="mb-0 text-info">{{ \App\Models\Facture::formatMontant($montantTotalValideesEUR ?? 0, 'EUR') }}</h2>
                    </div>
                    <div class="stat-icon blue" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-currency-euro"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Performance Chart -->
<div class="row mb-4 g-4">
    <div class="col-lg-8">
        <div class="card animate-in stagger-5">
            <div class="card-header text-center">
                <h5 class="mb-0"><i class="bi bi-activity me-2"></i>Votre Activité de Validation</h5>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 250px;">
                    <canvas id="activityChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card animate-in stagger-6">
            <div class="card-header text-center">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Taux de Validation</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center flex-column">
                <div style="position: relative; height: 180px; width: 100%;">
                    <canvas id="rateChart"></canvas>
                </div>
                <div class="mt-3 text-center">
                    @php
                        $total = $facturesValidees + $facturesRejetees;
                        $tauxValidation = $total > 0 ? round(($facturesValidees / $total) * 100) : 0;
                    @endphp
                    <h3 class="text-success mb-0">{{ $tauxValidation }}%</h3>
                    <small class="text-muted">Taux d'approbation</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pending Table -->
<div class="card animate-in stagger-6">
    <div class="card-header d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #f39c12, #e67e22) !important;">
        <h5 class="mb-0 text-white"><i class="bi bi-hourglass-split me-2"></i>Bons en Attente de Validation</h5>
        @if($facturesEnAttente > 0)
        <span class="badge bg-light text-dark fs-6">{{ $facturesEnAttente }} demande(s)</span>
        @endif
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
                        <th>Catégorie</th>
                        <th>Soumis le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($facturesRecentes as $index => $facture)
                        <tr class="animate-in" style="animation-delay: {{ 0.1 * $index }}s;">
                            <td><strong>{{ $facture->numero }}</strong></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm me-2" style="width: 35px; height: 35px; background: linear-gradient(135deg, #f39c12, #e67e22); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                                        {{ substr($facture->emetteur->name, 0, 1) }}
                                    </div>
                                    {{ $facture->emetteur->name }}
                                </div>
                            </td>
                            <td>{{ $facture->date_depense->format('d/m/Y') }}</td>
                            <td>
                                <strong>{{ \App\Models\Facture::formatMontant($facture->montant, $facture->devise ?? 'USD') }}</strong>
                                @php($devise = $facture->devise ?? 'USD')
                                <span class="badge bg-{{ $devise === 'USD' ? 'primary' : ($devise === 'EUR' ? 'info' : 'warning') }} ms-1">
                                    {{ \App\Models\Facture::deviseLabel($devise) }}
                                </span>
                            </td>
                            <td><span class="badge bg-secondary">{{ $facture->categorie }}</span></td>
                            <td>
                                <small class="text-info fw-bold" style="color: #17a2b8 !important;">{{ $facture->updated_at->diffForHumans() }}</small>
                            </td>
                            <td>
                                <a href="{{ route('factures.show', $facture) }}" class="btn btn-sm btn-success" onclick="playClick()">
                                    <i class="bi bi-check2-square me-1"></i>Valider
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <div class="text-success">
                                    <i class="bi bi-check-circle fs-1"></i>
                                    <p class="mt-2 mb-0">Tout est à jour !</p>
                                    <small class="text-muted">Aucun bon de paiement en attente de validation</small>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($facturesEnAttente > 5)
            <div class="text-center mt-3">
                <a href="{{ route('validation.index') }}" class="btn btn-primary" onclick="playClick()">
                    <i class="bi bi-list me-1"></i>Voir tous les {{ $facturesEnAttente }} bons à valider
                </a>
            </div>
        @endif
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
    // Activity Chart
    const ctxActivity = document.getElementById('activityChart').getContext('2d');
    const gradient = ctxActivity.createLinearGradient(0, 0, 0, 250);
    gradient.addColorStop(0, 'rgba(56, 162, 56, 0.4)');
    gradient.addColorStop(1, 'rgba(56, 162, 56, 0)');
    
    new Chart(ctxActivity, {
        type: 'line',
        data: {
            labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
            datasets: [{
                label: 'Validées',
                data: [{{ rand(1,5) }}, {{ rand(2,6) }}, {{ rand(1,4) }}, {{ rand(3,8) }}, {{ rand(2,5) }}, {{ rand(0,2) }}, {{ rand(0,1) }}],
                borderColor: '#27ae60',
                backgroundColor: gradient,
                tension: 0.4,
                fill: true
            }, {
                label: 'Rejetées',
                data: [{{ rand(0,2) }}, {{ rand(0,1) }}, {{ rand(0,2) }}, {{ rand(0,1) }}, {{ rand(0,2) }}, {{ rand(0,1) }}, {{ rand(0,1) }}],
                borderColor: '#e74c3c',
                backgroundColor: 'rgba(231, 76, 60, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: { color: 'rgba(255,255,255,0.7)' }
                }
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
    
    // Rate Chart (Gauge-like)
    const ctxRate = document.getElementById('rateChart').getContext('2d');
    new Chart(ctxRate, {
        type: 'doughnut',
        data: {
            labels: ['Validées', 'Rejetées'],
            datasets: [{
                data: [{{ $facturesValidees }}, {{ $facturesRejetees }}],
                backgroundColor: [
                    'rgba(39, 174, 96, 0.9)',
                    'rgba(231, 76, 60, 0.9)'
                ],
                borderWidth: 0,
                cutout: '75%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            animation: {
                animateRotate: true,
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
