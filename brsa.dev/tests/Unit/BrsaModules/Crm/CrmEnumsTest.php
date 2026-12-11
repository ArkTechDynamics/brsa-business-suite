<?php

namespace Tests\Unit\BrsaModules\Crm;

use Modules\Crm\Enums\ActivityStatus;
use Modules\Crm\Enums\ActivityType;
use Modules\Crm\Enums\LeadStatus;
use Modules\Crm\Enums\OpportunityStatus;
use Modules\Crm\Enums\StageType;
use Tests\Support\EnumAssertions;
use Tests\TestCase;

class CrmEnumsTest extends TestCase
{
    use EnumAssertions;

    public function test_lead_status_contract(): void
    {
        $this->assertStringBackedEnumContract(LeadStatus::class);
        $this->assertSame(
            ['new', 'contacted', 'qualified', 'unqualified', 'converted'],
            array_map(fn (LeadStatus $status) => $status->value, LeadStatus::cases())
        );
    }

    public function test_opportunity_status_contract(): void
    {
        $this->assertStringBackedEnumContract(OpportunityStatus::class);
    }

    public function test_stage_type_contract(): void
    {
        $this->assertStringBackedEnumContract(StageType::class);
    }

    public function test_activity_type_contract(): void
    {
        $this->assertStringBackedEnumContract(ActivityType::class);
    }

    public function test_activity_status_contract(): void
    {
        $this->assertStringBackedEnumContract(ActivityStatus::class);
    }

    public function test_every_crm_enum_in_the_module_respects_the_contract(): void
    {
        $classes = $this->enumClassesIn('Crm', 'Modules\\Crm\\Enums');

        $this->assertNotEmpty($classes);
        foreach ($classes as $class) {
            $this->assertStringBackedEnumContract($class);
        }
    }
}
