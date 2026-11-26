@extends('layouts.app')

@section('title', 'Bon de Paiement #' . $facture->numero)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h2 class="mb-0 animate-in"><i class="bi bi-file-earmark-text me-2"></i>Bon de Paiement #{{ $facture->numero }}</h2>
    <div class="d-flex gap-2 flex-wrap animate-in stagger-1">
        @can('imprimer', $facture)
            <a href="{{ route('factures.imprimer', $facture) }}" class="btn btn-success" target="_blank" onclick="playClick()">
                <i class="bi bi-printer me-1"></i> Imprimer
            </a>
            <a href="{{ route('factures.telecharger', $facture) }}" class="btn btn-info" onclick="playClick()">
                <i class="bi bi-download me-1"></i> Télécharger PDF
            </a>
        @endcan
        @can('delete', $facture)
            <form method="POST" action="{{ route('factures.destroy', $facture) }}" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer définitivement ce bon de paiement #{{ $facture->numero }} ?\n\nCette action est irréversible.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger" onclick="playClick()">
                    <i class="bi bi-trash me-1"></i> Supprimer
                </button>
            </form>
        @endcan
        @can('create', \App\Models\Facture::class)
            @if($facture->statut === 'validée')
                <a href="{{ route('factures.create', ['retour_de' => $facture->id]) }}" class="btn btn-outline-primary" onclick="playClick()">
                    <i class="bi bi-arrow-return-left me-1"></i> Créer un bon de retour
                </a>
            @endif
        @endcan
        <a href="{{ route('factures.index') }}" class="btn btn-secondary" onclick="playClick()">
            <i class="bi bi-arrow-left me-1"></i> Retour
        </a>
    </div>
</div>

@if($facture->factureOrigine)
<div class="alert alert-info mb-4">
    <i class="bi bi-link-45deg me-2"></i>
    <strong>Ce bon est un retour d'argent non utilisé</strong> lié au bon
    <a href="{{ route('factures.show', $facture->factureOrigine) }}">#{{ $facture->factureOrigine->numero }}</a>.
</div>
@endif

