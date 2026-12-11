<?php

namespace App\Tenancy;

use App\Tenancy\Contracts\TenantRepository;
use App\Tenancy\Contracts\TenantResolver;
use Illuminate\Http\Request;

/**
 * Resolves a tenant from the request host only.
 *
 * The host is normalised then looked up in the tenant registry. Central
 * domains resolve to null (landlord application). No header, cookie or query
 * parameter can select a tenant: this prevents trivial cross-tenant access by
 * tampering with the request.
 */
final class DomainTenantResolver implements TenantResolver
{
    /**
     * @param list<string> $centralDomains Hosts served by the landlord application.
     */
    public function __construct(
        private readonly TenantRepository $tenants,
        private readonly array $centralDomains = [],
    ) {
    }

    public static function fromConfig(TenantRepository $tenants): self
    {
        return new self($tenants, array_values((array) config('tenancy_brsa.domains.central', [])));
    }

    public function resolve(Request $request): ?TenantContext
    {
        return $this->resolveHost($request->getHost());
    }

    public function resolveHost(string $host): ?TenantContext
    {
        $host = TenantDomain::normalize($host);

        if ($host === '' || $this->isCentralDomain($host)) {
            return null;
        }

        return $this->tenants->findByDomain($host);
    }

    public function isCentralDomain(string $host): bool
    {
        $host = TenantDomain::normalize($host);

        foreach ($this->centralDomains as $central) {
            if ($host === TenantDomain::normalize($central)) {
                return true;
            }
        }

        return false;
    }
}
