<?php

namespace Tests\Feature\BrsaModules\Tenancy;

use App\Tenancy\Billing\SubscriptionBillingService;
use App\Tenancy\DbTenantRepository;
use App\Tenancy\Models\Invoice;
use App\Tenancy\Models\Plan;
use App\Tenancy\Models\Subscription;
use App\Tenancy\Models\Tenant;
use App\Tenancy\Models\TenantDomain;
use App\Tenancy\TenantStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Couche centrale (landlord) : registre des tenants et facturation SaaS.
 *
 * S'exécute sur `test_brsa_central` (voir tests/phpunit.xml) et annule
 * toujours ses écritures.
 */
class CentralBillingTest extends TestCase
{
    use DatabaseTransactions;

    protected $connectionsToTransact = ['central'];

    protected function setUp(): void
    {
        parent::setUp();

        $central = (string) config('database.connections.central.database');
        if (! str_starts_with($central, 'test')) {
            $this->fail("Refus d'exécuter les tests sur la base centrale [{$central}] : seule une base test_ est autorisée.");
        }
    }

    public function test_repository_resolves_a_tenant_by_domain_with_normalization(): void
    {
        [, $tenant] = $this->tenant();

        $repository = app(DbTenantRepository::class);

        $resolved = $repository->findByDomain('TESTQA.localhost:8000');
        $this->assertNotNull($resolved);
        $this->assertSame($tenant->id, $resolved->id);
        $this->assertSame(TenantStatus::Pending, $resolved->status);
        $this->assertSame('brsa_tenant_testqa', $resolved->database);

        $this->assertNull($repository->findByDomain('inconnu.localhost'));
        $this->assertNull($repository->findById('absent'));
    }

    public function test_invoice_generation_is_idempotent(): void
    {
        [, $tenant] = $this->tenant(monthly: 100000);

        $billing = app(SubscriptionBillingService::class);
        $first = $billing->generateInvoice($tenant, '2026-12');
        $second = $billing->generateInvoice($tenant, '2026-12');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Invoice::query()->where('tenant_id', $tenant->id)->count());
        $this->assertSame(100000.0, (float) $first->total);
        $this->assertSame('INV-TESTQA-2026-12', $first->number);
        $this->assertSame(1, $first->items()->count());
    }

    public function test_partial_payment_then_full_payment_and_replay(): void
    {
        [, $tenant] = $this->tenant(monthly: 100000);
        $billing = app(SubscriptionBillingService::class);
        $invoice = $billing->generateInvoice($tenant, '2026-12');

        $billing->recordPayment($invoice, 40000, 'wave', 'QA-WAVE-1');
        $this->assertSame('sent', $invoice->fresh()->status, 'Un paiement partiel ne solde pas la facture.');

        // Rejeu de la même référence : même paiement, aucun doublon.
        $replay = $billing->recordPayment($invoice->fresh(), 40000, 'wave', 'QA-WAVE-1');
        $this->assertSame(1, $invoice->payments()->count());
        $this->assertSame(40000.0, (float) $replay->amount);

        $billing->recordPayment($invoice->fresh(), 60000, 'orange_money', 'QA-OM-2');
        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
    }

    public function test_overpayment_is_rejected(): void
    {
        [, $tenant] = $this->tenant(monthly: 100000);
        $billing = app(SubscriptionBillingService::class);
        $invoice = $billing->generateInvoice($tenant, '2026-12');

        $this->expectException(\RuntimeException::class);
        $billing->recordPayment($invoice, 150000, 'bank_transfer', 'QA-OVER-1');
    }

    public function test_overdue_invoices_are_marked(): void
    {
        [, $tenant] = $this->tenant(monthly: 100000);
        $billing = app(SubscriptionBillingService::class);
        $invoice = $billing->generateInvoice($tenant, '2026-12');
        $invoice->update(['due_at' => now()->subDay()]);

        $count = $billing->markOverdue();

        $this->assertGreaterThanOrEqual(1, $count);
        $this->assertSame('overdue', $invoice->fresh()->status);
    }

    /**
     * @return array{0: Plan, 1: Tenant}
     */
    private function tenant(float $monthly = 0): array
    {
        $code = 'qa_' . Str::lower(Str::random(6));

        $plan = Plan::query()->create([
            'code' => $code,
            'name' => 'Offre QA',
            'price_monthly' => $monthly,
            'price_yearly' => $monthly * 10,
            'currency' => 'XOF',
            'modules' => ['transit'],
            'features' => [],
            'limits' => [],
            'is_active' => true,
        ]);

        $tenant = Tenant::query()->create([
            'id' => 'testqa',
            'name' => 'Tenant QA',
            'database' => 'brsa_tenant_testqa',
            'plan_id' => $plan->id,
            'status' => TenantStatus::Pending->value,
            'settings' => [],
        ]);

        TenantDomain::query()->create([
            'tenant_id' => $tenant->id,
            'domain' => 'testqa.localhost',
            'is_primary' => true,
        ]);

        Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => 'trialing',
            'billing_cycle' => 'monthly',
            'starts_at' => now(),
        ]);

        return [$plan, $tenant->fresh(['domains', 'plan'])];
    }
}