@if($facture->bonsRetour && $facture->bonsRetour->isNotEmpty())
<div class="card mb-4 border-primary">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-arrow-return-left me-2"></i> Bon(s) de retour créé(s)</h5>
    </div>
    <div class="card-body">
        <ul class="mb-0">
            @foreach($facture->bonsRetour as $retour)
                <li>
                    <a href="{{ route('factures.show', $retour) }}">Bon #{{ $retour->numero }}</a>
                    — {{ \App\Models\Facture::formatMontant($retour->montant, $retour->devise ?? 'USD') }}
                    ({{ $retour->statut ?? 'brouillon' }})
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endif

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Informations du Bon de Paiement</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4"><strong>Numéro:</strong></div>
                    <div class="col-md-8">{{ $facture->numero }}</div>
                </div>
                <div class="border rounded p-3 mb-3 bg-light bg-opacity-10">
                    <h6 class="text-primary mb-2"><i class="bi bi-currency-dollar me-1"></i> Dépense (liée au filtre charges mensuelles)</h6>
                    <div class="row mb-2">
                        <div class="col-md-4"><strong>Date de dépense:</strong></div>
                        <div class="col-md-8">{{ $facture->date_depense->format('d/m/Y') }}</div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4"><strong>Montant:</strong></div>
                        <div class="col-md-8">
                            <strong>{{ \App\Models\Facture::formatMontant($facture->montant, $facture->devise ?? 'USD') }}</strong>
                            @php($devise = $facture->devise ?? 'USD')
                            <span class="badge bg-{{ $devise === 'USD' ? 'primary' : ($devise === 'EUR' ? 'info' : 'warning text-dark') }} ms-2">
                                {{ \App\Models\Facture::deviseLabel($devise) }}
                            </span>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4"><strong>Code compte:</strong></div>
                        <div class="col-md-8">
                            @if($facture->code_kfw)
                                <span class="badge bg-info">{{ $facture->code_kfw }}</span>
                                @if(isset(config('kfw_categories.codes')[$facture->code_kfw]))
                                    <br><small class="text-muted">{{ config('kfw_categories.codes')[$facture->code_kfw] }}</small>
                                @endif
                            @else
                                <span class="text-warning">Non renseigné</span>
                                <br><small class="text-muted">À renseigner pour filtrer dans les charges mensuelles</small>
                            @endif
                            @can('updateCodeKfw', $facture)
                                <form method="POST" action="{{ route('factures.update-code-kfw', $facture) }}" class="mt-2 d-inline-flex flex-wrap align-items-center gap-2">
                                    @csrf
                                    <select name="code_kfw" class="form-select form-select-sm" style="max-width: 220px;">
                                        <option value="">— Choisir un code —</option>
                                        @foreach(array_diff_key(config('kfw_categories.codes', []), array_flip(config('kfw_categories.titles', []))) as $code => $description)
                                            <option value="{{ $code }}" {{ old('code_kfw', $facture->code_kfw) == $code ? 'selected' : '' }}>{{ $code }} — {{ \Illuminate\Support\Str::limit($description, 35) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        {{ $facture->code_kfw ? 'Modifier' : 'Ajouter' }} le code
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4"><strong>UK Charity cost line:</strong></div>
                        <div class="col-md-8">
                            @if($facture->categorie_auto)
                                <span class="badge bg-secondary">{{ $facture->categorie_auto }}</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-md-4"><strong>Catégorie:</strong></div>
                        <div class="col-md-8">{{ $facture->categorie_personnalisee ?? $facture->categorie ?? '—' }}</div>
                    </div>
                    @if($facture->taux_vers_cdf)
                    <div class="row mb-2">
                        <div class="col-md-4"><strong>Taux à l'émission:</strong></div>
                        <div class="col-md-8">1 {{ $facture->devise }} = {{ number_format($facture->taux_vers_cdf, 4, ',', ' ') }} CDF</div>
                    </div>
                    @endif
                </div>
                <div class="row mb-3">
                    <div class="col-md-4"><strong>Description:</strong></div>
                    <div class="col-md-8">{{ $facture->description }}</div>
                </div>
                @if($facture->mode_paiement)
                <div class="row mb-3">
                    <div class="col-md-4"><strong>Mode de paiement:</strong></div>
                    <div class="col-md-8">
                        {{ ucfirst($facture->mode_paiement) }}
                        @if($facture->banque)
                            - {{ $facture->banque }}
                        @endif
                    </div>
                </div>
                @endif
                <div class="row mb-3">
                    <div class="col-md-4"><strong>Statut:</strong></div>
                    <div class="col-md-8">
                        @if($facture->statut === 'validée')
                            <span class="badge bg-success fs-6">Validée</span>
                        @elseif($facture->statut === 'rejetée')
                            <span class="badge bg-danger fs-6">Rejetée</span>
                        @elseif($facture->statut === 'soumise')
                            <span class="badge bg-warning fs-6">Soumise</span>
                        @else
                            <span class="badge bg-secondary fs-6">Brouillon</span>
                        @endif
                    </div>
                </div>
                @if($facture->piece_jointe)
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>Pièce jointe:</strong></div>
                        <div class="col-md-8">
                            <a href="{{ route('factures.piece-jointe', $facture) }}" target="_blank" class="btn btn-sm btn-success" onclick="playClick()">
                                <i class="bi bi-file-earmark"></i> Voir la pièce jointe
                            </a>
                            <a href="{{ route('factures.piece-jointe', $facture) }}" download class="btn btn-sm btn-outline-primary ms-2" onclick="playClick()">
                                <i class="bi bi-download"></i> Télécharger
                            </a>
                            @if($facture->piece_jointe_validee)
                                <span class="badge bg-success ms-2"><i class="bi bi-check-circle"></i> Validée comme preuve de paiement</span>
                            @endif
                        </div>
                    </div>
                @endif

                @if($facture->statut === 'validée')
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>Preuve d'exécution:</strong></div>
                        <div class="col-md-8">
                            @if($facture->preuve_execution)
                                <a href="{{ asset('storage/' . $facture->preuve_execution) }}" target="_blank" class="btn btn-sm btn-info" onclick="playClick()">
                                    <i class="bi bi-file-earmark-check"></i> Voir la preuve d'exécution
                                </a>
                            @else
                                <span class="text-muted">Aucune preuve d'exécution</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @can('manageAttachments', $facture)
            <div class="card mb-4 border-info shadow-sm" id="documents-card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-paperclip me-2"></i> Joindre un document</h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-4 py-3">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Important :</strong> choisir un fichier ne suffit pas.
                        Après la sélection, cliquez sur le bouton <strong>Enregistrer</strong> ci-dessous pour sauvegarder le document sur ce bon.
                    </div>

                    <form method="POST" action="{{ route('factures.ajouter-piece-jointe', $facture) }}" enctype="multipart/form-data" class="mb-4 pb-4 border-bottom border-secondary border-opacity-25" id="piece-jointe-form">
                        @csrf
                        <label class="form-label fw-semibold">
                            {{ $facture->piece_jointe ? 'Remplacer la pièce jointe' : 'Pièce jointe (facture / justificatif)' }}
                        </label>
                        <input type="file" name="piece_jointe" id="piece_jointe_input" class="form-control mb-3" accept=".pdf,.jpg,.jpeg,.png" required>
                        <small class="text-muted d-block mb-3">PDF, JPG, PNG — taille max. 10 Mo</small>
                        <button type="submit" class="btn btn-primary btn-lg w-100" id="piece_jointe_submit">
                            <i class="bi bi-save me-2"></i> Enregistrer la pièce jointe
                        </button>
                    </form>

                    @if($facture->statut === 'validée')
                        <form method="POST" action="{{ route('factures.ajouter-preuve-execution', $facture) }}" enctype="multipart/form-data" id="preuve-execution-form">
                            @csrf
                            <label class="form-label fw-semibold">
                                {{ $facture->preuve_execution ? 'Remplacer la preuve d\'exécution' : 'Preuve d\'exécution (optionnel)' }}
                            </label>
                            <input type="file" name="preuve_execution" id="preuve_execution_input" class="form-control mb-3" accept=".pdf,.jpg,.jpeg,.png" required>
                            <small class="text-muted d-block mb-3">Document confirmant que le paiement a bien été effectué</small>
                            <button type="submit" class="btn btn-warning btn-lg w-100 text-dark" id="preuve_execution_submit">
                                <i class="bi bi-save me-2"></i> Enregistrer la preuve d'exécution
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endcan

        @can('validerPieceJointe', $facture)
            <div class="card mb-4 border-success">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-check-circle me-2"></i> Validation de la pièce jointe</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">Une pièce jointe a été ajoutée. Vous pouvez la valider comme preuve de paiement.</p>
                    <form method="POST" action="{{ route('factures.valider-piece-jointe', $facture) }}">
                        @csrf
                        <button type="submit" class="btn btn-success btn-lg" onclick="playClick()">
                            <i class="bi bi-check-circle me-2"></i> Valider comme preuve de paiement
                        </button>
                    </form>
                </div>
            </div>
        @endcan

        @if($facture->statut === 'validée' || $facture->statut === 'rejetée')
            <div class="card mb-4">
                <div class="card-header {{ $facture->statut === 'validée' ? 'bg-success' : 'bg-danger' }} text-white">
                    <h5 class="mb-0">Validation</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>Validateur:</strong></div>
                        <div class="col-md-8">{{ $facture->validateur->name ?? '-' }}</div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4"><strong>Date de validation:</strong></div>
                        <div class="col-md-8">{{ $facture->date_validation ? $facture->date_validation->format('d/m/Y à H:i') : '-' }}</div>
                    </div>
                    @if($facture->commentaire_validation)
                        <div class="row">
                            <div class="col-md-4"><strong>Commentaire:</strong></div>
                            <div class="col-md-8">{{ $facture->commentaire_validation }}</div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        @if(auth()->user()->isValidateur() && $facture->statut === 'soumise')
            <div class="card mb-4">
                <div class="card-header bg-warning">
                    <h5 class="mb-0">Actions de Validation</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('factures.valider', $facture) }}" class="mb-3">
                        @csrf
                        <div class="mb-3">
                            <label for="commentaire_validation" class="form-label">Commentaire (optionnel)</label>
                            <textarea class="form-control" id="commentaire_validation" name="commentaire_validation" rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check-circle"></i> Valider le bon de paiement
                        </button>
                    </form>
                    <form method="POST" action="{{ route('factures.rejeter', $facture) }}">
                        @csrf
                        <div class="mb-3">
                            <label for="commentaire_rejet" class="form-label">Motif du rejet <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('commentaire_validation') is-invalid @enderror" id="commentaire_rejet" name="commentaire_validation" rows="2" required></textarea>
                            @error('commentaire_validation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-x-circle"></i> Rejeter le bon de paiement
                        </button>
                    </form>
                </div>
            </div>
        @endif

        @if(auth()->user()->id === $facture->emetteur_id && $facture->statut === 'brouillon')
            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" action="{{ route('factures.soumettre', $facture) }}" onsubmit="return confirm('Êtes-vous sûr de vouloir soumettre ce bon de paiement pour validation ?');">
                        @csrf
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-send"></i> Soumettre pour validation
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Informations</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Émetteur:</strong><br>
                    {{ $facture->emetteur->name }}<br>
                    <small class="text-muted">{{ $facture->emetteur->email }}</small>
                </div>
                <hr>
                <div class="mb-3">
                    <strong>Créée le:</strong><br>
                    {{ $facture->created_at->format('d/m/Y à H:i') }}
                </div>
                <div class="mb-3">
                    <strong>Modifiée le:</strong><br>
                    {{ $facture->updated_at->format('d/m/Y à H:i') }}
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Journal d'activité</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    @forelse($facture->activityLogs->take(10) as $log)
                        <div class="list-group-item px-0">
                            <small class="text-muted">{{ $log->created_at->format('d/m/Y H:i') }}</small><br>
                            <strong>{{ $log->user->name }}</strong> - {{ $log->action }}<br>
                            @if($log->description)
                                <small>{{ $log->description }}</small>
                            @endif
                        </div>
                    @empty
                        <div class="text-muted">Aucune activité</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
@include('partials.safe-file-upload')
<script>
document.addEventListener('DOMContentLoaded', function () {
    window.bindSafeFileUpload(document.querySelector('#piece-jointe-form'), {
        fileInputName: 'piece_jointe',
        pathInputName: 'piece_jointe_path',
        directory: 'factures/pieces_jointes',
        submitButton: document.getElementById('piece_jointe_submit'),
    });

    window.bindSafeFileUpload(document.querySelector('#preuve-execution-form'), {
        fileInputName: 'preuve_execution',
        pathInputName: 'preuve_execution_path',
        directory: 'factures/preuves_execution',
        submitButton: document.getElementById('preuve_execution_submit'),
    });

    const fileInput = document.getElementById('piece_jointe_input');
    const submitBtn = document.getElementById('piece_jointe_submit');
    const documentsCard = document.getElementById('documents-card');

    if (fileInput && submitBtn) {
        fileInput.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                submitBtn.classList.add('pulse-highlight');
                submitBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } else {
                submitBtn.classList.remove('pulse-highlight');
            }
        });
    }

    if (documentsCard && window.location.hash === '#documents') {
        documentsCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
});
</script>
<style>
#piece_jointe_submit.pulse-highlight,
#preuve_execution_submit.pulse-highlight {
    animation: pulse-btn 1s ease-in-out 3;
    box-shadow: 0 0 0 0.4rem rgba(56, 162, 56, 0.45);
}
@keyframes pulse-btn {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.03); }
}
</style>
@endpush
@endsection
