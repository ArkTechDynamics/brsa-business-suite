<?php

namespace Tests\Unit\BrsaModules\Helpdesk;

use Modules\Helpdesk\Enums\TicketStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TicketStatusTest extends TestCase
{
    public function test_every_status_has_a_label_and_a_bootstrap_color(): void
    {
        $allowedColors = ['info', 'primary', 'warning', 'secondary', 'success', 'dark', 'danger'];

        foreach (TicketStatus::cases() as $status) {
            $this->assertNotSame('', trim($status->label()), "Libellé manquant pour {$status->value}.");
            $this->assertContains($status->color(), $allowedColors, "Couleur inattendue pour {$status->value}.");
        }
    }

    public function test_only_resolved_and_closed_are_not_open(): void
    {
        foreach (TicketStatus::cases() as $status) {
            $expected = !in_array($status, [TicketStatus::RESOLVED, TicketStatus::CLOSED], true);
            $this->assertSame($expected, $status->isOpen(), "isOpen() incorrect pour {$status->value}.");
        }
    }

    public function test_a_closed_ticket_can_only_be_reopened(): void
    {
        $this->assertSame([TicketStatus::REOPENED], TicketStatus::CLOSED->allowedTransitions());
    }

    public function test_a_status_never_transitions_to_itself(): void
    {
        foreach (TicketStatus::cases() as $status) {
            $this->assertFalse($status->canTransitionTo($status), "Transition identité autorisée pour {$status->value}.");
        }
    }

    public function test_can_transition_to_is_consistent_with_the_declared_matrix(): void
    {
        foreach (TicketStatus::cases() as $from) {
            $allowed = $from->allowedTransitions();
            foreach (TicketStatus::cases() as $to) {
                $expected = in_array($to, $allowed, true);
                $this->assertSame(
                    $expected,
                    $from->canTransitionTo($to),
                    "Incohérence {$from->value} -> {$to->value}."
                );
            }
        }
    }

    public function test_options_cover_every_case(): void
    {
        $options = TicketStatus::options();

        $this->assertCount(count(TicketStatus::cases()), $options);
        foreach (TicketStatus::cases() as $status) {
            $this->assertSame($status->label(), $options[$status->value] ?? null);
        }
    }

    #[DataProvider('transitionProvider')]
    public function test_declared_business_transitions(TicketStatus $from, TicketStatus $to, bool $expected): void
    {
        $this->assertSame($expected, $from->canTransitionTo($to), "{$from->value} -> {$to->value}.");
    }

    /**
     * @return array<string, array{0: TicketStatus, 1: TicketStatus, 2: bool}>
     */
    public static function transitionProvider(): array
    {
        return [
            'nouveau vers ouvert' => [TicketStatus::NEW, TicketStatus::OPEN, true],
            'nouveau vers résolu (direct)' => [TicketStatus::NEW, TicketStatus::RESOLVED, true],
            'nouveau vers clôturé interdit' => [TicketStatus::NEW, TicketStatus::CLOSED, false],
            'ouvert vers clôturé' => [TicketStatus::OPEN, TicketStatus::CLOSED, true],
            'résolu vers réouvert' => [TicketStatus::RESOLVED, TicketStatus::REOPENED, true],
            'résolu vers ouvert' => [TicketStatus::RESOLVED, TicketStatus::OPEN, true],
            'clôturé vers ouvert interdit' => [TicketStatus::CLOSED, TicketStatus::OPEN, false],
            'clôturé vers réouvert' => [TicketStatus::CLOSED, TicketStatus::REOPENED, true],
            'attente client vers attente interne' => [TicketStatus::PENDING, TicketStatus::ON_HOLD, true],
            'attente interne vers attente client' => [TicketStatus::ON_HOLD, TicketStatus::PENDING, true],
            'réouvert vers clôturé' => [TicketStatus::REOPENED, TicketStatus::CLOSED, true],
        ];
    }
}
