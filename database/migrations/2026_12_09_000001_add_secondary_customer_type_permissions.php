<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Per-type permissions for Mechanic / Garage / Retailer / Workshop customers
 * (create, edit, show, delete, active, upload, download, template).
 *
 * These screens used the generic customer_* permissions until now. To keep
 * everyone's current access, every role and user that has a generic
 * customer_<action> permission also gets <type>_customer_<action>.
 * After this, each type can be granted or revoked separately.
 */
return new class extends Migration
{
    private const TYPES = ['mechanic_customer', 'garages_customer', 'retailers_customer', 'workshops_customer'];

    private const ACTIONS = ['create', 'edit', 'show', 'delete', 'active', 'upload', 'download', 'template'];

    private const GUARD = 'users';

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::TYPES as $type) {
            // The menu permission already exists in most databases; make sure.
            Permission::firstOrCreate(['name' => "{$type}_access", 'guard_name' => self::GUARD]);

            foreach (self::ACTIONS as $action) {
                $new = Permission::firstOrCreate(['name' => "{$type}_{$action}", 'guard_name' => self::GUARD]);

                $generic = DB::table('permissions')
                    ->where('name', "customer_{$action}")
                    ->where('guard_name', self::GUARD)
                    ->value('id');

                if (! $generic) {
                    continue;
                }

                // Roles that have the generic permission.
                $roleIds = DB::table('role_has_permissions')->where('permission_id', $generic)->pluck('role_id');
                foreach ($roleIds as $roleId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $new->id,
                        'role_id' => $roleId,
                    ]);
                }

                // Users (or other models) that have it directly.
                $models = DB::table('model_has_permissions')->where('permission_id', $generic)->get(['model_type', 'model_id']);
                foreach ($models as $model) {
                    DB::table('model_has_permissions')->insertOrIgnore([
                        'permission_id' => $new->id,
                        'model_type' => $model->model_type,
                        'model_id' => $model->model_id,
                    ]);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::TYPES as $type) {
            foreach (self::ACTIONS as $action) {
                // Deleting the permission also removes its role/user rows (FK cascade).
                Permission::where('name', "{$type}_{$action}")->where('guard_name', self::GUARD)->delete();
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
