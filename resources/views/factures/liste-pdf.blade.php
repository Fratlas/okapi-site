<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Liste des Bons de Paiement</title>
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            margin: 0;
            padding: 15px;
            font-size: 10px;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #38a238;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #38a238;
            margin: 0;
            font-size: 18px;
        }
        .header img {
            height: 60px;
            max-width: 150px;
            margin-bottom: 10px;
        }
        .header-subtitle {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        .filters-section {
            background-color: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 9px;
        }
        .filters-section strong {
            color: #38a238;
        }
        .filters-row {
            display: inline-block;
            margin-right: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th {
            background-color: #38a238;
            color: white;
            padding: 8px 5px;
            text-align: left;
            font-size: 9px;
            font-weight: bold;
        }
        td {
            padding: 6px 5px;
            border-bottom: 1px solid #ddd;
            font-size: 9px;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        tr:hover {
            background-color: #f5f5f5;
        }
        .badge {
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
            color: white;
        }
        .badge-success { background-color: #198754; }
        .badge-danger { background-color: #dc3545; }
        .badge-warning { background-color: #ffc107; color: #000; }
        .badge-secondary { background-color: #6c757d; }
        .badge-primary { background-color: #0d6efd; }
        .badge-info { background-color: #0dcaf0; color: #000; }
        .montant {
            font-weight: bold;
            text-align: right;
        }
        .totaux-section {
            background-color: #e8f5e9;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            border: 2px solid #38a238;
        }
        .totaux-title {
            font-size: 12px;
            font-weight: bold;
            color: #38a238;
            margin-bottom: 10px;
        }
        .totaux-row {
            display: inline-block;
            margin-right: 40px;
            font-size: 11px;
        }
        .totaux-amount {
            font-size: 14px;
            font-weight: bold;
            color: #38a238;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 2px solid #38a238;
            text-align: center;
            font-size: 9px;
            color: #666;
        }
        .page-info {
            font-size: 8px;
            color: #999;
            text-align: right;
            margin-bottom: 10px;
        }
        .no-data {
            text-align: center;
            padding: 30px;
            color: #666;
            font-style: italic;
        }
        .count-badge {
            background-color: #38a238;
            color: white;
            padding: 3px 10px;
            border-radius: 10px;
            font-size: 10px;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        @php
            $logoPath1 = public_path('images/okapi.png');
            $logoPath2 = base_path('public/images/okapi.png');
            $logoPath = file_exists($logoPath1) ? $logoPath1 : (file_exists($logoPath2) ? $logoPath2 : null);
            $logoBase64 = null;
            if ($logoPath && file_exists($logoPath)) {
                $imageData = file_get_contents($logoPath);
                $logoBase64 = 'data:image/png;base64,' . base64_encode($imageData);
            }
        @endphp
        @if($logoBase64)
            <img src="{{ $logoBase64 }}" alt="Fonds Okapi">
        @endif
        <h1>Liste des Bons de Paiement <span class="count-badge">{{ $factures->count() }} bon(s)</span></h1>
        <p class="header-subtitle">Exporté le {{ now()->format('d/m/Y à H:i') }} par {{ $user->name }}</p>
    </div>

    @if(!empty(array_filter($filters)))
    <div class="filters-section">
        <strong>Filtres appliqués :</strong>
        @if(!empty($filters['date_debut']))
            <span class="filters-row">📅 Du: {{ \Carbon\Carbon::parse($filters['date_debut'])->format('d/m/Y') }}</span>
        @endif
        @if(!empty($filters['date_fin']))
            <span class="filters-row">📅 Au: {{ \Carbon\Carbon::parse($filters['date_fin'])->format('d/m/Y') }}</span>
        @endif
        @if(!empty($filters['statut']))
            <span class="filters-row">📊 Statut: {{ ucfirst($filters['statut']) }}</span>
        @endif
        @if(!empty($filters['categorie']))
            <span class="filters-row">📁 Catégorie: {{ $filters['categorie'] }}</span>
        @endif
        @if(!empty($filters['devise']))
            <span class="filters-row">💱 Devise: {{ $filters['devise'] }}</span>
        @endif
        @if(!empty($filters['search']))
            <span class="filters-row">🔍 Recherche: "{{ $filters['search'] }}"</span>
        @endif
    </div>
    @endif

    @if($factures->count() > 0)
    <table>
        <thead>
            <tr>
                <th style="width: 12%;">Numéro</th>
                <th style="width: 10%;">Émetteur</th>
                <th style="width: 8%;">Date Dépense</th>
                <th style="width: 10%;">Montant</th>
                <th style="width: 6%;">Devise</th>
                <th style="width: 10%;">Catégorie</th>
                <th style="width: 20%;">Description</th>
                <th style="width: 8%;">Statut</th>
                <th style="width: 8%;">Validateur</th>
                <th style="width: 8%;">Date Valid.</th>
            </tr>
        </thead>
        <tbody>
            @foreach($factures as $facture)
            <tr>
                <td>{{ $facture->numero }}</td>
                <td>{{ $facture->emetteur->name ?? '-' }}</td>
                <td>{{ $facture->date_depense->format('d/m/Y') }}</td>
                <td class="montant">{{ number_format($facture->montant, 2, ',', ' ') }}</td>
                <td>
                    @php($devise = $facture->devise ?? 'USD')
                    <span class="badge badge-{{ $devise === 'USD' ? 'primary' : ($devise === 'EUR' ? 'info' : 'warning') }}">
                        {{ \App\Models\Facture::deviseLabel($devise) }}
                    </span>
                </td>
                <td>{{ $facture->categorie }}</td>
                <td>{{ \Illuminate\Support\Str::limit($facture->description, 40) }}</td>
                <td>
                    @if($facture->statut === 'validée')
                        <span class="badge badge-success">Validée</span>
                    @elseif($facture->statut === 'rejetée')
                        <span class="badge badge-danger">Rejetée</span>
                    @elseif($facture->statut === 'soumise')
                        <span class="badge badge-warning">Soumise</span>
                    @else
                        <span class="badge badge-secondary">Brouillon</span>
                    @endif
                </td>
                <td>{{ $facture->validateur->name ?? '-' }}</td>
                <td>{{ $facture->date_validation ? $facture->date_validation->format('d/m/Y') : '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totaux-section">
        <div class="totaux-title">📊 Récapitulatif des Montants</div>
        <div class="totaux-row">
            <strong>Total USD:</strong> 
            <span class="totaux-amount">{{ number_format($totaux['USD'], 2, ',', ' ') }} $</span>
        </div>
        <div class="totaux-row">
            <strong>Total CDF:</strong> 
            <span class="totaux-amount">{{ number_format($totaux['CDF'], 2, ',', ' ') }} FC</span>
        </div>
        <div class="totaux-row">
            <strong>Nombre de bons:</strong> 
            <span class="totaux-amount">{{ $factures->count() }}</span>
        </div>
        <div class="totaux-row">
            <strong>Validés:</strong> 
            <span class="totaux-amount">{{ $factures->where('statut', 'validée')->count() }}</span>
        </div>
        <div class="totaux-row">
            <strong>En attente:</strong> 
            <span class="totaux-amount">{{ $factures->where('statut', 'soumise')->count() }}</span>
        </div>
    </div>
    @else
    <div class="no-data">
        Aucun bon de paiement ne correspond aux critères de recherche.
    </div>
    @endif

    <div class="footer">
        <p>Document généré automatiquement le {{ now()->format('d/m/Y à H:i') }}</p>
        <p>Fonds Okapi - Système de Validation des Bons de Paiement</p>
        <p style="font-size: 8px; color: #999;">Ce document est un export de données et ne constitue pas un document officiel.</p>
    </div>
</body>
</html>
