<?php

namespace App\Tenancy\Http\Middleware;

use App\Tenancy\Exceptions\TenantSuspendedException;
use App\Tenancy\TenantBootstrapper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Résout le tenant à partir de l'hôte et bascule la connexion par défaut.
 *
 * - Inactif tant que `tenancy_brsa.enabled` est false : aucune requête n'est
 *   modifiée sur l'installation mono-entreprise actuelle.
 * - Aucun en-tête, cookie ou paramètre ne peut choisir le tenant.
 * - La connexion du tenant est toujours restaurée en fin de requête.
 */
final class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) config('tenancy_brsa.enabled', false)) {
            return $next($request);
        }

        $bootstrapper = app(TenantBootstrapper::class);

        try {
            $bootstrapper->bootstrap($request);
        } catch (TenantSuspendedException $e) {
            abort(403, __('Cet espace est temporairement suspendu. Contactez votre administrateur.'));
        }

        try {
            return $next($request);
        } finally {
            $bootstrapper->terminate();
        }
    }
}
