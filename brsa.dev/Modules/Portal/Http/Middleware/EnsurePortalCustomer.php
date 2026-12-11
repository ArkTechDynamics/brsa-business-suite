<?php

namespace Modules\Portal\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Modules\Portal\Services\PortalContext;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garantit qu'un client actif est lié à l'utilisateur authentifié et partage
 * ce contexte avec les vues. Le middleware ne lit jamais customer_id depuis
 * la requête.
 */
class EnsurePortalCustomer
{
    public function __construct(private readonly PortalContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $customer = $this->context->customerOrFail();
        $request->attributes->set('portal_customer', $customer);
        View::share('portalCustomer', $customer);

        return $next($request);
    }
}
