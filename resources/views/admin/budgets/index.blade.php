@extends('layouts.app')

@section('title', 'Budgets annuels')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-wallet2"></i> Budgets annuels</h2>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.budgets.presentation') }}" class="btn btn-outline-primary">
            <i class="bi bi-table me-1"></i> Présentation (vue multi-années)
        </a>
        <a href="{{ route('admin.budgets.export-csv', ['annee' => $annee]) }}" class="btn btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet"></i> Exporter CSV
        </a>
        <a href="{{ route('admin.budgets.export-pdf', ['annee' => $annee]) }}" target="_blank" class="btn btn-primary">
            <i class="bi bi-download"></i> Télécharger PDF
        </a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <p class="text-muted mb-1">
            <i class="bi bi-info-circle me-1"></i>
            Encodez ici les <strong>budgets annuels par code compte</strong>. Ces montants seront utilisés pour
            comparer les charges réelles et déclencher des <strong>alertes lorsqu'on s'approche ou dépasse le budget</strong>.
        </p>
        <p class="text-muted mb-0">
            Laissez le montant <strong>vide ou à 0</strong> pour supprimer le budget d'un poste.
        </p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-calendar3 me-2"></i> Année budgétaire
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.budgets.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Année</label>
                <select name="annee" class="form-select">
                    @for($y = now()->year + 1; $y >= now()->year - 2; $y--)
                        <option value="{{ $y }}" {{ $annee == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Charger
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Budgets pour l'année {{ $annee }}</span>
    </div>
    <div class="card-body p-0">
        <form method="POST" action="{{ route('admin.budgets.store') }}">
            @csrf
            <input type="hidden" name="annee" value="{{ $annee }}">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Code compte</th>
                            <th>Description</th>
                            <th>UK Charity cost line</th>
                            <th class="text-end" style="width: 220px;">Budget annuel</th>
                            <th style="width: 140px;">Devise</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $i = 0; @endphp
                        @foreach($kfwCodes as $code => $description)
                            @php
                                $budget = $existing->get($code);
                                $currentDevise = $budget->devise ?? 'EUR';
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $code }}</td>
                                <td>{{ $description }}</td>
                                <td>{{ $mapping[$code] ?? '-' }}</td>
                                <td class="text-end">
                                    <input type="hidden" name="budgets[{{ $i }}][code_kfw]" value="{{ $code }}">
                                    <input type="number"
                                           name="budgets[{{ $i }}][montant]"
                                           step="0.01"
                                           min="0"
                                           class="form-control text-end"
                                           placeholder="0,00"
                                           value="{{ old("budgets.$i.montant", $budget->montant ?? '') }}">
                                </td>
                                <td>
                                    <select name="budgets[{{ $i }}][devise]" class="form-select">
                                        @foreach($currencies as $cur)
                                            <option value="{{ $cur }}" {{ $currentDevise === $cur ? 'selected' : '' }}>
                                                {{ $cur }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                            @php $i++; @endphp
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex justify-content-between align-items-center">
                <span class="text-muted small">
                    <i class="bi bi-lightbulb me-1"></i>
                    Les budgets seront utilisés pour afficher des badges d'alerte dans le module <strong>Charges mensuelles</strong>.
                </span>
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-save"></i> Enregistrer les budgets {{ $annee }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

