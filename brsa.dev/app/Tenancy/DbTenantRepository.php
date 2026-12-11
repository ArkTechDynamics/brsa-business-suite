<?php

namespace App\Tenancy;

use App\Tenancy\Contracts\TenantRepository;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantDomain;
use App\Tenancy\TenantDomain as TenantDomainValue;

/**
 * Implémentation du registre central sur la base landlord (`brsa_central`).
 *
 * La résolution se fait exclusivement par domaine : aucun identifiant fourni
 * par le client n'est accepté. Un tenant sans domaine vérifié n'est pas
 * résolvable (il ne peut donc pas servir de trafic par erreur).
 */
final class DbTenantRepository implements TenantRepository
{
    public function findById(string $id): ?TenantContext
    {
        $tenant = Tenant::query()
            ->with(['domains', 'plan'])
            ->find($id);

        return $tenant ? $this->toContext($tenant) : null;
    }

    public function findByDomain(string $domain): ?TenantContext
    {
        $domain = TenantDomainValue::normalize($domain);
        if ($domain === '') {
            return null;
        }

        $row = TenantDomain::query()
            ->with(['tenant.domains', 'tenant.plan'])
            ->where('domain', $domain)
            ->first();

        if (! $row || ! $row->tenant) {
            return null;
        }

        return $this->toContext($row->tenant, $row->domain);
    }

    private function toContext(Tenant $tenant, ?string $domain = null): ?TenantContext
    {
        $domain ??= $tenant->primaryDomain?->domain
            ?? $tenant->domains->first()?->domain;

        // Un tenant sans domaine ne peut pas être routé : on ne fabrique pas
        // de domaine fictif.
        if (! $domain) {
            return null;
        }

        $planCode = $tenant->plan?->code;
        $plan = $planCode ? (TenantPlan::tryFrom($planCode) ?? TenantPlan::BrsaStart) : TenantPlan::BrsaStart;

        return new TenantContext(
            id: (string) $tenant->id,
            domain: (string) $domain,
            database: (string) $tenant->database,
            status: $tenant->statusEnum(),
            plan: $plan,
            metadata: $tenant->settings ?? [],
        );
    }
}
