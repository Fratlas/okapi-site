@extends('layouts.app')

@section('title', 'Archives - Documents')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-1 animate-in">
            <i class="bi bi-archive me-2"></i>Archives - Documents
        </h2>
        <p class="text-muted mb-0 animate-in stagger-1">
            @if(auth()->user()->isEmetteur())
                Vos bons soumis, validés ou rejetés, avec ou sans pièce jointe
            @else
                Tous les bons archivés (soumis, validés, rejetés) et leurs documents
            @endif
        </p>
    </div>
    <div class="animate-in stagger-2">
        <span class="badge bg-primary fs-6 px-3 py-2">
            <i class="bi bi-files me-2"></i>{{ $factures->total() }} document(s)
        </span>
    </div>
</div>

<!-- Statistiques rapides -->
<div class="row mb-4 g-3">
    <div class="col-md-3">
        <div class="card stat-card animate-in stagger-1" style="border-left: 4px solid #3498db;">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total Archives</div>
                        <div class="h4 mb-0">{{ $totalArchives ?? 0 }}</div>
                    </div>
                    <i class="bi bi-files fs-1 text-primary opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card animate-in stagger-2" style="border-left: 4px solid #27ae60;">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Validés</div>
                        <div class="h4 mb-0 text-success">{{ $archivesValidees ?? 0 }}</div>
                    </div>
                    <i class="bi bi-check-circle fs-1 text-success opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card animate-in stagger-3" style="border-left: 4px solid #e74c3c;">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Rejetés</div>
                        <div class="h4 mb-0 text-danger">{{ $archivesRejetees ?? 0 }}</div>
                    </div>
                    <i class="bi bi-x-circle fs-1 text-danger opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card animate-in stagger-4" style="border-left: 4px solid #f39c12;">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">En Attente</div>
                        <div class="h4 mb-0 text-warning">{{ $archivesEnAttente ?? 0 }}</div>
                    </div>
                    <i class="bi bi-hourglass-split fs-1 text-warning opacity-50"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filtres -->
<div class="card mb-4 animate-in stagger-2">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-funnel me-2"></i>Filtres de recherche</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('archives.index') }}" class="row g-3">
            <div class="col-md-4">
                <label for="search" class="form-label">Recherche</label>
                <input type="text" class="form-control" id="search" name="search" value="{{ request('search') }}" placeholder="Numéro, description, catégorie, émetteur...">
            </div>
            <div class="col-md-2">
                <label for="statut" class="form-label">Statut</label>
                <select class="form-select" id="statut" name="statut">
                    <option value="">Tous</option>
                    <option value="brouillon" {{ request('statut') == 'brouillon' ? 'selected' : '' }}>Brouillon</option>
                    <option value="soumise" {{ request('statut') == 'soumise' ? 'selected' : '' }}>Soumise</option>
                    <option value="validée" {{ request('statut') == 'validée' ? 'selected' : '' }}>Validée</option>
                    <option value="rejetée" {{ request('statut') == 'rejetée' ? 'selected' : '' }}>Rejetée</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="date_debut" class="form-label">Date début</label>
                <input type="date" class="form-control" id="date_debut" name="date_debut" value="{{ request('date_debut') }}">
            </div>
            <div class="col-md-2">
                <label for="date_fin" class="form-label">Date fin</label>
                <input type="date" class="form-control" id="date_fin" name="date_fin" value="{{ request('date_fin') }}">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100" onclick="playClick()">
                    <i class="bi bi-search me-1"></i> Filtrer
                </button>
            </div>
        </form>
        @if(request()->hasAny(['search', 'statut', 'date_debut', 'date_fin']))
        <div class="mt-3">
            <a href="{{ route('archives.index') }}" class="btn btn-sm btn-outline-secondary" onclick="playClick()">
                <i class="bi bi-x-circle me-1"></i> Réinitialiser les filtres
            </a>
        </div>
        @endif
    </div>
</div>

