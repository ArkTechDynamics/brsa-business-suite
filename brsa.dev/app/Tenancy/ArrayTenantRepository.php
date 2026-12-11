<?php

namespace App\Tenancy;

use App\Tenancy\Contracts\TenantRepository;

/**
 * In-memory tenant registry.
 *
 * Intended for unit tests, local prototypes and documentation examples; it is
 * never registered in a service provider. The production implementation will
 * read the landlord database.
 */
final class ArrayTenantRepository implements TenantRepository
{
    /** @var array<string, TenantContext> */
    private array $byId = [];

    /** @var array<string, TenantContext> */
    private array $byDomain = [];

    /**
     * @param iterable<TenantContext> $tenants
     */
    public function __construct(iterable $tenants = [])
    {
        foreach ($tenants as $tenant) {
            $this->add($tenant);
        }
    }

    public function add(TenantContext $tenant): void
    {
        $this->byId[$tenant->id] = $tenant;
        $this->byDomain[TenantDomain::normalize($tenant->domain)] = $tenant;
    }

    public function findById(string $id): ?TenantContext
    {
        return $this->byId[$id] ?? null;
    }

    public function findByDomain(string $domain): ?TenantContext
    {
        return $this->byDomain[TenantDomain::normalize($domain)] ?? null;
    }
}
