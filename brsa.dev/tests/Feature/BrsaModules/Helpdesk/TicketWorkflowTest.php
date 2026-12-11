<?php

namespace Tests\Feature\BrsaModules\Helpdesk;

use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Helpdesk\Entities\SlaPolicy;
use Modules\Helpdesk\Entities\Ticket;
use Modules\Helpdesk\Entities\TicketCategory;
use Modules\Helpdesk\Enums\TicketStatus;
use Modules\Helpdesk\Services\TicketService;
use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class TicketWorkflowTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    private TicketService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
        $this->service = app(TicketService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_create_generates_a_sequential_code_and_a_creation_activity(): void
    {
        $user = $this->userWithModule('helpdesk');

        $first = $this->service->create([
            'subject' => 'Premier ticket QA',
            'description' => 'Description du premier ticket.',
        ], $user);

        $second = $this->service->create([
            'subject' => 'Second ticket QA',
            'description' => 'Description du second ticket.',
        ], $user);

        $this->assertMatchesRegularExpression('/^HD-\d{4}-\d{6}$/', $first->code);
        $this->assertSame('new', $first->status);
        $this->assertSame('medium', $first->priority);
        $this->assertSame('internal', $first->source);
        $this->assertSame((int) $user->id, (int) $first->created_by);
        $this->assertNotSame($first->code, $second->code);
        $this->assertSame(
            (int) substr($first->code, -6) + 1,
            (int) substr($second->code, -6)
        );

        $this->assertDatabaseHas('helpdesk_ticket_activities', [
            'ticket_id' => $first->id,
            'action' => 'created',
        ]);
    }

    public function test_explicit_code_is_preserved(): void
    {
        $user = $this->userWithModule('helpdesk');

        $ticket = $this->service->create([
            'code' => 'QA-HD-0001',
            'subject' => 'Ticket à code imposé',
            'description' => 'Description.',
        ], $user);

        $this->assertSame('QA-HD-0001', $ticket->code);
    }

    public function test_sla_policy_due_dates_are_applied_on_creation(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 10:00:00'));
        config(['helpdesk.sla.business_hours' => []]);

        $user = $this->userWithModule('helpdesk');
        $policy = SlaPolicy::create([
            'name' => 'SLA QA 1h/2h',
            'first_response_minutes' => 60,
            'resolution_minutes' => 120,
            'is_active' => true,
            'is_default' => true,
        ]);
        $category = TicketCategory::create([
            'name' => 'Catégorie QA',
            'slug' => 'categorie-qa',
            'sla_policy_id' => $policy->id,
            'is_active' => true,
        ]);

        $ticket = $this->service->create([
            'subject' => 'Ticket SLA',
            'description' => 'Description.',
            'category_id' => $category->id,
        ], $user);

        $this->assertSame($policy->id, $ticket->sla_policy_id);
        $this->assertSame('2026-01-05 11:00:00', $ticket->first_response_due_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-01-05 12:00:00', $ticket->resolution_due_at->format('Y-m-d H:i:s'));
    }

    public function test_status_transition_is_logged(): void
    {
        $user = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($user, TicketStatus::NEW->value);

        $this->service->changeStatus($ticket, TicketStatus::OPEN->value, $user);

        $this->assertSame('open', $ticket->fresh()->status);
        $this->assertDatabaseHas('helpdesk_ticket_activities', [
            'ticket_id' => $ticket->id,
            'action' => 'status_changed',
            'old_value' => 'new',
            'new_value' => 'open',
        ]);
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $user = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($user, TicketStatus::NEW->value);

        $this->expectException(ValidationException::class);

        $this->service->changeStatus($ticket, TicketStatus::CLOSED->value, $user);
    }

    public function test_unknown_status_is_rejected(): void
    {
        $user = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($user, TicketStatus::NEW->value);

        $this->expectException(ValidationException::class);

        $this->service->changeStatus($ticket, 'not-a-status', $user);
    }

    public function test_transition_to_the_same_status_is_a_noop(): void
    {
        $user = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($user, TicketStatus::OPEN->value);
        $before = $ticket->activities()->count();

        $this->service->changeStatus($ticket, TicketStatus::OPEN->value, $user);

        $this->assertSame('open', $ticket->fresh()->status);
        $this->assertSame($before, $ticket->activities()->count());
    }

    public function test_first_public_reply_opens_the_ticket_and_stamps_first_response(): void
    {
        $user = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($user, TicketStatus::NEW->value);

        $reply = $this->service->reply($ticket, ['body' => 'Réponse publique.'], $user);

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertNotNull($ticket->first_responded_at);
        $this->assertNotNull($ticket->last_reply_at);
        $this->assertFalse((bool) $reply->is_internal_note);
        $this->assertDatabaseHas('helpdesk_ticket_activities', [
            'ticket_id' => $ticket->id,
            'action' => 'replied',
        ]);
    }

    /**
     * QA-HD-01 corrigé : une note interne ne fait plus passer un ticket « new » à « open ».
     */
    public function test_internal_note_does_not_open_the_ticket(): void
    {
        $user = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($user, TicketStatus::NEW->value);

        $reply = $this->service->reply($ticket, ['body' => 'Note interne.'], $user, true);

        $ticket->refresh();
        $this->assertTrue((bool) $reply->is_internal_note);
        $this->assertNull($ticket->first_responded_at);
        $this->assertSame('new', $ticket->status);
        $this->assertDatabaseHas('helpdesk_ticket_activities', [
            'ticket_id' => $ticket->id,
            'action' => 'note_added',
        ]);
    }

    public function test_reply_to_a_closed_ticket_is_rejected(): void
    {
        $user = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($user, TicketStatus::CLOSED->value);

        $this->expectException(ValidationException::class);

        $this->service->reply($ticket, ['body' => 'Trop tard.'], $user);
    }

    public function test_resolve_requires_the_assigned_agent(): void
    {
        $supervisor = $this->userWithModule('helpdesk');
        $agent = $this->userWithPermissions(['module.helpdesk.access', 'helpdesk-ticket-manage']);
        $other = $this->userWithPermissions(['module.helpdesk.access', 'helpdesk-ticket-manage']);

        $ticket = $this->ticket($supervisor, TicketStatus::OPEN->value, ['assigned_to' => $agent->id]);

        $this->expectException(ValidationException::class);

        $this->service->resolve($ticket, $other);
    }

    public function test_assigned_agent_can_resolve_then_close(): void
    {
        $agent = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($agent, TicketStatus::OPEN->value, ['assigned_to' => $agent->id]);

        $this->service->resolve($ticket, $agent);
        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertNotNull($ticket->resolved_at);

        $this->service->close($ticket, $agent);
        $ticket->refresh();
        $this->assertSame('closed', $ticket->status);
        $this->assertNotNull($ticket->closed_at);
    }

    public function test_reopen_is_refused_after_the_configured_delay(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-02-10 10:00:00'));

        $agent = $this->userWithPermissions(['module.helpdesk.access', 'helpdesk-ticket-manage']);
        $ticket = $this->ticket($agent, TicketStatus::CLOSED->value, [
            'closed_at' => now()->subDays((int) config('helpdesk.sla.reopen_days', 7) + 1),
        ]);

        $this->expectException(ValidationException::class);

        $this->service->reopen($ticket, $agent);
    }

    public function test_reopen_within_the_delay_clears_resolution_and_closure(): void
    {
        $agent = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($agent, TicketStatus::CLOSED->value, [
            'closed_at' => now()->subDay(),
            'resolved_at' => now()->subDays(2),
        ]);

        $this->service->reopen($ticket, $agent);

        $ticket->refresh();
        $this->assertSame('reopened', $ticket->status);
        $this->assertNotNull($ticket->reopened_at);
        $this->assertNull($ticket->resolved_at);
        $this->assertNull($ticket->closed_at);
    }

    public function test_assign_moves_a_new_ticket_to_open(): void
    {
        $user = $this->userWithModule('helpdesk');
        $agent = $this->userWithModule('helpdesk');
        $ticket = $this->ticket($user, TicketStatus::NEW->value);

        $this->service->assign($ticket, $agent->id, $user);

        $ticket->refresh();
        $this->assertSame('open', $ticket->status);
        $this->assertSame((int) $agent->id, (int) $ticket->assigned_to);
        $this->assertDatabaseHas('helpdesk_ticket_activities', [
            'ticket_id' => $ticket->id,
            'action' => 'assigned',
        ]);
    }

    private function ticket($user, string $status, array $overrides = []): Ticket
    {
        return Ticket::create(array_merge([
            'code' => 'QA-T-' . uniqid(),
            'subject' => 'Ticket de test',
            'description' => 'Description de test.',
            'priority' => 'medium',
            'status' => $status,
            'source' => 'internal',
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ], $overrides));
    }
}
