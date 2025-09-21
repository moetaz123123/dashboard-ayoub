<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="icon" type="image/png" href="{{ asset('logo.webp') }}">
    <link rel="stylesheet" href="{{ asset('styles.css') }}">
    <title>Dashboard Multi-Tenant</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Choices.js CSS -->
    <link href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" rel="stylesheet">

<body>



@if($showExpirationWarning && count($projectsWithExpiration) > 0)
    <div id="expirationAlert" class="expiration-alert animate-in" role="alert">
        <!-- Barre de progression countdown -->
        <div class="countdown-timer-bar" id="countdownBar"></div>

        <div class="expiration-content">
            <div class="project-name-section">
                <div id="projectName" class="projectName">
                    <i class="bi bi-folder-fill me-2"></i>
                    <strong>{{ $projectsWithExpiration[0]['nom_projet'] ?? 'Projet' }}</strong>
                    @if(count($projectsWithExpiration) > 1)
                        <span class="project-counter">(1/{{ count($projectsWithExpiration) }})</span>
                    @endif
                </div>
            </div>

            <p id="expirationMessage" class="projectName" class="mb-0">
                @php
                    $firstProject = $projectsWithExpiration[0] ?? null;
                @endphp
                @if($firstProject)
                    @if($firstProject['is_expired'])
                        Le projet <strong>{{ $firstProject['nom_projet'] }}</strong> a expiré le
                        <strong>{{ \Carbon\Carbon::parse($firstProject['expiration_date'])->format('d/m/Y à H:i') }}</strong>
                    @else
                        Le projet <strong>{{ $firstProject['nom_projet'] }}</strong> expire le
                        <strong>{{ \Carbon\Carbon::parse($firstProject['expiration_date'])->format('d/m/Y à H:i') }}</strong>
                    @endif
                @endif
            </p>

            <!-- Section countdown avec compteurs -->
            <div class="countdown-section" id="countdownSection">
                <div class="countdown-item">
                    <span class="countdown-number" id="days">00</span>
                    <div class="countdown-label">Jours</div>
                </div>
                <div class="countdown-item">
                    <span class="countdown-number" id="hours">00</span>
                    <div class="countdown-label">Heures</div>
                </div>
                <div class="countdown-item">
                    <span class="countdown-number" id="minutes">00</span>
                    <div class="countdown-label">Minutes</div>
                </div>
                <div class="countdown-item">
                    <span class="countdown-number" id="seconds">00</span>
                    <div class="countdown-label">Secondes</div>
                </div>
            </div>

            <div class="expiration-action">
                <a href="#" class="btn-expiration">
                    <i class="bi bi-arrow-clockwise me-2"></i>
                    Renouveler
                </a>

<button type="button" class="expiration-close" onclick="hideExpirationAlert()">
    <i class="bi bi-x"></i>
</button>
            </div>
        </div>
    </div>
@endif
    <!-- Backdrop blur pour le drawer -->
<div class="drawer-backdrop" id="drawerBackdrop"></div>

    <!-- Contenu principal avec classe pour blur -->
    <div class="main-content" id="mainContent">
        <!-- Header Section -->
        @if(isset($subdomain))
        <div class="header-section">
            <div class="container">
                <div class="header-content">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1>
                                <i class="bi bi-speedometer2 me-3"></i>
                                Dashboard du <strong>{{ $subdomain }}</strong>
                            </h1>
                            <p class="subtitle mb-0">Gérez vos projets en toute simplicité</p>
                        </div>

<div class="col-md-4 text-md-end mt-3 mt-md-0">
    <form action="{{ route('dashboard.logout') }}" method="POST" class="d-inline">
        @csrf
        <button type="submit" class="btn-outline-custom">
            <i class="bi bi-box-arrow-right"></i>
            Déconnexion
        </button>
    </form>
