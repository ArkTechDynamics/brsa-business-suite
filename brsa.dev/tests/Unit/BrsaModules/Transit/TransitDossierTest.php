<?php

namespace Tests\Unit\BrsaModules\Transit;

use Carbon\Carbon;
use Modules\Transit\Entities\TransitDossier;
use Tests\TestCase;

class TransitDossierTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_status_label_uses_the_module_configuration(): void
    {
        $dossier = new TransitDossier(['status' => 'cleared']);

        $this->assertSame(config('transit.dossier_statuses')['cleared'], $dossier->statusLabel());
    }

    public function test_unknown_status_falls_back_to_the_raw_value(): void
    {
        $dossier = new TransitDossier(['status' => 'mystery']);

        $this->assertSame('mystery', $dossier->statusLabel());
    }

    public function test_days_open_is_computed_from_opened_at(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-10 12:00:00'));

        $dossier = new TransitDossier(['status' => 'documentation']);
        $dossier->opened_at = '2026-02-05';

        $this->assertSame(5, $dossier->daysOpen());
    }

    public function test_days_open_falls_back_to_created_at(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-10 12:00:00'));

        $dossier = new TransitDossier(['status' => 'draft']);
        $dossier->created_at = Carbon::parse('2026-02-08 12:00:00');

        $this->assertSame(2, $dossier->daysOpen());
    }

    public function test_days_open_is_null_without_any_start_date(): void
    {
        $this->assertNull((new TransitDossier(['status' => 'draft']))->daysOpen());
    }

    public function test_days_open_is_null_for_closed_and_cancelled_dossiers(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-10 12:00:00'));

        foreach (['closed', 'cancelled'] as $status) {
            $dossier = new TransitDossier(['status' => $status]);
            $dossier->opened_at = '2026-01-01';
            $this->assertNull($dossier->daysOpen(), "daysOpen() devrait être nul pour {$status}.");
        }
    }

    public function test_opened_at_is_cast_to_a_date(): void
    {
        $dossier = new TransitDossier();
        $dossier->opened_at = '2026-03-01';

        $this->assertInstanceOf(Carbon::class, $dossier->opened_at);
        $this->assertSame('2026-03-01', $dossier->opened_at->toDateString());
    }
}
