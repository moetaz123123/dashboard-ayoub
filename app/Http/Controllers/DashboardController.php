<?php

namespace App\Http\Controllers;
use Carbon\Carbon;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use App\Services\GoogleSheetsService;

class DashboardController extends Controller
{
public function index(Request $request)
{
    $subdomain = $request->attributes->get('tenant_subdomain');
    $projects = [];
    $projets = collect(); // Projets disponibles à ajouter
    $error = null;
    $projectsWithExpiration = []; // Nouveaux projets avec expiration

    if ($subdomain && $subdomain !== 'cokitana') {
        try {
            // Récupérer le tenant
            $tenant = DB::table('tenants')
                ->where('subdomain', $subdomain)
                ->first();

            if (!$tenant) {
                $error = "Tenant introuvable pour le subdomain: " . $subdomain;
            } else {
                // Projets déjà ajoutés à ce tenant
                $existingProjectIds = DB::table('tenant_projects')
                    ->where('tenant_id', $tenant->id)
                    ->pluck('projet_id')
                    ->toArray();

                // Projets actifs (déjà ajoutés) avec leurs dates d'expiration
                $projects = DB::table('tenant_projects')
                    ->join('projets', 'tenant_projects.projet_id', '=', 'projets.id')
                    ->select(
                        'projets.id', 
                        'projets.nom_projet', 
                        'projets.lien_git', 
                        'tenant_projects.created_at',
                        'tenant_projects.subscription_expire_at',
                        'tenant_projects.current_commit_hash',
                        'tenant_projects.mise_a_jour_at'
                    )
                    ->where('tenant_projects.tenant_id', $tenant->id)
                    ->get();

                // Préparer les projets avec expiration pour le countdown
                foreach ($projects as $project) {
                    if ($project->subscription_expire_at) {
                        $expirationDate = Carbon::parse($project->subscription_expire_at);
                        $daysRemaining = Carbon::now()->diffInDays($expirationDate, false);
                        
                        // Inclure tous les projets qui ont une date d'expiration
                        $projectsWithExpiration[] = [
                            'id' => $project->id,
                            'nom_projet' => $project->nom_projet,
                            'expiration_date' => $expirationDate->toISOString(), // Format ISO pour JavaScript
                            'expiration_date_formatted' => $expirationDate->format('Y-m-d H:i:s'), // Format pour PHP
                            'days_remaining' => $daysRemaining,
                            'is_expired' => $daysRemaining <= 0,
                            'is_critical' => $daysRemaining <= 3 && $daysRemaining > 0,
                            'current_commit_hash' => $project->current_commit_hash,
                            'mise_a_jour_at' => $project->mise_a_jour_at,
                        ];
                    }
                }

                // Trier les projets par urgence (expirés d'abord, puis par jours restants)
                usort($projectsWithExpiration, function($a, $b) {
                    if ($a['is_expired'] && !$b['is_expired']) return -1;
                    if (!$a['is_expired'] && $b['is_expired']) return 1;
                    return $a['days_remaining'] <=> $b['days_remaining'];
                });

                // Projets disponibles (pas encore ajoutés)
                $projets = DB::table('projets')
                    ->whereNotIn('id', $existingProjectIds)
                    ->get();
            }
        } catch (\Exception $e) {
            $error = "Impossible de se connecter à la base de données ou de lire les projets : " . $e->getMessage();
        }
    } else {
        $error = "Aucun tenant détecté.";
    }

    // Calculer s'il faut afficher l'alerte d'expiration
    $showExpirationWarning = count($projectsWithExpiration) > 0;

    return view('dashboard', [
        'subdomain' => $subdomain,
        'projects' => $projects,
        'projets' => $projets,
        'error' => $error,
        'tenant' => $tenant,
        'projectsWithExpiration' => $projectsWithExpiration,
        'showExpirationWarning' => $showExpirationWarning,
    ]);
}

    public function showAddProjectForm(Request $request)
    {
        $subdomain = $request->attributes->get('tenant_subdomain');
        // Récupérer le tenant_id
        $tenant = DB::table('tenants')
            ->where('subdomain', $subdomain)
            ->first();
        if (!$tenant) {
            return redirect()->route('dashboard')->with('error', 'Tenant introuvable.');
        }
        // Récupérer la liste des projets disponibles (qui ne sont pas déjà dans tenant_projects pour ce tenant)
        $existing = DB::table('tenant_projects')
            ->where('tenant_id', $tenant->id)
            ->pluck('projet_id')
            ->toArray();
        $projets = DB::table('projets')
            ->whereNotIn('id', $existing)
            ->get();

        return view('add_project', [
            'subdomain' => $subdomain,
            'projets' => $projets,
        ]);
    }