</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Main Content -->
        <main class="container container-width  my-5 flex-grow-1">

            <!-- Projects Section -->
            <div class="card-container animate-in">
                <div class="card-header">
                    <h3>
                        <i class="bi bi-folder2-open"></i>
                        Mes Projets Actifs
                        <span class="badge bg-primary ms-2">{{ count($projects ?? []) }}</span>
                    </h3>
                    <button type="button" class="btn-primary-custom" data-bs-toggle="offcanvas" data-bs-target="#addProjectDrawer" id="openDrawerBtn">
                        <i class="bi bi-plus-circle"></i>
                        Ajouter projet
                    </button>
                </div>

                @if(isset($projects) && count($projects) > 0)
                    <!-- Projects Table -->
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th><i class="bi bi-file-earmark-text me-2"></i>Nom du Projet</th>
                                    <th><i class="bi bi-github me-2"></i>Lien Git</th>
                                    <th><i class="bi bi-calendar-plus me-2"></i>Date d'Ajout</th>
                                    <th><i class="bi bi-clock-history me-2"></i>Expiration</th>
                                    <th><i class="bi bi-gear me-2"></i>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($projects as $projet)
                                    @php
                                        $nom_projet_clean = preg_replace('/[^a-zA-Z0-9_-]/', '_', $projet->nom_projet);
                                        $project_url = "https://{$subdomain}.cokitana.ddnsfree.com/{$nom_projet_clean}";
                                        $expirationDate = $projet->subscription_expire_at ? \Carbon\Carbon::parse($projet->subscription_expire_at) : null;
                                        $daysRemaining = $expirationDate ? \Carbon\Carbon::now()->diffInDays($expirationDate, false) : null;
                                    @endphp
                                    <tr>
                                        <td data-label="Nom du Projet">
                                            <div class="project-name">{{ $projet->nom_projet }}</div>
                                        </td>
                                        <td data-label="Lien Git">
                                            @if($projet->lien_git)
                                                <a href="{{ $projet->lien_git }}" target="_blank" class="git-link">
                                                    <i class="bi bi-github"></i>
                                                    Voir le dépôt
                                                    <i class="bi bi-box-arrow-up-right"></i>
                                                </a>
                                            @else
                                                <span class="text-muted">
                                                    <i class="bi bi-dash-circle me-1"></i>
                                                    Non défini
                                                </span>
                                            @endif
                                        </td>
                                        <td data-label="Date d'Ajout">
                                            <span class="date-badge">
                                                <i class="bi bi-clock"></i>
                                                {{ \Carbon\Carbon::parse($projet->created_at)->format('d/m/Y H:i') }}
                                            </span>
                                        </td>



<td data-label="Expiration">
    @if($expirationDate)
        @if($daysRemaining <= 0)
            <span class="badge bg-danger">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                EXPIRÉ
            </span>
        @elseif($daysRemaining <= 1)
            <span class="badge bg-danger">
                <i class="bi bi-clock-fill me-1"></i>
                CRITIQUE
            </span>
        @elseif($daysRemaining <= 3)
            <span class="badge bg-warning text-dark">
                <i class="bi bi-exclamation-circle-fill me-1"></i>
                URGENT
            </span>
        @elseif($daysRemaining <= 7)
            <span class="badge bg-info">
                <i class="bi bi-info-circle-fill me-1"></i>
                ATTENTION
            </span>
        @else
            <span class="badge bg-success">
                <i class="bi bi-check-circle-fill me-1"></i>
                ACTIF
            </span>
        @endif
    @else
        <span class="badge bg-secondary">
            <i class="bi bi-dash-circle me-1"></i>
            NON DÉFINI
        </span>
    @endif
