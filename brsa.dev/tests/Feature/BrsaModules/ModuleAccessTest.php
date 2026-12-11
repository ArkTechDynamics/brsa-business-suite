<?php

namespace Tests\Feature\BrsaModules;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\FeatureTestCase;
use Tests\Support\BrsaModuleFixtures;

/**
 * Contrôles transverses : redirection des invités et double verrou
 * « accès module » + « permission de route » sur les modules secondaires.
 */
class ModuleAccessTest extends FeatureTestCase
{
    use BrsaModuleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCoreSettings();
    }

    #[DataProvider('moduleRouteProvider')]
    public function test_guest_is_redirected_to_login(string $module, string $route): void
    {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    #[DataProvider('moduleRouteProvider')]
    public function test_module_access_without_route_permission_is_forbidden_on_json(string $module, string $route): void
    {
        $roleId = $this->createRole('QA ' . $module . ' accès seul', true, ['module.' . $module . '.access']);
        $user = $this->createUser($roleId);

        $this->actingAs($user)->getJson(route($route))->assertForbidden();
    }

    #[DataProvider('moduleRouteProvider')]
    public function test_route_permission_without_module_access_is_forbidden(string $module, string $route): void
    {
        $roleId = $this->createRole('QA ' . $module . ' sans module', true, []);
        $user = $this->createUser($roleId);

        $this->actingAs($user)->get(route($route))->assertForbidden();
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function moduleRouteProvider(): array
    {
        return [
            'transit' => ['transit', 'transit.dossiers.index'],
            'helpdesk' => ['helpdesk', 'helpdesk.tickets.index'],
            'crm' => ['crm', 'crm.leads.index'],
            'realestate' => ['realestate', 'realestate.properties.index'],
            'construction' => ['construction', 'construction.sites.index'],
            'fleet' => ['fleet', 'fleet.vehicles.index'],
            'dms' => ['dms', 'dms.documents.index'],
        ];
    }
}
