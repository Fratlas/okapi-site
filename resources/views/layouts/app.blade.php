<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Fonds Okapi - Validation des décaissements')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#38a238">
    <style>
        :root {
            --okapi-green: #38a238;
            --okapi-green-dark: #2c7f2c;
            --okapi-green-light: #4bc44b;
            --okapi-gold: #d4af37;
            --bg-dark: #0f1419;
            --bg-card: #1a252f;
            --bg-card-hover: #243447;
            --text-primary: #ffffff;
            --text-secondary: rgba(255, 255, 255, 0.7);
            --text-muted: rgba(255, 255, 255, 0.88);
            --border-color: rgba(255, 255, 255, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            overflow-x: hidden;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--bg-dark) 0%, var(--bg-card) 50%, var(--bg-dark) 100%);
            background-attachment: fixed;
            color: var(--text-primary);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        main {
            flex: 1;
            width: 100%;
            overflow-x: hidden;
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, var(--okapi-green) 0%, var(--okapi-green-dark) 100%) !important;
            box-shadow: 0 4px 30px rgba(56, 162, 56, 0.3);
            padding: 0.8rem 1rem;
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from { transform: translateY(-100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .navbar-brand img {
            filter: brightness(0) invert(1);
            transition: transform 0.3s ease;
        }

        .navbar-brand:hover img {
            transform: scale(1.1);
        }

        .nav-link {
            color: rgba(255, 255, 255, 0.9) !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
            border-radius: 8px;
            transition: all 0.3s ease;
            margin: 0 0.2rem;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(255, 255, 255, 0.15);
            color: white !important;
            transform: translateY(-2px);
        }

        .nav-link i {
            margin-right: 0.3rem;
        }

        /* Notification Badge */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: linear-gradient(135deg, #ff4757, #ff6b81);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            font-size: 11px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: pulse 2s infinite;
            box-shadow: 0 0 10px rgba(255, 71, 87, 0.5);
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* Dropdown Menus */
        .dropdown-menu {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            animation: fadeIn 0.3s ease;
            padding: 0.5rem;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .dropdown-item {
            color: var(--text-secondary);
            border-radius: 8px;
            padding: 0.6rem 1rem;
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background: rgba(56, 162, 56, 0.2);
            color: var(--okapi-green-light);
            transform: translateX(5px);
        }

        .dropdown-header {
            color: var(--text-primary);
            font-weight: 600;
            padding: 0.5rem 1rem;
        }

        .dropdown-divider {
            border-color: var(--border-color);
        }

        .dropdown-item-text {
            color: var(--text-muted);
        }

        /* Cards */
        .card {
            background: linear-gradient(145deg, rgba(26, 37, 47, 0.95), rgba(15, 20, 25, 0.95));
            border: 1px solid var(--border-color);
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            transition: all 0.4s ease;
            overflow: hidden;
            animation: cardAppear 0.6s ease-out;
        }

        @keyframes cardAppear {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .card:hover {
            transform: translateY(-8px);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
            border-color: rgba(56, 162, 56, 0.3);
        }

        .card-header {
            background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark)) !important;
            border-bottom: none;
            padding: 1.2rem 1.5rem;
            position: relative;
            overflow: hidden;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 100%;
            height: 200%;
            background: rgba(255, 255, 255, 0.1);
            transform: rotate(30deg);
        }

        .card-header h5, .card-header .h5 {
            color: white;
            font-weight: 600;
            margin: 0;
            position: relative;
            z-index: 1;
        }

        .card-body {
            padding: 1.5rem;
            color: var(--text-secondary);
        }

        .card-footer {
            background: transparent;
            border-top: 1px solid var(--border-color);
            padding: 1rem 1.5rem;
        }

        /* Stat Cards */
        .stat-card {
            background: linear-gradient(145deg, var(--bg-card), var(--bg-dark));
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 1.5rem;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, var(--okapi-green), var(--okapi-gold));
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 30px 60px rgba(56, 162, 56, 0.2);
            border-color: var(--okapi-green);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
            transition: all 0.4s ease;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .stat-icon.green { background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark)); }
        .stat-icon.blue { background: linear-gradient(135deg, #3498db, #2980b9); }
        .stat-icon.orange { background: linear-gradient(135deg, #f39c12, #e67e22); }
        .stat-icon.red { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        .stat-icon.purple { background: linear-gradient(135deg, #9b59b6, #8e44ad); }
        .stat-icon.gold { background: linear-gradient(135deg, var(--okapi-gold), #c9a227); }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Buttons */
        .btn {
            border-radius: 12px;
            padding: 0.6rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark)) !important;
            border: none !important;
            box-shadow: 0 5px 20px rgba(56, 162, 56, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(56, 162, 56, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60, #229954) !important;
            border: none !important;
        }

        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b) !important;
            border: none !important;
        }

        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22) !important;
            border: none !important;
            color: white !important;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268) !important;
            border: none !important;
        }

        .btn-info {
            background: linear-gradient(135deg, #17a2b8, #138496) !important;
            border: none !important;
            color: white !important;
        }

        .btn-info:hover {
            background: linear-gradient(135deg, #138496, #117a8b) !important;
            color: white !important;
        }

        .btn-outline-primary {
            border: 2px solid var(--okapi-green) !important;
            color: var(--okapi-green-light) !important;
            background: transparent !important;
        }

        .btn-outline-primary:hover {
            background: var(--okapi-green) !important;
            color: white !important;
        }

        /* Tables */
        .table {
            color: var(--text-secondary);
        }

        .table thead th {
            background: rgba(56, 162, 56, 0.1);
            color: var(--text-primary);
            font-weight: 600;
            border-bottom: 2px solid var(--okapi-green);
            padding: 1rem;
        }

        .table tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--border-color);
        }

        .table tbody tr:hover {
            background: rgba(56, 162, 56, 0.05);
            transform: scale(1.01);
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
        }

        /* Badges */
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .badge.bg-success { background: linear-gradient(135deg, #27ae60, #229954) !important; }
        .badge.bg-danger { background: linear-gradient(135deg, #e74c3c, #c0392b) !important; }
        .badge.bg-warning { background: linear-gradient(135deg, #f39c12, #e67e22) !important; color: white !important; }
        .badge.bg-secondary { background: linear-gradient(135deg, #6c757d, #5a6268) !important; }
        .badge.bg-primary { background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark)) !important; }

        /* Forms */
        .form-control, .form-select {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            border-radius: 12px;
            padding: 0.8rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            background: var(--bg-card);
            border-color: var(--okapi-green);
            color: var(--text-primary);
            box-shadow: 0 0 0 3px rgba(56, 162, 56, 0.2);
        }

        .form-control::placeholder {
            color: var(--text-muted);
        }

        .form-label {
            color: var(--text-secondary);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        /* Alerts */
        .alert {
            border: none;
            border-radius: 16px;
            padding: 1rem 1.5rem;
            animation: slideIn 0.5s ease-out;
            backdrop-filter: blur(10px);
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-30px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .alert-success {
            background: rgba(39, 174, 96, 0.2);
            color: #2ecc71;
            border-left: 4px solid #27ae60;
        }

        .alert-danger {
            background: rgba(231, 76, 60, 0.2);
            color: #ff6b6b;
            border-left: 4px solid #e74c3c;
        }

        .alert-warning {
            background: rgba(243, 156, 18, 0.2);
            color: #f1c40f;
            border-left: 4px solid #f39c12;
        }

        .alert-info {
            background: rgba(52, 152, 219, 0.2);
            color: #5dade2;
            border-left: 4px solid #3498db;
        }

        .btn-close {
            filter: invert(1);
        }

        /* Footer */
        footer {
            background: var(--bg-dark);
            border-top: 1px solid var(--border-color);
            color: var(--text-muted);
        }

        /* Links */
        a {
            color: var(--okapi-green-light);
            transition: all 0.3s ease;
        }

        a:hover {
            color: var(--okapi-green);
        }

        /* Pagination - Reduced size */
        .pagination {
            gap: 0.2rem;
        }

        .page-link {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            border-radius: 6px !important;
            padding: 0.4rem 0.7rem;
            font-size: 0.85rem;
            transition: all 0.2s ease;
        }

        .page-link:hover {
            background: var(--okapi-green);
            border-color: var(--okapi-green);
            color: white;
            transform: translateY(-1px);
        }

        .page-item.active .page-link {
            background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark));
            border-color: var(--okapi-green);
        }

        .page-item.disabled .page-link {
            background: var(--bg-dark);
            color: var(--text-muted);
            padding: 0.4rem 0.6rem;
        }

        .page-item .page-link i {
            font-size: 0.6rem !important;
        }
        
        /* Réduire les flèches de pagination (arrows) */
        .page-item .page-link i.bi-chevron-left,
        .page-item .page-link i.bi-chevron-right,
        .page-item .page-link svg {
            width: 0.6rem !important;
            height: 0.6rem !important;
            font-size: 0.6rem !important;
        }

        /* Charts Container */
        .chart-container {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid var(--border-color);
        }

        /* Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--bg-dark);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--okapi-green);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--okapi-green-dark);
        }

        /* Animations */
        .animate-in {
            animation: fadeInUp 0.6s ease-out;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stagger-1 { animation-delay: 0.1s; }
        .stagger-2 { animation-delay: 0.2s; }
        .stagger-3 { animation-delay: 0.3s; }
        .stagger-4 { animation-delay: 0.4s; }
        .stagger-5 { animation-delay: 0.5s; }
        .stagger-6 { animation-delay: 0.6s; }

        /* Sound button */
        .sound-toggle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--okapi-green), var(--okapi-green-dark));
            border: none;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(56, 162, 56, 0.4);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .sound-toggle:hover {
            transform: scale(1.1);
            box-shadow: 0 10px 30px rgba(56, 162, 56, 0.5);
        }

        /* Text colors */
        .text-muted {
            color: var(--text-muted) !important;
        }

        /* Texte secondaire plus lisible dans les tableaux et cartes */
        .table .text-muted,
        .card .text-muted,
        .card-body .text-muted {
            color: rgba(255, 255, 255, 0.92) !important;
        }

        .text-white {
            color: var(--text-primary) !important;
        }

        h1, h2, h3, h4, h5, h6 {
            color: var(--text-primary);
        }

        /* List group */
        .list-group-item {
            background: transparent;
            border-color: var(--border-color);
            color: var(--text-secondary);
        }

        /* Modal */
        .modal-content {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 20px;
        }

        .modal-header {
            border-bottom: 1px solid var(--border-color);
        }

        .modal-footer {
            border-top: 1px solid var(--border-color);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stat-value {
                font-size: 1.8rem;
            }
            
            .stat-card {
                padding: 1rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('dashboard') }}">
                <img src="{{ asset('images/okapi.png') }}" alt="Fonds Okapi" height="45">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    @auth
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" onclick="playClick()">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        @if(auth()->user()->isEmetteur() || auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('factures.*') ? 'active' : '' }}" href="{{ route('factures.index') }}" onclick="playClick()">
                                    <i class="bi bi-file-earmark-text"></i> Bons de paiement
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('factures.create') }}" onclick="playClick()">
                                    <i class="bi bi-plus-circle"></i> Nouveau
                                </a>
                            </li>
                        @endif
                        @if(auth()->user()->canAccessAdminFeatures())
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" onclick="playClick()">
                                    <i class="bi bi-gear"></i> Administration
                                </a>
                                <ul class="dropdown-menu">
                                    @if(auth()->user()->canManageUsers())
                                    <li><a class="dropdown-item" href="{{ route('admin.users.index') }}" onclick="playClick()"><i class="bi bi-people me-2"></i>Utilisateurs</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    @endif
                                    <li><a class="dropdown-item" href="{{ route('admin.exchange-rates.index') }}" onclick="playClick()"><i class="bi bi-currency-exchange me-2"></i>Taux de change</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.exchange-rate-periods.index') }}" onclick="playClick()"><i class="bi bi-calendar-range me-2"></i>Taux par période</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.budgets.index') }}" onclick="playClick()"><i class="bi bi-wallet2 me-2"></i>Budgets</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.corriger-code-kfw.index') }}" onclick="playClick()"><i class="bi bi-pencil-square me-2"></i>Codes compte (KfW)</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.activity-logs.index') }}" onclick="playClick()"><i class="bi bi-journal-text me-2"></i>Journalisation</a></li>
                                </ul>
                            </li>
                        @endif
                        @if(auth()->user()->isValidateur())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('validation.*') ? 'active' : '' }}" href="{{ route('validation.index') }}" onclick="playClick()">
                                    <i class="bi bi-check-circle"></i> Validation
                                </a>
                            </li>
                        @endif
                        @if(auth()->user()->isValidateur() && !auth()->user()->isEmetteur())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('factures.*') ? 'active' : '' }}" href="{{ route('factures.index') }}" onclick="playClick()">
                                    <i class="bi bi-file-earmark-text"></i> Bons de paiement
                                </a>
                            </li>
                        @endif
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('archives.*') ? 'active' : '' }}" href="{{ route('archives.index') }}" onclick="playClick()">
                                <i class="bi bi-archive"></i> Archives
                            </a>
                        </li>
                        @if(auth()->user()->isEmetteur() || auth()->user()->isAdmin() || auth()->user()->isValidateur())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('charges-mensuelles.*') ? 'active' : '' }}" href="{{ route('charges-mensuelles.index') }}" onclick="playClick()">
                                <i class="bi bi-graph-up"></i> Charges mensuelles
                            </a>
                        </li>
                        @endif
                    @endauth
                </ul>
                <ul class="navbar-nav">
                    @auth
                        <li class="nav-item dropdown">
                            <a class="nav-link position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown" onclick="playClick()">
                                <i class="bi bi-bell fs-5"></i>
                                @if(auth()->user()->unreadNotifications->count() > 0)
                                    <span class="notification-badge">{{ auth()->user()->unreadNotifications->count() }}</span>
                                @endif
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" style="min-width: 320px;" aria-labelledby="notificationsDropdown">
                                <li><h6 class="dropdown-header"><i class="bi bi-bell-fill me-2"></i>Notifications</h6></li>
                                @forelse(auth()->user()->unreadNotifications->take(5) as $notification)
                                    <li>
                                        <a class="dropdown-item" href="{{ route('notifications.view', $notification->id) }}" onclick="playClick()">
                                            <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small><br>
                                            <span class="text-white">{{ Str::limit($notification->data['message'] ?? '', 50) }}</span>
                                        </a>
                                    </li>
                                @empty
                                    <li><span class="dropdown-item-text text-center"><i class="bi bi-check-circle me-2"></i>Aucune notification</span></li>
                                @endforelse
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-center" href="{{ route('notifications.index') }}" onclick="playClick()"><i class="bi bi-list me-2"></i>Voir toutes</a></li>
                            </ul>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" onclick="playClick()">
                                <i class="bi bi-person-circle fs-5"></i> {{ auth()->user()->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text"><small class="text-muted">Rôle:</small> <span class="badge bg-primary">{{ ucfirst(auth()->user()->role) }}</span></span></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('profile.show') }}" onclick="playClick()">
                                        <i class="bi bi-person-gear me-2"></i> Mon Profil
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <button type="button" class="dropdown-item" id="enablePushBtn" style="display: none;" onclick="playClick()">
                                        <i class="bi bi-bell-slash me-2"></i> Activer les notifications
                                    </button>
                                    <button type="button" class="dropdown-item" id="disablePushBtn" style="display: none;" onclick="playClick()">
                                        <i class="bi bi-bell me-2"></i> Désactiver les notifications
                                    </button>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item" onclick="playClick()">
                                            <i class="bi bi-box-arrow-right me-2"></i> Déconnexion
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}" onclick="playClick()">Connexion</a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <main class="container-fluid py-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert" id="successAlert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert" id="warningAlert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <strong>Erreur :</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="text-center py-3 mt-auto">
        <div class="container">
            <small>&copy; {{ date('Y') }} Fonds Okapi - Application de Validation des Bons de Paiement</small>
        </div>
    </footer>

    <!-- Sound Toggle Button -->
    <button class="sound-toggle" id="soundToggle" onclick="toggleSound()" title="Activer/Désactiver le son">
        <i class="bi bi-volume-up" id="soundIcon"></i>
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Web Audio API Sound System
        let soundEnabled = localStorage.getItem('soundEnabled') !== 'false';
        let audioContext = null;
        
        function initAudio() {
            if (!audioContext) {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            return audioContext;
        }
        
        function updateSoundIcon() {
            const icon = document.getElementById('soundIcon');
            if (icon) {
                icon.className = soundEnabled ? 'bi bi-volume-up' : 'bi bi-volume-mute';
            }
        }
        
        function toggleSound() {
            soundEnabled = !soundEnabled;
            localStorage.setItem('soundEnabled', soundEnabled);
            updateSoundIcon();
            if (soundEnabled) {
                playClick();
            }
        }
        
        function playClick() {
            if (!soundEnabled) return;
            try {
                const ctx = initAudio();
                const oscillator = ctx.createOscillator();
                const gainNode = ctx.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(ctx.destination);
                
                oscillator.frequency.value = 800;
                oscillator.type = 'sine';
                
                gainNode.gain.setValueAtTime(0.1, ctx.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.1);
                
                oscillator.start(ctx.currentTime);
                oscillator.stop(ctx.currentTime + 0.1);
            } catch (e) {}
        }
        
        function playSuccess() {
            if (!soundEnabled) return;
            try {
                const ctx = initAudio();
                const notes = [523.25, 659.25, 783.99]; // C5, E5, G5
                
                notes.forEach((freq, i) => {
                    const oscillator = ctx.createOscillator();
                    const gainNode = ctx.createGain();
                    
                    oscillator.connect(gainNode);
                    gainNode.connect(ctx.destination);
                    
                    oscillator.frequency.value = freq;
                    oscillator.type = 'sine';
                    
                    const startTime = ctx.currentTime + (i * 0.1);
                    gainNode.gain.setValueAtTime(0.15, startTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.01, startTime + 0.3);
                    
                    oscillator.start(startTime);
                    oscillator.stop(startTime + 0.3);
                });
            } catch (e) {}
        }
        
        function playNotification() {
            if (!soundEnabled) return;
            try {
                const ctx = initAudio();
                const oscillator = ctx.createOscillator();
                const gainNode = ctx.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(ctx.destination);
                
                oscillator.frequency.setValueAtTime(880, ctx.currentTime);
                oscillator.frequency.setValueAtTime(988, ctx.currentTime + 0.1);
                oscillator.type = 'sine';
                
                gainNode.gain.setValueAtTime(0.2, ctx.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
                
                oscillator.start(ctx.currentTime);
                oscillator.stop(ctx.currentTime + 0.3);
            } catch (e) {}
        }
        
        function playError() {
            if (!soundEnabled) return;
            try {
                const ctx = initAudio();
                const oscillator = ctx.createOscillator();
                const gainNode = ctx.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(ctx.destination);
                
                oscillator.frequency.value = 200;
                oscillator.type = 'sawtooth';
                
                gainNode.gain.setValueAtTime(0.1, ctx.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.2);
                
                oscillator.start(ctx.currentTime);
                oscillator.stop(ctx.currentTime + 0.2);
            } catch (e) {}
        }
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            updateSoundIcon();
            
            // Play sounds based on alerts
            const successAlert = document.getElementById('successAlert');
            if (successAlert) {
                setTimeout(playSuccess, 100);
            }
            
            const errorAlert = document.querySelector('.alert-danger');
            if (errorAlert) {
                setTimeout(playError, 100);
            }
            
            // Add click sound to all interactive elements
            document.querySelectorAll('.btn, .nav-link, .dropdown-item').forEach(el => {
                el.addEventListener('click', playClick);
            });
        });
    </script>
    
    @auth
    <script>
        // Configuration Web Push
        const VAPID_PUBLIC_KEY = '{{ config("webpush.vapid.public_key") }}';
        const PUSH_SUBSCRIPTION_URL = '{{ route("push-subscriptions.store") }}';
        const PUSH_UNSUBSCRIBE_URL = '{{ route("push-subscriptions.destroy") }}';

        // Enregistrer le Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .then((registration) => {
                        console.log('Service Worker enregistré:', registration);
                        checkPushSubscription();
                    })
                    .catch((error) => {
                        console.error('Erreur d\'enregistrement du Service Worker:', error);
                    });
            });
        }

        async function checkPushSubscription() {
            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                document.getElementById('enablePushBtn').style.display = 'none';
                document.getElementById('disablePushBtn').style.display = 'none';
                return;
            }

            try {
                const registration = await navigator.serviceWorker.ready;
                const subscription = await registration.pushManager.getSubscription();

                if (subscription) {
                    document.getElementById('enablePushBtn').style.display = 'none';
                    document.getElementById('disablePushBtn').style.display = 'block';
                } else {
                    document.getElementById('enablePushBtn').style.display = 'block';
                    document.getElementById('disablePushBtn').style.display = 'none';
                }
            } catch (error) {
                console.error('Erreur lors de la vérification de l\'abonnement:', error);
            }
        }

        async function enablePushNotifications() {
            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                alert('Votre navigateur ne supporte pas les notifications push.');
                return;
            }

            try {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    alert('Vous devez autoriser les notifications pour recevoir les alertes.');
                    return;
                }

                const registration = await navigator.serviceWorker.ready;
                const subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY)
                });

                const response = await fetch(PUSH_SUBSCRIPTION_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        endpoint: subscription.endpoint,
                        keys: {
                            p256dh: uint8ArrayToBase64(subscription.getKey('p256dh')),
                            auth: uint8ArrayToBase64(subscription.getKey('auth'))
                        }
                    })
                });

                if (response.ok) {
                    playSuccess();
                    alert('Notifications activées avec succès !');
                    checkPushSubscription();
                } else {
                    throw new Error('Erreur lors de l\'enregistrement');
                }
            } catch (error) {
                console.error('Erreur lors de l\'activation des notifications:', error);
                alert('Erreur lors de l\'activation des notifications. Veuillez réessayer.');
            }
        }

        async function disablePushNotifications() {
            try {
                const registration = await navigator.serviceWorker.ready;
                const subscription = await registration.pushManager.getSubscription();

                if (subscription) {
                    await fetch(PUSH_UNSUBSCRIBE_URL, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({
                            endpoint: subscription.endpoint
                        })
                    });

                    await subscription.unsubscribe();
                    alert('Notifications désactivées.');
                    checkPushSubscription();
                }
            } catch (error) {
                console.error('Erreur lors de la désactivation:', error);
                alert('Erreur lors de la désactivation des notifications.');
            }
        }

        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding)
                .replace(/\-/g, '+')
                .replace(/_/g, '/');

            const rawData = window.atob(base64);
            const outputArray = new Uint8Array(rawData.length);

            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        }

        function uint8ArrayToBase64(array) {
            return btoa(String.fromCharCode.apply(null, array));
        }

        document.addEventListener('DOMContentLoaded', () => {
            const enableBtn = document.getElementById('enablePushBtn');
            const disableBtn = document.getElementById('disablePushBtn');

            if (enableBtn) {
                enableBtn.addEventListener('click', enablePushNotifications);
            }

            if (disableBtn) {
                disableBtn.addEventListener('click', disablePushNotifications);
            }

            checkPushSubscription();
        });
    </script>
    @endauth
    @stack('scripts')
</body>
</html>
