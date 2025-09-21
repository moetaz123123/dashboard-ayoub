// ===== DASHBOARD FUNCTIONALITY =====

// Global variables
let countdownInterval;
let projectRotationInterval;
let projectsWithExpiration = [];
let currentProjectIndex = 0;

// ===== PROJECT MANAGEMENT =====
function initializeProjectManagement() {
    const projectSelect = document.getElementById('projet_id');
    const detailNom = document.getElementById('detail-nom');
    const detailDate = document.getElementById('detail-date');
    const detailGit = document.getElementById('detail-git');
    const detailUrl = document.getElementById('detail-url');
    const projectInfo = document.getElementById('projectInfo');
    const submitBtn = document.getElementById('submitBtn');

    if (!projectSelect) return;

    // Initialize Choices.js with enhanced configuration
    const choices = new Choices(projectSelect, {
        searchEnabled: true,
        searchPlaceholderValue: 'Rechercher un projet...',
        itemSelectText: '',
        noResultsText: 'Aucun résultat trouvé',
        noChoicesText: 'Aucun choix disponible',
        position: 'bottom',
        shouldSort: false,
        removeItemButton: false,
        searchResultLimit: 10,
        searchFields: ['label', 'value'],
        fuseOptions: {
            threshold: 0.1,
            distance: 1000
        }
    });

    // Handle selection change with enhanced UX
    projectSelect.addEventListener('change', function (event) {
        const selectedOption = this.options[this.selectedIndex];

        if (this.value) {
            const projectName = selectedOption.text;
            const gitLink = selectedOption.dataset.git;
            const created = selectedOption.dataset.created;

            // Update project details with animation
            detailNom.textContent = projectName;
            detailDate.textContent = created;

            // Mettre à jour l'URL prévue
            const subdomain = window.dashboardConfig?.subdomain || 'tenant';
            const cleanProjectName = projectName.replace(/[^a-zA-Z0-9_-]/g, '_');
            const predictedUrl = `https://${subdomain}.cokitana.ddnsfree.com/${cleanProjectName}`;
            if (detailUrl) {
                detailUrl.innerHTML = `<a href="${predictedUrl}" class="text-decoration-none">${predictedUrl}</a>`;
            }

            if (gitLink === 'Non défini') {
                detailGit.innerHTML = '<em class="text-muted"><i class="bi bi-dash-circle me-1"></i>Non défini</em>';
            } else {
                detailGit.innerHTML = `
                    <a href="${gitLink}" target="_blank" class="text-decoration-none git-link">
                        <i class="bi bi-box-arrow-up-right me-1"></i>
                        ${gitLink.length > 40 ? gitLink.substring(0, 40) + '...' : gitLink}
                    </a>
                `;
            }

            // Show project info with animation
            projectInfo.classList.remove('d-none');
            projectInfo.classList.add('animate-in');
            
            // Enable submit button with dynamic text
            submitBtn.disabled = false;
            submitBtn.innerHTML = `
                <i class="bi bi-plus-circle"></i> 
                Ajouter "${projectName.length > 20 ? projectName.substring(0, 20) + '...' : projectName}"
            `;
        } else {
            // Hide project info and reset button
            projectInfo.classList.add('d-none');
            projectInfo.classList.remove('animate-in');
            submitBtn.disabled = true;
            submitBtn.innerHTML = `<i class="bi bi-plus-circle"></i> Ajouter`;
        }
    });

    // Enhanced form submission with loading states
    const addProjectForm = document.getElementById('addProjectForm');
    if (addProjectForm) {
        addProjectForm.addEventListener('submit', function (e) {
            if (!projectSelect.value) {
                e.preventDefault();
                showNotification('Veuillez sélectionner un projet.', 'warning');
                return;
            }

            const selectedOption = projectSelect.options[projectSelect.selectedIndex];
            const projectName = selectedOption.text;

            if (!confirm(`Êtes-vous sûr de vouloir ajouter le projet "${projectName}" à votre espace ?\n\nCette action créera un nouvel environnement accessible depuis votre dashboard.`)) {
                e.preventDefault();
                return;
            }

            // Show loading state
            submitBtn.innerHTML = `
                <span class="spinner-border spinner-border-sm me-2" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </span>
                Ajout en cours...
            `;
            submitBtn.disabled = true;

            // Disable the cancel button during submission
            const cancelBtn = document.querySelector('[data-bs-dismiss="offcanvas"]');
            if (cancelBtn) cancelBtn.disabled = true;
        });
    }

    // Enhanced drawer reset on close
    const drawer = document.getElementById('addProjectDrawer');
    if (drawer) {
        drawer.addEventListener('hidden.bs.offcanvas', function () {
            // Reset form and choices
            choices.removeActiveItems();
            projectInfo.classList.add('d-none');
            projectInfo.classList.remove('animate-in');
            
            // Reset buttons
            submitBtn.innerHTML = '<i class="bi bi-plus-circle"></i> Ajouter';
            submitBtn.disabled = true;
            const cancelBtn = document.querySelector('[data-bs-dismiss="offcanvas"]');
            if (cancelBtn) cancelBtn.disabled = false;
            
            // Reset form validation states if any
            projectSelect.classList.remove('is-invalid', 'is-valid');
        });

        // Add focus management for better UX
        drawer.addEventListener('shown.bs.offcanvas', function () {
            // Focus on the select element when drawer opens
            setTimeout(() => {
                projectSelect.focus();
            }, 150);
        });
    }

    // Enhanced accessibility
    projectSelect.setAttribute('aria-describedby', 'project-help');
}

