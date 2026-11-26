@extends('layouts.app')

@section('title', 'Présentation des charges mensuelles')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-graph-up"></i> Présentation des charges mensuelles</h2>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('charges-mensuelles.imprimer', ['annee' => $annee, 'devise' => $deviseCible]) }}" 
           target="_blank" class="btn btn-outline-primary">
            <i class="bi bi-printer"></i> Imprimer (PDF)
        </a>
        <a href="{{ route('charges-mensuelles.telecharger', ['annee' => $annee, 'devise' => $deviseCible]) }}" 
           class="btn btn-primary">
            <i class="bi bi-download"></i> Télécharger PDF
        </a>
        <a href="{{ route('charges-mensuelles.exporter-csv', ['annee' => $annee, 'devise' => $deviseCible, 'view' => 'plan-compte']) }}" 
           class="btn btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet"></i> Exporter CSV
        </a>
    </div>
</div>

{{-- Taux final USD/EUR (conversion des totaux charges & budgets uniquement) --}}
<div class="card mb-4">
    <div class="card-header py-2 d-flex justify-content-between align-items-center"
         data-bs-toggle="collapse"
         data-bs-target="#collapseTauxCharges"
         role="button"
         aria-expanded="true"
         aria-controls="collapseTauxCharges"
         style="cursor: pointer;">
        <span class="fw-semibold">
            <i class="bi bi-currency-exchange me-2"></i>Taux final USD / EUR
        </span>
        <i class="bi bi-chevron-down"></i>
    </div>
    <div id="collapseTauxCharges" class="collapse show">
    <div class="card-body py-3">
        <p class="mb-2 small text-muted">
            Les bons et les colonnes <strong>MVT</strong> (janv. → déc.) utilisent les
            <strong>taux mensuels par période</strong> (tableau ci-dessous).
            Le taux ci-dessous ne s'applique qu'à la colonne <strong>Budget annuel</strong>.
        </p>
        @if(isset($usdToEur))
        @if(auth()->user()?->canAccessAdminFeatures())
        <form method="POST" action="{{ route('charges-mensuelles.configuration-taux.update') }}" class="row g-2 align-items-end mb-3">
            @csrf
            <div class="col-md-4 col-lg-3">
                <label class="form-label small mb-1">1 USD =</label>
                <div class="input-group input-group-sm">
                    <input type="number"
                           name="usd_to_eur"
                           class="form-control"
                           min="0.0001"
                           step="0.0001"
                           value="{{ old('usd_to_eur', $usdToEur) }}"
                           required>
                    <span class="input-group-text">EUR</span>
                </div>
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-sm btn-success">
                    <i class="bi bi-save me-1"></i>Enregistrer le taux
                </button>
            </div>
            <div class="col-12">
                <small class="text-muted">
                    Conversion dollar → euro pour la colonne <strong>Budget annuel</strong> uniquement.
                    Ex. 0,92 signifie un budget de 100&nbsp;USD affiché comme 92&nbsp;EUR.
                </small>
            </div>
        </form>
        @else
        <p class="small mb-3">
            <strong>1 USD =</strong> {{ number_format($usdToEur, 4, ',', ' ') }} EUR
            <span class="text-muted">(≈ 1 EUR = {{ number_format(1 / max($usdToEur, 0.0001), 4, ',', ' ') }} USD)</span>
        </p>
        @endif
        @endif
        @if(isset($tauxMensuelsParMois) && !empty($tauxMensuelsParMois))
        <div class="mt-2 small">
            <strong>Taux mensuels {{ $annee }} (base CDF) — référence des bons/périodes :</strong>
            <div class="table-responsive mt-1">
                <table class="table table-sm table-bordered mb-0" style="font-size: 0.8rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Mois</th>
                            <th class="text-end">USD</th>
                            <th class="text-end">EUR</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(['1'=>'Jan','2'=>'Fév','3'=>'Mar','4'=>'Avr','5'=>'Mai','6'=>'Juin','7'=>'Juil','8'=>'Aoû','9'=>'Sep','10'=>'Oct','11'=>'Nov','12'=>'Déc'] as $m => $lbl)
                        <tr @if(isset($moisFiltre) && (int)$moisFiltre === (int)$m) class="table-info" @elseif(!isset($moisFiltre) && $annee == now()->year && (int)$m === (int)now()->month) class="table-info" @endif>
                            <td>{{ $lbl }}</td>
                            <td class="text-end">{{ number_format($tauxMensuelsParMois[$m]['USD'] ?? 0, 0, ',', ' ') }}</td>
                            <td class="text-end">{{ number_format($tauxMensuelsParMois[$m]['EUR'] ?? 0, 0, ',', ' ') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
    </div>
</div>

{{-- Filtres : Année + Devise cible --}}
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-funnel me-2"></i> Filtres
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('charges-mensuelles.index') }}" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label">Année</label>
                <select name="annee" class="form-select">
                    @for($y = now()->year; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" {{ $annee == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Mois (filtre bons)</label>
                <select name="mois" class="form-select">
                    <option value="">Tous les mois</option>
                    @foreach(['1'=>'Janvier','2'=>'Février','3'=>'Mars','4'=>'Avril','5'=>'Mai','6'=>'Juin','7'=>'Juillet','8'=>'Août','9'=>'Sept.','10'=>'Oct.','11'=>'Nov.','12'=>'Déc.'] as $m => $label)
                        <option value="{{ $m }}" {{ isset($moisFiltre) && (int)$moisFiltre === (int)$m ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <small class="text-muted">Filtrer les bons validés par mois</small>
            </div>
            <div class="col-md-4">
                <label class="form-label d-block">Devise d'affichage finale</label>
                <div class="btn-group" role="group" aria-label="Devise finale">
                    @foreach($currencies as $c)
                    <input type="radio" class="btn-check" name="devise" id="devise-{{ $c }}" value="{{ $c }}"
                           {{ $deviseCible === $c ? 'checked' : '' }} autocomplete="off">
                    <label class="btn btn-outline-primary" for="devise-{{ $c }}">
                        @if($c === 'USD') $ USD @else € EUR @endif
                    </label>
                    @endforeach
                </div>
                <small class="text-muted d-block mt-1">Appliqué aux totaux des tableaux (pas aux lignes de bons)</small>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Appliquer
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Résumé : nombre de bons et données directes (avec filtre par mois et total) --}}
@php
    $bonsListe = collect($bonsUtilises ?? []);
    $nombreBons = $bonsListe->count();
    $bonLimite = 10;
    $afficheLimite = $nombreBons > $bonLimite;
    $moisLabelsCourt = ['1'=>'Janvier','2'=>'Février','3'=>'Mars','4'=>'Avril','5'=>'Mai','6'=>'Juin','7'=>'Juillet','8'=>'Août','9'=>'Septembre','10'=>'Octobre','11'=>'Novembre','12'=>'Décembre'];
@endphp
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-receipt me-2"></i>Données des bons pris en compte
            @if(isset($moisFiltre) && $moisFiltre)
                — {{ $moisLabelsCourt[$moisFiltre] ?? $moisFiltre }} {{ $annee }}
            @else
                — {{ $annee }}
            @endif
        </span>
        <span class="badge bg-primary">{{ $nombreBons }} bon(s) validé(s)
            @if(isset($moisFiltre) && $moisFiltre && isset($totalMois))
                — Total du mois : {{ number_format($totalMois, 2, ',', ' ') }} {{ $deviseCible }}
            @endif
        </span>
    </div>
    <div class="card-body p-0">
        @if($nombreBons > 0)
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead>
                    <tr>
                        <th>N° bon</th>
                        <th>Date dépense</th>
                        <th>Code compte</th>
                        <th class="text-end">Montant</th>
                        <th>Devise</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bonsListe as $index => $bon)
                    <tr @if($index >= $bonLimite) class="bons-supplementaires d-none" @endif>
                        <td>
                            {{ $bon['numero'] }}
                            @if(!empty($bon['est_bon_retour']))
                                <span class="badge bg-info ms-1">Retour</span>
                            @endif
                        </td>
                        <td>{{ \Carbon\Carbon::parse($bon['date_depense'])->format('d/m/Y') }}</td>
                        <td>{{ $bon['code_kfw'] }}</td>
                        <td class="text-end {{ ($bon['montant_original'] ?? 0) < 0 ? 'text-success' : '' }}">{{ number_format($bon['montant_original'], 2, ',', ' ') }}</td>
                        <td>{{ $bon['devise'] ?? 'USD' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                @if(isset($moisFiltre) && $moisFiltre && isset($totalMois) && $nombreBons > 0)
                <tfoot>
                    <tr class="table-success fw-bold">
                        <td colspan="3" class="text-end">Total {{ $moisLabelsCourt[$moisFiltre] ?? '' }} {{ $annee }} (taux final → {{ $deviseCible }})</td>
                        <td class="text-end">{{ number_format($totalMois, 2, ',', ' ') }}</td>
                        <td>{{ $deviseCible }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
        @if($afficheLimite)
        <div class="d-flex justify-content-center py-3">
            <button id="btnVoirPlusBons" type="button" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-down-circle me-1"></i>Afficher les {{ $nombreBons - $bonLimite }} bons restants
            </button>
        </div>
        @endif
        @else
        <p class="text-muted mb-0 p-3">
            @if(isset($moisFiltre) && $moisFiltre)
                Aucun bon validé pour {{ $moisLabelsCourt[$moisFiltre] ?? $moisFiltre }} {{ $annee }}. Changez le mois ou l'année.
            @else
                Aucun bon validé pour l'année {{ $annee }} (ou aucun bon pour votre périmètre). Changez l'année ou vérifiez les validations.
            @endif
        </p>
        @endif
    </div>
</div>

{{-- Plan par compte et par grand groupe : une seule carte avec onglets --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <ul class="nav nav-tabs card-header-tabs mb-0 border-0" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-plan-compte" data-bs-toggle="tab" data-bs-target="#plan-compte" type="button" role="tab">Plan détaillé par compte</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-plan-groupe" data-bs-toggle="tab" data-bs-target="#plan-groupe" type="button" role="tab">Plan mensuel général par grand groupe</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-budget-ord-extra" data-bs-toggle="tab" data-bs-target="#plan-budget-ord-extra" type="button" role="tab">Vue Budget Ordinaire / Extraordinaire</button>
            </li>
        </ul>
        <span class="badge bg-info">Tous les montants en {{ $deviseCible }}</span>
    </div>
    <div class="card-body p-0">
        <div class="tab-content">
            {{-- Onglet 1 : Plan détaillé par compte --}}
            <div class="tab-pane fade show active" id="plan-compte" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-end gap-2 p-2 border-bottom tab-actions">
                    <a href="{{ route('charges-mensuelles.imprimer', ['annee' => $annee, 'devise' => $deviseCible, 'view' => 'plan-compte']) }}"
                       target="_blank" class="btn btn-sm btn-outline-light">
                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                    </a>
                    <a href="{{ route('charges-mensuelles.exporter-csv', ['annee' => $annee, 'devise' => $deviseCible, 'view' => 'plan-compte']) }}"
                       class="btn btn-sm btn-outline-light">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>CSV
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-light" onclick="printTab('plan-compte', 'Plan détaillé par compte')">
                        <i class="bi bi-printer me-1"></i>Imprimer
                    </button>
                </div>
                <div class="charges-scroll-container">
                    <div class="scrollbar-top overflow-auto" id="chargesScrollTop" aria-hidden="true">
                        <div class="scrollbar-spacer" id="chargesScrollSpacer"></div>
                    </div>
                    <div class="charges-scroll-wrapper overflow-auto" id="chargesScrollMain">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0" style="min-width: 1200px;">
                                <thead>
                                    <tr>
                                        <th class="text-nowrap">COMPTE</th>
                                        @foreach($moisLabels as $num => $mois)
                                            <th class="text-end text-nowrap">MVT {{ $mois['abr'] }}</th>
                                        @endforeach
                                        <th class="text-end text-nowrap">SOLDE FIN DÉC.</th>
                                        <th class="text-nowrap">UK Charity cost line</th>
                                        <th class="text-end text-nowrap">Budget annuel ({{ $deviseCible }})</th>
                                        <th class="text-end text-nowrap">% du budget</th>
                                        <th class="text-nowrap">Alerte budget</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lignes as $ligne)
                                    <tr>
                                        <td class="fw-medium">{{ $ligne['compte'] }}</td>
                                        @foreach($moisLabels as $num => $mois)
                                            <td class="text-end">
                                                @php $val = $ligne['mvt'][$num] ?? 0; @endphp
                                                @if($val != 0)
                                                    {{ number_format($val, 2, ',', ' ') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="text-end fw-semibold">
                                            @php $solde = $ligne['mvt']['solde'] ?? 0; @endphp
                                            @if($solde != 0)
                                                {{ number_format($solde, 2, ',', ' ') }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $ligne['categorie_sayer'] }}</td>
                                        <td class="text-end">
                                            @if(isset($ligne['budget']) && $ligne['budget'] > 0)
                                                <div>{{ number_format($ligne['budget'], 2, ',', ' ') }}</div>
                                                <small class="text-muted">{{ $deviseCible }}</small>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if(isset($ligne['taux_utilisation']))
                                                {{ number_format($ligne['taux_utilisation'] * 100, 1, ',', ' ') }} %
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(isset($ligne['niveau_budget']))
                                                @if($ligne['niveau_budget'] === 'danger')
                                                    <span class="badge bg-danger"><i class="bi bi-exclamation-octagon me-1"></i>Dépassement</span>
                                                @elseif($ligne['niveau_budget'] === 'warning')
                                                    <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>Proche du budget</span>
                                                @else
                                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Dans le budget</span>
                                                @endif
                                            @else
                                                <span class="badge bg-secondary"><i class="bi bi-dash me-1"></i>Non défini</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="table-info fw-bold">
                                        <td class="text-nowrap">TOTAL</td>
                                        @php
                                            $totalParMois = [];
                                            foreach($moisLabels as $num => $mois) {
                                                $totalParMois[$num] = 0;
                                                foreach($lignes as $ligne) {
                                                    $totalParMois[$num] += ($ligne['mvt'][$num] ?? 0);
                                                }
                                            }
                                        @endphp
                                        @foreach($moisLabels as $num => $mois)
                                            <td class="text-end">
                                                @php $total = $totalParMois[$num] ?? 0; @endphp
                                                @if($total != 0)
                                                    {{ number_format($total, 2, ',', ' ') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="text-end">

                                            @php $totalSolde = array_reduce($lignes, fn($carry, $ligne) => $carry + ($ligne['mvt']['solde'] ?? 0), 0); @endphp
                                            {{ number_format($totalSolde, 2, ',', ' ') }}
                                        </td>
                                        <td colspan="3"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            {{-- Onglet 2 : Plan mensuel général par grand groupe de comptes --}}
            <div class="tab-pane fade" id="plan-groupe" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-end gap-2 p-2 border-bottom tab-actions">
                    <a href="{{ route('charges-mensuelles.imprimer', ['annee' => $annee, 'devise' => $deviseCible, 'view' => 'plan-groupe']) }}"
                       target="_blank" class="btn btn-sm btn-outline-light">
                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                    </a>
                    <a href="{{ route('charges-mensuelles.exporter-csv', ['annee' => $annee, 'devise' => $deviseCible, 'view' => 'plan-groupe']) }}"
                       class="btn btn-sm btn-outline-light">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>CSV
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-light" onclick="printTab('plan-groupe', 'Plan mensuel général par grand groupe')">
                        <i class="bi bi-printer me-1"></i>Imprimer
                    </button>
                </div>
                @if(!empty($groupes))
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Groupe</th>
                                @foreach($moisLabels as $num => $mois)
                                    <th class="text-end text-nowrap">MVT {{ $mois['abr'] }}</th>
                                @endforeach
                                <th class="text-end text-nowrap">SOLDE FIN DÉC.</th>
                                <th class="text-end text-nowrap">Budget annuel</th>
                                <th class="text-end text-nowrap">% du budget</th>
                                <th class="text-nowrap">Alerte budget</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($groupes as $g)
                                <tr>
                                    <td class="fw-semibold">
                                        {{ $g['compte_label'] }}
                                    </td>
                                    @foreach($moisLabels as $num => $mois)
                                        <td class="text-end">
                                            @php $val = $g['mvt'][$num] ?? 0; @endphp
                                            @if($val != 0)
                                                {{ number_format($val, 2, ',', ' ') }}
                                            @else
                                                -
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="text-end fw-semibold">
                                        @php $soldeG = $g['mvt']['solde'] ?? 0; @endphp
                                        @if($soldeG != 0)
                                            {{ number_format($soldeG, 2, ',', ' ') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if(($g['budget'] ?? 0) > 0)
                                            {{ number_format($g['budget'], 2, ',', ' ') }}
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        @if(isset($g['taux_utilisation']))
                                            {{ number_format($g['taux_utilisation'] * 100, 1, ',', ' ') }} %
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(isset($g['niveau_budget']))
                                            @if($g['niveau_budget'] === 'danger')
                                                <span class="badge bg-danger"><i class="bi bi-exclamation-octagon me-1"></i>Dépassement</span>
                                            @elseif($g['niveau_budget'] === 'warning')
                                                <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle me-1"></i>Proche du budget</span>
                                            @else
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Dans le budget</span>
                                            @endif
                                        @else
                                            <span class="badge bg-secondary"><i class="bi bi-dash me-1"></i>Non défini</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="table-info fw-bold">
                                <td class="text-nowrap">TOTAL GÉNÉRAL</td>
                                @php
                                    $totalGroupParMois = [];
                                    foreach($moisLabels as $num => $mois) {
                                        $totalGroupParMois[$num] = 0;
                                        foreach($groupes as $g) {
                                            $totalGroupParMois[$num] += ($g['mvt'][$num] ?? 0);
                                        }
                                    }
                                @endphp
                                @foreach($moisLabels as $num => $mois)
                                    <td class="text-end">
                                        @php $totalG = $totalGroupParMois[$num] ?? 0; @endphp
                                        @if($totalG != 0)
                                            {{ number_format($totalG, 2, ',', ' ') }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-end fw-bold">
                                    @php $totalGroupSolde = array_reduce($groupes, fn($carry, $g) => $carry + ($g['mvt']['solde'] ?? 0), 0); @endphp
                                    {{ number_format($totalGroupSolde, 2, ',', ' ') }}
                                </td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @else
                <p class="text-muted mb-0 p-4">Aucune donnée à afficher par grand groupe.</p>
                @endif
            </div>
            {{-- Onglet 3 : Vue Budget Ordinaire / Extraordinaire (synthèse) --}}
            <div class="tab-pane fade" id="plan-budget-ord-extra" role="tabpanel">
                <div class="d-flex flex-wrap justify-content-end gap-2 p-2 border-bottom tab-actions">
                    <a href="{{ route('charges-mensuelles.imprimer', ['annee' => $annee, 'devise' => $deviseCible, 'view' => 'plan-budget-ord-extra']) }}"
                       target="_blank" class="btn btn-sm btn-outline-light">
                        <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                    </a>
                    <a href="{{ route('charges-mensuelles.exporter-csv', ['annee' => $annee, 'devise' => $deviseCible, 'view' => 'plan-budget-ord-extra']) }}"
                       class="btn btn-sm btn-outline-light">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>CSV
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-light" onclick="printTab('plan-budget-ord-extra', 'Vue Budget Ordinaire / Extraordinaire')">
                        <i class="bi bi-printer me-1"></i>Imprimer
                    </button>
                </div>
                @php
                    $prefixesOrdinaire = ['1', '2', '3', '4', '5', '6', '7', 'ND'];
                    $prefixesExtraordinaire = ['8'];
                    $groupesOrdinaire = !empty($groupes) ? array_filter($groupes, fn($g, $k) => in_array((string)$k, $prefixesOrdinaire, true), ARRAY_FILTER_USE_BOTH) : [];
                    $groupesExtraordinaire = !empty($groupes) ? array_filter($groupes, fn($g, $k) => in_array((string)$k, $prefixesExtraordinaire, true), ARRAY_FILTER_USE_BOTH) : [];
                    $totalSoldeOrdinaire = array_reduce($groupesOrdinaire, fn($carry, $g) => $carry + ($g['mvt']['solde'] ?? 0), 0);
                    $totalBudgetOrdinaire = array_reduce($groupesOrdinaire, fn($carry, $g) => $carry + ($g['budget'] ?? 0), 0);
                    $totalSoldeExtraordinaire = array_reduce($groupesExtraordinaire, fn($carry, $g) => $carry + ($g['mvt']['solde'] ?? 0), 0);
                    $totalBudgetExtraordinaire = array_reduce($groupesExtraordinaire, fn($carry, $g) => $carry + ($g['budget'] ?? 0), 0);
                    $totalGeneralSolde = $totalSoldeOrdinaire + $totalSoldeExtraordinaire;
                    $totalGeneralBudget = $totalBudgetOrdinaire + $totalBudgetExtraordinaire;
                @endphp
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Groupe</th>
                                @foreach($moisLabels as $num => $mois)
                                    <th class="text-end text-nowrap">MVT {{ $mois['abr'] }}</th>
                                @endforeach
                                <th class="text-end text-nowrap">SOLDE FIN DÉC.</th>
                                <th class="text-end text-nowrap">Budget annuel</th>
                                <th class="text-end text-nowrap">% du budget</th>
                                <th class="text-nowrap">Alerte budget</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($groupesOrdinaire))
                            <tr class="table-warning">
                                <td colspan="{{ 5 + count($moisLabels) }}" class="fw-bold small">Budget Ordinaire</td>
                            </tr>
                            @foreach($groupesOrdinaire as $g)
                                <tr>
                                    <td class="fw-semibold">{{ $g['compte_label'] }}</td>
                                    @foreach($moisLabels as $num => $mois)
                                        <td class="text-end">@php $v = $g['mvt'][$num] ?? 0; @endphp {{ $v != 0 ? number_format($v, 2, ',', ' ') : '-' }}</td>
                                    @endforeach
                                    <td class="text-end fw-semibold">{{ ($s = $g['mvt']['solde'] ?? 0) != 0 ? number_format($s, 2, ',', ' ') : '-' }}</td>
                                    <td class="text-end">{{ ($g['budget'] ?? 0) > 0 ? number_format($g['budget'], 2, ',', ' ') : '—' }}</td>
                                    <td class="text-end">@if(isset($g['taux_utilisation'])){{ number_format($g['taux_utilisation'] * 100, 1, ',', ' ') }} %@else—@endif</td>
                                    <td>
                                        @if(isset($g['niveau_budget']))
                                            @if($g['niveau_budget'] === 'danger')<span class="badge bg-danger">Dépassement</span>
                                            @elseif($g['niveau_budget'] === 'warning')<span class="badge bg-warning text-dark">Proche</span>
                                            @else<span class="badge bg-success">OK</span>@endif
                                        @else<span class="badge bg-secondary">—</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="table-primary fw-bold">
                                <td>Total Budget Ordinaire</td>
                                @foreach($moisLabels as $num => $mois)
                                    @php $valM = 0; foreach ($groupesOrdinaire as $go) { $valM += $go['mvt'][$num] ?? 0; } @endphp
                                    <td class="text-end">{{ $valM != 0 ? number_format($valM, 2, ',', ' ') : '-' }}</td>
                                @endforeach
                                <td class="text-end">{{ $totalSoldeOrdinaire != 0 ? number_format($totalSoldeOrdinaire, 2, ',', ' ') : '-' }}</td>
                                <td class="text-end">{{ $totalBudgetOrdinaire > 0 ? number_format($totalBudgetOrdinaire, 2, ',', ' ') : '—' }}</td>
                                <td class="text-end">—</td>
                                <td>—</td>
                            </tr>
                            @endif
                            @if(!empty($groupesExtraordinaire))
                            <tr class="table-warning">
                                <td colspan="{{ 5 + count($moisLabels) }}" class="fw-bold small">Budget Extraordinaire</td>
                            </tr>
                            @foreach($groupesExtraordinaire as $g)
                                <tr>
                                    <td class="fw-semibold">{{ $g['compte_label'] }}</td>
                                    @foreach($moisLabels as $num => $mois)
                                        <td class="text-end">@php $v = $g['mvt'][$num] ?? 0; @endphp {{ $v != 0 ? number_format($v, 2, ',', ' ') : '-' }}</td>
                                    @endforeach
                                    <td class="text-end fw-semibold">{{ ($s = $g['mvt']['solde'] ?? 0) != 0 ? number_format($s, 2, ',', ' ') : '-' }}</td>
                                    <td class="text-end">{{ ($g['budget'] ?? 0) > 0 ? number_format($g['budget'], 2, ',', ' ') : '—' }}</td>
                                    <td class="text-end">@if(isset($g['taux_utilisation'])){{ number_format($g['taux_utilisation'] * 100, 1, ',', ' ') }} %@else—@endif</td>
                                    <td>
                                        @if(isset($g['niveau_budget']))
                                            @if($g['niveau_budget'] === 'danger')<span class="badge bg-danger">Dépassement</span>
                                            @elseif($g['niveau_budget'] === 'warning')<span class="badge bg-warning text-dark">Proche</span>
                                            @else<span class="badge bg-success">OK</span>@endif
                                        @else<span class="badge bg-secondary">—</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="table-primary fw-bold">
                                <td>Total Budget Extraordinaire</td>
                                @foreach($moisLabels as $num => $mois)
                                    @php $valM = 0; foreach ($groupesExtraordinaire as $go) { $valM += $go['mvt'][$num] ?? 0; } @endphp
                                    <td class="text-end">{{ $valM != 0 ? number_format($valM, 2, ',', ' ') : '-' }}</td>
                                @endforeach
                                <td class="text-end">{{ $totalSoldeExtraordinaire != 0 ? number_format($totalSoldeExtraordinaire, 2, ',', ' ') : '-' }}</td>
                                <td class="text-end">{{ $totalBudgetExtraordinaire > 0 ? number_format($totalBudgetExtraordinaire, 2, ',', ' ') : '—' }}</td>
                                <td class="text-end">—</td>
                                <td>—</td>
                            </tr>
                            @endif
                            @if(!empty($groupes))
                            <tr class="table-success fw-bold">
                                <td>Total général (Ordinaire + Extraordinaire)</td>
                                @foreach($moisLabels as $num => $mois)
                                    @php $valM = 0; foreach ($groupes as $go) { $valM += $go['mvt'][$num] ?? 0; } @endphp
                                    <td class="text-end">{{ $valM != 0 ? number_format($valM, 2, ',', ' ') : '-' }}</td>
                                @endforeach
                                <td class="text-end">{{ $totalGeneralSolde != 0 ? number_format($totalGeneralSolde, 2, ',', ' ') : '-' }}</td>
                                <td class="text-end">{{ $totalGeneralBudget > 0 ? number_format($totalGeneralBudget, 2, ',', ' ') : '—' }}</td>
                                <td class="text-end">—</td>
                                <td>—</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                @if(empty($groupes))
                <p class="text-muted mb-0 p-4">Aucune donnée à afficher.</p>
                @endif
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
.card-header-tabs.nav-tabs .nav-link {
    color: rgba(255,255,255,0.8);
    border-color: transparent;
}
.card-header-tabs.nav-tabs .nav-link:hover {
    color: #fff;
    border-color: transparent;
}
.card-header-tabs.nav-tabs .nav-link.active {
    color: #fff;
    background: rgba(255,255,255,0.15);
    border-color: transparent;
}
.charges-scroll-container {
    position: relative;
}
.scrollbar-top {
    overflow-x: auto;
    overflow-y: hidden;
    height: 12px;
    margin-bottom: 2px;
    -webkit-overflow-scrolling: touch;
}
.scrollbar-top::-webkit-scrollbar,
.charges-scroll-wrapper::-webkit-scrollbar {
    height: 10px;
}
.scrollbar-top::-webkit-scrollbar-track,
.charges-scroll-wrapper::-webkit-scrollbar-track {
    background: var(--bg-dark, #1a252f);
    border-radius: 5px;
}
.scrollbar-top::-webkit-scrollbar-thumb,
.charges-scroll-wrapper::-webkit-scrollbar-thumb {
    background: var(--okapi-green, #38a238);
    border-radius: 5px;
}
.scrollbar-top::-webkit-scrollbar-thumb:hover,
.charges-scroll-wrapper::-webkit-scrollbar-thumb:hover {
    background: var(--okapi-green-dark, #2c7f2c);
}
.charges-scroll-wrapper {
    overflow-x: auto;
    overflow-y: visible;
    -webkit-overflow-scrolling: touch;
}
.scrollbar-spacer {
    height: 1px;
    min-width: 1200px;
}

/* Styles d'impression pour chaque onglet */
@media print {
    @page {
        size: landscape;
        margin: 12mm;
    }
    html, body {
        width: 100%;
        min-height: auto;
        background: white;
        color: #000;
    }
    *, *::before, *::after {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .btn, .tab-actions, .d-flex.justify-content-end, .border-bottom, .bi {
        display: none !important;
    }
    .nav-tabs {
        display: none !important;
    }
    .tab-pane {
        display: none !important;
    }
    .tab-pane.show.active {
        display: block !important;
    }
    .table-responsive,
    .charges-scroll-container,
    .charges-scroll-wrapper {
        overflow: visible !important;
        width: 100% !important;
    }
    .table {
        width: 100% !important;
        min-width: 0 !important;
        border-collapse: collapse;
        font-size: 8px;
    }
    th, td {
        border: 1px solid #ccc !important;
    }
    th {
        background-color: #38a238 !important;
        color: #fff !important;
    }
    h2, .page-title {
        page-break-after: avoid;
    }
    .table {
        page-break-inside: avoid;
    }
}
</style>
@endpush

@push('scripts')
<script>
function printTab(tabId, tabTitle) {
    // Activer l'onglet à imprimer
    var pane = document.getElementById(tabId);
    if (!pane) return;
    
    var bsTab = new bootstrap.Tab(document.querySelector(`[data-bs-target="#${tabId}"]`));
    bsTab.show();
    
    // Attendre un peu le temps que Bootstrap change l'onglet
    setTimeout(function() {
        // Ajouter la classe 'show active' si nécessaire
        document.querySelectorAll('.tab-pane').forEach(function(el) {
            el.classList.remove('show', 'active');
        });
        pane.classList.add('show', 'active');
        
        // Imprimer
        window.print();
    }, 100);
}

document.addEventListener('DOMContentLoaded', function() {
    var scrollTop = document.getElementById('chargesScrollTop');
    var scrollMain = document.getElementById('chargesScrollMain');
    var spacer = document.getElementById('chargesScrollSpacer');
    if (!scrollTop || !scrollMain || !spacer) return;
    var table = scrollMain.querySelector('table');
    if (table) {
        spacer.style.width = table.scrollWidth + 'px';
    }
    function syncScroll(from, to) {
        if (to.scrollLeft !== from.scrollLeft) to.scrollLeft = from.scrollLeft;
    }
    scrollTop.addEventListener('scroll', function() { syncScroll(scrollTop, scrollMain); });
    scrollMain.addEventListener('scroll', function() { syncScroll(scrollMain, scrollTop); });

    var btnVoirPlus = document.getElementById('btnVoirPlusBons');
    if (btnVoirPlus) {
        btnVoirPlus.addEventListener('click', function () {
            var rows = document.querySelectorAll('tr.bons-supplementaires');
            var show = btnVoirPlus.dataset.expanded !== 'true';
            rows.forEach(function(row) {
                row.classList.toggle('d-none', !show);
            });
            btnVoirPlus.dataset.expanded = show ? 'true' : 'false';
            if (show) {
                btnVoirPlus.innerHTML = '<i class="bi bi-arrow-up-circle me-1"></i>Réduire la liste';
            } else {
                btnVoirPlus.innerHTML = '<i class="bi bi-arrow-down-circle me-1"></i>Afficher les ' + rows.length + ' bons restants';
            }
        });
    }
});
</script>
@endpush

<p class="text-muted small mt-3">
    <i class="bi bi-info-circle me-1"></i>
    Colonne COMPTE : code compte. Dernière colonne : UK Charity cost line, dérivée du code compte comme lors de l'établissement du Bon de paiement.
</p>
@endsection
