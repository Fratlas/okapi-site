@extends('layouts.app')

@section('title', 'Nouveau Bon de Paiement')

@section('content')
<h2 class="mb-4"><i class="bi bi-plus-circle"></i> {{ isset($factureOrigine) && $factureOrigine ? 'Bon de retour (argent non utilisé)' : 'Nouveau Bon de Paiement' }}</h2>

@if(isset($factureOrigine) && $factureOrigine)
<div class="alert alert-info mb-4">
    <i class="bi bi-link-45deg me-2"></i>
    <strong>Ce bon est un retour d'argent non utilisé</strong> lié au bon <a href="{{ route('factures.show', $factureOrigine) }}">#{{ $factureOrigine->numero }}</a>
    ({{ \App\Models\Facture::formatMontant($factureOrigine->montant, $factureOrigine->devise ?? 'USD') }}).
</div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('factures.store') }}" enctype="multipart/form-data">
            @csrf
            @if(isset($factureOrigine) && $factureOrigine)
                <input type="hidden" name="facture_origine_id" value="{{ $factureOrigine->id }}">
            @endif

            {{-- DATE / MONTANT / DEVISE / TAUX --}}
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Date de la dépense *</label>
                    <input type="date" name="date_depense" class="form-control" value="{{ old('date_depense', now()->format('Y-m-d')) }}" required>
                </div>

                <div class="col-md-2 mb-3">
                    <label class="form-label">Montant *</label>
                    <input type="number" step="0.01" name="montant" class="form-control" value="{{ old('montant') }}" placeholder="{{ $factureOrigine ?? null ? 'Montant retourné' : '' }}" required>
                </div>

                <div class="col-md-2 mb-3">
                    <label class="form-label">Devise *</label>
                    <select name="devise" id="devise" class="form-select" required>
                        @foreach(['USD'=>'USD ($)','CDF'=>'CDF (FC)','EUR'=>'EUR (€)'] as $d => $label)
                            <option value="{{ $d }}" {{ old('devise', isset($factureOrigine) && $factureOrigine ? $factureOrigine->devise : 'USD') == $d ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 mb-3" id="taux_wrapper">
                    <label class="form-label">Taux vers CDF *</label>
                    <input type="text" id="taux_display" class="form-control" readonly style="background-color: #e9ecef; color: #000;" placeholder="Détermination automatique...">
                    <input type="hidden" name="taux_vers_cdf" id="taux_vers_cdf">
                    <small class="text-muted" id="taux_info"></small>
                </div>
            </div>

            {{-- CATÉGORIE --}}
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Catégorie *</label>
                    <select class="form-select" id="categorie" name="categorie" required>
                        <option value="">-- Sélectionner une catégorie --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('categorie') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                        <option value="Autre" {{ old('categorie') == 'Autre' ? 'selected' : '' }}>Autre</option>
                    </select>
                </div>

                <div class="col-md-6 mb-3" id="categorie_personnalisee_wrapper" style="display:none">
                    <label class="form-label">Catégorie personnalisée *</label>
                    <input type="text" name="categorie_personnalisee" class="form-control" value="{{ old('categorie_personnalisee', '') }}">
                </div>
            </div>

            {{-- CODE COMPTE / UK Charity cost line --}}
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Code compte</label>
                    <select class="form-select" id="code_kfw" name="code_kfw">
                        <option value="">Sélectionner</option>
                        @php $codeKfwOld = old('code_kfw', isset($factureOrigine) && $factureOrigine ? $factureOrigine->code_kfw : null); @endphp
                        @foreach(array_diff_key(
                            config('kfw_categories.codes', []),
                            array_flip(config('kfw_categories.titles', []))
                        ) as $code => $description)
                            <option value="{{ $code }}" {{ $codeKfwOld == $code ? 'selected' : '' }}>{{ $code }} - {{ $description }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted">Sélectionnez le code pour générer la UK Charity cost line</small>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">UK Charity cost line (auto)</label>
                    <input type="text" id="categorie_auto" name="categorie_auto" class="form-control" readonly style="background-color: #e9ecef; color: #000;" value="{{ old('categorie_auto', isset($factureOrigine) && $factureOrigine ? $factureOrigine->categorie_auto : '') }}">
                    <small class="text-muted">Se remplit automatiquement selon le code compte</small>
                </div>
            </div>

            {{-- MODE DE PAIEMENT --}}
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Mode de paiement *</label>
                    <select class="form-select" id="mode_paiement" name="mode_paiement" required>
                        <option value="">Sélectionner</option>
                        <option value="caisse">Caisse</option>
                        <option value="banque">Banque</option>
                    </select>
                </div>
            </div>

            {{-- CAISSE --}}
            <div class="row" id="caisse_wrapper" style="display:none">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Compte caisse *</label>
                    <select class="form-select" name="banque" id="compte_caisse">
                        <option value="">Sélectionner</option>
                        <option value="Caisse USD">Caisse USD</option>
                        <option value="Caisse CDF">Caisse CDF</option>
                    </select>
                </div>
            </div>

            {{-- BANQUE --}}
            <div class="row" id="banque_wrapper" style="display:none">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Compte bancaire *</label>
                    <select class="form-select" name="banque" id="compte_bancaire">
                        <option value="">Sélectionner</option>
                        <option value="Equity USD">Equity USD</option>
                        <option value="Equity EUR">Equity EUR</option>
                        <option value="Equity Sous-compte USD">Equity Sous-compte USD</option>
                        <option value="Equity CDF">Equity CDF</option>
                        <option value="Rawbank USD">Rawbank USD</option>
                    </select>
                </div>
            </div>

            {{-- PIÈCE JOINTE --}}
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Pièce jointe</label>
                    <input type="file" name="piece_jointe" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                    <small class="text-muted">PDF, JPG, PNG (max 10 Mo)</small>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Date de la pièce jointe</label>
                    <input type="date" name="date_piece_jointe" class="form-control">
                </div>
            </div>

            {{-- DESCRIPTION --}}
            <div class="mb-3">
                <label class="form-label">Description *</label>
                <textarea name="description" class="form-control" rows="4" required>{{ old('description', isset($factureOrigine) && $factureOrigine ? 'Retour d\'argent non utilisé - Bon #' . $factureOrigine->numero : '') }}</textarea>
            </div>

            {{-- ACTIONS --}}
            <div class="d-flex justify-content-between">
                <a href="{{ route('factures.index') }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Annuler
                </a>
                <button class="btn btn-primary">
                    <i class="bi bi-save"></i> Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
@include('partials.safe-file-upload')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // ===== MODE DE PAIEMENT =====
    const mode = document.getElementById('mode_paiement');
    const banque = document.getElementById('banque_wrapper');
    const caisse = document.getElementById('caisse_wrapper');

    if (mode) {
        mode.addEventListener('change', function () {
            const isBanque = this.value === 'banque';
            const isCaisse = this.value === 'caisse';
            if (banque) banque.style.display = isBanque ? 'block' : 'none';
            if (caisse) caisse.style.display = isCaisse ? 'block' : 'none';
            const compteBanque = document.getElementById('compte_bancaire');
            const compteCaisse = document.getElementById('compte_caisse');
            if (compteBanque) compteBanque.disabled = !isBanque;
            if (compteCaisse) compteCaisse.disabled = !isCaisse;
        });
        mode.dispatchEvent(new Event('change'));
    }

    // ===== CATÉGORIE =====
    const categorie = document.getElementById('categorie');
    const catPerso = document.getElementById('categorie_personnalisee_wrapper');

    if (categorie) {
        categorie.addEventListener('change', function () {
            if (catPerso) catPerso.style.display = this.value === 'Autre' ? 'block' : 'none';
            const inputCat = document.querySelector('input[name="categorie_personnalisee"]');
            if (inputCat) {
                if (this.value === 'Autre') {
                    inputCat.setAttribute('required', 'required');
                } else {
                    inputCat.removeAttribute('required');
                }
            }
        });
    }

    // ===== TAUX VERS CDF (VERSION CORRIGÉE) =====
    const devise = document.getElementById('devise');
    const dateDépense = document.querySelector('input[name="date_depense"]');
    const tauxDisplay = document.getElementById('taux_display');
    const tauxInput = document.getElementById('taux_vers_cdf');
    const tauxInfo = document.getElementById('taux_info');
    const tauxWrapper = document.getElementById('taux_wrapper');

    async function fetchAndUpdateTaux() {
        const selectedDevise = devise?.value;
        const selectedDate = dateDépense?.value;
    
        // Cas CDF
        if (selectedDevise === 'CDF') {
            if (tauxWrapper) tauxWrapper.style.display = 'none';
            if (tauxInput) tauxInput.value = '1.0';
            if (tauxDisplay) tauxDisplay.value = '1';
            if (tauxInfo) tauxInfo.textContent = '(1 CDF = 1 CDF)';
            return;
        }
    
        if (tauxWrapper) tauxWrapper.style.display = 'block';
    
        if (!selectedDate || !selectedDevise) {
            if (tauxDisplay) tauxDisplay.value = '';
            if (tauxInput) tauxInput.value = '';
            if (tauxInfo) tauxInfo.textContent = 'Complétez la date et la devise';
            return;
        }
    
        try {
            // 🔥 URL mise à jour – correspond à la route Laravel
            const url = `/get-monthly-rate?currency=${encodeURIComponent(selectedDevise)}&date=${selectedDate}`;
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                }
            });
    
            // Lecture unique du corps
            const data = await response.json();
    
            if (!response.ok) {
                const errorMsg = data.error || data.message || `Erreur ${response.status}`;
                throw new Error(errorMsg);
            }
    
            if (tauxInput) tauxInput.value = data.rate_to_cdf;
            if (tauxDisplay) tauxDisplay.value = data.rate_to_cdf;
            const dateObj = new Date(selectedDate);
            const mois = dateObj.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
            if (tauxInfo) tauxInfo.textContent = `(Taux du mois de ${mois})`;
            if (tauxDisplay) tauxDisplay.style.borderColor = '';
        } catch (err) {
            console.error('Erreur:', err);
            if (tauxDisplay) tauxDisplay.value = '';
            if (tauxInput) tauxInput.value = '';
            if (tauxInfo) tauxInfo.textContent = '❌ ' + err.message;
            if (tauxDisplay) tauxDisplay.style.borderColor = '#dc3545';
        }
    }
    if (dateDépense) dateDépense.addEventListener('change', fetchAndUpdateTaux);
    if (devise) devise.addEventListener('change', fetchAndUpdateTaux);
    fetchAndUpdateTaux();

    // Avant soumission
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', async function (e) {
            if (categorie && categorie.value === '') {
                e.preventDefault();
                alert('Veuillez sélectionner une catégorie.');
                return false;
            }
            if (devise && devise.value !== 'CDF' && (!tauxInput || !tauxInput.value || tauxInput.value === '')) {
                e.preventDefault();
                alert('Le taux vers CDF n\'a pas pu être déterminé. Vérifiez que le taux mensuel est configuré pour cette période.');
                return false;
            }

            const fileInput = form.querySelector('input[name="piece_jointe"]');
            if (fileInput && fileInput.files && fileInput.files.length) {
                e.preventDefault();
                const ok = await window.prepareSafeFileUpload(form, {
                    fileInputName: 'piece_jointe',
                    pathInputName: 'piece_jointe_path',
                    directory: 'factures',
                });
                if (ok) {
                    form.submit();
                }
            }
        });
    }

    // Mapping Code compte -> UK Charity cost line
    const kfwMapping = @json(config('kfw_categories.mapping'));
    const codeKfw = document.getElementById('code_kfw');
    const categorieAuto = document.getElementById('categorie_auto');

    function fillCategorieAutoFromCode() {
        const selectedCode = codeKfw && codeKfw.value;
        if (selectedCode && kfwMapping && kfwMapping[selectedCode]) {
            if (categorieAuto) categorieAuto.value = kfwMapping[selectedCode];
        } else {
            if (categorieAuto) categorieAuto.value = '';
        }
    }
    if (codeKfw) {
        codeKfw.addEventListener('change', fillCategorieAutoFromCode);
        fillCategorieAutoFromCode();
    }
});
</script>
@endpush
@endsection