// ===== NOTIFICATIONS =====
function showNotification(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show animate-in`;
    alertDiv.innerHTML = `
        <i class="bi bi-${type === 'warning' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Insert at the top of main content
    const mainContent = document.querySelector('main.container');
    if (mainContent) {
        mainContent.insertBefore(alertDiv, mainContent.firstChild);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (alertDiv && alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 5000);
    }
}

function showSuccessToast(message) {
    // Create toast container if it doesn't exist
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
        toastContainer.style.zIndex = '1060';
        document.body.appendChild(toastContainer);
    }

    // Create toast element
    const toastElement = document.createElement('div');
    toastElement.className = 'toast show success-toast';
    toastElement.setAttribute('role', 'alert');
    toastElement.style.animation = 'slideInRight 0.4s ease-out';
    
    toastElement.innerHTML = `
        <div class="toast-header">
            <div class="toast-icon success">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            <strong class="me-auto">Succès</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body">
            ${message}
        </div>
    `;

    // Add to container
    toastContainer.appendChild(toastElement);

    // Initialize Bootstrap toast
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: 5000
    });

    // Auto-hide after 5 seconds
    setTimeout(() => {
        if (toastElement && toastElement.parentNode) {
            toastElement.remove();
        }
    }, 5000);

    return toast;
}

// ===== TOAST MANAGEMENT =====
function initializeToasts() {
    // Initialize all toasts
    const toastElements = document.querySelectorAll('.toast');
    toastElements.forEach(toastEl => {
        const toast = new bootstrap.Toast(toastEl, {
            autohide: true,
            delay: 6000
        });
        
        // Show the toast immediately
        toast.show();
        
        // Auto-hide after showing
        setTimeout(() => {
            toast.hide();
        }, 6000);
    });

    // Add toast entrance animation
    toastElements.forEach(toast => {
        toast.style.animation = 'slideInRight 0.4s ease-out';
    });
}

// ===== DATE PARSING UTILITY =====
function parseExpirationDate(dateString) {
    if (!dateString) {
        return null;
    }

    // Essayer différents formats de date
    let parsedDate = null;
    
    try {
        // Format ISO (avec T et Z)
        if (dateString.includes('T')) {
            parsedDate = new Date(dateString);
            if (!isNaN(parsedDate.getTime())) {
                return parsedDate;
            }
        }
        
        // Format français DD/MM/YYYY à HH:MM
        if (dateString.includes('/') && dateString.includes('à')) {
            const [datePart, timePart] = dateString.split(' à ');
            const [day, month, year] = datePart.split('/').map(num => parseInt(num, 10));
            const [hours, minutes] = timePart.split(':').map(num => parseInt(num, 10));
            
            parsedDate = new Date(year, month - 1, day, hours, minutes);
            if (!isNaN(parsedDate.getTime())) {
                return parsedDate;
            }
        }
        
        // Format standard YYYY-MM-DD HH:MM:SS
        if (dateString.includes('-') && dateString.includes(':')) {
            parsedDate = new Date(dateString.replace(' ', 'T'));
            if (!isNaN(parsedDate.getTime())) {
                return parsedDate;
            }
        }
        
        // Dernier recours : laisser Date() parser
        parsedDate = new Date(dateString);
        if (!isNaN(parsedDate.getTime())) {
            return parsedDate;
        }
        
    } catch (error) {
    }
    
    return null;
}

