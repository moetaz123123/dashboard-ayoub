<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;

class EnsureDashboardAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        Log::info("=== EnsureDashboardAuthenticated Debug ===");
        Log::info("URL: " . $request->fullUrl());
        Log::info("Session ID: " . Session::getId());
        Log::info("Has dashboard_authenticated: " . (Session::has('dashboard_authenticated') ? 'YES' : 'NO'));
        
        // Récupérer le subdomain actuel
        $currentSubdomain = $request->attributes->get('tenant_subdomain');
        Log::info("Current subdomain: " . $currentSubdomain);
        
        // Vérifier si une session existe pour le tenant actuel
        $tenantSessionKey = 'dashboard_authenticated_' . $currentSubdomain;
        Log::info("Current subdomain: " . $currentSubdomain);
        Log::info("Checking session key: " . $tenantSessionKey);
        
        // Si une session existe pour ce tenant, OK
        if (Session::has($tenantSessionKey)) {
            Log::info("✅ Session exists for tenant: " . $currentSubdomain);
            return $next($request);
        }

        // Vérifier le token dans l'URL
        $token = $request->query('token');
        if ($token) {
            Log::info("Token found: " . substr($token, 0, 10) . '...');
            
            $cacheKey = 'dashboard_token_' . $token;
            Log::info("Looking for cache key: " . $cacheKey);
            
            // Vérifier si le token existe dans le cache
            if (Cache::has($cacheKey)) {
                Log::info("✅ Valid token found in cache!");
                
                // Authentifier la session localement pour ce tenant
                $tenantSessionKey = 'dashboard_authenticated_' . $currentSubdomain;
                Session::put($tenantSessionKey, true);
                Session::save();
                
                // Récupérer les données du token
                $tokenData = Cache::get($cacheKey);
                if (is_array($tokenData)) {
                    Session::put('tenant_data', $tokenData);
                    Log::info("Tenant data stored in session", $tokenData);
                }
                
                // Supprimer le token du cache (usage unique)
                Cache::forget($cacheKey);
                Log::info("Token removed from cache");
                
                Log::info("✅ Session created, redirecting to clean URL");
                
                // Rediriger vers /dashboard sans le token
                return redirect('/');
                
            } else {
                Log::warning("❌ Token not found in cache: " . $cacheKey);
                
                // Debug: vérifier le préfixe réel du cache
                $cachePrefix = config('cache.prefix');
                Log::info("Cache prefix from config: " . ($cachePrefix ?: 'none'));
                
                // Vérifier dans la base de données directement
                try {
                    $dbResult = \DB::table('cache')
                        ->where('key', 'like', '%dashboard_token_' . $token . '%')
                        ->first();
                    
                    if ($dbResult) {
                        Log::info("✅ Token found in DB with key: " . $dbResult->key);
                        
                        // Essayer de récupérer avec la clé exacte de la DB
                        $tokenData = unserialize($dbResult->value);
                        
                        // Authentifier la session pour ce tenant
                        $tenantSessionKey = 'dashboard_authenticated_' . $currentSubdomain;
                        Session::put($tenantSessionKey, true);
                        Session::save();
                        
                        if (is_array($tokenData)) {
                            Session::put('tenant_data', $tokenData);
                        }
                        
                        // Supprimer le token de la DB
                        \DB::table('cache')->where('key', $dbResult->key)->delete();
                        
                        Log::info("✅ Authentication successful via DB lookup");
                        return redirect('/');
                        
                    } else {
                        Log::warning("❌ Token not found in DB either");
                    }
                    
                } catch (\Exception $e) {
                    Log::error("Error checking DB: " . $e->getMessage());
                }
            }
        } else {
            Log::info("No token in URL");
        }

        Log::info("❌ No valid session or token, redirecting to login");
        return redirect('https://cokitana.ddnsfree.com/tenant/login?message=session_expired');
    }
}
