@extends('layouts.app')

@section('title', 'Renseigner les codes compte (KfW)')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h2><i class="bi bi-pencil-square me-2"></i>Renseigner les codes compte</h2>
    <a href="{{ route('charges-mensuelles.index') }}" class="btn btn-outline-primary">
        <i class="bi bi-graph-up me-1"></i> Charges mensuelles
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card mb-4">
    <div class="card-body">
        <p class="text-muted mb-1">
            <i class="bi bi-info-circle me-1"></i>
            Les bons listés ci-dessous ont un <strong>code compte (code KfW) vide</strong>. Ils apparaissent en « N/D » dans les charges mensuelles.
        </p>
        <p class="text-muted mb-0">
            Choisissez un code pour chaque bon puis enregistrez. <strong>Les bons qui ont déjà un code ne sont jamais modifiés.</strong>
        </p>
        <form method="POST" action="{{ route('admin.corriger-code-kfw.normaliser') }}" class="mt-2 d-inline">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-trim me-1"></i> Normaliser les codes en base (enlever espaces)
            </button>
        </form>
    </div>
</div>

{{-- Remplir les taux manquants --}}
@php
    $nbSansTaux = \App\Models\Facture::whereNull('taux_vers_cdf')->whereNotNull('date_depense')->count();
@endphp
@if($nbSansTaux > 0)
<div class="card mb-4 border-warning">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <strong><i class="bi bi-currency-exchange me-1"></i>Taux de conversion manquants</strong>
                <p class="text-muted small mb-0">{{ $nbSansTaux }} bon(s) sans taux CDF. Les charges mensuelles utilisent alors le taux actuel.</p>
            </div>
            <form method="POST" action="{{ route('admin.corriger-code-kfw.remplir-taux') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-warning">
                    <i class="bi bi-calculator me-1"></i> Remplir les taux manquants
                </button>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Mettre à jour les taux existants --}}
<div class="card mb-4 border-info">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <strong><i class="bi bi-arrow-repeat me-1"></i>Mettre à jour les taux existants</strong>
                <p class="text-muted small mb-0">Appliquer les taux actuels (globaux ou de période) aux bons existants. Utile après modification des taux de change.</p>
            </div>
            <form method="POST" action="{{ route('admin.corriger-code-kfw.mettre-a-jour-taux') }}" class="d-inline" 
                  onsubmit="return confirm('Cette action va mettre à jour les taux de conversion de tous les bons selon les taux actuels. Continuer ?')">
                @csrf
                <input type="hidden" name="annee" value="{{ request('annee') }}">
                <input type="hidden" name="statut" value="{{ request('statut') }}">
                <button type="submit" class="btn btn-info">
                    <i class="bi bi-arrow-repeat me-1"></i> Mettre à jour tous les taux
                </button>
            </form>
        </div>
    </div>
</div>

{{-- Filtres --}}
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.corriger-code-kfw.index') }}" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label">Statut</label>
                <select name="statut" class="form-select">
                    <option value="">Tous</option>
                    <option value="brouillon" {{ request('statut') == 'brouillon' ? 'selected' : '' }}>Brouillon</option>
                    <option value="soumise" {{ request('statut') == 'soumise' ? 'selected' : '' }}>Soumise</option>
                    <option value="validée" {{ request('statut') == 'validée' ? 'selected' : '' }}>Validée</option>
                    <option value="rejetée" {{ request('statut') == 'rejetée' ? 'selected' : '' }}>Rejetée</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Année dépense</label>
                <select name="annee" class="form-select">
                    <option value="">Toutes</option>
                    @for($y = now()->year; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" {{ request('annee') == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Filtrer</button>
            </div>
        </form>
    </div>
</div>

<form method="POST" action="{{ route('admin.corriger-code-kfw.store') }}">
    @csrf
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Bons sans code compte ({{ $factures->total() }})</span>
            <button type="submit" class="btn btn-success">
                <i class="bi bi-save me-1"></i> Enregistrer les codes choisis
            </button>
        </div>
        <div class="card-body p-0">
            @if($factures->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>N° bon</th>
                            <th>Date dépense</th>
                            <th>Montant</th>
                            <th>Catégorie</th>
                            <th>Description</th>
                            <th style="min-width: 220px;">Code compte (KfW)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($factures as $f)
                        <tr>
                            <td>
                                <a href="{{ route('factures.show', $f) }}" target="_blank">{{ $f->numero }}</a>
                            </td>
                            <td>{{ $f->date_depense->format('d/m/Y') }}</td>
                            <td class="text-end">{{ \App\Models\Facture::formatMontant($f->montant, $f->devise ?? 'USD') }}</td>
                            <td>{{ $f->categorie_personnalisee ?? $f->categorie ?? '—' }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($f->description, 50) }}</td>
                            <td>
                                <select name="codes[{{ $f->id }}]" class="form-select form-select-sm">
                                    <option value="">— Choisir —</option>
                                    @foreach($kfwCodes as $code => $description)
                                        <option value="{{ $code }}">{{ $code }} — {{ \Illuminate\Support\Str::limit($description, 40) }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top">
                {{ $factures->links() }}
            </div>
            @else
            <div class="text-center py-5 text-muted">
                <i class="bi bi-check-circle fs-1 text-success"></i>
                <p class="mt-2 mb-0">Aucun bon sans code compte.</p>
                <p class="small">Les charges mensuelles pourront être filtrées correctement par code.</p>
            </div>
            @endif
        </div>
    </div>
</form>
@endsection
