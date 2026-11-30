<?php

namespace App\Http\Controllers;
ini_set('max_execution_time', 18000);
set_time_limit(18000);

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;

use DataTables;
use Excel;
use Gate;
use App\Models\User;
use App\Imports\RoleImport;
use App\Exports\RoleExport;
use App\Exports\RoleTemplate;
use App\Http\Requests\MassDestroyRoleRequest;
use App\Services\RolePermissionService;
use App\Support\PermissionCatalog;

class RolesController extends Controller
{
    private const SUPERADMIN = 'superadmin';

    public function __construct()
    {
        $this->middleware('auth');
        $this->roles = new Role();
        $this->users = new User();
    }

    /** Roles & Permissions screen (and the legacy DataTables JSON). */
    public function index(Request $request)
    {
        abort_if(Gate::denies('role_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax() && $request->has('draw')) {
            $data = $this->visibleRoles()->latest();

            return Datatables::of($data)
                ->addIndexColumn()
                ->editColumn('created_at', fn ($r) => isset($r->created_at) ? showdatetimeformat($r->created_at) : '')
                ->addColumn('action', fn ($r) => '<a href="' . url('roles?role=' . $r->id) . '" class="btn btn-info btn-just-icon btn-sm"><i class="material-icons">edit</i></a>')
                ->rawColumns(['action'])
                ->make(true);
        }

        $catalog = PermissionCatalog::fromConfig();
        $guard = $catalog->guard();

        $idsByName = Permission::where('guard_name', $guard)->orderBy('name')->pluck('id', 'name')->all();
        $matrix = $catalog->matrix($idsByName);

        $roles = $this->visibleRoles()->orderBy('id')->get(['id', 'name']);
        $roleIds = $roles->pluck('id');

        $rolePermissions = DB::table('role_has_permissions')
            ->whereIn('role_id', $roleIds)
            ->get(['role_id', 'permission_id'])
            ->groupBy('role_id')
            ->map(fn ($rows) => $rows->pluck('permission_id')->all());

        $userCounts = DB::table('model_has_roles')
            ->whereIn('role_id', $roleIds)
            ->where('model_type', User::class)
            ->selectRaw('role_id, COUNT(DISTINCT model_id) as total')
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        $rolesData = $roles->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'users' => (int) ($userCounts[$r->id] ?? 0),
            'permissions' => array_map('intval', $rolePermissions[$r->id] ?? []),
            'locked' => $this->isLocked($r),
        ])->values();

        $isSuperadmin = $this->isSuperadmin();

