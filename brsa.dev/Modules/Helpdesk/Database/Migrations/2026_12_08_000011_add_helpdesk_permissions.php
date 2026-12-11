<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'module.helpdesk.access',
        'helpdesk-ticket-view',
        'helpdesk-ticket-create',
        'helpdesk-ticket-reply',
        'helpdesk-ticket-assign',
        'helpdesk-ticket-manage',
        'helpdesk-ticket-delete',
        'helpdesk-sla-manage',
        'helpdesk-kb-view',
        'helpdesk-kb-manage',
        'helpdesk-report-view',
        'helpdesk-settings-manage',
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
            // Rôles 1 (Admin), 2 (Direction) et 8 (Support / opérations)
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
