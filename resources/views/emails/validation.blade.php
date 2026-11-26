<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demande de Validation - Bon de Paiement</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }
        .container {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #38a238;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #38a238;
            margin: 0;
        }
        .info-box {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .info-row {
            margin: 10px 0;
        }
        .info-label {
            font-weight: bold;
            color: #555;
        }
        .buttons {
            text-align: center;
            margin: 30px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 10px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            font-size: 16px;
            transition: all 0.3s;
        }
        .btn-approve {
            background-color: #27ae60;
            color: white;
        }
        .btn-approve:hover {
            background-color: #229954;
        }
        .btn-reject {
            background-color: #e74c3c;
            color: white;
        }
        .btn-reject:hover {
            background-color: #c0392b;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            color: #666;
            font-size: 12px;
        }
        .link-app {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #38a238;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Fonds Okapi</h1>
            <p>Demande de Validation</p>
        </div>

        <p>Bonjour <strong>{{ $validation->validator->name }}</strong>,</p>

        <p>Une nouvelle demande de validation de bon de paiement vous a été assignée.</p>

        <div class="info-box">
            <div class="info-row">
                <span class="info-label">Numéro du bon :</span> {{ $facture->numero }}
            </div>
            <div class="info-row">
                <span class="info-label">Émetteur :</span> {{ $facture->emetteur->name }}
            </div>
            <div class="info-row">
                <span class="info-label">Date de dépense :</span> {{ $facture->date_depense->format('d/m/Y') }}
            </div>
            <div class="info-row">
                <span class="info-label">Montant :</span> {{ \App\Models\Facture::formatMontant($facture->montant, $facture->devise ?? 'USD') }}
            </div>
            <div class="info-row">
                <span class="info-label">Catégorie :</span> {{ $facture->categorie_personnalisee ?? $facture->categorie }}
            </div>
            @if($facture->mode_paiement)
            <div class="info-row">
                <span class="info-label">Mode de paiement :</span> {{ ucfirst($facture->mode_paiement) }}{{ $facture->banque ? ' - ' . $facture->banque : '' }}
            </div>
            @endif
            <div class="info-row">
                <span class="info-label">Description :</span> {{ \Illuminate\Support\Str::limit($facture->description, 100) }}
            </div>
        </div>

        <div class="buttons">
            <a href="{{ $approveUrl }}" class="btn btn-approve">✓ Valider</a>
            <a href="{{ $rejectUrl }}" class="btn btn-reject">✗ Rejeter</a>
        </div>

        <a href="{{ route('factures.show', $facture) }}" class="link-app">
            Voir les détails complets dans l'application →
        </a>

        <div class="footer">
            <p>Ce lien est valide jusqu'à ce que la demande soit traitée.</p>
            <p>Fonds Okapi - Système de Validation des Bons de Paiement</p>
        </div>
    </div>
</body>
</html>
