<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'module.portal.access',
        'portal-dashboard-view',
        'portal-transit-view',
        'portal-invoices-view',
        'portal-payments-initiate',
        'portal-documents-view',
        'portal-tickets-view',
        'portal-tickets-create',
        'portal-tickets-reply',
        'portal-profile-manage',
    ];

    /** Rôles 5 (client), 1 (admin) et 2 (direction). */
    private const ROLE_IDS = [5, 1, 2];

    public function up(): void
    {
        $roleIds = DB::transaction(function () {
            foreach (self::PERMISSIONS as $name) {
                DB::table('permissions')->updateOrInsert(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            $permissionIds = DB::table('permissions')
                ->whereIn('name', self::PERMISSIONS)
                ->where('guard_name', 'web')
                ->pluck('id');

            $roleIds = DB::table('roles')->whereIn('id', self::ROLE_IDS)->pluck('id');
            foreach ($roleIds as $roleId) {
                foreach ($permissionIds as $permissionId) {
                    DB::table('role_has_permissions')->updateOrInsert([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }

            return $roleIds;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ($roleIds as $roleId) {
            if (class_exists(\App\Services\PermissionService::class)) {
                app(\App\Services\PermissionService::class)->clearRolePermissionsCache($roleId);
            }
        }
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('permissions')
                ->whereIn('name', self::PERMISSIONS)
                ->where('guard_name', 'web')
                ->pluck('id');
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
