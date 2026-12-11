<?php

namespace Tests\Unit\BrsaModules\Portal;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class PortalTestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // La base de test n'est pas seedée : garantir le rôle client et ses
        // permissions portail (les permissions sont créées par les migrations).
        if (! \Illuminate\Support\Facades\DB::table('roles')->where('id', 5)->exists()) {
            \Illuminate\Support\Facades\DB::table('roles')->insert([
                'id' => 5,
                'name' => 'Customer',
                'guard_name' => 'web',
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissionIds = \Illuminate\Support\Facades\DB::table('permissions')
            ->where('name', 'module.portal.access')
            ->orWhere('name', 'like', 'portal-%')
            ->pluck('id');

        foreach ($permissionIds as $permissionId) {
            \Illuminate\Support\Facades\DB::table('role_has_permissions')->updateOrInsert([
                'role_id' => 5,
                'permission_id' => $permissionId,
            ]);
        }

        app(\App\Services\PermissionService::class)->clearRolePermissionsCache(5);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function createApplication()
    {
        $app = require dirname(__DIR__, 4) . '/bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        // Le module Portal n'est pas encore activé dans modules_statuses.json :
        // on l'enregistre explicitement pour les tests sans modifier la configuration du projet.
        if (! $app->getProvider(\Modules\Portal\Providers\PortalServiceProvider::class)) {
            $app->register(\Modules\Portal\Providers\PortalServiceProvider::class);
        }

        return $app;
    }
}
