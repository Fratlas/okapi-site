<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fonds Okapi - Gestion des Bons de Paiement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --okapi-green: #38a238;
            --okapi-green-dark: #2c7f2c;
            --okapi-green-light: #4bc44b;
            --okapi-gold: #d4af37;
            --okapi-cream: #f8f5e8;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            overflow-x: hidden;
            background: linear-gradient(135deg, #0f1419 0%, #1a252f 50%, #0f1419 100%);
            min-height: 100vh;
        }

        /* Header */
        .main-header {
            background: linear-gradient(135deg, var(--okapi-green) 0%, var(--okapi-green-dark) 100%);
            padding: 1rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 4px 30px rgba(56, 162, 56, 0.4);
            animation: slideDown 0.8s ease-out;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        .logo-wrapper {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo-wrapper img {
            height: 50px;
            filter: brightness(0) invert(1);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .brand-name {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .header-actions .btn-login {
            background: rgba(255, 255, 255, 0.15);
            border: 2px solid white;
            color: white;
            padding: 0.6rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .header-actions .btn-login:hover {
            background: white;
            color: var(--okapi-green);
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(255, 255, 255, 0.3);
        }

        /* Hero Section */
        .hero-section {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            padding-top: 80px;
            overflow: hidden;
        }

        /* Animated Background */
        .animated-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }

        .floating-shape {
            position: absolute;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-light));
            opacity: 0.1;
            animation: float 20s infinite ease-in-out;
        }

        .floating-shape:nth-child(1) {
            width: 400px;
            height: 400px;
            top: -100px;
            left: -100px;
            animation-delay: 0s;
        }

        .floating-shape:nth-child(2) {
            width: 300px;
            height: 300px;
            top: 50%;
            right: -50px;
            animation-delay: -5s;
        }

        .floating-shape:nth-child(3) {
            width: 200px;
            height: 200px;
            bottom: 10%;
            left: 10%;
            animation-delay: -10s;
        }

        .floating-shape:nth-child(4) {
            width: 150px;
            height: 150px;
            top: 30%;
            left: 30%;
            animation-delay: -15s;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0) rotate(0deg) scale(1);
            }
            25% {
                transform: translateY(-30px) rotate(90deg) scale(1.1);
            }
            50% {
                transform: translateY(0) rotate(180deg) scale(1);
            }
            75% {
                transform: translateY(30px) rotate(270deg) scale(0.9);
            }
        }

        /* Grid pattern overlay */
        .grid-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(56, 162, 56, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(56, 162, 56, 0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: gridMove 20s linear infinite;
        }

        @keyframes gridMove {
            0% { transform: translateX(0) translateY(0); }
            100% { transform: translateX(50px) translateY(50px); }
        }

        .hero-content {
            text-align: center;
            z-index: 10;
            max-width: 900px;
            padding: 2rem;
        }

        .hero-badge {
            display: inline-block;
            background: linear-gradient(135deg, var(--okapi-gold), #f0c850);
            color: #1a1a1a;
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 2rem;
            animation: fadeInUp 0.8s ease-out 0.2s both;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1.5rem;
            line-height: 1.2;
            animation: fadeInUp 0.8s ease-out 0.4s both;
        }

        .hero-title .highlight {
            background: linear-gradient(135deg, var(--okapi-green-light), var(--okapi-gold));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-subtitle {
            font-size: 1.3rem;
            color: rgba(255, 255, 255, 0.7);
            margin-bottom: 3rem;
            line-height: 1.8;
            animation: fadeInUp 0.8s ease-out 0.6s both;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero-buttons {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            animation: fadeInUp 0.8s ease-out 0.8s both;
            flex-wrap: wrap;
        }

        .btn-hero-primary {
            background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark));
            color: white;
            padding: 1rem 3rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.4s ease;
            box-shadow: 0 10px 40px rgba(56, 162, 56, 0.4);
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn-hero-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }

        .btn-hero-primary:hover::before {
            left: 100%;
        }

        .btn-hero-primary:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(56, 162, 56, 0.5);
            color: white;
        }

        .btn-hero-secondary {
            background: transparent;
            color: white;
            padding: 1rem 3rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.4s ease;
            border: 2px solid rgba(255, 255, 255, 0.3);
        }

        .btn-hero-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: white;
            color: white;
            transform: translateY(-5px);
        }

        /* Features Section */
        .features-section {
            padding: 8rem 0;
            background: linear-gradient(180deg, #0f1419 0%, #1a252f 100%);
            position: relative;
        }

        .section-header {
            text-align: center;
            margin-bottom: 5rem;
        }

        .section-tag {
            display: inline-block;
            background: rgba(56, 162, 56, 0.2);
            color: var(--okapi-green-light);
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .section-title {
            font-size: 2.8rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1rem;
        }

        .section-subtitle {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.6);
            max-width: 600px;
            margin: 0 auto;
        }

        .feature-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 2.5rem;
            transition: all 0.4s ease;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--okapi-green), var(--okapi-gold));
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.4s ease;
        }

        .feature-card:hover::before {
            transform: scaleX(1);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            background: linear-gradient(145deg, rgba(56, 162, 56, 0.1), rgba(255, 255, 255, 0.05));
            border-color: rgba(56, 162, 56, 0.3);
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
        }

        .feature-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
            color: white;
            transition: all 0.4s ease;
        }

        .feature-card:hover .feature-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 15px 40px rgba(56, 162, 56, 0.4);
        }

        .feature-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1rem;
        }

        .feature-desc {
            color: rgba(255, 255, 255, 0.6);
            line-height: 1.7;
            font-size: 0.95rem;
        }

        /* Stats Section */
        .stats-section {
            padding: 6rem 0;
            background: linear-gradient(135deg, var(--okapi-green) 0%, var(--okapi-green-dark) 100%);
            position: relative;
            overflow: hidden;
        }

        .stats-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 600px;
            height: 600px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }

        .stat-item {
            text-align: center;
            padding: 2rem;
        }

        .stat-number {
            font-size: 4rem;
            font-weight: 800;
            color: white;
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.8);
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        /* Process Section */
        .process-section {
            padding: 8rem 0;
            background: #0f1419;
        }

        .process-step {
            text-align: center;
            padding: 2rem;
            position: relative;
        }

        .step-number {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 800;
            color: white;
            margin: 0 auto 1.5rem;
            position: relative;
            z-index: 2;
            box-shadow: 0 10px 40px rgba(56, 162, 56, 0.3);
        }

        .step-connector {
            position: absolute;
            top: 40px;
            left: 60%;
            width: 80%;
            height: 3px;
            background: linear-gradient(90deg, var(--okapi-green), rgba(56, 162, 56, 0.2));
            z-index: 1;
        }

        .process-step:last-child .step-connector {
            display: none;
        }

        .step-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.75rem;
        }

        .step-desc {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.95rem;
        }

        /* CTA Section */
        .cta-section {
            padding: 8rem 0;
            background: linear-gradient(180deg, #1a252f 0%, #0f1419 100%);
            text-align: center;
        }

        .cta-box {
            background: linear-gradient(145deg, rgba(56, 162, 56, 0.15), rgba(56, 162, 56, 0.05));
            border: 1px solid rgba(56, 162, 56, 0.3);
            border-radius: 30px;
            padding: 5rem;
            position: relative;
            overflow: hidden;
        }

        .cta-box::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(56, 162, 56, 0.1) 0%, transparent 70%);
            animation: ctaGlow 10s ease-in-out infinite;
        }

        @keyframes ctaGlow {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(20%, 20%); }
        }

        .cta-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1rem;
            position: relative;
            z-index: 1;
        }

        .cta-subtitle {
            color: rgba(255, 255, 255, 0.7);
            font-size: 1.1rem;
            margin-bottom: 2.5rem;
            position: relative;
            z-index: 1;
        }

        /* Footer */
        .main-footer {
            background: #0a0e12;
            padding: 4rem 0 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }

        .footer-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .footer-brand img {
            height: 45px;
            opacity: 0.8;
        }

        .footer-brand-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: white;
        }

        .footer-desc {
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.95rem;
            max-width: 350px;
            line-height: 1.7;
        }

        .footer-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            margin-bottom: 1.5rem;
        }

        .footer-links {
            list-style: none;
            padding: 0;
        }

        .footer-links li {
            margin-bottom: 0.75rem;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.5);
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .footer-links a:hover {
            color: var(--okapi-green-light);
            padding-left: 10px;
        }

        .footer-contact i {
            width: 20px;
            color: var(--okapi-green);
        }

        .footer-bottom {
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            text-align: center;
        }

        .footer-copyright {
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.9rem;
        }

        /* Scroll animations */
        .scroll-reveal {
            opacity: 0;
            transform: translateY(50px);
            transition: all 0.8s ease;
        }

        .scroll-reveal.revealed {
            opacity: 1;
            transform: translateY(0);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .hero-title {
                font-size: 2.5rem;
            }
            
            .step-connector {
                display: none;
            }
            
            .cta-box {
                padding: 3rem;
            }
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 2rem;
            }
            
            .hero-subtitle {
                font-size: 1rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .stat-number {
                font-size: 2.5rem;
            }
            
            .header-container {
                padding: 0 1rem;
            }
            
            .brand-name {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <div class="header-container">
            <div class="logo-wrapper">
                <img src="{{ asset('images/okapi.png') }}" alt="Fonds Okapi">
                <span class="brand-name">Fonds Okapi</span>
            </div>
            <div class="header-actions">
                <a href="{{ route('login') }}" class="btn-login">
                    <i class="bi bi-box-arrow-in-right"></i> Connexion
                </a>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="animated-bg">
            <div class="floating-shape"></div>
            <div class="floating-shape"></div>
            <div class="floating-shape"></div>
            <div class="floating-shape"></div>
            <div class="grid-overlay"></div>
        </div>
        
        <div class="hero-content">
            <span class="hero-badge">
                <i class="bi bi-shield-check me-2"></i> Plateforme Sécurisée
            </span>
            <h1 class="hero-title">
                Gérez vos <span class="highlight">Bons de Paiement</span> avec Excellence
            </h1>
            <p class="hero-subtitle">
                Une solution professionnelle et moderne pour la gestion des décaissements. 
                Simplifiez vos processus de validation, suivez vos dépenses en temps réel 
                et gardez le contrôle total sur vos finances.
            </p>
            <div class="hero-buttons">
                <a href="{{ route('login') }}" class="btn-hero-primary">
                    <i class="bi bi-rocket-takeoff"></i> Commencer maintenant
                </a>
                <a href="#features" class="btn-hero-secondary">
                    <i class="bi bi-play-circle"></i> Découvrir
                </a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section" id="features">
        <div class="container">
            <div class="section-header scroll-reveal">
                <span class="section-tag">Fonctionnalités</span>
                <h2 class="section-title">Tout ce dont vous avez besoin</h2>
                <p class="section-subtitle">
                    Des outils puissants pour une gestion efficace de vos bons de paiement
                </p>
            </div>

            <div class="row g-4">
                <div class="col-lg-4 col-md-6 scroll-reveal">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-file-earmark-plus"></i>
                        </div>
                        <h3 class="feature-title">Création Simplifiée</h3>
                        <p class="feature-desc">
                            Créez vos bons de paiement en quelques clics avec une interface intuitive. 
                            Ajoutez des pièces jointes et catégorisez facilement vos dépenses.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 scroll-reveal">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-check2-square"></i>
                        </div>
                        <h3 class="feature-title">Validation Rapide</h3>
                        <p class="feature-desc">
                            Processus de validation optimisé avec notifications en temps réel. 
                            Les validateurs peuvent approuver ou rejeter depuis n'importe quel appareil.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 scroll-reveal">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-bell-fill"></i>
                        </div>
                        <h3 class="feature-title">Notifications Push</h3>
                        <p class="feature-desc">
                            Restez informé en temps réel grâce aux notifications push. 
                            Ne manquez jamais une validation ou un rejet important.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 scroll-reveal">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-graph-up-arrow"></i>
                        </div>
                        <h3 class="feature-title">Tableaux de Bord</h3>
                        <p class="feature-desc">
                            Visualisez vos statistiques en un coup d'œil. 
                            Graphiques interactifs et indicateurs clés pour un suivi optimal.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 scroll-reveal">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-printer-fill"></i>
                        </div>
                        <h3 class="feature-title">Export PDF</h3>
                        <p class="feature-desc">
                            Générez des bons de paiement professionnels au format PDF. 
                            Prêts à imprimer et à archiver pour votre comptabilité.
                        </p>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6 scroll-reveal">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="bi bi-shield-lock-fill"></i>
                        </div>
                        <h3 class="feature-title">Sécurité Avancée</h3>
                        <p class="feature-desc">
                            Vos données sont protégées avec les derniers standards de sécurité. 
                            Authentification sécurisée et gestion des droits par rôle.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stat-item scroll-reveal">
                        <div class="stat-number" data-count="99">99%</div>
                        <div class="stat-label">Taux de Satisfaction</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-item scroll-reveal">
                        <div class="stat-number" data-count="24">24/7</div>
                        <div class="stat-label">Disponibilité</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-item scroll-reveal">
                        <div class="stat-number" data-count="2">2</div>
                        <div class="stat-label">Devises Supportées</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-item scroll-reveal">
                        <div class="stat-number" data-count="100">100%</div>
                        <div class="stat-label">Traçabilité</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Process Section -->
    <section class="process-section">
        <div class="container">
            <div class="section-header scroll-reveal">
                <span class="section-tag">Processus</span>
                <h2 class="section-title">Comment ça fonctionne ?</h2>
                <p class="section-subtitle">
                    Un workflow simple et efficace en 4 étapes
                </p>
            </div>

            <div class="row mt-5">
                <div class="col-lg-3 col-md-6">
                    <div class="process-step scroll-reveal">
                        <div class="step-connector"></div>
                        <div class="step-number">1</div>
                        <h4 class="step-title">Créer</h4>
                        <p class="step-desc">Remplissez le formulaire avec les détails de votre dépense</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="process-step scroll-reveal">
                        <div class="step-connector"></div>
                        <div class="step-number">2</div>
                        <h4 class="step-title">Soumettre</h4>
                        <p class="step-desc">Envoyez votre bon pour validation en un clic</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="process-step scroll-reveal">
                        <div class="step-connector"></div>
                        <div class="step-number">3</div>
                        <h4 class="step-title">Valider</h4>
                        <p class="step-desc">Le validateur examine et approuve votre demande</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="process-step scroll-reveal">
                        <div class="step-number">4</div>
                        <h4 class="step-title">Imprimer</h4>
                        <p class="step-desc">Téléchargez et imprimez votre bon de paiement</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-box scroll-reveal">
                <h2 class="cta-title">Prêt à optimiser votre gestion ?</h2>
                <p class="cta-subtitle">
                    Rejoignez-nous et découvrez une nouvelle façon de gérer vos bons de paiement
                </p>
                <a href="{{ route('login') }}" class="btn-hero-primary">
                    <i class="bi bi-box-arrow-in-right"></i> Accéder à la plateforme
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="footer-brand">
                        <img src="{{ asset('images/okapi.png') }}" alt="Fonds Okapi">
                        <span class="footer-brand-name">Fonds Okapi</span>
                    </div>
                    <p class="footer-desc">
                        Solution professionnelle de gestion des bons de paiement et de validation des décaissements pour les entreprises modernes.
                    </p>
                </div>
                <div class="col-lg-2 col-md-4 mb-4">
                    <h5 class="footer-title">Navigation</h5>
                    <ul class="footer-links">
                        <li><a href="#features"><i class="bi bi-chevron-right"></i> Fonctionnalités</a></li>
                        <li><a href="{{ route('login') }}"><i class="bi bi-chevron-right"></i> Connexion</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="footer-title">Fonctionnalités</h5>
                    <ul class="footer-links">
                        <li><a href="#"><i class="bi bi-check2"></i> Création de bons</a></li>
                        <li><a href="#"><i class="bi bi-check2"></i> Validation</a></li>
                        <li><a href="#"><i class="bi bi-check2"></i> Notifications</a></li>
                        <li><a href="#"><i class="bi bi-check2"></i> Export PDF</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-4 mb-4">
                    <h5 class="footer-title">Contact</h5>
                    <ul class="footer-links footer-contact">
                        <li><a href="#"><i class="bi bi-envelope"></i> contact@fondsokapi.org</a></li>
                        <li><a href="#"><i class="bi bi-telephone"></i> +243 XXX XXX XXX</a></li>
                        <li><a href="#"><i class="bi bi-geo-alt"></i> Kinshasa, RDC</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="footer-copyright">
                    &copy; {{ date('Y') }} Fonds Okapi. Tous droits réservés. 
                    <span class="mx-2">|</span> 
                    Application de Validation des Bons de Paiement
                </p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Scroll reveal animation
        function revealOnScroll() {
            const elements = document.querySelectorAll('.scroll-reveal');
            elements.forEach(element => {
                const elementTop = element.getBoundingClientRect().top;
                const windowHeight = window.innerHeight;
                
                if (elementTop < windowHeight - 100) {
                    element.classList.add('revealed');
                }
            });
        }

        window.addEventListener('scroll', revealOnScroll);
        window.addEventListener('load', revealOnScroll);

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Parallax effect on hero section
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const hero = document.querySelector('.hero-content');
            if (hero && scrolled < window.innerHeight) {
                hero.style.transform = `translateY(${scrolled * 0.3}px)`;
                hero.style.opacity = 1 - (scrolled / window.innerHeight);
            }
        });
    </script>
</body>
</html>
