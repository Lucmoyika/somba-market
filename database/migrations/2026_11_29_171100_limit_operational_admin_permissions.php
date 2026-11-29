<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $defaultAdminPermissions = [
            'vendors.view',
            'vendors.create',
            'vendors.update',
            'vendors.delete',
            'stores.view',
            'stores.update',
            'products.view',
            'products.update',
            'stores.moderate',
            'products.moderate',
            'catalog.categories.manage',
        ];
        $role = DB::table($tableNames['roles'])
            ->where('name', 'admin')
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            return;
        }

        foreach ($defaultAdminPermissions as $permissionName) {
            DB::table($tableNames['permissions'])->insertOrIgnore([
                'name' => $permissionName,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissionIds = DB::table($tableNames['permissions'])
            ->where('guard_name', 'web')
            ->whereIn('name', $defaultAdminPermissions)
            ->pluck('id');

        DB::table($tableNames['role_has_permissions'])
            ->where('role_id', $role->id)
            ->delete();

        foreach ($permissionIds as $permissionId) {
            DB::table($tableNames['role_has_permissions'])->insert([
                'permission_id' => $permissionId,
                'role_id' => $role->id,
            ]);
        }
    }

    public function down(): void
    {
        $tableNames = config('permission.table_names');
        $role = DB::table($tableNames['roles'])
            ->where('name', 'admin')
            ->where('guard_name', 'web')
            ->first();

        if (! $role) {
            return;
        }

        $permissionIds = DB::table($tableNames['permissions'])
            ->where('guard_name', 'web')
            ->pluck('id');

        DB::table($tableNames['role_has_permissions'])
            ->where('role_id', $role->id)
            ->delete();

        foreach ($permissionIds as $permissionId) {
            DB::table($tableNames['role_has_permissions'])->insert([
                'permission_id' => $permissionId,
                'role_id' => $role->id,
            ]);
        }
    }
};
