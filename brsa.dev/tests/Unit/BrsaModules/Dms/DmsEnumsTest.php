<?php

namespace Tests\Unit\BrsaModules\Dms;

use Modules\Dms\Enums\ActivityAction;
use Modules\Dms\Enums\Confidentiality;
use Modules\Dms\Enums\DocumentStatus;
use Modules\Dms\Support\MorphTypes;
use Tests\Support\EnumAssertions;
use Tests\TestCase;

class DmsEnumsTest extends TestCase
{
    use EnumAssertions;

    public function test_every_dms_enum_respects_the_contract(): void
    {
        $classes = $this->enumClassesIn('Dms', 'Modules\\Dms\\Enums');

        $this->assertNotEmpty($classes);
        foreach ($classes as $class) {
            $this->assertStringBackedEnumContract($class);
        }
    }

    public function test_confidentiality_levels_are_ordered_from_public_to_restricted(): void
    {
        $this->assertSame(
            ['public', 'internal', 'confidential', 'restricted'],
            Confidentiality::values()
        );
    }

    public function test_document_status_values(): void
    {
        $this->assertSame(['active', 'archived', 'expired'], DocumentStatus::values());
    }

    public function test_activity_actions_are_unique_and_labelled(): void
    {
        $values = ActivityAction::values();

        $this->assertSame($values, array_values(array_unique($values)));
        foreach (ActivityAction::cases() as $action) {
            $this->assertNotSame('', trim($action->label()));
            $this->assertNotSame('', trim($action->color()));
        }
    }

    public function test_unknown_morph_type_is_not_resolved(): void
    {
        $this->assertNull(MorphTypes::resolveLinkable('does-not-exist'));
        $this->assertNull(MorphTypes::resolveShareable('does-not-exist'));
        $this->assertNull(MorphTypes::linkableKeyForClass('App\\Models\\Unknown'));
    }
}
