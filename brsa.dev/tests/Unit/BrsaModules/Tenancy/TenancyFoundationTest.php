<?php

namespace Tests\Unit\BrsaModules\Tenancy;

use App\Tenancy\ArrayTenantRepository;
use App\Tenancy\DomainTenantResolver;
use App\Tenancy\Exceptions\InvalidTenantIdentifierException;
use App\Tenancy\Exceptions\TenantNotResolvedException;
use App\Tenancy\Exceptions\TenantSuspendedException;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantDomain;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantPlan;
use App\Tenancy\TenantStatus;
use Tests\TestCase;

/**
 * Tests de la fondation SaaS : contexte tenant, normalisation des domaines,
 * résolution par hôte et pile de contexte. Aucune connexion à une base de
 * données n'est nécessaire.
 */
class TenancyFoundationTest extends TestCase
{
    public function test_tenant_domain_normalizes_host_variants(): void
    {
        $this->assertSame('client.brsa.sn', TenantDomain::normalize('HTTPS://Client.BRSA.SN:8443/path'));
        $this->assertSame('demo.localhost', TenantDomain::normalize('demo.localhost:8000'));
        $this->assertSame('demo.localhost', TenantDomain::normalize('  DEMO.localhost. '));

        $this->assertTrue(TenantDomain::isValid('demo.localhost'));
        $this->assertTrue(TenantDomain::isValid('client.brsa.sn'));
        $this->assertFalse(TenantDomain::isValid(''));
        $this->assertFalse(TenantDomain::isValid('pas un domaine'));
    }

    public function test_tenant_context_rejects_invalid_identifiers(): void
    {
        $this->expectException(InvalidTenantIdentifierException::class);

        new TenantContext('Identifiant Invalide !', 'demo.localhost', 'brsa_tenant_demo');
    }

    public function test_tenant_context_rejects_invalid_database_name(): void
    {
        $this->expectException(InvalidTenantIdentifierException::class);

        new TenantContext('demo', 'demo.localhost', 'base-invalide');
    }

    public function test_tenant_context_exposes_status_and_plan(): void
    {
        $active = new TenantContext('demo', 'demo.localhost', 'brsa_tenant_demo', TenantStatus::Active, TenantPlan::Enterprise);
        $this->assertTrue($active->isServable());
        $this->assertSame(TenantPlan::Enterprise, $active->plan);

        $pending = new TenantContext('demo', 'demo.localhost', 'brsa_tenant_demo', TenantStatus::Pending, TenantPlan::BrsaStart);
        $this->assertFalse($pending->isServable());

        $fromArray = TenantContext::fromArray([
            'id' => 'demo',
            'domain' => 'demo.localhost',
            'database' => 'brsa_tenant_demo',
            'status' => 'active',
            'plan' => 'transit',
        ]);
        $this->assertSame(TenantStatus::Active, $fromArray->status);
        $this->assertSame(TenantPlan::Transit, $fromArray->plan);
    }

    public function test_domain_resolver_ignores_central_domains_and_resolves_tenants(): void
    {
        $tenant = new TenantContext('demo', 'demo.localhost', 'brsa_tenant_demo', TenantStatus::Active, TenantPlan::BrsaStart);
        $repository = new ArrayTenantRepository([$tenant]);
        $resolver = new DomainTenantResolver($repository, ['brsa.sn', 'www.brsa.sn']);

        $this->assertNull($resolver->resolveHost('brsa.sn'), 'Le domaine central doit rester au landlord.');
        $this->assertNull($resolver->resolveHost('www.brsa.sn'));
        $this->assertNull($resolver->resolveHost('inconnu.brsa.sn'));
        $this->assertSame('demo', $resolver->resolveHost('DEMO.localhost:8000')?->id);
    }

    public function test_manager_stack_is_nested_and_restored(): void
    {
        $manager = new TenantManager();
        $first = new TenantContext('un', 'un.localhost', 'brsa_tenant_un');
        $second = new TenantContext('deux', 'deux.localhost', 'brsa_tenant_deux');

        $manager->run($first, function () use ($manager, $second, $first): void {
            $this->assertSame('un', $manager->id());

            $manager->run($second, function () use ($manager): void {
                $this->assertSame('deux', $manager->id());
            });

            $this->assertSame('un', $manager->id(), 'La pile doit être restaurée après le scope imbriqué.');
        });

        $this->assertFalse($manager->check());

        $manager->initialize($first);
        $value = $manager->withoutTenant(fn () => $manager->check());
        $this->assertFalse($value);
        $this->assertSame('un', $manager->id(), 'withoutTenant doit restaurer le contexte.');
        $manager->forget();
    }

    public function test_manager_requires_active_tenant(): void
    {
        $manager = new TenantManager();

        $this->expectException(TenantNotResolvedException::class);
        $manager->requireActive();
    }

    public function test_manager_rejects_suspended_tenant(): void
    {
        $manager = new TenantManager();
        $manager->initialize(new TenantContext('demo', 'demo.localhost', 'brsa_tenant_demo', TenantStatus::Suspended));

        $this->expectException(TenantSuspendedException::class);
        $manager->requireActive();
    }
}
