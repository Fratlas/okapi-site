<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Présentation du budget — {{ implode(', ', $annees) }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            margin: 0;
            padding: 10px;
            font-size: 7px;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #38a238;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .header h1 {
            color: #38a238;
            margin: 0;
            font-size: 13px;
        }
        .header-subtitle {
            font-size: 8px;
            color: #666;
            margin-top: 3px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background-color: #38a238;
            color: white;
            padding: 4px 3px;
            text-align: left;
            font-size: 6px;
            font-weight: bold;
            border: 1px solid #ccc;
        }
        th.text-end { text-align: right; }
        th.subhead {
            background-color: #f0ad4e;
            color: #333;
        }
        td {
            padding: 3px 2px;
            border: 1px solid #ddd;
            font-size: 6px;
            vertical-align: top;
        }
        td.text-end { text-align: right; }
        tr.row-total-ordinaire td,
        tr.row-total-extraordinaire td { background-color: #cfe2ff; font-weight: bold; }
        tr.row-total-combine td { background-color: #d1e7dd; font-weight: bold; }
        tr.row-appui-kfw td { background-color: #fff3cd; }
        tr.row-total-general td { background-color: #f8d7da; font-weight: bold; }
        .commentaire { font-size: 6px; color: #333; }
        .footer {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 2px solid #38a238;
            text-align: center;
            font-size: 7px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>PRÉSENTATION DU BUDGET — VUE MULTI-ANNÉES</h1>
        <p class="header-subtitle">
            Années : {{ implode(', ', $annees) }}
            — Montants en K {{ $deviseAffichage }} (convertis)
            @if($appuiKfw != 0)
                — Appui KfW {{ $yLast }} : {{ number_format($appuiKfw, 0, ',', ' ') }} {{ $deviseAffichage }}
            @endif
            <br>Exporté le {{ now()->format('d/m/Y à H:i') }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 40px;">Code</th>
                <th>Description</th>
                @foreach($annees as $a)
                    <th class="text-end">{{ $a }}<br>(K {{ $deviseAffichage }})</th>
                @endforeach
                @if(count($annees) >= 2)
                    <th class="text-end subhead" colspan="2">{{ $yLast }} vs {{ $y2 }}</th>
                    <th class="text-end subhead" colspan="2">{{ $yLast }} vs {{ $y1 }}</th>
                @endif
                <th>Commentaire</th>
            </tr>
            @if(count($annees) >= 2)
                <tr>
                    <th colspan="{{ 2 + count($annees) }}"></th>
                    <th class="text-end subhead">Val.</th>
                    <th class="text-end subhead">%</th>
                    <th class="text-end subhead">Val.</th>
                    <th class="text-end subhead">%</th>
                    <th></th>
                </tr>
            @endif
        </thead>
        <tbody>
            @foreach($lignes as $ligne)
                @php
                    $rowClass = match($ligne['type']) {
                        'total_ordinaire', 'total_extraordinaire' => 'row-total-ordinaire',
                        'total_combine' => 'row-total-combine',
                        'appui_kfw' => 'row-appui-kfw',
                        'total_general' => 'row-total-general',
                        default => '',
                    };
                @endphp
                <tr class="{{ $rowClass }}">
                    <td><strong>{{ $ligne['code'] }}</strong></td>
                    <td>{{ $ligne['label'] }}</td>
                    @foreach($annees as $a)
                        @php $v = $ligne['annees'][$a] ?? 0; @endphp
                        <td class="text-end">
                            @if($v != 0)
                                {{ number_format($v / 1000, 1, ',', ' ') }}
                            @else
                                —
                            @endif
                        </td>
                    @endforeach
                    @if(count($annees) >= 2)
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
                    @endif
                    <td class="commentaire">{{ $ligne['commentaire'] ?? '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Présentation budgétaire multi-années — Fonds Okapi
    </div>
</body>
</html>
