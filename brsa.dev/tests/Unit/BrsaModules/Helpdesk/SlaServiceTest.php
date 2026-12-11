<?php

namespace Tests\Unit\BrsaModules\Helpdesk;

use Carbon\Carbon;
use Modules\Helpdesk\Services\SlaService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SlaServiceTest extends TestCase
{
    private SlaService $sla;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sla = new SlaService();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_add_minutes_without_business_hours_is_calendar_based(): void
    {
        $from = Carbon::parse('2026-01-05 10:00:00');

        $this->assertSame(
            '2026-01-05 11:30:00',
            $this->sla->addMinutes($from, 90)->format('Y-m-d H:i:s')
        );
    }

    public function test_add_zero_or_negative_minutes_returns_the_same_instant(): void
    {
        $from = Carbon::parse('2026-01-05 10:00:00');

        foreach ([0, -15] as $minutes) {
            $result = $this->sla->addMinutes($from, $minutes);
            $this->assertSame($from->format('Y-m-d H:i:s'), $result->format('Y-m-d H:i:s'));
        }
    }

    public function test_add_minutes_with_business_hours_spills_over_to_next_day(): void
    {
        // Lundi 17:00 + 120 min : 60 min jusqu'à 18:00, puis mardi 08:00-09:00.
        $from = Carbon::parse('2026-01-05 17:00:00');
        $result = $this->sla->addMinutes($from, 120, $this->weekdays());

        $this->assertSame('2026-01-06 09:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function test_add_minutes_skips_the_weekend(): void
    {
        // Vendredi 17:30 + 60 min : 30 min vendredi, puis lundi 08:30.
        $from = Carbon::parse('2026-01-09 17:30:00');
        $result = $this->sla->addMinutes($from, 60, $this->weekdays());

        $this->assertSame('2026-01-12 08:30:00', $result->format('Y-m-d H:i:s'));
    }

    public function test_add_minutes_waits_for_the_opening_when_starting_early(): void
    {
        $from = Carbon::parse('2026-01-05 07:00:00');
        $result = $this->sla->addMinutes($from, 30, $this->weekdays());

        $this->assertSame('2026-01-05 08:30:00', $result->format('Y-m-d H:i:s'));
    }

    public function test_add_minutes_starting_on_a_non_working_day(): void
    {
        // Samedi 10:00 + 60 min => lundi 09:00.
        $from = Carbon::parse('2026-01-10 10:00:00');
        $result = $this->sla->addMinutes($from, 60, $this->weekdays());

        $this->assertSame('2026-01-12 09:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function test_add_minutes_starting_exactly_at_closing_time(): void
    {
        $from = Carbon::parse('2026-01-05 18:00:00');
        $result = $this->sla->addMinutes($from, 30, $this->weekdays());

        $this->assertSame('2026-01-06 08:30:00', $result->format('Y-m-d H:i:s'));
    }

    public function test_add_minutes_over_two_full_days(): void
    {
        // Lundi 08:00 + 20 h ouvrées => mardi 18:00 (10 h + 10 h).
        $from = Carbon::parse('2026-01-05 08:00:00');
        $result = $this->sla->addMinutes($from, 1200, $this->weekdays());

        $this->assertSame('2026-01-06 18:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function test_normalize_business_hours_returns_null_for_invalid_input(): void
    {
        $this->assertNull($this->sla->normalizeBusinessHours(null));
        $this->assertNull($this->sla->normalizeBusinessHours([]));
        $this->assertNull($this->sla->normalizeBusinessHours(['days' => [1, 2]]));
        $this->assertNull($this->sla->normalizeBusinessHours(['days' => [], 'start' => '08:00', 'end' => '18:00']));
        $this->assertNull($this->sla->normalizeBusinessHours(['days' => [0, 8], 'start' => '08:00', 'end' => '18:00']));
    }

    public function test_normalize_business_hours_filters_and_deduplicates_days(): void
    {
        $normalized = $this->sla->normalizeBusinessHours([
            'days' => ['1', 1, 2, 9, 0, '5'],
            'start' => '08:00',
            'end' => '18:00',
            'timezone' => 'Africa/Dakar',
        ]);

        $this->assertSame([1, 2, 5], $normalized['days']);
        $this->assertSame('Africa/Dakar', $normalized['timezone']);
    }

    public function test_normalize_business_hours_defaults_timezone(): void
    {
        $normalized = $this->sla->normalizeBusinessHours([
            'days' => [1],
            'start' => '08:00',
            'end' => '17:00',
        ]);

        $this->assertSame('Africa/Dakar', $normalized['timezone']);
    }

    public function test_business_hours_summary_without_hours(): void
    {
        $this->assertSame('24 h / 24, 7 j / 7', $this->sla->businessHoursSummary(null));
        $this->assertSame('24 h / 24, 7 j / 7', $this->sla->businessHoursSummary([]));
    }

    public function test_business_hours_summary_lists_days_and_range(): void
    {
        $summary = $this->sla->businessHoursSummary($this->weekdays());

        $this->assertStringContainsString('Lun', $summary);
        $this->assertStringContainsString('Ven', $summary);
        $this->assertStringNotContainsString('Sam', $summary);
        $this->assertStringContainsString('08:00–18:00', $summary);
        $this->assertStringContainsString('Africa/Dakar', $summary);
    }

    public function test_remaining_minutes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00'));

        $this->assertNull($this->sla->remainingMinutes(null));
        $this->assertSame(90, $this->sla->remainingMinutes(Carbon::parse('2026-01-05 11:30:00')));
        $this->assertSame(-30, $this->sla->remainingMinutes(Carbon::parse('2026-01-05 09:30:00')));
    }

    #[DataProvider('dueDatesProvider')]
    public function test_due_dates_use_policy_values(?int $firstResponse, ?int $resolution, string $expectedFirst, string $expectedResolution): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00'));
        config(['helpdesk.sla.business_hours' => []]);
        $policy = new \Modules\Helpdesk\Entities\SlaPolicy();
        $policy->first_response_minutes = $firstResponse;
        $policy->resolution_minutes = $resolution;
        $policy->business_hours = null;

        [$firstDue, $resolutionDue] = $this->sla->dueDates($policy, now());

        $this->assertSame($expectedFirst, $firstDue->format('Y-m-d H:i:s'));
        $this->assertSame($expectedResolution, $resolutionDue->format('Y-m-d H:i:s'));
    }

    /**
     * @return array<string, array{0: int|null, 1: int|null, 2: string, 3: string}>
     */
    public static function dueDatesProvider(): array
    {
        return [
            'valeurs de la politique' => [60, 120, '2026-01-05 11:00:00', '2026-01-05 12:00:00'],
            'repli sur la configuration' => [null, null, '2026-01-05 14:00:00', '2026-01-07 10:00:00'],
        ];
    }

    private function weekdays(): array
    {
        return [
            'timezone' => 'Africa/Dakar',
            'days' => [1, 2, 3, 4, 5],
            'start' => '08:00',
            'end' => '18:00',
        ];
    }
}
