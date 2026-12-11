<?php

namespace Tests\Unit\BrsaModules\Helpdesk;

use Carbon\Carbon;
use Modules\Helpdesk\Entities\Ticket;
use Modules\Helpdesk\Enums\TicketPriority;
use Modules\Helpdesk\Enums\TicketSource;
use Modules\Helpdesk\Enums\TicketStatus;
use Tests\TestCase;

class TicketModelTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_status_enum_falls_back_to_new(): void
    {
        $ticket = new Ticket();
        $this->assertSame(TicketStatus::NEW, $ticket->statusEnum());

        $ticket->status = 'unknown-status';
        $this->assertSame(TicketStatus::NEW, $ticket->statusEnum());

        $ticket->status = TicketStatus::PENDING->value;
        $this->assertSame(TicketStatus::PENDING, $ticket->statusEnum());
    }

    public function test_priority_and_source_enums_fall_back_to_defaults(): void
    {
        $ticket = new Ticket();

        $this->assertSame(TicketPriority::MEDIUM, $ticket->priorityEnum());
        $this->assertSame(TicketSource::INTERNAL, $ticket->sourceEnum());

        $ticket->priority = TicketPriority::URGENT->value;
        $ticket->source = TicketSource::EMAIL->value;

        $this->assertSame(TicketPriority::URGENT, $ticket->priorityEnum());
        $this->assertSame(TicketSource::EMAIL, $ticket->sourceEnum());
    }

    public function test_labels_delegate_to_enums(): void
    {
        $ticket = new Ticket(['status' => TicketStatus::OPEN->value, 'priority' => TicketPriority::HIGH->value]);

        $this->assertSame(TicketStatus::OPEN->label(), $ticket->statusLabel());
        $this->assertSame(TicketPriority::HIGH->label(), $ticket->priorityLabel());
    }

    public function test_first_response_breach_detection(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00'));

        $ticket = new Ticket();
        $this->assertFalse($ticket->isFirstResponseBreached(), 'Sans échéance, pas de dépassement.');

        $ticket->first_response_due_at = now()->subMinute();
        $this->assertTrue($ticket->isFirstResponseBreached());

        $ticket->first_responded_at = now()->subMinutes(5);
        $this->assertFalse($ticket->isFirstResponseBreached(), 'Une réponse annule le dépassement.');

        $ticket->first_responded_at = null;
        $ticket->first_response_due_at = now()->addHour();
        $this->assertFalse($ticket->isFirstResponseBreached());
    }

    public function test_resolution_breach_detection(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00'));

        $ticket = new Ticket();
        $this->assertFalse($ticket->isResolutionBreached());

        $ticket->resolution_due_at = now()->subHour();
        $this->assertTrue($ticket->isResolutionBreached());

        $ticket->resolved_at = now();
        $this->assertFalse($ticket->isResolutionBreached());
    }

    public function test_sla_progress_requires_due_and_created_at(): void
    {
        $ticket = new Ticket();
        $this->assertNull($ticket->slaProgress());

        $ticket->resolution_due_at = now()->addHour();
        $this->assertNull($ticket->slaProgress(), 'created_at manquant.');

        $ticket->created_at = now()->subHour();
        $this->assertSame(50, $ticket->slaProgress());
    }

    public function test_sla_progress_accounts_for_paused_minutes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00'));

        $ticket = new Ticket();
        $ticket->created_at = now()->subHours(2);
        $ticket->resolution_due_at = now()->addHours(2);
        $ticket->sla_paused_minutes = 60;

        // 120 min écoulées - 60 min en pause = 60 min sur 240 min => 25 %.
        $this->assertSame(25, $ticket->slaProgress());
    }

    public function test_sla_progress_is_clamped_between_0_and_100(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00'));

        $ticket = new Ticket();
        $ticket->created_at = now()->subHours(2);
        $ticket->resolution_due_at = now()->subHour();

        $this->assertSame(100, $ticket->slaProgress());

        $ticket->sla_paused_minutes = 10000;
        $this->assertSame(0, $ticket->slaProgress());
    }

    public function test_sla_progress_returns_100_when_due_equals_created(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00'));

        $ticket = new Ticket();
        $ticket->created_at = now();
        $ticket->resolution_due_at = now();

        $this->assertSame(100, $ticket->slaProgress());
    }

    public function test_sla_badge_color_thresholds(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00'));

        $ticket = new Ticket();
        $ticket->created_at = now()->subMinutes(10);
        $ticket->resolution_due_at = now()->addMinutes(90); // 10 %.
        $this->assertSame('success', $ticket->slaBadgeColor());

        $ticket->resolution_due_at = now()->addMinutes(2); // ~83 %.
        $this->assertSame('warning', $ticket->slaBadgeColor());

        $ticket->resolution_due_at = now(); // 100 %.
        $this->assertSame('danger', $ticket->slaBadgeColor());
    }
}