// ===== MULTI-PROJECT COUNTDOWN FUNCTIONALITY =====
function initializeExpirationAlert(showWarning, projectsData) {
    if (!showWarning || !projectsData || projectsData.length === 0) {
        return;
    }

    // Arrêter les timers existants
    if (countdownInterval) {
        clearInterval(countdownInterval);
        countdownInterval = null;
    }
    if (projectRotationInterval) {
        clearInterval(projectRotationInterval);
        projectRotationInterval = null;
    }

    // Initialiser les projets avec expiration
    projectsWithExpiration = projectsData.map(project => {
        let expirationDate = null;
        
        // Essayer différents champs de date
        if (project.expiration_date) {
            expirationDate = parseExpirationDate(project.expiration_date);
        }
        
        if (!expirationDate && project.expiration_date_formatted) {
            expirationDate = parseExpirationDate(project.expiration_date_formatted);
        }
        
        if (!expirationDate) {
            return null;
        }
        
        // Calculer les jours restants
        const now = new Date();
        const daysRemaining = Math.ceil((expirationDate.getTime() - now.getTime()) / (1000 * 60 * 60 * 24));
        
        return {
            id: project.id,
            name: project.nom_projet,
            expirationDate: expirationDate,
            daysRemaining: daysRemaining,
            isExpired: daysRemaining <= 0,
            isCritical: daysRemaining <= 3 && daysRemaining > 0
        };
    }).filter(project => project !== null);

    if (projectsWithExpiration.length === 0) {
        return;
    }

    // Trier par urgence
    projectsWithExpiration.sort((a, b) => {
        if (a.isExpired && !b.isExpired) return -1;
        if (!a.isExpired && b.isExpired) return 1;
        return a.daysRemaining - b.daysRemaining;
    });

    currentProjectIndex = 0;

    // Démarrer l'affichage du premier projet
    updateProjectDisplay();
    startCountdown();
    
    // Démarrer la rotation automatique si plusieurs projets
    if (projectsWithExpiration.length > 1) {
        setTimeout(() => {
            startProjectRotation();
        }, 3000);
    }
}

function startProjectRotation() {
    // Arrêter la rotation précédente si elle existe
    if (projectRotationInterval) {
        clearInterval(projectRotationInterval);
        projectRotationInterval = null;
    }
    
    // Rotation toutes les 3 secondes
    projectRotationInterval = setInterval(() => {
        if (projectsWithExpiration.length > 1) {
            currentProjectIndex = (currentProjectIndex + 1) % projectsWithExpiration.length;
            updateProjectDisplay();
        }
    }, 3000);
}

