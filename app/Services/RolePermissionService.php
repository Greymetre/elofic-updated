<?php

namespace App\Services;

use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Database side of roles & permissions.
 *
 * Users in this CRM also carry a *direct* copy of their roles' permissions
 * (UsersController / imports call givePermissionTo with the role's set), so
 * any change to a role must be pushed down to its users – otherwise
 * unticking a permission on a role would have no effect.
 */
class RolePermissionService
{
    public function __construct(private PermissionCatalog $catalog)
    {
    }

    public static function make(): self
    {
        return new self(PermissionCatalog::fromConfig());
    }

    /**
     * Bring the permissions table in line with the catalog.
     *
     * @return array<string, array<int,string>> log of what changed, by step
     */
    public function syncCatalog(bool $applyRoleDefaults, bool $dryRun = false): array
    {
        $guard = $this->catalog->guard();
        $log = ['guards' => [], 'renamed' => [], 'created' => [], 'role_defaults' => []];

        DB::beginTransaction();
        try {
            // 1. Permissions/roles saved with the wrong guard ("web", "App\Models\User")
            //    can never match a user – move them to the users guard.
            foreach (DB::table('permissions')->where('guard_name', '!=', $guard)->get() as $p) {
                $target = DB::table('permissions')->where('name', $p->name)->where('guard_name', $guard)->first();
                if ($target) {
                    $this->mergePermission($p->id, $target->id);
                    $log['guards'][] = "permission {$p->name}: merged {$p->guard_name} copy into {$guard}";
                } else {
                    DB::table('permissions')->where('id', $p->id)->update(['guard_name' => $guard]);
                    $log['guards'][] = "permission {$p->name}: {$p->guard_name} → {$guard}";
                }
            }
            foreach (DB::table('roles')->where('guard_name', '!=', $guard)->get() as $r) {
                $target = DB::table('roles')->where('name', $r->name)->where('guard_name', $guard)->first();
                if ($target) {
                    $this->mergeRole($r->id, $target->id);
                    $log['guards'][] = "role {$r->name}: merged {$r->guard_name} copy into {$guard}";
                } else {
                    DB::table('roles')->where('id', $r->id)->update(['guard_name' => $guard]);
                    $log['guards'][] = "role {$r->name}: {$r->guard_name} → {$guard}";
                }
            }

            // 2. Fix misspelled names. Renaming keeps the id, so every role and
            //    user that had the old permission keeps it.
            foreach ($this->catalog->renames() as $old => $new) {
                $from = DB::table('permissions')->where('name', $old)->where('guard_name', $guard)->first();
                if (!$from) {
                    continue;
                }
                $to = DB::table('permissions')->where('name', $new)->where('guard_name', $guard)->first();
                if ($to) {
                    $this->mergePermission($from->id, $to->id);
                    $log['renamed'][] = "{$old} → {$new} (merged)";
                } else {
                    DB::table('permissions')->where('id', $from->id)->update(['name' => $new, 'updated_at' => now()]);
                    $log['renamed'][] = "{$old} → {$new}";
                }
            }

            // 3. Create every permission the code checks but the DB lacks.
            $existing = DB::table('permissions')->where('guard_name', $guard)->pluck('id', 'name');
            $missing = array_values(array_filter($this->catalog->names(), fn ($n) => !isset($existing[$n])));
            if ($missing) {
                $now = now();
                DB::table('permissions')->insert(array_map(
                    fn ($n) => ['name' => $n, 'guard_name' => $guard, 'created_at' => $now, 'updated_at' => $now],
                    $missing
                ));
                $log['created'] = $missing;
            }

            // 4. Baseline permissions per role (additive only).
            if ($applyRoleDefaults) {
                $ids = DB::table('permissions')->where('guard_name', $guard)->pluck('id', 'name');
                $touched = [];
                foreach (DB::table('roles')->where('guard_name', $guard)->get() as $role) {
                    $defaults = $this->catalog->defaultsForRole($role->name);
                    if ($defaults === null) {
                        $log['role_defaults'][] = "{$role->name}: no defaults in catalog, left unchanged";
                        continue;
                    }
                    $want = array_values(array_filter(array_map(fn ($n) => $ids[$n] ?? null, $defaults)));
                    $have = DB::table('role_has_permissions')->where('role_id', $role->id)->pluck('permission_id')->all();
                    $add = array_values(array_diff($want, $have));
                    if ($add) {
                        DB::table('role_has_permissions')->insert(array_map(
                            fn ($pid) => ['permission_id' => $pid, 'role_id' => $role->id],
                            $add
                        ));
                        $touched[] = $role->id;
                    }
                    $log['role_defaults'][] = "{$role->name}: +" . count($add) . ' (now ' . (count($have) + count($add)) . ')';
                }
                if ($touched) {
                    $this->syncUsersOfRoles($touched);
                }
            }

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->forgetCache();

        return $log;
    }

    /**
     * Replace a role's permissions. When the editor is not a superadmin they
     * can only grant or revoke permissions they hold themselves; the rest of
     * the role's permissions are left exactly as they were.
     *
     * @param int[]      $permissionIds requested final set
     * @param int[]|null $grantable     ids the editor may change (null = all)
     */
    public function setRolePermissions(Role $role, array $permissionIds, ?array $grantable = null): void
    {
        $permissionIds = array_map('intval', $permissionIds);

        if ($grantable !== null) {
            $current = $role->permissions()->pluck('id')->all();
            $grantable = array_map('intval', $grantable);
            $permissionIds = array_merge(
                array_intersect($permissionIds, $grantable),
                array_diff($current, $grantable)
            );
        }

        // Only keep ids that really exist for this guard.
        $valid = DB::table('permissions')
            ->where('guard_name', $role->guard_name)
            ->whereIn('id', array_unique($permissionIds))
            ->pluck('id')->all();

        DB::transaction(function () use ($role, $valid) {
            $role->permissions()->sync($valid);
            $this->syncUsersOfRoles([$role->id]);
        });

        $this->forgetCache();
    }

    /**
     * Make each user's direct permissions equal the union of their roles'
     * permissions (same rule UsersController@update already applies).
     */
    public function syncUsersOfRoles(array $roleIds): void
    {
        $type = User::class;

        DB::table('model_has_roles')
            ->whereIn('role_id', $roleIds)
            ->where('model_type', $type)
            ->distinct()
            ->orderBy('model_id')
            ->pluck('model_id')
            ->chunk(500)
            ->each(function ($userIds) use ($type) {
                $userIds = $userIds->all();

                DB::table('model_has_permissions')
                    ->where('model_type', $type)
                    ->whereIn('model_id', $userIds)
                    ->delete();

                DB::table('model_has_permissions')->insertUsing(
                    ['permission_id', 'model_type', 'model_id'],
                    DB::table('model_has_roles as mhr')
                        ->join('role_has_permissions as rhp', 'rhp.role_id', '=', 'mhr.role_id')
                        ->where('mhr.model_type', $type)
                        ->whereIn('mhr.model_id', $userIds)
                        ->select('rhp.permission_id', 'mhr.model_type', 'mhr.model_id')
                        ->distinct()
                );
            });
    }

    public function forgetCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    // ------------------------------------------------------------------

    /** Move every assignment of permission $from onto $to, then drop $from. */
    private function mergePermission(int $from, int $to): void
    {
        foreach (['role_has_permissions', 'model_has_permissions'] as $table) {
            $rows = DB::table($table)->where('permission_id', $from)->get();
            foreach ($rows as $row) {
                $row = (array) $row;
                $row['permission_id'] = $to;
                DB::table($table)->insertOrIgnore($row);
            }
            DB::table($table)->where('permission_id', $from)->delete();
        }
        DB::table('permissions')->where('id', $from)->delete();
    }

    /** Move users and permissions of role $from onto $to, then drop $from. */
    private function mergeRole(int $from, int $to): void
    {
        foreach (['role_has_permissions', 'model_has_roles'] as $table) {
            foreach (DB::table($table)->where('role_id', $from)->get() as $row) {
                $row = (array) $row;
                $row['role_id'] = $to;
                DB::table($table)->insertOrIgnore($row);
            }
            DB::table($table)->where('role_id', $from)->delete();
        }
        DB::table('roles')->where('id', $from)->delete();
    }
}
