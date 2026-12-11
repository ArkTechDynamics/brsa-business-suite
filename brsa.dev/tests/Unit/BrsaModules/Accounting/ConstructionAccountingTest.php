<?php

namespace Tests\Unit\BrsaModules\Accounting;

use Modules\Construction\Entities\ConstructionSite;
use Modules\Construction\Entities\ConstructionStatement;
use Modules\Construction\Services\Accounting\ConstructionAccountingService;

class ConstructionAccountingTest extends ModuleAccountingTestCase
{
    private function site(): ConstructionSite
    {
        return ConstructionSite::create([
            'code' => 'CHA-TEST-' . uniqid(),
            'name' => 'Chantier Test',
            'start_date' => '2026-01-01',
            'planned_end_date' => '2026-12-31',
            'contract_amount' => 10000000,
            'retention_rate' => 5,
            'advance_rate' => 10,
        ]);
    }

    private function statement(ConstructionSite $site, array $overrides = []): ConstructionStatement
    {
        return ConstructionStatement::create(array_merge([
            'code' => 'SIT-TEST-' . uniqid(),
            'site_id' => $site->id,
            'statement_no' => 1,
            'period_start' => '2026-01-01',
            'period_end' => '2026-01-31',
            'statement_date' => '2026-01-31',
            'previous_cumulative_amount' => 0,
            'current_amount' => 1000000,
            'cumulative_amount' => 1000000,
            'retention_amount' => 50000,
            'advance_deduction' => 100000,
            'other_deductions' => 0,
            'vat_rate' => 18,
            'vat_amount' => 180000,
            'total_due' => 1030000,
            'status' => 'certified',
            'certified_at' => now(),
        ], $overrides));
    }

    public function test_certified_statement_posts_balanced_and_idempotent_journal(): void
    {
        $statement = $this->statement($this->site());
        $service = app(ConstructionAccountingService::class);

        $first = $service->postStatementCertified($statement);
        $this->assertTrue($first->isPosted(), (string) $first->error);
        $this->assertJournalBalanced($first->journalEntry);

        $second = $service->postStatementCertified($statement->fresh());
        $this->assertTrue($second->isPosted());
        $this->assertSame((int) $first->journalEntry->id, (int) $second->journalEntry->id);
        $this->assertSame('posted', $statement->fresh()->accounting_status);
    }

    public function test_statement_with_other_deductions_stays_balanced(): void
    {
        $statement = $this->statement($this->site(), [
            'other_deductions' => 20000,
            'vat_amount' => 176400,
            'total_due' => 1006400,
        ]);

        $result = app(ConstructionAccountingService::class)->postStatementCertified($statement);

        $this->assertTrue($result->isPosted(), (string) $result->error);
        $this->assertJournalBalanced($result->journalEntry);
    }

    public function test_statement_reversal_allows_a_new_posted_event(): void
    {
        $statement = $this->statement($this->site());
        $service = app(ConstructionAccountingService::class);

        $first = $service->postStatementCertified($statement);
        $this->assertTrue($first->isPosted());

        $reversal = $service->reverseStatement($statement);
        $this->assertTrue($reversal->isPosted(), (string) $reversal->error);
        $this->assertSame('reversed', $statement->fresh()->accounting_status);

        $second = $service->postStatementCertified($statement->fresh());
        $this->assertTrue($second->isPosted(), (string) $second->error);
        $this->assertNotSame((int) $first->journalEntry->id, (int) $second->journalEntry->id);
    }
}
