<?php

namespace Tests\Unit\BrsaModules\Accounting;

use Modules\Transit\Entities\TransitChargeType;
use Modules\Transit\Entities\TransitCost;
use Modules\Transit\Entities\TransitDeclaration;
use Modules\Transit\Entities\TransitDossier;
use Modules\Transit\Services\Accounting\TransitAccountingService;

class TransitAccountingTest extends ModuleAccountingTestCase
{
    private function dossier(): TransitDossier
    {
        return TransitDossier::create([
            'reference_no' => 'TR-TEST-' . uniqid(),
            'type' => 'import',
            'status' => 'documentation',
            'exchange_rate' => 1,
        ]);
    }

    public function test_debours_cost_posts_a_balanced_and_idempotent_journal(): void
    {
        $dossier = $this->dossier();
        $cost = $dossier->costs()->create([
            'label' => 'Droits de douane',
            'type' => 'debours',
            'amount' => 125000,
            'is_rebilled' => true,
        ]);

        $service = app(TransitAccountingService::class);
        $result = $service->postCost($cost);

        $this->assertTrue($result->isPosted(), (string) $result->error);
        $this->assertJournalBalanced($result->journalEntry);

        $cost->refresh();
        $this->assertSame('posted', $cost->accounting_status);
        $this->assertSame((int) $result->journalEntry->id, (int) $cost->journal_entry_id);

        $second = $service->postCost($cost);

        $this->assertTrue($second->isPosted());
        $this->assertSame((int) $result->journalEntry->id, (int) $second->journalEntry->id);
        $this->assertSame(1, \App\Models\JournalEntry::where('source_type', get_class($cost))->where('source_id', $cost->id)->count());
    }

    public function test_fee_cost_posts_revenue(): void
    {
        $dossier = $this->dossier();
        $cost = $dossier->costs()->create([
            'label' => 'Honoraires',
            'type' => 'fees',
            'amount' => 100000,
            'is_rebilled' => true,
        ]);

        $result = app(TransitAccountingService::class)->postCost($cost);

        $this->assertTrue($result->isPosted(), (string) $result->error);
        $this->assertJournalBalanced($result->journalEntry);

        $accounts = $result->journalEntry->lines->pluck('accounting_account_id')->all();
        $this->assertContains(app(\App\Services\AccountingService::class)->getRoleAccountId(TransitAccountingService::ROLE_REVENUE_FEES), $accounts);
    }

    public function test_dossier_invoicing_clears_debours_and_is_idempotent(): void
    {
        $dossier = $this->dossier();
        $debours = $dossier->costs()->create([
            'label' => 'Débours portuaire',
            'type' => 'debours',
            'amount' => 50000,
            'is_rebilled' => true,
        ]);
        $fees = $dossier->costs()->create([
            'label' => 'Honoraires',
            'type' => 'fees',
            'amount' => 100000,
            'is_rebilled' => true,
        ]);

        $service = app(TransitAccountingService::class);
        $this->assertTrue($service->postCost($debours)->isPosted());
        $this->assertTrue($service->postCost($fees)->isPosted());

        $dossier->update(['status' => 'invoiced']);
        $first = $service->postDossierInvoice($dossier->fresh());

        $this->assertTrue($first->isPosted(), (string) $first->error);
        $this->assertJournalBalanced($first->journalEntry);

        $second = $service->postDossierInvoice($dossier->fresh());

        $this->assertTrue($second->isPosted());
        $this->assertSame((int) $first->journalEntry->id, (int) $second->journalEntry->id);
    }

    public function test_liquidation_line_posts_balanced_journal(): void
    {
        $dossier = $this->dossier();
        $declaration = TransitDeclaration::create([
            'dossier_id' => $dossier->id,
            'declaration_no' => 'DECL-TEST',
            'status' => 'liquidated',
        ]);
        $chargeType = TransitChargeType::where('code', 'DD')->first();
        $this->assertNotNull($chargeType, 'Les natures de frais Transit doivent être seedées.');

        $line = $declaration->liquidationLines()->create([
            'charge_type_id' => $chargeType->id,
            'label' => 'Droits de douane',
            'amount' => 75000,
        ]);

        $result = app(TransitAccountingService::class)->postLiquidationLine($line);

        $this->assertTrue($result->isPosted(), (string) $result->error);
        $this->assertJournalBalanced($result->journalEntry);
    }

    public function test_cost_reversal_allows_a_new_posted_event(): void
    {
        $dossier = $this->dossier();
        $cost = $dossier->costs()->create([
            'label' => 'Débours à annuler',
            'type' => 'debours',
            'amount' => 10000,
            'is_rebilled' => true,
        ]);

        $service = app(TransitAccountingService::class);
        $first = $service->postCost($cost);
        $this->assertTrue($first->isPosted());

        $reversal = $service->reverseCost($cost);
        $this->assertTrue($reversal->isPosted(), (string) $reversal->error);
        $this->assertSame('reversed', $cost->fresh()->accounting_status);

        $second = $service->postCost($cost->fresh());
        $this->assertTrue($second->isPosted(), (string) $second->error);
        $this->assertNotSame((int) $first->journalEntry->id, (int) $second->journalEntry->id);
    }
}
