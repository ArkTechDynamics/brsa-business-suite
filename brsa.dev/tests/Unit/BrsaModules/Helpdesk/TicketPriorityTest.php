<?php

namespace Tests\Unit\BrsaModules\Helpdesk;

use Modules\Helpdesk\Enums\TicketPriority;
use Tests\TestCase;

class TicketPriorityTest extends TestCase
{
    public function test_every_priority_has_label_and_color(): void
    {
        $allowedColors = ['secondary', 'info', 'warning', 'danger'];

        foreach (TicketPriority::cases() as $priority) {
            $this->assertNotSame('', trim($priority->label()));
            $this->assertContains($priority->color(), $allowedColors);
        }
    }

    public function test_weights_are_strictly_increasing_with_severity(): void
    {
        $weights = [
            TicketPriority::LOW->weight(),
            TicketPriority::MEDIUM->weight(),
            TicketPriority::HIGH->weight(),
            TicketPriority::URGENT->weight(),
        ];

        $this->assertSame([1, 2, 3, 4], $weights);
        $this->assertSame($weights, array_values(array_unique($weights)));
    }

    public function test_options_cover_every_case(): void
    {
        $options = TicketPriority::options();

        $this->assertCount(count(TicketPriority::cases()), $options);
        foreach (TicketPriority::cases() as $priority) {
            $this->assertSame($priority->label(), $options[$priority->value] ?? null);
        }
    }
}