function updateProjectDisplay() {
    if (!projectsWithExpiration.length) {
        return;
    }
    
    const currentProject = projectsWithExpiration[currentProjectIndex];
    
    // Mettre à jour le nom du projet
    const projectNameElement = document.getElementById('projectName');
    const expirationMessageElement = document.getElementById('expirationMessage');
    const alertElement = document.getElementById('expirationAlert');
    
    if (projectNameElement) {
        projectNameElement.innerHTML = `
            <i class="bi bi-folder-fill me-2"></i>
            <strong>${currentProject.name}</strong>
            ${projectsWithExpiration.length > 1 ? 
                `<span class="project-counter">(${currentProjectIndex + 1}/${projectsWithExpiration.length})</span>` : 
                ''
            }
        `;
    }
    
    if (expirationMessageElement) {
        const formattedDate = currentProject.expirationDate.toLocaleDateString('fr-FR', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
        
        if (currentProject.isExpired) {
            expirationMessageElement.innerHTML = `
                Le projet <strong>${currentProject.name}</strong> a expiré le 
                <strong>${formattedDate}</strong>
            `;
        } else {
            expirationMessageElement.innerHTML = `
                Le projet <strong>${currentProject.name}</strong> expire le 
                <strong>${formattedDate}</strong>
            `;
        }
    }
    
    // Mettre à jour les classes CSS selon l'état
    if (alertElement) {
        // Retirer les classes précédentes
        alertElement.classList.remove('critical', 'expired', 'warning');
        
        if (currentProject.isExpired) {
            alertElement.classList.add('expired');
        } else if (currentProject.isCritical) {
            alertElement.classList.add('critical');
        } else {
            alertElement.classList.add('warning');
        }
    }
    
    // Animation de transition
    const expirationContent = document.querySelector('.expiration-content');
    if (expirationContent) {
        expirationContent.style.transition = 'opacity 0.3s ease';
        expirationContent.style.opacity = '0.7';
        setTimeout(() => {
            expirationContent.style.opacity = '1';
        }, 150);
    }
}

function startCountdown() {
    // Arrêter le précédent interval s'il existe
    if (countdownInterval) {
        clearInterval(countdownInterval);
        countdownInterval = null;
    }
    
    // Mettre à jour immédiatement
    updateCountdown();
    
    // Puis mettre à jour chaque seconde
    countdownInterval = setInterval(() => {
        updateCountdown();
    }, 1000);
}

function updateCountdown() {
    if (!projectsWithExpiration.length || currentProjectIndex >= projectsWithExpiration.length) {
        updateCountdownDisplay(0, 0, 0, 0);
        return;
    }
    
    const currentProject = projectsWithExpiration[currentProjectIndex];
    
    // Vérifier que la date d'expiration est valide
    if (!currentProject || !currentProject.expirationDate || !(currentProject.expirationDate instanceof Date) || isNaN(currentProject.expirationDate.getTime())) {
        updateCountdownDisplay(0, 0, 0, 0);
        return;
    }
    
    const now = new Date().getTime();
    const distance = currentProject.expirationDate.getTime() - now;
    
    if (distance <= 0) {
        // Projet expiré
        updateCountdownDisplay(0, 0, 0, 0);
        
        // Mettre à jour les données du projet actuel
        currentProject.daysRemaining = 0;
        currentProject.isExpired = true;
        currentProject.isCritical = false;
        
        // Gérer l'expiration
        if (!currentProject.wasExpiredHandled) {
            currentProject.wasExpiredHandled = true;
            handleProjectExpiration(currentProject);
        }
    } else {
        // Calculer le temps restant
        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
        
        // Mettre à jour l'affichage avec les valeurs calculées
        updateCountdownDisplay(days, hours, minutes, seconds);
        
        // Mettre à jour les données du projet actuel
        currentProject.daysRemaining = days;
        currentProject.isExpired = false;
        currentProject.isCritical = days <= 3;
    }
    
    // Mettre à jour la barre de progression
    const maxDays = 14;
    const daysRemaining = Math.max(0, Math.floor(distance / (1000 * 60 * 60 * 24)));
    const percentage = Math.min(100, Math.max(0, (daysRemaining / maxDays) * 100));
    const countdownBar = document.getElementById('countdownBar');
    if (countdownBar) {
        countdownBar.style.width = `${percentage}%`;
        
        // Changer la couleur selon l'urgence
        countdownBar.className = 'countdown-timer-bar';
        if (daysRemaining <= 0) {
            countdownBar.classList.add('expired');
        } else if (daysRemaining <= 3) {
            countdownBar.classList.add('critical');
        } else if (daysRemaining <= 7) {
            countdownBar.classList.add('warning');
        }
    }
}

function updateCountdownDisplay(days, hours, minutes, seconds) {
    // Mettre à jour l'affichage des éléments countdown
    const daysElement = document.getElementById('days');
    const hoursElement = document.getElementById('hours');
    const minutesElement = document.getElementById('minutes');
    const secondsElement = document.getElementById('seconds');
    
    if (daysElement) daysElement.textContent = String(days).padStart(2, '0');
    if (hoursElement) hoursElement.textContent = String(hours).padStart(2, '0');
    if (minutesElement) minutesElement.textContent = String(minutes).padStart(2, '0');
    if (secondsElement) secondsElement.textContent = String(seconds).padStart(2, '0');
}

function handleProjectExpiration(project) {
    // Mettre à jour l'affichage pour l'état expiré
    const expirationMessageElement = document.getElementById('expirationMessage');
    if (expirationMessageElement) {
        const formattedDate = project.expirationDate.toLocaleDateString('fr-FR', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
        
        expirationMessageElement.innerHTML = `
            Le projet <strong>${project.name}</strong> a expiré le 
            <strong>${formattedDate}</strong>
        `;
    }
}

function pauseProjectRotation() {
    if (projectRotationInterval) {
        clearInterval(projectRotationInterval);
        projectRotationInterval = null;
    }
}

function resumeProjectRotation() {
    if (projectsWithExpiration.length > 1 && !projectRotationInterval) {
        startProjectRotation();
    }
}

function hideExpirationAlert() {
    const alertElement = document.getElementById('expirationAlert');
    if (alertElement) {
        // Animation de fermeture
        alertElement.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        alertElement.style.opacity = '0';
        alertElement.style.transform = 'translateY(-20px)';
        
        setTimeout(() => {
            alertElement.style.display = 'none';
        }, 300);
        
        // Arrêter les intervals
        if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }
        if (projectRotationInterval) {
            clearInterval(projectRotationInterval);
            projectRotationInterval = null;
        }
    }
}

function showExpirationAlert() {
    const alertElement = document.getElementById('expirationAlert');
    if (alertElement) {
        alertElement.style.display = 'block';
        alertElement.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        alertElement.style.opacity = '1';
        alertElement.style.transform = 'translateY(0)';
        
        // Redémarrer les timers
        updateProjectDisplay();
        startCountdown();
        if (projectsWithExpiration.length > 1) {
            setTimeout(() => {
                startProjectRotation();
            }, 1000);
        }
    }
}

function goToNextProject() {
    if (projectsWithExpiration.length > 1) {
        currentProjectIndex = (currentProjectIndex + 1) % projectsWithExpiration.length;
        updateProjectDisplay();
        
        // Redémarrer la rotation pour maintenir l'intervalle
        if (projectRotationInterval) {
            pauseProjectRotation();
            setTimeout(() => {
                resumeProjectRotation();
            }, 100);
        }
    }
}

function goToPreviousProject() {
    if (projectsWithExpiration.length > 1) {
        currentProjectIndex = currentProjectIndex === 0 ? 
            projectsWithExpiration.length - 1 : 
            currentProjectIndex - 1;
        updateProjectDisplay();
        
        // Redémarrer la rotation pour maintenir l'intervalle
        if (projectRotationInterval) {
            pauseProjectRotation();
            setTimeout(() => {
                resumeProjectRotation();
            }, 100);
        }
    }
}

function toggleProjectRotation() {
    if (projectRotationInterval) {
        pauseProjectRotation();
        return false; // rotation pausée
    } else {
        resumeProjectRotation();
        return true; // rotation active
    }
}

// ===== UTILITY FUNCTIONS =====
function formatTimeRemaining(distance) {
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    
    if (days > 0) {
        return `${days} jour${days > 1 ? 's' : ''} et ${hours} heure${hours > 1 ? 's' : ''}`;
    } else if (hours > 0) {
        return `${hours} heure${hours > 1 ? 's' : ''} et ${minutes} minute${minutes > 1 ? 's' : ''}`;
    } else if (minutes > 0) {
        return `${minutes} minute${minutes > 1 ? 's' : ''}`;
    } else {
        return 'Moins d\'une minute';
    }
}

function getProjectExpirationSummary() {
    if (!projectsWithExpiration.length) return null;
    
    const expired = projectsWithExpiration.filter(p => p.isExpired).length;
    const critical = projectsWithExpiration.filter(p => p.isCritical).length;
    const warning = projectsWithExpiration.length - expired - critical;
    
    return {
        total: projectsWithExpiration.length,
        expired: expired,
        critical: critical,
        warning: warning
    };
}

// ===== EVENT LISTENERS =====
function initializeEventListeners() {
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Escape key to close drawer
        if (e.key === 'Escape') {
            const drawer = document.querySelector('#addProjectDrawer');
            if (drawer && drawer.classList.contains('show')) {
                bootstrap.Offcanvas.getInstance(drawer).hide();
            }
        }
        
        // Flèches pour naviguer entre les projets (si l'alerte d'expiration est visible)
        const alertElement = document.getElementById('expirationAlert');
        if (alertElement && alertElement.style.display !== 'none') {
            
            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                goToPreviousProject();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                goToNextProject();
            } else if (e.key === ' ') { // Espace pour pause/play
                e.preventDefault();
                toggleProjectRotation();
            }
        }
    });

    // Add smooth scrolling for better UX
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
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

    // Add loading states for external links
    document.querySelectorAll('a[target="_blank"]').forEach(link => {
        link.addEventListener('click', function() {
            const icon = this.querySelector('i.bi-box-arrow-up-right');
            if (icon) {
                icon.className = 'bi bi-hourglass-split';
                setTimeout(() => {
                    icon.className = 'bi bi-box-arrow-up-right';
                }, 1000);
            }
        });
    });

    // Ajouter un listener pour la visibilité de la page
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            // Page cachée - arrêter les intervals pour économiser les ressources
            if (countdownInterval) {
                clearInterval(countdownInterval);
                countdownInterval = null;
            }
            if (projectRotationInterval) {
                clearInterval(projectRotationInterval);
                projectRotationInterval = null;
            }
        } else {
            // Page visible - redémarrer les intervals
            if (projectsWithExpiration.length > 0) {
                startCountdown();
                if (projectsWithExpiration.length > 1) {
                    setTimeout(() => {
                        startProjectRotation();
                    }, 500);
                }
            }
        }
    });

    // Auto-dismiss alerts after 8 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) {
                bsAlert.close();
            }
        });
    }, 8000);
}