</td>


                                        </td>
                                        <td data-label="Actions">
                                            <div class="d-flex gap-2">
                                                <a href="{{ $project_url }}" target="_blank" class="btn-access">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i>
                                                    Accéder
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <!-- Empty State -->
                    <div class="empty-state">
                        <div class="icon">
                            <i class="bi bi-folder2-open"></i>
                        </div>
                        <h5>Aucun projet actif</h5>
                        <p class="mb-4">Vous n'avez encore aucun projet associé à votre espace.</p>
                        <button type="button" class="btn-primary-custom" data-bs-toggle="offcanvas" data-bs-target="#addProjectDrawer" id="openDrawerBtnEmpty">
                            <i class="bi bi-plus-lg"></i>
                            Ajouter votre premier projet
                        </button>
                    </div>
                @endif
            </div>
        </main>

        <!-- Footer principal -->
        <footer class="site-footer">
            <div class="container">
                <div class="footer-content">
                    <div class="footer-text">
                        © {{ date('Y') }} - Plateforme de gestion de projets sécurisée
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <!-- Add Project Drawer -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="addProjectDrawer" data-bs-backdrop="false">
        <div class="offcanvas-header">
            <h5>
                <i class="bi bi-folder-plus"></i>
                Ajouter un Projet
            </h5>
            <button type="button" class="drawer-close" data-bs-dismiss="offcanvas" aria-label="Fermer" id="closeDrawerBtn">
                <i class="bi bi-x"></i>
            </button>
        </div>

        <div class="offcanvas-body">
            <form method="POST" action="{{ route('dashboard.add_project.submit') }}" id="addProjectForm">
                @csrf
                <div class="info-box">
                    <i class="bi bi-lightbulb-fill"></i>
                    <div class="info-text">
                        <strong>Conseil :</strong> Sélectionnez un projet pour voir ses détails avant de l'ajouter à votre espace. Chaque projet aura une durée d'expiration de 14 jours.
                    </div>
                </div>

                <div class="mb-4">
                    <label for="projet_id" class="form-label">
                        <i class="bi bi-diagram-3-fill"></i>
                        Projet à ajouter
                    </label>
                    <select name="projet_id" id="projet_id" class="form-select" required>
                        <option value="" disabled selected>Rechercher ou sélectionner un projet...</option>
                        @if(isset($projets))
                            @foreach($projets as $projet)
                                <option value="{{ $projet->id }}"
                                        data-name="{{ $projet->nom_projet }}"
                                        data-git="{{ $projet->lien_git ?? 'Non défini' }}"
                                        data-created="{{ $projet->created_at ? \Carbon\Carbon::parse($projet->created_at)->format('d/m/Y H:i') : 'Non défini' }}">
                                    {{ $projet->nom_projet }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div id="projectInfo" class="project-details d-none">
                    <h6>
                        <i class="bi bi-info-circle-fill"></i>
                        Détails du projet sélectionné
                    </h6>

                    <div class="detail-item">
                        <i class="bi bi-file-text detail-icon"></i>
                        <div class="detail-content">
                            <strong>Nom du projet</strong>
                            <span id="detail-nom">-</span>
                        </div>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-calendar-event detail-icon"></i>
                        <div class="detail-content">
                            <strong>Date de création</strong>
                            <span id="detail-date">-</span>
                        </div>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-github detail-icon"></i>
                        <div class="detail-content">
                            <strong>Lien Git</strong>
                            <span id="detail-git">-</span>
                        </div>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-globe detail-icon"></i>
                        <div class="detail-content">
                            <strong>URL de déploiement prévue</strong>
                            <span id="detail-url" class="text-primary fw-medium">-</span>
                        </div>
                    </div>

                    <div class="detail-item">
                        <i class="bi bi-clock-history detail-icon"></i>
                        <div class="detail-content">
                            <strong>Durée d'expiration</strong>
                            <span class="text-warning fw-medium">14 jours après l'ajout</span>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="offcanvas-footer">
            <div class="d-flex gap-2 justify-content-end">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas" id="cancelBtn">
                    <i class="bi bi-x-lg"></i>
                    Annuler
                </button>
                <button type="submit" form="addProjectForm" class="btn btn-primary" id="submitBtn" disabled>
                    <i class="bi bi-plus-circle-fill"></i>
                    Ajouter ce projet
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1070;">
        @if(session('success'))
            <div class="toast show success-toast" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header">
                    <div class="toast-icon success">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <strong class="me-auto">Succès</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body">
                    {{ session('success') }}
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="toast show error-toast" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header">
                    <div class="toast-icon error">
                        <i class="bi bi-exclamation-circle-fill"></i>
                    </div>
                    <strong class="me-auto">Erreur</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @if(session('warning'))
            <div class="toast show warning-toast" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header">
                    <div class="toast-icon warning">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                    <strong class="me-auto">Attention</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body">
                    {{ session('warning') }}
                </div>
            </div>
        @endif
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>

    <!-- Dashboard JavaScript -->
    <script src="{{ asset('dashboard.js') }}"></script>


<script>
document.addEventListener('DOMContentLoaded', function() {
    const drawerBackdrop = document.getElementById('drawerBackdrop');
    const mainContent = document.getElementById('mainContent');
    const addProjectDrawer = document.getElementById('addProjectDrawer');
    
    const openDrawerBtn = document.getElementById('openDrawerBtn');
    const openDrawerBtnEmpty = document.getElementById('openDrawerBtnEmpty');
    
    const closeDrawerBtn = document.getElementById('closeDrawerBtn');
    const cancelBtn = document.getElementById('cancelBtn');

    function openDrawer() {
        drawerBackdrop.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeDrawer() {
        drawerBackdrop.classList.remove('show');
        mainContent.classList.remove('drawer-open');
        document.body.style.overflow = '';
        
        const bsOffcanvas = bootstrap.Offcanvas.getInstance(addProjectDrawer);
        if (bsOffcanvas) {
            bsOffcanvas.hide();
        }
    }

    if (openDrawerBtn) {
        openDrawerBtn.addEventListener('click', openDrawer);
    }
    if (openDrawerBtnEmpty) {
        openDrawerBtnEmpty.addEventListener('click', openDrawer);
    }

    if (closeDrawerBtn) {
        closeDrawerBtn.addEventListener('click', closeDrawer);
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', closeDrawer);
    }

    if (drawerBackdrop) {
        drawerBackdrop.addEventListener('click', function(e) {
            if (e.target === drawerBackdrop) {
                closeDrawer();
            }
        });
    }

    if (addProjectDrawer) {
        addProjectDrawer.addEventListener('show.bs.offcanvas', function() {
            openDrawer();
        });

        addProjectDrawer.addEventListener('hide.bs.offcanvas', function() {
            closeDrawer();
        });

        addProjectDrawer.addEventListener('hidden.bs.offcanvas', function() {
            drawerBackdrop.classList.remove('show');
            mainContent.classList.remove('drawer-open');
            document.body.style.overflow = '';
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && drawerBackdrop.classList.contains('show')) {
            closeDrawer();
        }
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dashboardConfig = {
        showExpirationWarning: @json($showExpirationWarning ?? false),
        projectsWithExpiration: @json($projectsWithExpiration ?? []),
        subdomain: @json($subdomain ?? '')
    };

    if (dashboardConfig.projectsWithExpiration) {
        dashboardConfig.projectsWithExpiration.forEach((project, index) => {
            // Traitement des projets sans console.log
        });
    }

    const waitForDashboard = () => {
        return new Promise((resolve, reject) => {
            let attempts = 0;
            const maxAttempts = 100;

            const checkDashboard = () => {
                attempts++;

                if (typeof window.initializeDashboard === 'function') {
                    resolve();
                } else if (attempts >= maxAttempts) {
                    reject(new Error('initializeDashboard non trouvé après 10 secondes'));
                } else {
                    setTimeout(checkDashboard, 100);
                }
            };

            checkDashboard();
        });
    };

    waitForDashboard()
        .then(() => {
            window.initializeDashboard(dashboardConfig);
            return new Promise(resolve => setTimeout(resolve, 500));
        })
        .then(() => {
            if (window.dashboardTimer) {
                setupGlobalFunctions();
            } else {
                setTimeout(() => {
                    if (window.dashboardTimer) {
                        setupGlobalFunctions();
                    }
                }, 1000);
            }
        })
        .catch(error => {
            // Gestion d'erreur sans console.log
        });

    function setupGlobalFunctions() {
        window.goToNextProject = function() {
            try {
                if (window.dashboardTimer && typeof window.dashboardTimer.nextProject === 'function') {
                    window.dashboardTimer.nextProject();
                } else {
                    if (typeof goToNextProject !== 'undefined') {
                        goToNextProject();
                    }
                }
            } catch (error) {
                // Gestion d'erreur sans console.log
            }
        };

        window.goToPreviousProject = function() {
            try {
                if (window.dashboardTimer && typeof window.dashboardTimer.previousProject === 'function') {
                    window.dashboardTimer.previousProject();
                } else {
                    if (typeof goToPreviousProject !== 'undefined') {
                        goToPreviousProject();
                    }
                }
            } catch (error) {
                // Gestion d'erreur sans console.log
            }
        };

        window.toggleProjectRotation = function() {
            try {
                if (window.dashboardTimer && typeof window.dashboardTimer.toggleRotation === 'function') {
                    const isActive = window.dashboardTimer.toggleRotation();
                    const toggleBtn = document.getElementById('rotationToggle');
                    if (toggleBtn) {
                        const icon = toggleBtn.querySelector('i');
                        if (icon) {
                            icon.className = isActive ? 'bi bi-pause-fill' : 'bi bi-play-fill';
                            toggleBtn.setAttribute('title', isActive ? 'Pause rotation' : 'Reprendre rotation');
                        }
                    }
                    return isActive;
                } else {
                    if (typeof toggleProjectRotation !== 'undefined') {
                        return toggleProjectRotation();
                    }
                    return false;
                }
            } catch (error) {
                return false;
            }
        };

        window.hideExpirationAlert = function() {
            try {
                if (window.dashboardTimer && typeof window.dashboardTimer.hide === 'function') {
                    window.dashboardTimer.hide();
                } else {
                    if (typeof hideExpirationAlert !== 'undefined') {
                        hideExpirationAlert();
                    }
                }
            } catch (error) {
                // Gestion d'erreur sans console.log
            }
        };

        const nextBtn = document.querySelector('.nav-next');
        const prevBtn = document.querySelector('.nav-prev');
        const toggleBtn = document.querySelector('.nav-toggle');
        const closeBtn = document.querySelector('.expiration-close');

        if (nextBtn && !nextBtn.hasAttribute('data-listener-added')) {
            nextBtn.addEventListener('click', window.goToNextProject);
            nextBtn.setAttribute('data-listener-added', 'true');
        }
        if (prevBtn && !prevBtn.hasAttribute('data-listener-added')) {
            prevBtn.addEventListener('click', window.goToPreviousProject);
            prevBtn.setAttribute('data-listener-added', 'true');
        }
        if (toggleBtn && !toggleBtn.hasAttribute('data-listener-added')) {
            toggleBtn.addEventListener('click', window.toggleProjectRotation);
            toggleBtn.setAttribute('data-listener-added', 'true');
        }
        if (closeBtn && !closeBtn.hasAttribute('data-listener-added')) {
            closeBtn.addEventListener('click', window.hideExpirationAlert);
            closeBtn.setAttribute('data-listener-added', 'true');
        }
    }
});
</script>
</body>
</html>
