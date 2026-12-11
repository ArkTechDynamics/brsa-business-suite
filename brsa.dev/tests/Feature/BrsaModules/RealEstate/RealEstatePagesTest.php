<?php

namespace Tests\Feature\BrsaModules\RealEstate;

use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class RealEstatePagesTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('realestate.dashboard'))->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_open_key_pages(): void
    {
        $user = $this->userWithModule('realestate');

        $this->actingAs($user)->get(route('realestate.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('realestate.properties.index'))->assertOk();
        $this->actingAs($user)->get(route('realestate.owners.index'))->assertOk();
        $this->actingAs($user)->get(route('realestate.tenants.index'))->assertOk();
        $this->actingAs($user)->get(route('realestate.leases.index'))->assertOk();
        $this->actingAs($user)->get(route('realestate.rents.index'))->assertOk();
    }
}