// ===== INITIALIZATION =====
function initializeDashboard(config = {}) {
    // Stocker la config globalement pour référence
    window.dashboardConfig = config;
    
    // Initialize project management
    initializeProjectManagement();
    
    // Initialize toasts
    initializeToasts();
    
    // Initialize expiration alert if needed
    if (config.showExpirationWarning && config.projectsWithExpiration) {
        initializeExpirationAlert(
            config.showExpirationWarning,
            config.projectsWithExpiration
        );
        
        // Animation d'entrée
        setTimeout(() => {
            const alertElement = document.getElementById('expirationAlert');
            if (alertElement) {
                alertElement.style.opacity = '0';
                alertElement.style.transform = 'translateY(-20px)';
                
                setTimeout(() => {
                    alertElement.style.transition = 'all 0.3s ease-in-out';
                    alertElement.style.opacity = '1';
                    alertElement.style.transform = 'translateY(0)';
                }, 100);
            }
        }, 200);
    }
    
    // Initialize event listeners
    initializeEventListeners();
}

// Nettoyage lors de la décharge de la page
window.addEventListener('beforeunload', function() {
    if (countdownInterval) {
        clearInterval(countdownInterval);
        countdownInterval = null;
    }
    if (projectRotationInterval) {
        clearInterval(projectRotationInterval);
        projectRotationInterval = null;
    }
});

