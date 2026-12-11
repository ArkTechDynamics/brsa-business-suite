<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'module.realestate.access',
        'realestate-property-view',
        'realestate-property-create',
        'realestate-property-edit',
        'realestate-property-delete',
        'realestate-unit-manage',
        'realestate-owner-manage',
        'realestate-tenant-manage',
        'realestate-mandate-manage',
        'realestate-lease-view',
        'realestate-lease-create',
        'realestate-lease-edit',
        'realestate-lease-terminate',
        'realestate-rent-view',
        'realestate-rent-generate',
        'realestate-payment-record',
        'realestate-collection-manage',
        'realestate-inspection-manage',
        'realestate-maintenance-manage',
        'realestate-owner-statement-manage',
        'realestate-commission-view',
        'realestate-report-view',
        'realestate-settings-manage',
    ];

    public function up(): void
    {
        $roleIds = DB::transaction(function () {
            foreach (self::PERMISSIONS as $name) {
                DB::table('permissions')->updateOrInsert(
                    ['name' => $name, 'guard_name' => 'web'],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            $permissionIds = DB::table('permissions')->whereIn('name', self::PERMISSIONS)
                ->where('guard_name', 'web')->pluck('id');
            // Rôles 1 (Admin), 2 (Direction) et 8 (Opérations) pour le MVP.
            $roleIds = DB::table('roles')->whereIn('id', [1, 2, 8])->pluck('id');
            foreach ($roleIds as $roleId) {
                foreach ($permissionIds as $permissionId) {
                    DB::table('role_has_permissions')->updateOrInsert([
                        'role_id' => $roleId, 'permission_id' => $permissionId,
                    ]);
                }
            }

            return $roleIds;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ($roleIds as $roleId) {
            app(\App\Services\PermissionService::class)->clearRolePermissionsCache($roleId);
        }
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('permissions')->whereIn('name', self::PERMISSIONS)
                ->where('guard_name', 'web')->pluck('id');
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
