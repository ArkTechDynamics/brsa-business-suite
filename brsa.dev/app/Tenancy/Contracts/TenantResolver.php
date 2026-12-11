<?php

namespace App\Tenancy\Contracts;

use App\Tenancy\TenantContext;
use Illuminate\Http\Request;

/**
 * Resolves the tenant context for an incoming HTTP request.
 *
 * Implementations must return null for the central domain (landlord
 * application) and for hosts that are not attached to any tenant. They must
 * never trust a tenant id sent in a header or query string.
 */
interface TenantResolver
{
    public function resolve(Request $request): ?TenantContext;
}
