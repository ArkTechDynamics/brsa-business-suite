<?php

namespace Tests\Unit\BrsaModules\Fleet;

use Modules\Fleet\Enums\MaintenanceStatus;
use Tests\Support\EnumAssertions;
use Tests\TestCase;

class FleetEnumsTest extends TestCase
{
    use EnumAssertions;

    public function test_every_fleet_enum_respects_the_contract(): void
    {
        $classes = $this->enumClassesIn('Fleet', 'Modules\\Fleet\\Enums');

        $this->assertNotEmpty($classes);
        foreach ($classes as $class) {
            $this->assertStringBackedEnumContract($class);
        }
    }

    public function test_only_completed_and_cancelled_maintenance_are_closed(): void
    {
        foreach (MaintenanceStatus::cases() as $status) {
            $expected = !in_array($status, [MaintenanceStatus::Completed, MaintenanceStatus::Cancelled], true);
            $this->assertSame($expected, $status->isOpen(), "isOpen() incorrect pour {$status->value}.");
        }
    }
}
