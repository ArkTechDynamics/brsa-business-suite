<?php

namespace Tests\Support;

use App\Models\User;
use App\Services\ModuleRegistry;
use Illuminate\Support\Facades\DB;

/**
 * Données minimales pour rendre les pages des modules BRSA sans toucher à la
 * base de développement : paramètres généraux, devise, rôles et permissions.
 */
trait BrsaModuleFixtures
{
    protected function seedCoreSettings(): void
    {
        if (DB::table('general_settings')->count() === 0) {
            DB::table('general_settings')->insert([
                'site_title' => 'BRSA QA',
                'currency' => 1,
                'staff_access' => 'all',
                'date_format' => 'd-m-Y',
                'theme' => 'default',
                'currency_position' => 'prefix',
                'company_name' => 'BRSA QA',
                'timezone' => 'Africa/Dakar',
                'is_rtl' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (DB::table('currencies')->count() === 0) {
            DB::table('currencies')->insert([
                'id' => 1,
                'name' => 'Franc CFA',
                'code' => 'XOF',
                'symbol' => 'FCFA',
                'exchange_rate' => 1,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    protected function grantPermissions(int $roleId, array $permissionNames): void
    {
        foreach (array_unique($permissionNames) as $name) {
            $permissionId = DB::table('permissions')
                ->where('name', $name)
                ->where('guard_name', 'web')
                ->value('id');

            if (!$permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('role_has_permissions')->updateOrInsert([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ]);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function createRole(
        string $name = 'QA Role',
        bool $active = true,
        array $permissions = [],
        ?int $id = null
    ): int {
        $attributes = [
            'name' => $name,
            'description' => 'Rôle créé par la suite QA.',
            'is_active' => $active ? 1 : 0,
            'guard_name' => 'web',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if ($id !== null) {
            $attributes['id'] = $id;
            DB::table('roles')->insert($attributes);

            $roleId = $id;
        } else {
            $roleId = DB::table('roles')->insertGetId($attributes);
        }

        $this->grantPermissions($roleId, $permissions);

        return $roleId;
    }

    protected function createUser(int $roleId, array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'QA User',
            'email' => 'qa-' . uniqid() . '@example.test',
            'password' => bcrypt('password'),
            'phone' => '770000000',
            'role_id' => $roleId,
            'is_active' => 1,
            'is_deleted' => 0,
        ], $overrides));
    }

    /**
     * Utilisateur avec un jeu de permissions sur mesure.
     */
    protected function userWithPermissions(array $permissionNames, array $overrides = []): User
    {
        $roleId = $this->createRole('QA Custom', true, $permissionNames);

        return $this->createUser($roleId, $overrides);
    }

    /**
     * Utilisateur disposant de toutes les permissions d'un module (accès +
     * permissions de routes) telles que déclarées dans ModuleRegistry.
     */
    protected function userWithModule(string $module, array $extraPermissions = [], array $overrides = []): User
    {
        $roleId = $this->createRole(
            'QA ' . ucfirst($module),
            true,
            array_merge(ModuleRegistry::permissionNames($module), $extraPermissions)
        );

        return $this->createUser($roleId, $overrides);
    }
}
