@extends('layouts.app')

@section('title', 'Modifier le Bon de Paiement')

@section('content')
<h2 class="mb-4">
    <i class="bi bi-pencil"></i> Modifier le Bon de Paiement #{{ $facture->numero }}
</h2>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('factures.update', $facture) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- DATE / MONTANT / DEVISE / TAUX --}}
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Date de la dépense *</label>
                    <input type="date" name="date_depense" class="form-control"
                        value="{{ old('date_depense', $facture->date_depense->format('Y-m-d')) }}" required>
                </div>

                <div class="col-md-2 mb-3">
                    <label class="form-label">Montant *</label>
                    <input type="number" step="0.01" name="montant" class="form-control"
                        value="{{ old('montant', $facture->montant) }}" required>
                </div>

                <div class="col-md-2 mb-3">
                    <label class="form-label">Devise *</label>
                    <select name="devise" id="devise" class="form-select" required>
                        <option value="USD" {{ old('devise', $facture->devise) == 'USD' ? 'selected' : '' }}>USD ($)</option>
                        <option value="CDF" {{ old('devise', $facture->devise) == 'CDF' ? 'selected' : '' }}>CDF (FC)</option>
                        <option value="EUR" {{ old('devise', $facture->devise) == 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                    </select>
                </div>

            </div>

            {{-- CATÉGORIE --}}
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Catégorie *</label>
                    <select class="form-select" id="categorie" name="categorie">
                        <option value="">Sélectionner</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('categorie', $facture->categorie) == $cat ? 'selected' : '' }}>
                                {{ $cat }}
                            </option>
                        @endforeach
                        <option value="Autre" {{ $facture->categorie_personnalisee ? 'selected' : '' }}>Autre</option>
                    </select>
                </div>

                <div class="col-md-6 mb-3" id="categorie_personnalisee_wrapper"
                    style="display: {{ $facture->categorie_personnalisee ? 'block' : 'none' }}">
                    <label class="form-label">Catégorie personnalisée *</label>
                    <input type="text" name="categorie_personnalisee" class="form-control"
                        value="{{ old('categorie_personnalisee', $facture->categorie_personnalisee) }}">
                </div>
            </div>

            {{-- CODE COMPTE / UK Charity cost line --}}
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Code compte</label>
                    <select class="form-select" id="code_kfw" name="code_kfw">
                        <option value="">Sélectionner</option>
                        @foreach(array_diff_key(config('kfw_categories.codes'), array_flip(config('kfw_categories.titles', []))) as $code => $description)
                            <option value="{{ $code }}" {{ old('code_kfw', $facture->code_kfw) == $code ? 'selected' : '' }}>
                                {{ $code }} - {{ $description }}
                            </option>
                        @endforeach
                    </select>
                    <small class="text-muted">Sélectionnez le code pour générer la UK Charity cost line</small>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">UK Charity cost line (auto)</label>
                    <input type="text" id="categorie_auto" name="categorie_auto" class="form-control" readonly 
                        style="background-color: #e9ecef; color: #000;" value="{{ old('categorie_auto', $facture->categorie_auto) }}">
                    <small class="text-muted">Se remplit automatiquement selon le code compte</small>
                </div>
            </div>

            {{-- MODE DE PAIEMENT --}}
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Mode de paiement *</label>
                    <select class="form-select" id="mode_paiement" name="mode_paiement" required>
                        <option value="">Sélectionner</option>
                        <option value="caisse" {{ old('mode_paiement', $facture->mode_paiement) == 'caisse' ? 'selected' : '' }}>Caisse</option>
                        <option value="banque" {{ old('mode_paiement', $facture->mode_paiement) == 'banque' ? 'selected' : '' }}>Banque</option>
                    </select>
                </div>
            </div>

            {{-- CAISSE --}}
            <div class="row" id="caisse_wrapper"
                style="display: {{ $facture->mode_paiement == 'caisse' ? 'block' : 'none' }}">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Compte caisse *</label>
                    <select class="form-select" name="banque" id="compte_caisse">
                        <option value="">Sélectionner</option>
                        <option value="Caisse USD" {{ old('banque', $facture->banque) == 'Caisse USD' ? 'selected' : '' }}>Caisse USD</option>
                        <option value="Caisse CDF" {{ old('banque', $facture->banque) == 'Caisse CDF' ? 'selected' : '' }}>Caisse CDF</option>
                    </select>
                </div>
            </div>

            {{-- BANQUE --}}
            <div class="row" id="banque_wrapper"
                style="display: {{ $facture->mode_paiement == 'banque' ? 'block' : 'none' }}">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Compte bancaire *</label>
                    <select class="form-select" name="banque" id="compte_bancaire">
                        <option value="">Sélectionner</option>
                        <option value="Equity USD" {{ old('banque', $facture->banque) == 'Equity USD' ? 'selected' : '' }}>Equity USD</option>
                        <option value="Equity EUR" {{ old('banque', $facture->banque) == 'Equity EUR' ? 'selected' : '' }}>Equity EUR</option>
                        <option value="Equity Sous-compte USD" {{ old('banque', $facture->banque) == 'Equity Sous-compte USD' ? 'selected' : '' }}>Equity Sous-compte USD</option>
                        <option value="Equity CDF" {{ old('banque', $facture->banque) == 'Equity CDF' ? 'selected' : '' }}>Equity CDF</option>
                        <option value="Rawbank USD" {{ old('banque', $facture->banque) == 'Rawbank USD' ? 'selected' : '' }}>Rawbank USD</option>
                    </select>
                </div>
            </div>

            {{-- PIÈCE JOINTE --}}
            <div class="mb-3">
                <label class="form-label">Pièce jointe</label>
                @if($facture->piece_jointe)
                    <div class="mb-2">
                        <a href="{{ route('factures.piece-jointe', $facture) }}" target="_blank" class="btn btn-sm btn-success">
                            <i class="bi bi-file-earmark"></i> Voir la pièce actuelle
                        </a>
                    </div>
                @endif
                <input type="file" name="piece_jointe" class="form-control">
                <small class="text-muted">Laisser vide pour conserver le fichier actuel</small>
            </div>

            {{-- DESCRIPTION --}}
            <div class="mb-3">
                <label class="form-label">Description *</label>
                <textarea name="description" class="form-control" rows="4" required>{{ old('description', $facture->description) }}</textarea>
            </div>

            {{-- ACTIONS --}}
            <div class="d-flex justify-content-between">
                <a href="{{ route('factures.show', $facture) }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Annuler
                </a>
                <button class="btn btn-primary">
                    <i class="bi bi-save"></i> Enregistrer les modifications
                </button>
            </div>

        </form>
    </div>
