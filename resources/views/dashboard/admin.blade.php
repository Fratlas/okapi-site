@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1 animate-in"><i class="bi bi-speedometer2 me-2"></i>Tableau de bord</h2>
        <p class="text-muted mb-0 animate-in stagger-1">Vue d'ensemble de l'activité du système</p>
    </div>
    <div class="animate-in stagger-2">
        <span class="badge bg-primary fs-6 px-3 py-2">
            <i class="bi bi-calendar3 me-2"></i>{{ now()->format('d M Y') }}
        </span>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4 g-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card animate-in stagger-1">
            <div class="stat-icon green">
                <i class="bi bi-file-earmark-text"></i>
            </div>
            <div class="stat-value counter" data-target="{{ $totalFactures }}">0</div>
            <div class="stat-label">Total Bons de Paiement</div>
            <div class="mt-3">
                <div class="progress" style="height: 4px; background: rgba(255,255,255,0.1);">
                    <div class="progress-bar bg-success" style="width: 100%;"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card animate-in stagger-2">
            <div class="stat-icon orange">
                <i class="bi bi-hourglass-split"></i>
            </div>
            <div class="stat-value counter" data-target="{{ $facturesEnAttente }}">0</div>
            <div class="stat-label">En Attente de Validation</div>
            <div class="mt-3">
                @php $pctAttente = $totalFactures > 0 ? ($facturesEnAttente / $totalFactures) * 100 : 0; @endphp
                <div class="progress" style="height: 4px; background: rgba(255,255,255,0.1);">
                    <div class="progress-bar" style="width: {{ $pctAttente }}%; background: linear-gradient(90deg, #f39c12, #e67e22);"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card animate-in stagger-3">
            <div class="stat-icon blue">
                <i class="bi bi-check-circle"></i>
            </div>
            <div class="stat-value counter" data-target="{{ $facturesValidees }}">0</div>
            <div class="stat-label">Validées ce mois</div>
            <div class="mt-3">
                @php $pctValidees = $totalFactures > 0 ? ($facturesValidees / $totalFactures) * 100 : 0; @endphp
                <div class="progress" style="height: 4px; background: rgba(255,255,255,0.1);">
                    <div class="progress-bar" style="width: {{ $pctValidees }}%; background: linear-gradient(90deg, #27ae60, #229954);"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="stat-card animate-in stagger-4">
            <div class="stat-icon red">
                <i class="bi bi-x-circle"></i>
            </div>
            <div class="stat-value counter" data-target="{{ $facturesRejetees }}">0</div>
            <div class="stat-label">Rejetées</div>
            <div class="mt-3">
                @php $pctRejetees = $totalFactures > 0 ? ($facturesRejetees / $totalFactures) * 100 : 0; @endphp
                <div class="progress" style="height: 4px; background: rgba(255,255,255,0.1);">
                    <div class="progress-bar" style="width: {{ $pctRejetees }}%; background: linear-gradient(90deg, #e74c3c, #c0392b);"></div>
                </div>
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
                        <p class="text-muted mb-2"><i class="bi bi-currency-dollar me-2"></i>Montant Total Validé (USD)</p>
                        <h2 class="mb-0 text-success amount-animate">{{ \App\Models\Facture::formatMontant($montantTotalValideesUSD ?? 0, 'USD') }}</h2>
                    </div>
                    <div class="stat-icon gold" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="badge bg-success"><i class="bi bi-arrow-up me-1"></i>USD</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card animate-in stagger-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2"><i class="bi bi-currency-exchange me-2"></i>Montant Total Validé (CDF)</p>
                        <h2 class="mb-0 text-warning amount-animate">{{ \App\Models\Facture::formatMontant($montantTotalValideesCDF ?? 0, 'CDF') }}</h2>
                    </div>
                    <div class="stat-icon purple" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="badge bg-warning"><i class="bi bi-arrow-up me-1"></i>CDF</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card animate-in stagger-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-2"><i class="bi bi-currency-euro me-2"></i>Montant Total Validé (EUR)</p>
                        <h2 class="mb-0 text-info amount-animate">{{ \App\Models\Facture::formatMontant($montantTotalValideesEUR ?? 0, 'EUR') }}</h2>
                    </div>
                    <div class="stat-icon blue" style="width: 80px; height: 80px; font-size: 2rem;">
                        <i class="bi bi-currency-euro"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="badge bg-info"><i class="bi bi-arrow-up me-1"></i>EUR</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row mb-4 g-4">
    <div class="col-lg-8">
        <div class="card animate-in stagger-5">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Évolution des Bons de Paiement</h5>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-primary active" onclick="updateChart('week')">7j</button>
                    <button class="btn btn-outline-primary" onclick="updateChart('month')">30j</button>
                </div>
            </div>
            <div class="card-body">
                <div style="position: relative; height: 300px;">
                    <canvas id="evolutionChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card animate-in stagger-6">
            <div class="card-header text-center">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>Répartition par Statut</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div style="position: relative; height: 250px; width: 100%;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Table -->
