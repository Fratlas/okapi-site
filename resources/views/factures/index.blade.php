@extends('layouts.app')

@section('title', 'Mes Bons de Paiement')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-file-earmark-text"></i> Mes Bons de Paiement</h2>
    <a href="{{ route('factures.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Nouveau Bon de Paiement
    </a>
</div>

<!-- Filtres rapides par statut -->
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="fw-bold me-2">Filtres rapides :</span>
            <a href="{{ route('factures.index', array_merge(request()->except('statut'), ['statut' => ''])) }}" 
               class="btn btn-sm {{ !request('statut') ? 'btn-primary' : 'btn-outline-primary' }}">
                <i class="bi bi-list-ul"></i> Tous
            </a>
            <a href="{{ route('factures.index', array_merge(request()->except('statut'), ['statut' => 'brouillon'])) }}" 
               class="btn btn-sm {{ request('statut') == 'brouillon' ? 'btn-secondary' : 'btn-outline-secondary' }}">
                <i class="bi bi-file-earmark"></i> Brouillons
            </a>
            <a href="{{ route('factures.index', array_merge(request()->except('statut'), ['statut' => 'soumise'])) }}" 
               class="btn btn-sm {{ request('statut') == 'soumise' ? 'btn-warning' : 'btn-outline-warning' }}">
                <i class="bi bi-hourglass-split"></i> Soumises
            </a>
            <a href="{{ route('factures.index', array_merge(request()->except('statut'), ['statut' => 'validée'])) }}" 
               class="btn btn-sm {{ request('statut') == 'validée' ? 'btn-success' : 'btn-outline-success' }}">
                <i class="bi bi-check-circle"></i> Validées
            </a>
            <a href="{{ route('factures.index', array_merge(request()->except('statut'), ['statut' => 'rejetée'])) }}" 
               class="btn btn-sm {{ request('statut') == 'rejetée' ? 'btn-danger' : 'btn-outline-danger' }}">
                <i class="bi bi-x-circle"></i> Rejetées
            </a>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('factures.index') }}" class="row g-3" id="filterForm">
            <div class="col-md-2">
                <label class="form-label">Recherche</label>
                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="Numéro, description...">
            </div>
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
                <label class="form-label">Catégorie</label>
                <select name="categorie" class="form-select">
                    <option value="">Toutes</option>
                    @foreach($categories ?? ['Fournitures', 'Services', 'Transport', 'Hébergement', 'Restauration', 'Autre'] as $cat)
                        <option value="{{ $cat }}" {{ request('categorie') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Devise</label>
                <select name="devise" class="form-select">
                    <option value="">Toutes</option>
                    <option value="USD" {{ request('devise') == 'USD' ? 'selected' : '' }}>USD ($)</option>
                    <option value="CDF" {{ request('devise') == 'CDF' ? 'selected' : '' }}>CDF (FC)</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Mois</label>
                <select name="mois" class="form-select">
                    <option value="">Tous</option>
                    @foreach([1=>'Janvier',2=>'Février',3=>'Mars',4=>'Avril',5=>'Mai',6=>'Juin',7=>'Juillet',8=>'Août',9=>'Septembre',10=>'Octobre',11=>'Novembre',12=>'Décembre'] as $m => $label)
                        <option value="{{ $m }}" {{ request('mois') == $m ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Année</label>
                <select name="annee" class="form-select">
                    @for($y = now()->year + 1; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" {{ request('annee') == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Date début</label>
                <input type="date" name="date_debut" class="form-control" value="{{ request('date_debut') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Date fin</label>
                <input type="date" name="date_fin" class="form-control" value="{{ request('date_fin') }}">
            </div>
            <div class="col-12">
                <small class="text-muted">Si vous sélectionnez un mois, le filtre date début/date fin est ignoré.</small>
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary" onclick="playClick()">
                            <i class="bi bi-search"></i> Filtrer
                        </button>
                        @if(request()->anyFilled(['search', 'statut', 'categorie', 'devise', 'date_debut', 'date_fin']))
                            <a href="{{ route('factures.index') }}" class="btn btn-outline-secondary" onclick="playClick()">
                                <i class="bi bi-x-circle"></i> Réinitialiser
                            </a>
                        @endif
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('factures.exporter-liste', request()->all()) }}" class="btn btn-success" target="_blank" onclick="playClick()">
                            <i class="bi bi-printer"></i> Imprimer Liste
                        </a>
                        <a href="{{ route('factures.telecharger-liste', request()->all()) }}" class="btn btn-info" onclick="playClick()">
                            <i class="bi bi-file-pdf"></i> Télécharger PDF
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Numéro</th>
                        @if(auth()->user()->isAdmin())
                            <th>Émetteur</th>
                        @endif
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Devise</th>
                        <th>Taux</th>
                        <th>Code compte</th>
                        <th>Catégorie</th>
                        <th>Statut</th>
                        <th>Date Validation</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($factures as $facture)
                        <tr>
                            <td>{{ $facture->numero }}</td>
                            @if(auth()->user()->isAdmin())
                                <td>{{ $facture->emetteur->name ?? '-' }}</td>
                            @endif
                            <td>{{ $facture->date_depense->format('d/m/Y') }}</td>
                            <td><strong>{{ number_format($facture->montant, 2, ',', ' ') }}</strong></td>
                            <td>
                                @php($devise = $facture->devise ?? 'USD')
                                <span class="badge bg-{{ $devise === 'USD' ? 'primary' : ($devise === 'EUR' ? 'info' : 'warning text-dark') }}">
                                    {{ \App\Models\Facture::deviseLabel($devise) }}
                                </span>
                            </td>
                            <td>
                                <span>{{ number_format($facture->getTauxUtilise(), 4, ',', ' ') }}</span>
                            </td>
                            <td>
                                @if($facture->code_kfw)
                                    <span class="badge bg-info" title="{{ config('kfw_categories.codes')[$facture->code_kfw] ?? '' }}">{{ $facture->code_kfw }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>{{ $facture->categorie }}</td>
                            <td>
                                @if($facture->statut === 'validée')
                                    <span class="badge bg-success">Validée</span>
                                @elseif($facture->statut === 'rejetée')
                                    <span class="badge bg-danger">Rejetée</span>
                                @elseif($facture->statut === 'soumise')
                                    <span class="badge bg-warning">Soumise</span>
                                @else
                                    <span class="badge bg-secondary">Brouillon</span>
                                @endif
                            </td>
                            <td>{{ $facture->date_validation ? $facture->date_validation->format('d/m/Y H:i') : '-' }}</td>
                            <td>
                                <a href="{{ route('factures.show', $facture) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                                @can('update', $facture)
                                    <a href="{{ route('factures.edit', $facture) }}" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan
                                @can('delete', $facture)
                                    <form action="{{ route('factures.destroy', $facture) }}" method="POST" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer définitivement ce bon de paiement #{{ $facture->numero }} ?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 10 : 9 }}" class="text-center">Aucun bon de paiement trouvé</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">
            {{ $factures->links() }}
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
/* Supprime complètement les flèches de pagination (précédent/suivant) */
.pagination .page-item:first-child,
.pagination .page-item:last-child {
    display: none !important;
}
</style>
@endpush
