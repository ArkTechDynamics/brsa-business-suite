<?php

namespace Tests\Unit\BrsaModules\RealEstate;

use Tests\Support\EnumAssertions;
use Tests\TestCase;

class RealEstateEnumsTest extends TestCase
{
    use EnumAssertions;

    public function test_every_realestate_enum_respects_the_contract(): void
    {
        $classes = $this->enumClassesIn('RealEstate', 'Modules\\RealEstate\\Enums');

        $this->assertNotEmpty($classes);
        foreach ($classes as $class) {
            $this->assertStringBackedEnumContract($class);
        }
    }

    public function test_lease_status_exposes_the_full_lifecycle(): void
    {
        $values = array_map(fn ($case) => $case->value, \Modules\RealEstate\Enums\LeaseStatus::cases());

        foreach (['draft', 'active', 'renewal_due', 'terminated', 'expired', 'cancelled'] as $expected) {
            $this->assertContains($expected, $values);
        }
    }

    public function test_rent_invoice_status_exposes_the_full_lifecycle(): void
    {
        $values = array_map(fn ($case) => $case->value, \Modules\RealEstate\Enums\RentInvoiceStatus::cases());

        foreach (['draft', 'posted', 'partially_paid', 'paid', 'cancelled'] as $expected) {
            $this->assertContains($expected, $values);
        }
    }
}
