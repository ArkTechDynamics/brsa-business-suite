<?php

namespace Tests\Unit\BrsaModules\Helpdesk;

use Tests\Support\EnumAssertions;
use Tests\TestCase;

class HelpdeskEnumsTest extends TestCase
{
    use EnumAssertions;

    public function test_every_helpdesk_enum_respects_the_contract(): void
    {
        $classes = $this->enumClassesIn('Helpdesk', 'Modules\\Helpdesk\\Enums');

        $this->assertNotEmpty($classes);
        foreach ($classes as $class) {
            $this->assertStringBackedEnumContract($class);
        }
    }
}
