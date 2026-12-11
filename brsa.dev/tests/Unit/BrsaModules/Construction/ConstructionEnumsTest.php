<?php

namespace Tests\Unit\BrsaModules\Construction;

use Modules\Construction\Enums\StatementStatus;
use Modules\Construction\Enums\VariationOrderStatus;
use Tests\Support\EnumAssertions;
use Tests\TestCase;

class ConstructionEnumsTest extends TestCase
{
    use EnumAssertions;

    public function test_every_construction_enum_respects_the_contract(): void
    {
        $classes = $this->enumClassesIn('Construction', 'Modules\\Construction\\Enums');

        $this->assertNotEmpty($classes);
        foreach ($classes as $class) {
            $this->assertStringBackedEnumContract($class);
        }
    }

    public function test_statement_locking_statuses(): void
    {
        foreach (StatementStatus::cases() as $status) {
            $expected = in_array($status, [
                StatementStatus::Certified,
                StatementStatus::Invoiced,
                StatementStatus::Paid,
            ], true);

            $this->assertSame($expected, $status->isLocked(), "isLocked() incorrect pour {$status->value}.");
            $this->assertSame($expected, $status->isCertified(), "isCertified() incorrect pour {$status->value}.");
        }
    }

    public function test_variation_orders_count_in_the_contract_ceiling_once_approved(): void
    {
        foreach (VariationOrderStatus::cases() as $status) {
            $expected = in_array($status, [VariationOrderStatus::Approved, VariationOrderStatus::Applied], true);
            $this->assertSame($expected, $status->countsInCeiling(), "countsInCeiling() incorrect pour {$status->value}.");
        }
    }
}