<!-- Liste des documents -->
<div class="card animate-in stagger-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="bi bi-files me-2"></i>Bons archivés
        </h5>
        <span class="badge bg-primary">{{ $factures->total() }} document(s)</span>
    </div>
    <div class="card-body">
        @if($factures->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Document</th>
                            <th>Bon de Paiement</th>
                            <th>Émetteur</th>
                            <th>Montant</th>
                            <th>Catégorie</th>
                            <th>Date</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($factures as $facture)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if($facture->piece_jointe)
                                            @php
                                                $extension = strtolower(pathinfo($facture->piece_jointe, PATHINFO_EXTENSION));
                                                $iconClass = 'bi-file-earmark';
                                                $iconColor = 'text-secondary';
                                                if (in_array($extension, ['pdf'])) {
                                                    $iconClass = 'bi-file-earmark-pdf';
                                                    $iconColor = 'text-danger';
                                                } elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
                                                    $iconClass = 'bi-file-earmark-image';
                                                    $iconColor = 'text-info';
                                                }
                                            @endphp
                                            <i class="bi {{ $iconClass }} {{ $iconColor }} fs-4 me-2"></i>
                                            <div>
                                                <div class="fw-bold small">{{ strtoupper($extension) }}</div>
                                                <small class="text-muted">Pièce jointe</small>
                                            </div>
                                        @elseif($facture->preuve_execution)
                                            <i class="bi bi-file-earmark-check text-warning fs-4 me-2"></i>
                                            <div>
                                                <div class="fw-bold small">PREUVE</div>
                                                <small class="text-muted">Preuve d'exécution</small>
                                            </div>
                                        @elseif($facture->statut === 'validée')
                                            <i class="bi bi-file-earmark-pdf text-success fs-4 me-2"></i>
                                            <div>
                                                <div class="fw-bold small">PDF</div>
                                                <small class="text-muted">Bon de paiement validé</small>
                                            </div>
                                        @else
                                            <i class="bi bi-file-earmark-text text-secondary fs-4 me-2"></i>
                                            <div>
                                                <div class="fw-bold small">Bon</div>
                                                <small class="text-muted">Sans document joint</small>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <a href="{{ route('factures.show', $facture) }}" class="text-decoration-none fw-bold" onclick="playClick()">
                                        {{ $facture->numero }}
                                    </a>
                                    <br>
                                    <small class="text-muted">{{ \Illuminate\Support\Str::limit($facture->description, 40) }}</small>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm me-2" style="width: 35px; height: 35px; background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark)); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                                            {{ substr($facture->emetteur->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="fw-bold small">{{ $facture->emetteur->name }}</div>
                                            <small class="text-muted">{{ $facture->emetteur->email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-bold text-success">
                                        {{ \App\Models\Facture::formatMontant($facture->montant, $facture->devise ?? 'USD') }}
                                    </div>
                                    @php($devise = $facture->devise ?? 'USD')
                                    <span class="badge bg-{{ $devise === 'USD' ? 'primary' : ($devise === 'EUR' ? 'info' : 'warning text-dark') }}">
                                        {{ \App\Models\Facture::deviseLabel($devise) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">{{ $facture->categorie_personnalisee ?? $facture->categorie }}</span>
                                    @if($facture->mode_paiement)
                                        <br><small class="text-muted">{{ ucfirst($facture->mode_paiement) }}{{ $facture->banque ? ' - ' . $facture->banque : '' }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="small">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $facture->created_at->format('d/m/Y') }}
                                    </div>
                                    <small class="text-muted">{{ $facture->created_at->format('H:i') }}</small>
                                </td>
                                <td>
                                    @if($facture->statut === 'validée')
                                        <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Validée</span>
                                        @if($facture->date_validation)
                                            <br><small class="text-muted">{{ $facture->date_validation->format('d/m/Y H:i') }}</small>
                                        @endif
                                    @elseif($facture->statut === 'rejetée')
                                        <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Rejetée</span>
                                    @elseif($facture->statut === 'soumise')
                                        <span class="badge bg-warning"><i class="bi bi-hourglass-split me-1"></i>Soumise</span>
                                    @else
                                        <span class="badge bg-secondary"><i class="bi bi-file-earmark me-1"></i>Brouillon</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        @if($facture->piece_jointe)
                                            <a href="{{ route('factures.piece-jointe', $facture) }}" target="_blank" class="btn btn-outline-primary" onclick="playClick()" title="Voir la pièce jointe">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        @elseif($facture->statut === 'validée')
                                            @can('imprimer', $facture)
                                                <a href="{{ route('factures.imprimer', $facture) }}" target="_blank" class="btn btn-outline-primary" onclick="playClick()" title="Voir le bon PDF">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                            @endcan
                                        @endif
                                        @if($facture->piece_jointe || $facture->preuve_execution || $facture->statut === 'validée')
                                            <a href="{{ route('archives.download', $facture->id) }}" class="btn btn-outline-success" onclick="playClick()" title="Télécharger">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('factures.show', $facture) }}" class="btn btn-outline-info" onclick="playClick()" title="Voir le bon de paiement">
                                            <i class="bi bi-file-text"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">
                {{ $factures->appends(request()->query())->links() }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="bi bi-inbox fs-1 text-muted"></i>
                <p class="text-muted mt-2 mb-1">Aucun bon archivé</p>
                <small class="text-muted">Vos bons soumis, validés ou rejetés apparaîtront ici. Les brouillons restent dans « Mes bons de paiement ».</small>
                @if(request()->hasAny(['search', 'statut', 'date_debut', 'date_fin']))
                    <div class="mt-3">
                        <a href="{{ route('archives.index') }}" class="btn btn-primary" onclick="playClick()">
                            <i class="bi bi-arrow-left me-1"></i> Voir tous les documents
                        </a>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

