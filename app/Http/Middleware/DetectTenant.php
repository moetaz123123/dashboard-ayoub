<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class DetectTenant
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost(); // ex: nomdutenant.cokitana.ddnsfree.com
        $parts = explode('.', $host);
        $subdomain = $parts[0] ?? null;

        // Stocker le sous-domaine dans la requête
        $request->attributes->set('tenant_subdomain', $subdomain);

        // Configurer dynamiquement la connexion DB si le sous-domaine est valide
        if ($subdomain && $subdomain !== 'cokitana') {
            $dbName = 'tenant_' . $subdomain;
            Config::set('database.connections.tenant.database', $dbName);
        }

        return $next($request);
    }
} 
