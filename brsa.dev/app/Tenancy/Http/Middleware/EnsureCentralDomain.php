<?php

namespace App\Tenancy\Http\Middleware;

use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * L'administration centrale ne doit être joignable que sur un hôte central :
 * jamais dans le contexte d'un tenant (sinon la session landlord serait
 * servie par la base du tenant).
 */
final class EnsureCentralDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        if ((bool) config('tenancy_brsa.enabled', false) && app(TenantManager::class)->check()) {
            abort(404);
        }

        return $next($request);
    }
}
