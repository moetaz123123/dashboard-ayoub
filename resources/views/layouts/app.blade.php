<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Multi-Tenant</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Choices.js CSS -->
    <link href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Navbar */
        .navbar {
            background: linear-gradient(135deg, #2b7af1 0%, #1a63c8 100%) !important;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            padding: 1rem 0;
            min-height: 60px;
        }

        .navbar-brand {
            color: white !important;
            font-weight: 700;
            font-size: 1.4rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        /* Dashboard Welcome */
        .dashboard-welcome {
            background: linear-gradient(135deg, #2b7af1 0%, #1a63c8 100%);
            color: white;
            padding: 2.5rem 0;
            position: relative;
        }

        .dashboard-welcome::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="rgba(255,255,255,0.05)"><polygon points="1000,100 1000,0 0,100"/></svg>');
            pointer-events: none;
        }

        .dashboard-welcome h1 {
            font-size: 2.5rem;
            font-weight: 800;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .dashboard-welcome p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .btn-logout {
            color: white;
            border-color: rgba(255,255,255,0.6);
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            border-radius: 25px;
            padding: 0.8rem 2rem;
            transition: all 0.3s ease;
            font-weight: 600;
            border-width: 2px;
            border: 2px solid rgba(255,255,255,0.6);
            font-size: 1rem;
        }
        
        .btn-logout:hover {
            color: #042759;
            background-color: white;
            border-color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255,255,255,0.3);
        }

        /* Table Container */
        .table-container {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(43, 122, 241, 0.1);
            overflow: hidden;
            margin-bottom: 2rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .table-header {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 2rem;
            border-bottom: 2px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .table-header h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: #495057;
        }

        /* Bouton Ajouter Projet */


        /* Table Styles */
        .table thead th {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            color: #495057;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 1.5rem 1.2rem;
        }

        .table tbody td {
            padding: 1.5rem 1.2rem;
            vertical-align: middle;
            border-color: #f1f3f4;
        }

        .table tbody tr:hover {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 20%);
            box-shadow: 0 4px 20px rgba(43, 122, 241, 0.1);
        }

        /* Utility Classes */
        .project-name {
            font-weight: 600;
            color: #2c3e50;
            font-size: 1.1rem;
        }

        .git-link {
            color: #6c757d;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .git-link:hover {
            color: #495057;
            transform: translateX(3px);
        }

        .date-badge {
            background: linear-gradient(45deg, #e6f0ff, #b3d9ff);
            color: #2b7af1;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .alert {
            border-radius: 15px;
            border: none;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .alert-success {
            background: linear-gradient(45deg, #e8f5e8, #c8e6c9);
            color: #2e7d32;
        }

        .alert-danger {
            background: linear-gradient(45deg, #ffebee, #ffcdd2);
            color: #c62828;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 5rem;
            margin-bottom: 2rem;
            opacity: 0.3;
            background: linear-gradient(45deg, #2b7af1, #1a63c8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .empty-state h5 {
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-welcome h1 {
                font-size: 2rem;
            }
            .table-header {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>

    <!-- Dashboard Welcome Section -->
    @if(isset($subdomain))
    <div class="dashboard-welcome">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="mb-0">
                        <i class="bi bi-speedometer2 me-3"></i>
                        Dashboard du <strong>{{ $subdomain }}</strong>
                    </h1>
                    <p class="mb-0 mt-2 opacity-75">Bienvenue dans votre espace de gestion</p>
                </div>
                <div class="col-md-4 text-end">
                    <form action="{{ route('dashboard.logout') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-logout">
                            <i class="bi bi-box-arrow-right me-2"></i>
                            Déconnexion
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <main class="main-container container">
        @yield('content')
    </main>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    @stack('scripts')
</body>
</html>