</div>

@push('scripts')
@include('partials.safe-file-upload')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form');
    if (form) {
        window.bindSafeFileUpload(form, {
            fileInputName: 'piece_jointe',
            pathInputName: 'piece_jointe_path',
            directory: 'factures',
        });
    }

    const mode = document.getElementById('mode_paiement');
    const banque = document.getElementById('banque_wrapper');
    const caisse = document.getElementById('caisse_wrapper');

    mode.addEventListener('change', function () {
        const isBanque = this.value === 'banque';
        const isCaisse = this.value === 'caisse';
        banque.style.display = isBanque ? 'block' : 'none';
        caisse.style.display = isCaisse ? 'block' : 'none';
        const compteBanque = document.getElementById('compte_bancaire');
        const compteCaisse = document.getElementById('compte_caisse');
        if (compteBanque) compteBanque.disabled = !isBanque;
        if (compteCaisse) compteCaisse.disabled = !isCaisse;
    });
    mode.dispatchEvent(new Event('change'));

    const categorie = document.getElementById('categorie');
    const catPerso = document.getElementById('categorie_personnalisee_wrapper');

    categorie.addEventListener('change', function () {
        catPerso.style.display = this.value === 'Autre' ? 'block' : 'none';
    });

    // Mapping Code compte -> UK Charity cost line
    const kfwMapping = @json(config('kfw_categories.mapping'));
    
    const codeKfw = document.getElementById('code_kfw');
    const categorieAuto = document.getElementById('categorie_auto');

    function fillCategorieAutoFromCode() {
        const selectedCode = codeKfw && codeKfw.value;
        if (selectedCode && kfwMapping[selectedCode]) {
            categorieAuto.value = kfwMapping[selectedCode];
        } else {
            categorieAuto.value = '';
        }
    }
    codeKfw.addEventListener('change', fillCategorieAutoFromCode);
    // Remplir au chargement à partir du code compte déjà sélectionné
    fillCategorieAutoFromCode();
});
</script>
@endpush
@endsection
