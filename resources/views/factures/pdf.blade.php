<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Bon de Paiement {{ $facture->numero }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 15px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #38a238;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .header h1 {
            color: #38a238;
            margin: 0;
            font-size: 18px;
        }
        .header img {
            height: 50px;
            max-width: 150px;
            margin-bottom: 8px;
            display: block;
            margin-left: auto;
            margin-right: auto;
        }
        .header p {
            margin-top: 5px;
            font-size: 10px;
            color: #666;
        }
        .badge-validated {
            background-color: #198754;
            color: white;
            padding: 4px 12px;
            border-radius: 3px;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .info-section {
            margin-bottom: 15px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #eee;
            font-size: 10px;
        }
        .info-label {
            font-weight: bold;
            width: 40%;
        }
        .info-value {
            width: 60%;
        }
        .amount-section {
            background-color: #f8f9fa;
            padding: 12px;
            border-radius: 3px;
            margin-top: 15px;
        }
        .amount-total {
            font-size: 18px;
            font-weight: bold;
            color: #38a238;
            text-align: right;
        }
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #38a238;
            text-align: center;
            font-size: 9px;
            color: #666;
        }
        .signature-section {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
        }
        .signature-box {
            border-top: 1px solid #333;
            width: 200px;
            padding-top: 5px;
            font-size: 9px;
        }
        .two-columns {
            display: flex;
            gap: 20px;
        }
        .column {
            flex: 1;
        }
    </style>
</head>
<body>
    <div class="header">
        @php
            // Convertir l'image en base64 pour DomPDF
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
            <img src="{{ $logoBase64 }}" alt="Fonds Okapi" style="height: 80px; max-width: 200px; display: block; margin: 0 auto 15px;">
        @endif
        <p style="margin-top: 10px; font-size: 14px; color: #666;">Demande de décaissement validée</p>
    </div>

    <div class="badge-validated">
        BON DE PAIEMENT VALIDÉ
    </div>

    <div class="two-columns">
        <div class="column">
            <div class="info-section">
                <div class="info-row">
                    <div class="info-label">Numéro:</div>
                    <div class="info-value">{{ $facture->numero }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Date de dépense:</div>
                    <div class="info-value">{{ $facture->date_depense->format('d/m/Y') }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Émetteur:</div>
                    <div class="info-value">{{ $facture->emetteur->name }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Catégorie:</div>
                    <div class="info-value">{{ $facture->categorie_personnalisee ?? $facture->categorie }}</div>
                </div>
                @if($facture->code_kfw)
                <div class="info-row">
                    <div class="info-label">Code compte:</div>
                    <div class="info-value">{{ $facture->code_kfw }}</div>
                </div>
                @endif
                @if($facture->categorie_auto)
                <div class="info-row">
                    <div class="info-label">UK Charity cost line:</div>
                    <div class="info-value">{{ $facture->categorie_auto }}</div>
                </div>
                @endif
                @if($facture->taux_vers_cdf)
                <div class="info-row">
                    <div class="info-label">Taux à l'émission:</div>
                    <div class="info-value">1 {{ $facture->devise }} = {{ number_format($facture->taux_vers_cdf, 4, ',', ' ') }} CDF</div>
                </div>
                @endif
                @if($facture->mode_paiement)
                <div class="info-row">
                    <div class="info-label">Mode de paiement:</div>
                    <div class="info-value">{{ ucfirst($facture->mode_paiement) }}{{ $facture->banque ? ' - ' . $facture->banque : '' }}</div>
                </div>
                @endif
            </div>
        </div>
        <div class="column">
            <div class="info-section">
                <div class="info-row">
                    <div class="info-label">Validateur:</div>
                    <div class="info-value">{{ $facture->validateur->name ?? '-' }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Date de validation:</div>
                    <div class="info-value">{{ $facture->date_validation ? $facture->date_validation->format('d/m/Y à H:i') : '-' }}</div>
                </div>
                @if($facture->commentaire_validation)
                <div class="info-row">
                    <div class="info-label">Commentaire:</div>
                    <div class="info-value" style="font-size: 9px;">{{ Str::limit($facture->commentaire_validation, 50) }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>
    <div class="info-section">
        <div class="info-row">
            <div class="info-label">Description:</div>
            <div class="info-value" style="font-size: 9px;">{{ Str::limit($facture->description, 100) }}</div>
        </div>
    </div>

    <div class="amount-section">
        <div class="amount-total">
            Montant total: {{ \App\Models\Facture::formatMontant($facture->montant, $facture->devise ?? 'USD') }}
        </div>
        <div class="info-row" style="margin-top: 10px;">
            <div class="info-label">Devise:</div>
            <div class="info-value">
                {{ \App\Models\Facture::deviseLabel($facture->devise ?? 'USD') }}
            </div>
        </div>
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <strong>Préparé par:</strong><br>
            {{ $facture->emetteur->name ?? '-' }}
        </div>
        <div class="signature-box">
            <strong>Approuvé par:</strong><br>
            {{ $facture->validateur->name ?? '-' }}<br>
            Le {{ $facture->date_validation ? $facture->date_validation->format('d/m/Y à H:i') : '-' }}
        </div>
    </div>

    <div class="footer">
        <p>Document généré le {{ now()->format('d/m/Y à H:i') }}</p>
        <p>Fonds Okapi - Système de Validation des Bons de Paiement</p>
    </div>
</body>
</html>
