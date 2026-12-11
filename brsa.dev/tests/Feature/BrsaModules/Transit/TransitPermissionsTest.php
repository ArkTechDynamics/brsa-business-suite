<?php

namespace Tests\Feature\BrsaModules\Transit;

use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class TransitPermissionsTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_user_without_route_permission_receives_403_on_json_request(): void
    {
        $roleId = $this->createRole('QA Transit accès seul', true, ['module.transit.access']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->getJson(route('transit.dossiers.index'))
            ->assertForbidden();
    }

    public function test_user_without_route_permission_is_redirected_on_web_request(): void
    {
        $roleId = $this->createRole('QA Transit accès seul', true, ['module.transit.access']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('transit.dossiers.index'))
            ->assertRedirect('/')
            ->assertSessionHas('not_permitted');
    }

    public function test_user_without_module_access_is_forbidden(): void
    {
        $roleId = $this->createRole('QA Transit sans accès module', true, ['transit-dossiers-index']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('transit.dossiers.index'))
            ->assertForbidden();
    }

    public function test_inactive_role_is_forbidden(): void
    {
        $roleId = $this->createRole('QA Transit rôle inactif', false, [
            'module.transit.access',
            'transit-dossiers-index',
        ]);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('transit.dossiers.index'))
            ->assertForbidden();
    }
}
