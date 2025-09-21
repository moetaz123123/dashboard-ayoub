<?php
namespace App\Services;

use Google_Client;
use Google_Service_Sheets;
use Google_Service_Sheets_ValueRange;
use Carbon\Carbon;

class GoogleSheetsService
{
    protected $client;
    protected $service;
    protected $spreadsheetId;

    public function __construct()
    {
        $this->client = new Google_Client();
        $this->client->setApplicationName('Laravel Google Sheets Integration');
        $this->client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
        $this->client->setAuthConfig(storage_path('app/google-credentials.json'));
        $this->service = new Google_Service_Sheets($this->client);
        $this->spreadsheetId = env('GOOGLE_SHEET_ID'); // Set this in your .env
    }

    /**
     * Ajouter un utilisateur dans le sheet principal (maintenu pour compatibilité)
     */
    public function addUserRow($user)
    {
        $this->addUserToSheet($user, env('GOOGLE_SHEET_NAME', 'Sheet1'));
    }

    /**
     * Ajouter un utilisateur dans un sheet spécifique par projet
     */
    public function addUserToProjectSheet($tenant, $projet)
    {
        try {
            // Formater la date de manière lisible
            $formattedDate = $this->formatDateForSheet($tenant->subscription_expire_at);
            
            // Créer le nom du sheet basé sur le nom du projet
            $sheetName = $this->sanitizeSheetName($projet->nom_projet);
            
            // Vérifier si le sheet existe, sinon le créer
            $this->ensureSheetExists($sheetName);
            
            // Préparer les données avec format de date corrigé
            $values = [
                [
                    $tenant->name,                    // Nom de l'entreprise
                    $tenant->email,                   // Email admin
                    $tenant->subdomain,               // Sous-domaine
                    $formattedDate,                   // Date d'expiration formatée
                    $projet->nom_projet,              // Nom du projet
                    $tenant->database,                // Nom de la base de données
                    $tenant->folder_path,             // Chemin du dossier
                    now()->format('d/m/Y H:i:s'),     // Date de création
                ]
            ];

            $body = new Google_Service_Sheets_ValueRange([
                'values' => $values
            ]);

            // Ajouter dans la première ligne vide du sheet
            $range = $sheetName . '!A:A';
            $params = ['valueInputOption' => 'RAW'];
            
            $this->service->spreadsheets_values->append(
                $this->spreadsheetId,
                $range,
                $body,
                $params
            );

            \Log::info('Utilisateur ajouté dans Google Sheets par projet', [
                'tenant_id' => $tenant->id,
                'projet_id' => $projet->id,
                'sheet_name' => $sheetName,
                'formatted_date' => $formattedDate
            ]);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'ajout dans Google Sheets par projet', [
                'tenant_id' => $tenant->id,
                'projet_id' => $projet->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Ajouter un utilisateur dans un sheet spécifique
     */
    public function addUserToSheet($user, $sheetName)
    {
        try {
            // Formater la date de manière lisible
            $formattedDate = $this->formatDateForSheet($user->subscription_expire_at);
            
            $values = [
                [
                    $user->name,
                    $user->email,
                    $formattedDate,
                    now()->format('d/m/Y H:i:s'), // Date d'ajout
                ]
            ];

            $body = new Google_Service_Sheets_ValueRange([
                'values' => $values
            ]);

            $range = $sheetName . '!A:D';
            $params = ['valueInputOption' => 'RAW'];
            
            $this->service->spreadsheets_values->append(
                $this->spreadsheetId,
                $range,
                $body,
                $params
            );

            \Log::info('Utilisateur ajouté dans Google Sheets', [
                'user_id' => $user->id ?? 'N/A',
                'sheet_name' => $sheetName,
                'formatted_date' => $formattedDate
            ]);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'ajout dans Google Sheets', [
                'user_id' => $user->id ?? 'N/A',
                'sheet_name' => $sheetName,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Formater la date pour qu'elle soit lisible dans Google Sheets
     */
    private function formatDateForSheet($date)
    {
        if (!$date) {
            return 'Non définie';
        }

        try {
            // Si c'est déjà un objet Carbon ou DateTime
            if ($date instanceof Carbon) {
                return $date->format('d/m/Y H:i:s');
            }

            // Si c'est une string, essayer de la parser
            if (is_string($date)) {
                $carbonDate = Carbon::parse($date);
                return $carbonDate->format('d/m/Y H:i:s');
            }

            // Fallback
            return 'Date invalide';
        } catch (\Exception $e) {
            \Log::warning('Erreur lors du formatage de la date', [
                'date' => $date,
                'error' => $e->getMessage()
            ]);
            return 'Date invalide';
        }
    }

    /**
     * Nettoyer le nom du sheet pour qu'il soit compatible avec Google Sheets
     */
    private function sanitizeSheetName($name)
    {
        // Remplacer les caractères non autorisés
        $cleanName = preg_replace('/[\[\]*\/\\\?]/', '_', $name);
        
        // Limiter la longueur (Google Sheets limite à 31 caractères)
        if (strlen($cleanName) > 31) {
            $cleanName = substr($cleanName, 0, 31);
        }
        
        // S'assurer que le nom n'est pas vide
        if (empty(trim($cleanName))) {
            $cleanName = 'Projet_Default';
        }
        
        return trim($cleanName);
    }

    /**
     * Vérifier si un sheet existe, sinon le créer
     */
    private function ensureSheetExists($sheetName)
    {
        try {
            // Récupérer la liste des sheets existants
            $spreadsheet = $this->service->spreadsheets->get($this->spreadsheetId);
            $existingSheets = collect($spreadsheet->getSheets())->pluck('properties.title')->toArray();

            // Si le sheet n'existe pas, le créer
            if (!in_array($sheetName, $existingSheets)) {
                $this->createSheet($sheetName);
                
                // Ajouter les en-têtes pour le nouveau sheet
                $this->addHeadersToSheet($sheetName);
            }

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la vérification/création du sheet', [
                'sheet_name' => $sheetName,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Créer un nouveau sheet
     */
    private function createSheet($sheetName)
    {
        try {
            $request = new \Google_Service_Sheets_Request([
                'addSheet' => [
                    'properties' => [
                        'title' => $sheetName
                    ]
                ]
            ]);

            $batchUpdateRequest = new \Google_Service_Sheets_BatchUpdateSpreadsheetRequest([
                'requests' => [$request]
            ]);

            $this->service->spreadsheets->batchUpdate($this->spreadsheetId, $batchUpdateRequest);

            \Log::info('Nouveau sheet créé', ['sheet_name' => $sheetName]);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la création du sheet', [
                'sheet_name' => $sheetName,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Ajouter les en-têtes au sheet
     */
    private function addHeadersToSheet($sheetName)
    {
        try {
            $headers = [
                [
                    'Nom de l\'entreprise',
                    'Email Admin',
                    'Sous-domaine',
                    'Date d\'expiration',
                    'Projet',
                    'Base de données',
                    'Dossier',
                    'Date de création'
                ]
            ];

            $body = new Google_Service_Sheets_ValueRange([
                'values' => $headers
            ]);

            $range = $sheetName . '!A1:H1';
            $params = ['valueInputOption' => 'RAW'];

            $this->service->spreadsheets_values->update(
                $this->spreadsheetId,
                $range,
                $body,
                $params
            );

            \Log::info('En-têtes ajoutés au sheet', ['sheet_name' => $sheetName]);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de l\'ajout des en-têtes', [
                'sheet_name' => $sheetName,
                'error' => $e->getMessage()
            ]);
            // Ne pas faire échouer le processus pour cette erreur
        }
    }

    /**
     * Récupérer la liste des sheets existants
     */
    public function getExistingSheets()
    {
        try {
            $spreadsheet = $this->service->spreadsheets->get($this->spreadsheetId);
            return collect($spreadsheet->getSheets())->pluck('properties.title')->toArray();
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des sheets', [
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
}
