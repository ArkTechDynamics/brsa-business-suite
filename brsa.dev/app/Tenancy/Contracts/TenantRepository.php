<?php

namespace App\Tenancy\Contracts;

use App\Tenancy\TenantContext;

/**
 * Read access to the central tenant registry.
 *
 * The production implementation reads the landlord database (table
 * `tenants` / `tenant_domains`, or the stancl/tenancy tables if the package is
 * adopted). ArrayTenantRepository is the in-memory implementation used by
 * unit tests and local prototypes.
 */
interface TenantRepository
{
    public function findById(string $id): ?TenantContext;

    public function findByDomain(string $domain): ?TenantContext;
}
