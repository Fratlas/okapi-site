@extends('layouts.app')

@section('title', 'Taux par période')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-calendar-range"></i> Taux par période</h2>
</div>

<div class="card mb-4">
    <div class="card-body">
        <p class="text-muted mb-1">
            <i class="bi bi-info-circle me-1"></i>
            Définissez les <strong>taux par période</strong> (1 unité = X CDF). Lors de la création d'un bon, le taux sera
            prérempli selon la <strong>date de dépense</strong> avec la hiérarchie : date spécifique > période personnalisée > semaine > mois > trimestre > année > global.
        </p>
        <p class="text-muted mb-0">
            Laissez une cellule vide pour ne pas définir de taux pour cette période (le niveau inférieur s'appliquera).
        </p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-calendar3 me-2"></i> Sélection de la période
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.exchange-rate-periods.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Type de période</label>
                <select name="period_type" class="form-select" onchange="this.form.submit()">
                    @foreach($periodTypes as $type => $label)
                        <option value="{{ $type }}" {{ $periodType == $type ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if($periodType !== 'custom')
            <div class="col-md-3">
                <label class="form-label">Année</label>
                <select name="annee" class="form-select">
                    @for($y = now()->year + 1; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" {{ (int)($annee ?? now()->year) === (int)$y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Charger
                </button>
            </div>
            @endif
        </form>
    </div>
</div>

@if($periodType === 'custom')
    <!-- Vue pour les périodes personnalisées -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-plus-circle me-2"></i> Périodes personnalisées</span>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomPeriodModal">
                <i class="bi bi-plus"></i> Ajouter une période
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Période</th>
                            <th class="text-center">Devises</th>
                            <th class="text-end">Taux</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customPeriods ?? [] as $periodValue => $periodRows)
                            @php
                                $firstRow = $periodRows->first();
                                $collapseId = 'custom-period-' . md5($periodValue);
                            @endphp

                            <tr class="table-active align-middle text-dark">
                                <td>
                                    <button class="btn btn-sm btn-link text-dark text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="false" aria-controls="{{ $collapseId }}">
                                        <i class="bi bi-chevron-down me-1"></i>
                                        {{ $firstRow->nom_periode }}
                                    </button>
                                    <div class="text-muted small">{{ \Carbon\Carbon::parse($firstRow->date_debut)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($firstRow->date_fin)->format('d/m/Y') }}</div>
                                </td>
                                <td class="text-center text-dark">{{ $periodRows->count() }} devises</td>
                                <td class="text-end text-dark">&nbsp;</td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}" aria-expanded="false" aria-controls="{{ $collapseId }}">
                                        Afficher / Masquer
                                    </button>
                                </td>
                            </tr>
                            <tr class="collapse" id="{{ $collapseId }}">
                                <td colspan="4" class="p-0 border-0 text-dark" style="color: #000;">
                                    <form method="POST" action="{{ route('admin.exchange-rate-periods.update') }}">
                                        @csrf
                                        <input type="hidden" name="period_value" value="{{ $periodValue }}">
                                        <div class="p-3 bg-white border-bottom">
                                            <div class="row g-3 mb-3">
                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Nom de la période</label>
                                                    <input type="text" name="nom_periode" class="form-control" value="{{ old('nom_periode', $firstRow->nom_periode) }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Date début</label>
                                                    <input type="date" name="date_debut" class="form-control" value="{{ old('date_debut', $firstRow->date_debut) }}" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="form-label fw-bold">Date fin</label>
                                                    <input type="date" name="date_fin" class="form-control" value="{{ old('date_fin', $firstRow->date_fin) }}" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table mb-0 table-borderless text-dark" style="color: #000;">
                                                <thead>
                                                    <tr class="bg-light text-dark" style="color: #000;">
                                                        <th class="text-dark">Devise</th>
                                                        <th class="text-end text-dark">Taux (1 = X CDF)</th>
                                                        <th class="text-center text-dark">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($periodRows as $period)
                                                        <tr>
                                                            <td><span class="badge bg-secondary">{{ $period->currency }}</span></td>
                                                            <td class="text-end">
                                                                <input type="number"
                                                                       name="rates[{{ $period->currency }}]"
                                                                       step="0.01"
                                                                       min="0"
                                                                       class="form-control text-end"
                                                                       value="{{ old('rates.' . $period->currency, $period->rate_to_cdf) }}">
                                                            </td>
                                                            <td class="text-center">
                                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteCustomRate('{{ route('admin.exchange-rate-periods.destroy', $period) }}')">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="d-flex justify-content-end p-3 border-top bg-light">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="bi bi-save"></i> Enregistrer la période
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Aucune période personnalisée définie.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal pour ajouter une période personnalisée -->
    <div class="modal fade" id="addCustomPeriodModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter une période personnalisée</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('admin.exchange-rate-periods.store') }}">
                    @csrf
                    <input type="hidden" name="period_type" value="custom">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nom de la période *</label>
                            <input type="text" name="nom_periode" class="form-control" required placeholder="Ex: Période spéciale mars 2026">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <label class="form-label">Date début *</label>
                                <input type="date" name="date_debut" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date fin *</label>
                                <input type="date" name="date_fin" class="form-control" required>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-12">
                                <p class="mb-2"><strong>Taux par devise *</strong></p>
                            </div>
                            @foreach($currencies as $cur)
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">{{ $cur }} *</label>
                                    <input type="number"
                                           name="rates[{{ $cur }}]"
                                           step="0.01"
                                           min="0"
                                           class="form-control"
                                           required
                                           placeholder="Taux pour {{ $cur }}"
                                           value="{{ old('rates.' . $cur) }}">
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Créer la période</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@else
    <!-- Vue existante pour les autres types de périodes -->
    <div class="card">
        <div class="card-header">Taux {{ $periodTypes[$periodType] ?? $periodType }} (base CDF)</div>
        <div class="card-body p-0">
            <form method="POST" action="{{ route('admin.exchange-rate-periods.store') }}">
                @csrf
                <input type="hidden" name="annee" value="{{ $annee }}">
                <input type="hidden" name="period_type" value="{{ $periodType }}">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Période</th>
                                @foreach($currencies as $c)
                                    <th class="text-end" style="min-width: 120px;">1 {{ $c }} = X CDF</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($periods as $period)
                                <tr>
                                    <td class="fw-medium">{{ $periodLabels[$period] ?? $period }}</td>
                                    @foreach($currencies as $c)
                                        <td class="text-end">
                                            <input type="number"
                                                   name="rates[{{ $period }}][{{ $c }}]"
                                                   step="0.0001"
                                                   min="0"
                                                   class="form-control text-end"
                                                   placeholder="—"
                                                   value="{{ old("rates.$period.$c", $ratesByPeriod[$period][$c] ?? '') }}">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save"></i> Enregistrer les taux {{ $periodTypes[$periodType] ?? $periodType }} {{ $annee }}
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
<script>
function deleteCustomRate(url) {
    if (!confirm('Supprimer ce taux ?')) {
        return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    const token = document.createElement('input');
    token.type = 'hidden';
    token.name = '_token';
    token.value = '{{ csrf_token() }}';
    form.appendChild(token);
    const method = document.createElement('input');
    method.type = 'hidden';
    method.name = '_method';
    method.value = 'DELETE';
    form.appendChild(method);
    document.body.appendChild(form);
    form.submit();
}
</script>
@endpush
@endsection
