<?php

namespace Tests\Feature\BrsaModules\Fleet;

use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class FleetPagesTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('fleet.dashboard'))->assertRedirect(route('login'));
    }

    public function test_authorized_user_can_open_key_pages(): void
    {
        $user = $this->userWithModule('fleet');

        $this->actingAs($user)->get(route('fleet.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('fleet.vehicles.index'))->assertOk();
        $this->actingAs($user)->get(route('fleet.drivers.index'))->assertOk();
        $this->actingAs($user)->get(route('fleet.assignments.index'))->assertOk();
        $this->actingAs($user)->get(route('fleet.fuel.index'))->assertOk();
        $this->actingAs($user)->get(route('fleet.maintenance.index'))->assertOk();
    }
}