    public function addProject(Request $request)
    {
        $request->validate([
            'projet_id' => 'required|integer|exists:projets,id',
        ]);

        $subdomain = $request->attributes->get('tenant_subdomain');
        if (!$subdomain || $subdomain === 'cokitana') {
            return redirect()->route('dashboard')->with('error', 'Tenant invalide.');
        }

        try {
            // Récupérer le tenant
            $tenant = DB::table('tenants')
                ->where('subdomain', $subdomain)
                ->first();
            if (!$tenant) {
                return redirect()->route('dashboard')->with('error', 'Tenant introuvable.');
            }

            // Vérifier si le projet n'est pas déjà assigné à ce tenant
            $existingProject = DB::table('tenant_projects')
                ->where('tenant_id', $tenant->id)
                ->where('projet_id', $request->projet_id)
                ->first();
            if ($existingProject) {
                return redirect()->route('dashboard')->with('warning', 'Ce projet est déjà assigné à ce tenant.');
            }

            // Récupérer les informations du projet
            $projet = DB::table('projets')
                ->where('id', $request->projet_id)
                ->first();
            if (!$projet) {
                return redirect()->route('dashboard')->with('error', 'Projet introuvable.');
            }

            // Récupérer le hash du dernier commit
            $commitHash = $this->getLatestCommitHash($projet->lien_git);

            // Ajouter le projet à la base de données avec expiration par projet et commit hash
            DB::table('tenant_projects')->insert([
                'tenant_id' => $tenant->id,
                'projet_id' => $request->projet_id,
                'created_at' => now(),
                'updated_at' => now(),
                'subscription_expire_at' => now()->addDays(14), // Chaque projet expire dans 14 jours
                'current_commit_hash' => $commitHash,
            ]);

            // Nettoyer le nom du projet pour le système de fichiers
            $nom_projet_clean = preg_replace('/[^a-zA-Z0-9_-]/', '_', $projet->nom_projet);

            // Appeler le script de clonage et configuration
            $result = $this->cloneAndConfigureProject(
                $subdomain,
                $projet->id,
                $nom_projet_clean,
                $projet->lien_git
            );

            if ($result['success']) {
                // Ajouter le projet dans Google Sheets
                $this->addProjectToGoogleSheets($tenant, $projet);
                
                Log::info("Projet cloné avec succès", [
                    'tenant' => $subdomain,
                    'tenant_id' => $tenant->id,
                    'projet_id' => $projet->id,
                    'nom_projet' => $nom_projet_clean,
                    'commit_hash' => $commitHash,
                    'output' => $result['output']
                ]);
                return redirect()->route('dashboard')->with('success',
                    "Projet '{$projet->nom_projet}' ajouté et cloné avec succès ! " .
                    "Accessible à: {$subdomain}.cokitana.ddnsfree.com/{$nom_projet_clean}. " .
                    "Expiration dans 14 jours. Commit: " . substr($commitHash, 0, 7)
                );
            } else {
                Log::error("Échec du clonage du projet", [
                    'tenant' => $subdomain,
                    'tenant_id' => $tenant->id,
                    'projet_id' => $projet->id,
                    'nom_projet' => $nom_projet_clean,
                    'commit_hash' => $commitHash,
                    'error' => $result['error'],
                    'output' => $result['output']
                ]);
                return redirect()->route('dashboard')->with('warning',
                    "Projet ajouté à la base de données mais échec du clonage automatique. " .
                    "Erreur: " . $result['error']
                );
            }
        } catch (\Exception $e) {
            Log::error("Erreur lors de l'ajout du projet", [
                'tenant' => $subdomain,
                'projet_id' => $request->projet_id,
                'error' => $e->getMessage()
            ]);
            return redirect()->route('dashboard')->with('error',
                'Erreur lors de l\'ajout du projet: ' . $e->getMessage()
            );
        }
    }