        return view('roles.index', [
            'matrix' => $matrix,
            'columns' => PermissionCatalog::COLUMNS,
            'rolesData' => $rolesData,
            'grantable' => $isSuperadmin ? null : $this->grantableIds(),
            'selectedRole' => (int) $request->query('role', 0),
            'can' => [
                'create' => Gate::allows('role_create'),
                'edit' => Gate::allows('role_edit'),
                'delete' => Gate::allows('role_delete'),
            ],
        ]);
    }

    public function create()
    {
        abort_if(Gate::denies('role_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return redirect()->route('roles.index');
    }

    public function store(Request $request)
    {
        abort_if(Gate::denies('role_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $guard = PermissionCatalog::fromConfig()->guard();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('guard_name', $guard)],
            'copy_from' => ['nullable', 'integer'],
        ]);

        $role = Role::create(['name' => trim($data['name']), 'guard_name' => $guard]);

        // Optionally start from another role's permissions.
        if (!empty($data['copy_from']) && ($source = $this->visibleRoles()->find($data['copy_from']))) {
            $ids = $source->permissions()->pluck('id')->all();
            if (!$this->isSuperadmin()) {
                $ids = array_values(array_intersect($ids, $this->grantableIds()));
            }
            $role->permissions()->sync($ids);
            RolePermissionService::make()->forgetCache();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Role created',
                'role' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'users' => 0,
                    'permissions' => array_map('intval', $role->permissions()->pluck('id')->all()),
                    'locked' => false,
                ],
            ]);
        }

        return redirect()->route('roles.index', ['role' => $role->id])->with('success', 'Role created successfully');
    }

    public function edit(Role $role)
    {
        abort_if(Gate::denies('role_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return redirect()->route('roles.index', ['role' => $role->id]);
    }

    public function update(Request $request, Role $role)
    {
        abort_if(Gate::denies('role_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        abort_if($this->isLocked($role), Response::HTTP_FORBIDDEN, 'This role cannot be edited');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->where('guard_name', $role->guard_name)->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer'],
        ]);

        // Never rename the superadmin role – code checks hasRole('superadmin').
        if (strcasecmp($role->name, self::SUPERADMIN) !== 0) {
            $role->name = trim($data['name']);
            $role->save();
        }

        RolePermissionService::make()->setRolePermissions(
            $role,
            $data['permissions'] ?? [],
            $this->isSuperadmin() ? null : $this->grantableIds()
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Permissions saved',
                'role' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions' => array_map('intval', $role->permissions()->pluck('id')->all()),
                ],
            ]);
        }

        return redirect()->route('roles.index', ['role' => $role->id])->with('success', 'Permissions saved');
    }

    public function show(Role $role)
    {
        abort_if(Gate::denies('role_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return redirect()->route('roles.index', ['role' => $role->id]);
    }

    public function destroy(Request $request, Role $role)
    {
        abort_if(Gate::denies('role_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        abort_if($this->isLocked($role) || strcasecmp($role->name, self::SUPERADMIN) === 0, Response::HTTP_FORBIDDEN, 'This role cannot be removed');

        $users = DB::table('model_has_roles')->where('role_id', $role->id)->count();
        if ($users > 0) {
            $msg = "{$role->name} is assigned to {$users} user(s). Move them to another role first.";
            return $request->wantsJson()
                ? response()->json(['message' => $msg], Response::HTTP_UNPROCESSABLE_ENTITY)
                : back()->withErrors($msg);
        }

        $role->delete();
        RolePermissionService::make()->forgetCache();

        return $request->wantsJson()
            ? response()->json(['message' => 'Role removed'])
            : redirect()->route('roles.index');
    }

    public function massDestroy(MassDestroyRoleRequest $request)
    {
        Role::whereIn('id', request('ids'))
            ->where('name', '!=', self::SUPERADMIN)
            ->whereNotIn('id', DB::table('model_has_roles')->select('role_id'))
            ->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function upload(Request $request)
    {
        abort_if(Gate::denies('role_upload'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        Excel::import(new RoleImport, request()->file('import_file'));
        return back();
    }

    public function download()
    {
        abort_if(Gate::denies('role_download'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        return Excel::download(new RoleExport, 'roles.xlsx');
    }

    public function template()
    {
        abort_if(Gate::denies('role_template'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if (ob_get_contents()) ob_end_clean();
        ob_start();
        return Excel::download(new RoleTemplate, 'roles.xlsx');
    }

    /** Legacy bulk matrix save: permissions[role_id] => [permission_ids]. */
    public function savePermissions(Request $request)
    {
        abort_if(Gate::denies('role_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $service = RolePermissionService::make();
        $grantable = $this->isSuperadmin() ? null : $this->grantableIds();

        foreach ((array) $request->input('permissions', []) as $roleId => $permissionIds) {
            $role = $this->visibleRoles()->find($roleId);
            if ($role && !$this->isLocked($role)) {
                $service->setRolePermissions($role, (array) $permissionIds, $grantable);
            }
        }

        return redirect()->back()->with('success', 'Permissions updated successfully');
    }

    // ------------------------------------------------------------------

    private function isSuperadmin(): bool
    {
        return auth()->user()->roles->contains(fn ($r) => strcasecmp($r->name, self::SUPERADMIN) === 0);
    }

    /** Non-superadmins never see the superadmin role. */
    private function visibleRoles()
    {
        $query = Role::query()->where('guard_name', PermissionCatalog::fromConfig()->guard());

        return $this->isSuperadmin() ? $query : $query->where('name', '!=', self::SUPERADMIN);
    }

    /** Superadmin role (for non-superadmins) and the editor's own roles are read-only. */
    private function isLocked(Role $role): bool
    {
        if ($this->isSuperadmin()) {
            return false;
        }

        return strcasecmp($role->name, self::SUPERADMIN) === 0
            || auth()->user()->roles->contains('id', $role->id);
    }

    /** Permission ids the current user may grant/revoke (the ones they have). */
    private function grantableIds(): array
    {
        return array_map('intval', auth()->user()->getAllPermissions()->pluck('id')->all());
    }
}
