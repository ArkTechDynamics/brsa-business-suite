<?php

namespace Tests\Unit\BrsaModules\Accounting;

use App\Models\JournalEntry;
use Modules\RealEstate\Entities\Commission;
use Modules\RealEstate\Entities\Lease;
use Modules\RealEstate\Entities\Owner;
use Modules\RealEstate\Entities\OwnerPayout;
use Modules\RealEstate\Entities\OwnerStatement;
use Modules\RealEstate\Entities\Property;
use Modules\RealEstate\Entities\RentInvoice;
use Modules\RealEstate\Entities\RentPayment;
use Modules\RealEstate\Entities\Tenant;
use Modules\RealEstate\Entities\Unit;
use Modules\RealEstate\Services\Accounting\RealEstateAccountingService;

class RealEstateAccountingTest extends ModuleAccountingTestCase
{
    private Owner $owner;
    private Lease $lease;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = Owner::create([
            'code' => 'PRO-TEST-' . uniqid(),
            'name' => 'Propriétaire Test',
            'phone' => '770000000',
            'owner_type' => 'individual',
        ]);

        $property = Property::create([
            'code' => 'BIE-TEST-' . uniqid(),
            'name' => 'Immeuble Test',
            'owner_id' => $this->owner->id,
            'property_type' => 'building',
            'address' => 'Dakar',
            'city' => 'Dakar',
        ]);

        $unit = Unit::create([
            'property_id' => $property->id,
            'code' => 'U1',
            'name' => 'Appartement 1',
            'unit_type' => 'apartment',
        ]);

        $tenant = Tenant::create([
            'code' => 'LOC-TEST-' . uniqid(),
            'name' => 'Locataire Test',
            'phone' => '770000001',
            'tenant_type' => 'individual',
        ]);

        $this->lease = Lease::create([
            'code' => 'BAI-TEST-' . uniqid(),
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
            'owner_id' => $this->owner->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'rent_amount' => 100000,
            'charges_amount' => 10000,
            'deposit_amount' => 200000,
            'payment_day' => 1,
            'status' => 'active',
        ]);
    }

    private function rentInvoice(float $total = 110000): RentInvoice
    {
        return RentInvoice::create([
            'code' => 'QIT-TEST-' . uniqid(),
            'lease_id' => $this->lease->id,
            'invoice_date' => '2026-01-01',
            'due_date' => '2026-01-05',
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-31',
            'rent_amount' => 100000,
            'charges_amount' => 10000,
            'tax_amount' => 0,
            'total_amount' => $total,
            'paid_amount' => 0,
            'status' => 'posted',
        ]);
    }

    public function test_rent_invoice_posts_balanced_and_idempotent_journal(): void
    {
        $invoice = $this->rentInvoice();
        $service = app(RealEstateAccountingService::class);

        $first = $service->postRentInvoice($invoice);
        $this->assertTrue($first->isPosted(), (string) $first->error);
        $this->assertJournalBalanced($first->journalEntry);

        $second = $service->postRentInvoice($invoice->fresh());
        $this->assertTrue($second->isPosted());
        $this->assertSame((int) $first->journalEntry->id, (int) $second->journalEntry->id);
        $this->assertSame(1, JournalEntry::where('source_type', get_class($invoice))->where('source_id', $invoice->id)->count());
    }

    public function test_rent_payment_posts_balanced_journal(): void
    {
        $invoice = $this->rentInvoice();
        $payment = RentPayment::create([
            'rent_invoice_id' => $invoice->id,
            'amount' => 110000,
            'payment_date' => '2026-01-05',
            'payment_method' => 'cash',
        ]);

        $result = app(RealEstateAccountingService::class)->postRentPayment($payment);

        $this->assertTrue($result->isPosted(), (string) $result->error);
        $this->assertJournalBalanced($result->journalEntry);
        $this->assertSame('posted', $payment->fresh()->accounting_status);
    }

    public function test_owner_statement_and_payout_post_balanced_journals(): void
    {
        $statement = OwnerStatement::create([
            'code' => 'REL-TEST-' . uniqid(),
            'owner_id' => $this->owner->id,
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-31',
            'gross_rent' => 110000,
            'management_fees' => 11000,
            'other_charges' => 5000,
            'tax_withheld' => 2000,
            'net_payable' => 92000,
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $service = app(RealEstateAccountingService::class);

        $statementResult = $service->postOwnerStatement($statement);
        $this->assertTrue($statementResult->isPosted(), (string) $statementResult->error);
        $this->assertJournalBalanced($statementResult->journalEntry);

        $payout = OwnerPayout::create([
            'code' => 'VER-TEST-' . uniqid(),
            'owner_id' => $this->owner->id,
            'statement_id' => $statement->id,
            'payout_date' => '2026-02-05',
            'amount' => 92000,
            'payment_method' => 'bank',
            'status' => 'paid',
            'accounting_status' => 'pending',
        ]);

        $payoutResult = $service->postOwnerPayout($payout);
        $this->assertTrue($payoutResult->isPosted(), (string) $payoutResult->error);
        $this->assertJournalBalanced($payoutResult->journalEntry);
        $this->assertSame('posted', $payout->fresh()->accounting_status);
    }

    public function test_commission_posts_balanced_journal(): void
    {
        $commission = Commission::create([
            'source_type' => 'lease',
            'source_id' => $this->lease->id,
            'commission_type' => 'percentage',
            'base_amount' => 110000,
            'rate' => 0.05,
            'amount' => 5500,
            'tax_amount' => 990,
            'total_amount' => 6490,
            'status' => 'invoiced',
            'earned_at' => '2026-01-31',
        ]);

        $result = app(RealEstateAccountingService::class)->postCommission($commission);

        $this->assertTrue($result->isPosted(), (string) $result->error);
        $this->assertJournalBalanced($result->journalEntry);
    }

    public function test_lease_deposit_posts_balanced_journal(): void
    {
        $result = app(RealEstateAccountingService::class)->postLeaseDeposit($this->lease);

        $this->assertTrue($result->isPosted(), (string) $result->error);
        $this->assertJournalBalanced($result->journalEntry);
    }

    public function test_rent_service_hooks_post_invoice_and_payment(): void
    {
        $invoice = $this->rentInvoice();
        $invoice->update(['status' => 'draft']);

        $service = app(\Modules\RealEstate\Services\RentService::class);
        $service->post($invoice);
        $invoice->refresh();

        $this->assertSame('posted', $invoice->accounting_status);

        $payment = $service->recordPayment($invoice, [
            'amount' => 110000,
            'payment_method' => 'cash',
            'payment_date' => '2026-01-05',
        ]);

        $this->assertSame('posted', $payment->fresh()->accounting_status);
    }
}