<div class="card animate-in stagger-6">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Bons de Paiement Récents</h5>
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
                        <th>Émetteur</th>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Validateur</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($facturesRecentes as $index => $facture)
                        <tr class="animate-in" style="animation-delay: {{ 0.1 * $index }}s;">
                            <td><strong>{{ $facture->numero }}</strong></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-sm me-2" style="width: 35px; height: 35px; background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark)); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                                        {{ substr($facture->emetteur->name, 0, 1) }}
                                    </div>
                                    {{ $facture->emetteur->name }}
                                </div>
                            </td>
                            <td>{{ $facture->date_depense->format('d/m/Y') }}</td>
                            <td><strong>{{ \App\Models\Facture::formatMontant($facture->montant, $facture->devise ?? 'USD') }}</strong></td>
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
                            <td>{{ $facture->validateur->name ?? '-' }}</td>
                            <td>
                                <a href="{{ route('factures.show', $facture) }}" class="btn btn-sm btn-primary" onclick="playClick()">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="bi bi-inbox fs-1 text-muted"></i>
                                <p class="text-muted mt-2">Aucun bon de paiement</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Journalisation récente --}}
<div class="card animate-in stagger-6 mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-journal-text me-2"></i>Journalisation récente</h5>
        <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-sm btn-outline-light" onclick="playClick()">
            Voir tout <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($logsRecents ?? []) as $log)
                    <tr>
                        <td><small>{{ $log->created_at->format('d/m H:i') }}</small></td>
                        <td>{{ $log->user->name ?? '-' }}</td>
                        <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                        <td><small>{{ Str::limit($log->description, 40) }}</small></td>
                        <td><small class="text-muted">{{ $log->ip_address ?? '-' }}</small></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">Aucune activité récente</td>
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

// Charts
let evolutionChart, statusChart;

function initCharts() {
    // Evolution Chart
    const ctxEvolution = document.getElementById('evolutionChart').getContext('2d');
    const gradient = ctxEvolution.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(56, 162, 56, 0.3)');
    gradient.addColorStop(1, 'rgba(56, 162, 56, 0)');
    
    evolutionChart = new Chart(ctxEvolution, {
        type: 'line',
        data: {
            labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
            datasets: [{
                label: 'Soumis',
                data: [{{ rand(2,8) }}, {{ rand(3,10) }}, {{ rand(2,7) }}, {{ rand(4,12) }}, {{ rand(3,9) }}, {{ rand(1,5) }}, {{ rand(2,6) }}],
                borderColor: '#f39c12',
                backgroundColor: 'rgba(243, 156, 18, 0.1)',
                tension: 0.4,
                fill: true
            }, {
                label: 'Validés',
                data: [{{ rand(1,6) }}, {{ rand(2,8) }}, {{ rand(1,5) }}, {{ rand(3,10) }}, {{ rand(2,7) }}, {{ rand(1,4) }}, {{ rand(1,5) }}],
                borderColor: '#38a238',
                backgroundColor: gradient,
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
    
    // Status Chart
    const ctxStatus = document.getElementById('statusChart').getContext('2d');
    statusChart = new Chart(ctxStatus, {
        type: 'doughnut',
        data: {
            labels: ['Validées', 'En attente', 'Rejetées', 'Brouillons'],
            datasets: [{
                data: [{{ $facturesValidees }}, {{ $facturesEnAttente }}, {{ $facturesRejetees }}, {{ $totalFactures - $facturesValidees - $facturesEnAttente - $facturesRejetees }}],
                backgroundColor: [
                    'rgba(39, 174, 96, 0.8)',
                    'rgba(243, 156, 18, 0.8)',
                    'rgba(231, 76, 60, 0.8)',
                    'rgba(108, 117, 125, 0.8)'
                ],
                borderColor: [
                    '#27ae60',
                    '#f39c12',
                    '#e74c3c',
                    '#6c757d'
                ],
                borderWidth: 2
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
                        padding: 15,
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

function updateChart(period) {
    // Update chart data based on period
    const labels = period === 'week' 
        ? ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim']
        : Array.from({length: 30}, (_, i) => i + 1);
    
    evolutionChart.data.labels = labels;
    evolutionChart.update('active');
    playClick();
}

document.addEventListener('DOMContentLoaded', function() {
    animateCounters();
    initCharts();
});
</script>
@endpush
