<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Budgets annuels {{ $annee }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            margin: 0;
            padding: 12px;
            font-size: 9px;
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
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background-color: #38a238;
            color: white;
            padding: 6px 4px;
            text-align: left;
            font-size: 8px;
            font-weight: bold;
        }
        th.text-end { text-align: right; }
        td {
            padding: 5px 4px;
            border-bottom: 1px solid #ddd;
            font-size: 8px;
        }
        td.text-end { text-align: right; }
        tr:nth-child(even) { background-color: #f9f9f9; }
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
        <h1>BUDGETS ANNUELS — {{ $annee }}</h1>
        <p class="header-subtitle">
            Exporté le {{ now()->format('d/m/Y à H:i') }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Code compte</th>
                <th>Description</th>
                <th>UK Charity cost line</th>
                <th class="text-end">Budget annuel</th>
                <th>Devise</th>
            </tr>
        </thead>
        <tbody>
            @foreach($kfwCodes as $code => $description)
                @php $budget = $existing->get($code); @endphp
                <tr>
                    <td><strong>{{ $code }}</strong></td>
                    <td>{{ $description }}</td>
                    <td>{{ $mapping[$code] ?? '-' }}</td>
                    <td class="text-end">
                        @if($budget && (float) $budget->montant > 0)
                            {{ number_format((float) $budget->montant, 2, ',', ' ') }}
                        @else
                            —
                        @endif
                    </td>
                    <td>{{ $budget ? $budget->devise : 'EUR' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Budgets annuels par code compte — Fonds Okapi — {{ $annee }}
    </div>
</body>
</html>
