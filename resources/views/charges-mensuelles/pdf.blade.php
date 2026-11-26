<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Présentation des charges mensuelles {{ $annee }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            margin: 0;
            padding: 12px;
            font-size: 8px;
            width: 100%;
            background: white;
            color: #000;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #38a238;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .header h1 {
            color: #38a238;
            margin: 0;
            font-size: 14px;
        }
        .header-subtitle {
            font-size: 9px;
            color: #666;
            margin-top: 4px;
        }
        .badge-devise {
            background-color: #17a2b8;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8px;
        }
        th {
            background-color: #38a238;
            color: white;
            padding: 5px 3px;
            text-align: left;
            font-size: 7px;
            font-weight: bold;
            border: 1px solid #ccc;
        }
        th.text-end { text-align: right; }
        td {
            padding: 4px 3px;
            border: 1px solid #ccc;
            font-size: 7px;
        }
        td.text-end { text-align: right; }
        tfoot td {
            background-color: #e8f5e9;
            font-weight: bold;
        }
        .footer {
            margin-top: 15px;
            padding-top: 8px;
            border-top: 2px solid #38a238;
            text-align: center;
            font-size: 8px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>PRÉSENTATION DES CHARGES MENSUELLES — {{ $annee }}</h1>
        <p class="header-subtitle">
            Tous les montants en <span class="badge-devise">{{ $deviseCible }}</span>
            — Exporté le {{ now()->format('d/m/Y à H:i') }} par {{ $user->name }}
        </p>
    </div>

    {{-- Plan détaillé par compte --}}
    @if(($exportView ?? 'plan-compte') === 'plan-compte')
    <table>
        <thead>
            <tr>
                <th>COMPTE</th>
                @foreach($moisLabels as $num => $mois)
                    <th class="text-end">MVT {{ $mois['abr'] }}</th>
                @endforeach
                <th class="text-end">SOLDE FIN DÉC.</th>
                <th>UK Charity cost line</th>
                <th class="text-end">Budget annuel</th>
                <th class="text-end">% du budget</th>
            </tr>
        </thead>
        <tbody>
            @foreach($lignes as $ligne)
            <tr>
                <td>{{ $ligne['compte'] }}</td>
                @foreach($moisLabels as $num => $mois)
                    <td class="text-end">
                        @php $val = $ligne['mvt'][$num] ?? 0; @endphp
                        {{ $val != 0 ? number_format($val, 2, ',', ' ') : '-' }}
                    </td>
                @endforeach
                <td class="text-end">
                    @php $solde = $ligne['mvt']['solde'] ?? 0; @endphp
                    {{ $solde != 0 ? number_format($solde, 2, ',', ' ') : '-' }}
                </td>
                <td>{{ $ligne['categorie_sayer'] }}</td>
                <td class="text-end">{{ isset($ligne['budget']) && $ligne['budget'] > 0 ? number_format($ligne['budget'], 2, ',', ' ') : '—' }}</td>
                <td class="text-end">@if(isset($ligne['taux_utilisation'])){{ number_format($ligne['taux_utilisation'] * 100, 1, ',', ' ') }} %@else—@endif</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td><strong>TOTAL</strong></td>
                @php
                    $totalParMois = [];
                    foreach($moisLabels as $num => $mois) {
                        $totalParMois[$num] = 0;
                        foreach($lignes as $ligne) {
                            $totalParMois[$num] += ($ligne['mvt'][$num] ?? 0);
                        }
                    }
                    $totalSolde = array_reduce($lignes, fn($carry, $ligne) => $carry + ($ligne['mvt']['solde'] ?? 0), 0);
                @endphp
                @foreach($moisLabels as $num => $mois)
                    @php $total = $totalParMois[$num] ?? 0; @endphp
                    <td class="text-end"><strong>{{ $total != 0 ? number_format($total, 2, ',', ' ') : '-' }}</strong></td>
                @endforeach
                <td class="text-end"><strong>{{ $totalSolde != 0 ? number_format($totalSolde, 2, ',', ' ') : '-' }}</strong></td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>

    {{-- Plan mensuel général par grand groupe --}}
    @elseif(($exportView ?? 'plan-compte') === 'plan-groupe')
    <table>
        <thead>
            <tr>
                <th>Groupe</th>
                @foreach($moisLabels as $num => $mois)
                    <th class="text-end">MVT {{ $mois['abr'] }}</th>
                @endforeach
                <th class="text-end">SOLDE FIN DÉC.</th>
                <th class="text-end">Budget annuel</th>
                <th class="text-end">% du budget</th>
            </tr>
        </thead>
        <tbody>
            @foreach($groupes as $g)
            <tr>
                <td><strong>{{ $g['compte_label'] }}</strong></td>
                @foreach($moisLabels as $num => $mois)
                    <td class="text-end">
                        @php $val = $g['mvt'][$num] ?? 0; @endphp
                        {{ $val != 0 ? number_format($val, 2, ',', ' ') : '-' }}
                    </td>
                @endforeach
                <td class="text-end">
                    @php $soldeG = $g['mvt']['solde'] ?? 0; @endphp
                    {{ $soldeG != 0 ? number_format($soldeG, 2, ',', ' ') : '-' }}
                </td>
                <td class="text-end">{{ ($g['budget'] ?? 0) > 0 ? number_format($g['budget'], 2, ',', ' ') : '—' }}</td>
                <td class="text-end">@if(isset($g['taux_utilisation'])){{ number_format($g['taux_utilisation'] * 100, 1, ',', ' ') }} %@else—@endif</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td><strong>TOTAL GENERAL</strong></td>
                @php
                    $totalGroupParMois = [];
                    foreach($moisLabels as $num => $mois) {
                        $totalGroupParMois[$num] = 0;
                        foreach($groupes as $g) {
                            $totalGroupParMois[$num] += ($g['mvt'][$num] ?? 0);
                        }
                    }
                    $totalGroupSolde = array_reduce($groupes, fn($carry, $g) => $carry + ($g['mvt']['solde'] ?? 0), 0);
                @endphp
                @foreach($moisLabels as $num => $mois)
                    @php $totalG = $totalGroupParMois[$num] ?? 0; @endphp
                    <td class="text-end"><strong>{{ $totalG != 0 ? number_format($totalG, 2, ',', ' ') : '-' }}</strong></td>
                @endforeach
                <td class="text-end"><strong>{{ $totalGroupSolde != 0 ? number_format($totalGroupSolde, 2, ',', ' ') : '-' }}</strong></td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    {{-- Vue Budget Ordinaire / Extraordinaire --}}
    @elseif(($exportView ?? 'plan-compte') === 'plan-budget-ord-extra')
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
    <table>
        <thead>
            <tr>
                <th>Groupe</th>
                @foreach($moisLabels as $num => $mois)
                    <th class="text-end">MVT {{ $mois['abr'] }}</th>
                @endforeach
                <th class="text-end">SOLDE FIN DÉC.</th>
                <th class="text-end">Budget annuel</th>
                <th class="text-end">% du budget</th>
            </tr>
        </thead>
        <tbody>
            @if(!empty($groupesOrdinaire))
            <tr class="table-warning">
                <td colspan="{{ 5 + count($moisLabels) }}"><strong>Budget Ordinaire</strong></td>
            </tr>
            @foreach($groupesOrdinaire as $g)
                <tr>
                    <td>{{ $g['compte_label'] }}</td>
                    @foreach($moisLabels as $num => $mois)
                        <td class="text-end">@php $v = $g['mvt'][$num] ?? 0; @endphp {{ $v != 0 ? number_format($v, 2, ',', ' ') : '-' }}</td>
                    @endforeach
                    <td class="text-end">{{ ($s = $g['mvt']['solde'] ?? 0) != 0 ? number_format($s, 2, ',', ' ') : '-' }}</td>
                    <td class="text-end">{{ ($g['budget'] ?? 0) > 0 ? number_format($g['budget'], 2, ',', ' ') : '—' }}</td>
                    <td class="text-end">@if(isset($g['taux_utilisation'])){{ number_format($g['taux_utilisation'] * 100, 1, ',', ' ') }} %@else—@endif</td>
                </tr>
            @endforeach
            <tr class="table-primary">
                <td><strong>Total Budget Ordinaire</strong></td>
                @foreach($moisLabels as $num => $mois)
                    @php $valM = 0; foreach ($groupesOrdinaire as $go) { $valM += $go['mvt'][$num] ?? 0; } @endphp
                    <td class="text-end"><strong>{{ $valM != 0 ? number_format($valM, 2, ',', ' ') : '-' }}</strong></td>
                @endforeach
                <td class="text-end"><strong>{{ $totalSoldeOrdinaire != 0 ? number_format($totalSoldeOrdinaire, 2, ',', ' ') : '-' }}</strong></td>
                <td class="text-end"><strong>{{ $totalBudgetOrdinaire > 0 ? number_format($totalBudgetOrdinaire, 2, ',', ' ') : '—' }}</strong></td>
                <td class="text-end">—</td>
            </tr>
            @endif
            @if(!empty($groupesExtraordinaire))
            <tr class="table-warning">
                <td colspan="{{ 5 + count($moisLabels) }}"><strong>Budget Extraordinaire</strong></td>
            </tr>
            @foreach($groupesExtraordinaire as $g)
                <tr>
                    <td>{{ $g['compte_label'] }}</td>
                    @foreach($moisLabels as $num => $mois)
                        <td class="text-end">@php $v = $g['mvt'][$num] ?? 0; @endphp {{ $v != 0 ? number_format($v, 2, ',', ' ') : '-' }}</td>
                    @endforeach
                    <td class="text-end">{{ ($s = $g['mvt']['solde'] ?? 0) != 0 ? number_format($s, 2, ',', ' ') : '-' }}</td>
                    <td class="text-end">{{ ($g['budget'] ?? 0) > 0 ? number_format($g['budget'], 2, ',', ' ') : '—' }}</td>
                    <td class="text-end">@if(isset($g['taux_utilisation'])){{ number_format($g['taux_utilisation'] * 100, 1, ',', ' ') }} %@else—@endif</td>
                </tr>
            @endforeach
            <tr class="table-primary">
                <td><strong>Total Budget Extraordinaire</strong></td>
                @foreach($moisLabels as $num => $mois)
                    @php $valM = 0; foreach ($groupesExtraordinaire as $go) { $valM += $go['mvt'][$num] ?? 0; } @endphp
                    <td class="text-end"><strong>{{ $valM != 0 ? number_format($valM, 2, ',', ' ') : '-' }}</strong></td>
                @endforeach
                <td class="text-end"><strong>{{ $totalSoldeExtraordinaire != 0 ? number_format($totalSoldeExtraordinaire, 2, ',', ' ') : '-' }}</strong></td>
                <td class="text-end"><strong>{{ $totalBudgetExtraordinaire > 0 ? number_format($totalBudgetExtraordinaire, 2, ',', ' ') : '—' }}</strong></td>
                <td class="text-end">—</td>
            </tr>
            @endif
            @if(!empty($groupes))
            <tr class="table-success">
                <td><strong>Total général</strong></td>
                @foreach($moisLabels as $num => $mois)
                    @php $valM = 0; foreach ($groupes as $go) { $valM += $go['mvt'][$num] ?? 0; } @endphp
                    <td class="text-end"><strong>{{ $valM != 0 ? number_format($valM, 2, ',', ' ') : '-' }}</strong></td>
                @endforeach
                <td class="text-end"><strong>{{ $totalGeneralSolde != 0 ? number_format($totalGeneralSolde, 2, ',', ' ') : '-' }}</strong></td>
                <td class="text-end"><strong>{{ $totalGeneralBudget > 0 ? number_format($totalGeneralBudget, 2, ',', ' ') : '—' }}</strong></td>
                <td class="text-end">—</td>
            </tr>
            @endif
        </tbody>
    </table>
    @endif
</body>
</html>