    /**
     * Récupérer le hash du dernier commit d'un repository Git
     */
    private function getLatestCommitHash($gitUrl)
    {
        try {
            // Utiliser git ls-remote pour récupérer le hash du HEAD sans cloner
            $process = new Process([
                'git',
                'ls-remote',
                $gitUrl,
                'HEAD'
            ]);
            
            $process->setTimeout(30); // 30 secondes de timeout
            $process->run();

            if ($process->isSuccessful()) {
                $output = trim($process->getOutput());
                // Le format de sortie est: "hash\tHEAD"
                $parts = explode("\t", $output);
                if (count($parts) >= 1) {
                    $commitHash = $parts[0];
                    Log::info("Hash du dernier commit récupéré", [
                        'git_url' => $gitUrl,
                        'commit_hash' => $commitHash
                    ]);
                    return $commitHash;
                }
            } else {
                Log::warning("Impossible de récupérer le hash du commit", [
                    'git_url' => $gitUrl,
                    'error' => $process->getErrorOutput()
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Erreur lors de la récupération du hash du commit", [
                'git_url' => $gitUrl,
                'error' => $e->getMessage()
            ]);
        }

        // Retourner null si on ne peut pas récupérer le hash
        return null;
    }


    /**
     * Ajouter le projet dans Google Sheets
     */
    private function addProjectToGoogleSheets($tenant, $projet)
    {
        try {
            $googleSheetsService = new GoogleSheetsService();
            
            // Créer un objet Tenant temporaire pour le service Google Sheets
            $tenantObj = new \stdClass();
            $tenantObj->name = $tenant->name;
            $tenantObj->email = $tenant->email;
            $tenantObj->subdomain = $tenant->subdomain;
            $tenantObj->subscription_expire_at = $tenant->subscription_expire_at;
            $tenantObj->database = $tenant->database;
            $tenantObj->folder_path = $tenant->folder_path;
            $tenantObj->id = $tenant->id;
            
            // Créer un objet Projet temporaire pour le service Google Sheets
            $projetObj = new \stdClass();
            $projetObj->nom_projet = $projet->nom_projet;
            $projetObj->id = $projet->id;
            
            // Ajouter dans Google Sheets
            $googleSheetsService->addUserToProjectSheet($tenantObj, $projetObj);
            
            Log::info('Projet ajouté dans Google Sheets', [
                'tenant_id' => $tenant->id,
                'projet_id' => $projet->id,
                'projet_name' => $projet->nom_projet
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'ajout du projet dans Google Sheets', [
                'tenant_id' => $tenant->id,
                'projet_id' => $projet->id,
                'error' => $e->getMessage()
            ]);
            // Ne pas faire échouer le processus principal pour cette erreur
        }
    }

    /**
     * Cloner un projet Git et configurer Nginx
     */
    private function cloneAndConfigureProject($tenant, $projetId, $nomProjet, $lienGit)
    {
        try {
            // Chemin vers le script de clonage
            $scriptPath = '/usr/local/bin/clone_and_configure_project.sh';
            // Vérifier que le script existe
            if (!file_exists($scriptPath)) {
                return [
                    'success' => false,
                    'error' => 'Script de clonage introuvable',
                    'output' => ''
                ];
            }

            // Préparer la commande avec échappement des paramètres
            $process = new Process([
                'sudo',
                $scriptPath,
                $tenant,
                (string)$projetId,
                $nomProjet,
                $lienGit
            ]);
            // Configurer le timeout (5 minutes)
            $process->setTimeout(300);
            // Exécuter le script
            $process->run();

            // Récupérer la sortie
            $output = $process->getOutput();
            $errorOutput = $process->getErrorOutput();

            if ($process->isSuccessful()) {
                return [
                    'success' => true,
                    'error' => null,
                    'output' => $output
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $errorOutput ?: 'Erreur inconnue lors de l\'exécution du script',
                    'output' => $output
                ];
            }
        } catch (ProcessFailedException $e) {
            return [
                'success' => false,
                'error' => 'Échec du processus: ' . $e->getMessage(),
                'output' => ''
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => 'Erreur inattendue: ' . $e->getMessage(),
                'output' => ''
            ];
        }
    }


    /**
     * Déconnecter l'utilisateur du dashboard
     */
    public function logout(Request $request)
    {
        $subdomain = $request->attributes->get('tenant_subdomain');
        
        // Supprimer la session spécifique au tenant
        $tenantSessionKey = 'dashboard_authenticated_' . $subdomain;
        $request->session()->forget($tenantSessionKey);
        
        // Supprimer les autres données de session
        $request->session()->forget('tenant_data');
        $request->session()->forget('tenant_subdomain');
        
        // Rediriger vers la page de login principale
        return redirect('https://cokitana.ddnsfree.com/tenant/login')->with('success', 'Vous avez été déconnecté avec succès.');
    }
}