// ===== EXPORTS ET INITIALISATION FINALE =====

// Export de la fonction d'initialisation
window.initializeDashboard = function(config = {}) {
    // Stocker la config globalement pour référence
    window.dashboardConfig = config;
    
    // Initialize project management
    initializeProjectManagement();
    
    // Initialize toasts
    initializeToasts();
    
    // Initialize expiration alert if needed
    if (config.showExpirationWarning && config.projectsWithExpiration) {
        initializeExpirationAlert(
            config.showExpirationWarning,
            config.projectsWithExpiration
        );
        
        // Animation d'entrée
        setTimeout(() => {
            const alertElement = document.getElementById('expirationAlert');
            if (alertElement) {
                alertElement.style.opacity = '0';
                alertElement.style.transform = 'translateY(-20px)';
                
                setTimeout(() => {
                    alertElement.style.transition = 'all 0.3s ease-in-out';
                    alertElement.style.opacity = '1';
                    alertElement.style.transform = 'translateY(0)';
                }, 100);
            }
        }, 200);
    }
    
    // Initialize event listeners
    initializeEventListeners();
    
    // Export des fonctions pour usage externe - APRÈS INITIALISATION
    window.dashboardTimer = {
        start: startCountdown,
        stop: () => {
            if (countdownInterval) {
                clearInterval(countdownInterval);
                countdownInterval = null;
            }
            if (projectRotationInterval) {
                clearInterval(projectRotationInterval);
                projectRotationInterval = null;
            }
        },
        hide: hideExpirationAlert,
        show: showExpirationAlert,
        nextProject: goToNextProject,
        previousProject: goToPreviousProject,
        toggleRotation: toggleProjectRotation,
        getSummary: getProjectExpirationSummary
    };
    
    // Dashboard initialisé avec succès
};
