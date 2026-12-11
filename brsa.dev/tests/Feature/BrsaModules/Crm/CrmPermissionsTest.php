<?php

namespace Tests\Feature\BrsaModules\Crm;

use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class CrmPermissionsTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_user_without_route_permission_receives_403_on_json_request(): void
    {
        $roleId = $this->createRole('QA CRM accès seul', true, ['module.crm.access']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->getJson(route('crm.leads.index'))
            ->assertForbidden();
    }

    public function test_user_without_route_permission_is_redirected_on_web_request(): void
    {
        $roleId = $this->createRole('QA CRM accès seul', true, ['module.crm.access']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('crm.leads.index'))
            ->assertRedirect('/')
            ->assertSessionHas('not_permitted');
    }

    public function test_user_without_module_access_is_forbidden(): void
    {
        $roleId = $this->createRole('QA CRM sans accès module', true, ['crm-lead-view']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('crm.leads.index'))
            ->assertForbidden();
    }

    public function test_inactive_role_is_forbidden(): void
    {
        $roleId = $this->createRole('QA CRM rôle inactif', false, ['module.crm.access', 'crm-lead-view']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('crm.leads.index'))
            ->assertForbidden();
    }
}
