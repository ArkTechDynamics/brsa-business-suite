<?php

namespace Tests\Feature\BrsaModules\Dms;

use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class DmsPagesTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dms.documents.index'))->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_open_key_pages(): void
    {
        $user = $this->userWithModule('dms');

        $this->actingAs($user)->get(route('dms.documents.index'))->assertOk();
        $this->actingAs($user)->get(route('dms.documents.search'))->assertOk();
        $this->actingAs($user)->get(route('dms.documents.create'))->assertOk();
        $this->actingAs($user)->get(route('dms.tags.index'))->assertOk();
        $this->actingAs($user)->get(route('dms.settings.index'))->assertOk();
        $this->actingAs($user)->get(route('dms.activity.index'))->assertOk();
    }
}
