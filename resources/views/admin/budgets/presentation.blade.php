@extends('layouts.app')

@section('title', 'Présentation du budget (vue multi-années)')

@section('content')
@php
    $exportParams = array_filter([
        'annees' => implode(', ', $annees),
        'appui_kfw' => $appuiKfw != 0 ? $appuiKfw : null,
    ]);
@endphp

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h2><i class="bi bi-table me-2"></i>Présentation du budget</h2>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.budgets.presentation.export-pdf', $exportParams) }}" target="_blank" class="btn btn-primary">
            <i class="bi bi-download me-1"></i> Télécharger PDF
        </a>
        <a href="{{ route('admin.budgets.presentation.export-csv', $exportParams) }}" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Exporter CSV
        </a>
        <a href="{{ route('admin.budgets.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Saisie des budgets
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card mb-4">
    <div class="card-header"><i class="bi bi-funnel me-2"></i>Période</div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.budgets.presentation') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Années (séparées par des virgules)</label>
                <input type="text" name="annees" class="form-control" value="{{ implode(', ', $annees) }}" placeholder="2024, 2025, 2026">
            </div>
            <div class="col-md-3">
                <label class="form-label">Appui Fonds KfW ({{ $yLast }}) en {{ $deviseAffichage }}</label>
                <input type="number" name="appui_kfw" class="form-control text-end" step="0.01" value="{{ $appuiKfw != 0 ? $appuiKfw : '' }}" placeholder="ex: -150000">
                <small class="text-muted">Montant négatif = apport (ex: -150000)</small>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Appliquer</button>
            </div>
            <div class="col-md-3">
                <label class="form-label d-none d-md-block">&nbsp;</label>
                <div class="d-flex gap-2">
                    <a href="{{ route('admin.budgets.presentation.export-pdf', $exportParams) }}" target="_blank" class="btn btn-primary flex-fill">
                        <i class="bi bi-download"></i><span class="d-none d-lg-inline ms-1">PDF</span>
                    </a>
                    <a href="{{ route('admin.budgets.presentation.export-csv', $exportParams) }}" class="btn btn-outline-success flex-fill">
                        <i class="bi bi-file-earmark-spreadsheet"></i><span class="d-none d-lg-inline ms-1">CSV</span>
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<form method="POST" action="{{ route('admin.budgets.presentation.commentaires') }}">
    @csrf
    <input type="hidden" name="annees" value="{{ implode(', ', $annees) }}">
    @if($appuiKfw != 0)
        <input type="hidden" name="appui_kfw" value="{{ $appuiKfw }}">
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>Vue budget multi-années (K {{ $deviseAffichage }})</span>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-info">Montants convertis en {{ $deviseAffichage }}</span>
                <a href="{{ route('admin.budgets.presentation.export-pdf', $exportParams) }}" target="_blank" class="btn btn-sm btn-primary">
                    <i class="bi bi-download me-1"></i>Télécharger PDF
                </a>
                <a href="{{ route('admin.budgets.presentation.export-csv', $exportParams) }}" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter CSV
                </a>
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-save me-1"></i>Enregistrer les commentaires
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover mb-0 align-middle">
                    <thead>
                        <tr class="table-light">
                            <th style="width: 80px;">Code</th>
                            <th>Description</th>
                            @foreach($annees as $a)
                                <th class="text-end" style="min-width: 90px;">{{ $a }} (K {{ $deviseAffichage }})</th>
                            @endforeach
                            <th class="text-end">Valeur</th>
                            <th class="text-end">%</th>
                            <th class="text-end">Valeur</th>
                            <th class="text-end">%</th>
                            <th style="min-width: 220px;">Commentaire</th>
                        </tr>
                        <tr class="table-warning small">
                            <th colspan="{{ 2 + count($annees) }}"></th>
                            <th colspan="2">@if(count($annees) >= 2){{ $yLast }} vs {{ $y2 }}@else—@endif</th>
                            <th colspan="2">@if(count($annees) >= 2){{ $yLast }} vs {{ $y1 }}@else—@endif</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lignes as $ligne)
                            @php
                                $rowClass = match($ligne['type']) {
                                    'total_ordinaire', 'total_extraordinaire' => 'table-primary fw-bold',
                                    'total_combine' => 'table-success fw-bold',
                                    'appui_kfw' => 'table-warning',
                                    'total_general' => 'table-danger fw-bold',
                                    default => ''
                                };
                            @endphp
                            <tr class="{{ $rowClass }}">
                                <td class="fw-medium">{{ $ligne['code'] }}</td>
                                <td>{{ $ligne['label'] }}</td>
                                @foreach($annees as $a)
                                    <td class="text-end">
                                        @php $v = $ligne['annees'][$a] ?? 0; @endphp
                                        @if($v != 0)
                                            {{ number_format($v / 1000, 1, ',', ' ') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-end">
                                    @if($ligne['var_prev_val'] !== null)
                                        {{ number_format($ligne['var_prev_val'] / 1000, 1, ',', ' ') }}
                                    @else — @endif
                                </td>
                                <td class="text-end">
                                    @if($ligne['var_prev_pct'] !== null)
                                        {{ $ligne['var_prev_pct'] }} %
                                    @else — @endif
                                </td>
                                <td class="text-end">
                                    @if($ligne['var_first_val'] !== null)
                                        {{ number_format($ligne['var_first_val'] / 1000, 1, ',', ' ') }}
                                    @else — @endif
                                </td>
                                <td class="text-end">
                                    @if($ligne['var_first_pct'] !== null)
                                        {{ $ligne['var_first_pct'] }} %
                                    @else — @endif
                                </td>
                                <td class="p-1">
                                    <textarea
                                        name="commentaires[{{ $ligne['row_key'] }}]"
                                        class="form-control form-control-sm"
                                        rows="2"
                                        placeholder="Commentaire…">{{ old('commentaires.'.$ligne['row_key'], $ligne['commentaire'] ?? '') }}</textarea>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</form>

<p class="text-muted small mt-3">
    <i class="bi bi-info-circle me-1"></i>
    Les montants sont convertis en {{ $deviseAffichage }} (taux USD/EUR configuré pour les budgets).
    Affichage en milliers (K {{ $deviseAffichage }}). Les commentaires sont enregistrés indépendamment des filtres de période.
</p>
@endsection
