<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Projet</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --success-gradient: linear-gradient(45deg, #28a745, #20c997);
            --info-gradient: linear-gradient(45deg, #42a5f5, #1e88e5);
            --light-bg: rgba(255, 255, 255, 0.95);
        }

        body {
            background: var(--primary-gradient);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 2rem 0;
            color: #333;
        }

        .breadcrumb-container {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(12px);
            border-radius: 16px;
            padding: 1rem 2rem;
            margin-bottom: 2.5rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.85);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .breadcrumb-item a:hover {
            color: white;
        }

        .breadcrumb-item.active {
            color: white;
            font-weight: 600;
        }

        .breadcrumb-item + .breadcrumb-item::before {
            color: rgba(255, 255, 255, 0.6);
        }

        .form-container {
            background: var(--light-bg);
            border-radius: 24px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            margin: 2rem auto;
            transition: transform 0.5s ease, opacity 0.5s ease;
            transform: translateY(30px);
            opacity: 0;
        }

        .form-header {
            background: var(--primary-gradient);
            color: white;
            padding: 2.5rem;
            text-align: center;
            position: relative;
        }

        .form-header .icon-header {
            font-size: 4rem;
            opacity: 0.9;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }

        .form-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.75rem;
        }

        .form-header p {
            opacity: 0.9;
            font-size: 1rem;
            margin: 0;
        }

        .form-body {
            position: relative;
            padding: 3rem;
        }

        .select-info {
            background: var(--info-gradient);
            color: white;
            border-radius: 16px;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
        }

        .select-info i {
            font-size: 1.4rem;
            margin-right: 0.75rem;
        }

        .form-floating > label {
            color: #495057;
            font-weight: 500;
            font-size: 1rem;
        }

        .form-floating > .form-control,
        .form-floating > .form-select {
            border: 2px solid #e9ecef;
            border-radius: 16px;
            padding: 1.2rem 1rem;
            font-size: 1.05rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background-color: white;
        }

        .form-floating > .form-control:focus,
        .form-floating > .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
            background-color: white;
        }

        .form-floating > .form-select option {
            padding: 0.5rem;
        }

        #projectInfo {
            border: 1px solid #e0e0e0;
            border-radius: 16px;
            padding: 1.5rem;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }

        #projectInfo h6 {
            color: #424242;
            margin-bottom: 1rem;
        }

        .btn-action {
            padding: 0.9rem 2.5rem;
            border-radius: 50px;
            font-weight: 600;
            letter-spacing: 1px;
            text-transform: uppercase;
            font-size: 1rem;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.1);
            border: none;
        }

        .btn-submit {
            background: var(--success-gradient);
            color: white;
        }

        .btn-submit:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(40, 167, 69, 0.4);
        }

        .btn-submit:active {
            transform: translateY(-1px);
        }

        .btn-cancel {
            background: linear-gradient(45deg, #6c757d, #495057);
            color: white;
        }

        .btn-cancel:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(108, 117, 125, 0.4);
        }

        .btn-cancel:active {
            transform: translateY(-1px);
        }

        .form-actions {
            display: flex;
            gap: 1.5rem;
            justify-content: center;
            margin-top: 2.5rem;
            flex-wrap: wrap;
        }

        .icon-decoration {
            position: absolute;
            font-size: 180px;
            color: rgba(102, 126, 234, 0.08);
            right: -60px;
            top: -60px;
            z-index: 1;
            opacity: 0.5;
        }

        .floating-shapes {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
            overflow: hidden;
        }

        .shape {
            position: absolute;
            background: rgba(255, 255, 255, 0.12);
            border-radius: 50%;
            filter: blur(10px);
            animation: float 8s ease-in-out infinite;
        }

        .shape:nth-child(1) {
            width: 100px;
            height: 100px;
            top: 15%;
            left: 5%;
            animation-delay: 0s;
        }

        .shape:nth-child(2) {
            width: 160px;
            height: 160px;
            top: 65%;
            right: 8%;
            animation-delay: -2.5s;
        }

        .shape:nth-child(3) {
            width: 120px;
            height: 120px;
            bottom: 15%;
            left: 15%;
            animation-delay: -5s;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(180deg); }
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.8; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.05); }
        }

        @media (max-width: 768px) {
            .form-body, .breadcrumb-container {
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }

            .form-actions {
                gap: 1rem;
            }

            .btn-action {
                padding: 0.8rem 2rem;
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body>
    <!-- Formes animées en arrière-plan -->
    <div class="floating-shapes">
        <div class="shape"></div>
        <div class="shape"></div>
        <div class="shape"></div>
    </div>

    <div class="container">
        <!-- Breadcrumb -->
        <div class="breadcrumb-container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('dashboard') }}">
                            <i class="fas fa-home me-2"></i>
                            Tableau de bord
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">
                        <i class="fas fa-plus-circle me-2"></i>
                        Ajouter un projet
                    </li>
                </ol>
            </nav>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-7 col-xl-6">
                <div class="form-container">
                    <div class="form-header">
                        <i class="fas fa-folder-plus icon-header"></i>
                        <h2>Ajouter un Projet</h2>
                        <p>Choisissez un projet parmi votre liste disponible</p>
                    </div>

                    <div class="form-body">
                        <i class="fas fa-project-diagram icon-decoration"></i>

                        <div class="select-info">
                            <i class="fas fa-lightbulb"></i>
                            <strong>Conseil :</strong> Sélectionnez un projet pour voir ses détails avant de l’ajouter.
                        </div>

                        <form method="POST" action="{{ route('dashboard.add_project.submit') }}" id="addProjectForm">
                            @csrf
                            <div class="form-floating mb-4">
                                <select name="projet_id" id="projet_id" class="form-select" required>
                                    <option value="" disabled selected>Sélectionnez un projet</option>
                                    @foreach($projets as $projet)
                                        <option value="{{ $projet->id }}" data-git="{{ $projet->lien_git ?? 'Non défini' }}" data-created="{{ $projet->created_at ? \Carbon\Carbon::parse($projet->created_at)->format('d/m/Y H:i') : 'Non défini' }}">
                                            {{ $projet->nom_projet }}
                                        </option>
                                    @endforeach
                                </select>
                                <label for="projet_id">
                                    <i class="fas fa-project-diagram me-2"></i>
                                    Projet à ajouter
                                </label>
                            </div>

                            <!-- Informations du projet sélectionné -->
                            <div id="projectInfo" class="alert alert-light d-none" role="alert">
                                <h6><i class="fas fa-info-circle me-2"></i>Détails du projet</h6>
                                <div id="projectDetails"></div>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-action btn-submit" id="submitBtn" disabled>
                                    <i class="fas fa-plus me-2"></i>
                                    Sélectionner un projet
                                </button>
                                <a href="{{ route('dashboard') }}" class="btn btn-action btn-cancel">
                                    <i class="fas fa-arrow-left me-2"></i>
                                    Retour
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const projectSelect = document.getElementById('projet_id');
            const projectInfo = document.getElementById('projectInfo');
            const projectDetails = document.getElementById('projectDetails');
            const submitBtn = document.getElementById('submitBtn');
            const form = document.getElementById('addProjectForm');

            // Animation d'apparition du conteneur
            setTimeout(() => {
                document.querySelector('.form-container').style.transform = 'translateY(0)';
                document.querySelector('.form-container').style.opacity = '1';
            }, 150);

            // Écouteur de changement sur le select
            projectSelect.addEventListener('change', function () {
                const selectedOption = this.options[this.selectedIndex];

                if (selectedOption.value) {
                    const projectName = selectedOption.text;
                    const gitLink = selectedOption.dataset.git;
                    const created = selectedOption.dataset.created;

                    projectDetails.innerHTML = `
                        <div class="row g-3">
                            <div class="col-12">
                                <strong>Nom du projet :</strong>
                                <p class="mb-0 text-primary">${projectName}</p>
                            </div>
                            <div class="col-md-6">
                                <strong>Date de création :</strong>
                                <p class="mb-0 text-muted">${created}</p>
                            </div>
                            <div class="col-md-6">
                                <strong>Lien Git :</strong>
                                <p class="mb-0 text-break">
                                    ${gitLink === 'Non défini' 
                                        ? '<em class="text-secondary">Non renseigné</em>' 
                                        : `<a href="${gitLink}" target="_blank" class="text-decoration-underline">${gitLink}</a>`
                                    }
                                </p>
                            </div>
                        </div>
                    `;

                    projectInfo.classList.remove('d-none');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = `<i class="fas fa-plus me-2"></i>Ajouter "${projectName}"`;
                } else {
                    projectInfo.classList.add('d-none');
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = `<i class="fas fa-plus me-2"></i>Sélectionner un projet`;
                }
            });

            // Confirmation avant soumission
            form.addEventListener('submit', function (e) {
                if (projectSelect.value === '') {
                    e.preventDefault();
                    alert('Veuillez sélectionner un projet.');
                    return;
                }

                const selectedOption = projectSelect.options[projectSelect.selectedIndex];
                const projectName = selectedOption.text;

                if (!confirm(`Voulez-vous vraiment ajouter le projet "${projectName}" à votre espace ?`)) {
                    e.preventDefault();
                    return;
                }

                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Ajout en cours...';
                submitBtn.disabled = true;
            });

            // Animation subtile au focus
            const formControls = document.querySelectorAll('.form-control, .form-select');
            formControls.forEach(el => {
                el.addEventListener('focus', () => {
                    el.parentElement.style.transform = 'scale(1.01)';
                    el.parentElement.style.transition = 'transform 0.3s ease';
                });
                el.addEventListener('blur', () => {
                    el.parentElement.style.transform = 'scale(1)';
                });
            });
        });
    </script>
</body>
</html>
