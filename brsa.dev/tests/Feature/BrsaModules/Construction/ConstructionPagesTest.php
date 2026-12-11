<?php

namespace Tests\Feature\BrsaModules\Construction;

use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class ConstructionPagesTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('construction.dashboard'))->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_open_key_pages(): void
    {
        $user = $this->userWithModule('construction');

        $this->actingAs($user)->get(route('construction.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('construction.sites.index'))->assertOk();
        $this->actingAs($user)->get(route('construction.sites.create'))->assertOk();
    }
}
