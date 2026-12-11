<?php

namespace Tests\Feature\BrsaModules\Helpdesk;

use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

class HelpdeskPermissionsTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    public function test_user_without_route_permission_receives_403_on_json_request(): void
    {
        $roleId = $this->createRole('QA Helpdesk accès seul', true, ['module.helpdesk.access']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->getJson(route('helpdesk.tickets.index'))
            ->assertForbidden();
    }

    public function test_user_without_route_permission_is_redirected_on_web_request(): void
    {
        $roleId = $this->createRole('QA Helpdesk accès seul', true, ['module.helpdesk.access']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('helpdesk.tickets.index'))
            ->assertRedirect('/')
            ->assertSessionHas('not_permitted');
    }

    public function test_user_without_module_access_permission_is_forbidden(): void
    {
        $roleId = $this->createRole('QA Helpdesk sans accès module', true, ['helpdesk-ticket-view']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('helpdesk.tickets.index'))
            ->assertForbidden();
    }

    public function test_inactive_role_is_forbidden(): void
    {
        $roleId = $this->createRole(
            'QA Helpdesk rôle inactif',
            false,
            ['module.helpdesk.access', 'helpdesk-ticket-view']
        );
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('helpdesk.tickets.index'))
            ->assertForbidden();
    }

    public function test_dashboard_only_requires_module_access(): void
    {
        $roleId = $this->createRole('QA Helpdesk dashboard', true, ['module.helpdesk.access']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)
            ->get(route('helpdesk.dashboard'))
            ->assertOk();
    }
}
