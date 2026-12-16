<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AccessService;
use App\Services\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index()
    {
        return view('admin.roles.index', ['roles' => Role::withCount(['users', 'permissions'])->orderBy('id')->get(), 'super' => config('access.super_role')]);
    }

    public function create(Request $request)
    {
        return view('admin.roles.form', $this->formData($request, new Role));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[\pL\pN\s&\-]+$/u', Rule::unique('roles', 'name')->where('guard_name', 'web'), Rule::notIn([config('access.super_role')])],
        ]);
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($this->requested($request, []));
        $this->access->forget();
        AuditLog::record('role.created', $role, [], [], ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()]);

        return redirect()->route('admin.roles.index')->with('success', 'Role created.');
    }

    public function edit(Request $request, Role $role)
    {
        $this->assertEditable($request, $role, false);

        return view('admin.roles.form', $this->formData($request, $role));
    }

    public function permissions(Request $request, Role $role)
    {
        return redirect()->route('admin.roles.edit', $role);
    }

    public function update(Request $request, Role $role)
    {
        $this->assertEditable($request, $role);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[\pL\pN\s&\-]+$/u', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($role->id), Rule::notIn([config('access.super_role')])],
        ]);
        $old = ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()];
        $role->update(['name' => $data['name']]);
        // Permissions the actor cannot grant are left exactly as they were.
        $role->syncPermissions($this->requested($request, $role->permissions->pluck('name')->all()));
        $this->access->forget();
        AuditLog::record('permission.role_updated', $role, [], $old, ['name' => $role->name, 'permissions' => $role->fresh()->permissions->pluck('name')->all()]);

        return redirect()->route('admin.roles.index')->with('success', 'Role updated. Changes apply from each staff member\'s next request.');
    }

    public function destroy(Request $request, Role $role)
    {
        $this->assertEditable($request, $role);
        if ($role->users()->exists()) {
            throw ValidationException::withMessages(['role' => 'This role is assigned to staff. Reassign them first.']);
        }
        AuditLog::record('role.deleted', $role, ['name' => $role->name]);
        $role->delete();
        $this->access->forget();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted.');
    }

    /** Module Permissions page: the catalogue stored in MySQL and which roles hold each permission. */
    public function catalog()
    {
        $roles = Role::with('permissions')->orderBy('id')->get();
        $rows = Permission::where('guard_name', 'web')->orderBy('name')->get()->groupBy(fn ($p) => explode('.', $p->name)[0]);

        return view('admin.roles.catalog', ['rows' => $rows, 'roles' => $roles, 'modules' => config('access.modules'), 'actions' => config('access.actions')]);
    }

    public function sync(Request $request)
    {
        PermissionCatalog::sync();
        $this->access->forget();
        AuditLog::record('permission.catalog_synced');

        return back()->with('success', 'Permission catalogue synchronised with the database.');
    }

    /* ------------------------------------------------------------------ */

    private function assertEditable(Request $request, Role $role, bool $mustManage = true): void
    {
        abort_if($role->name === config('access.super_role'), 403);
        $actor = $request->user();
        // You may not edit a role you yourself hold (self-escalation) unless you are the Super Admin.
        abort_if(! $actor->isSuperAdmin() && $actor->hasRole($role->name), 403);
        if ($mustManage) {
            abort_unless($actor->hasAccess('roles.manage'), 403);
        }
    }

    /** Submitted names ∩ real permissions ∩ what the actor may grant, plus untouched ones the actor cannot grant. */
    private function requested(Request $request, array $existing): array
    {
        $actor = $request->user();
        $grantable = $this->access->grantable($actor);
        $in = array_filter((array) $request->input('permissions', []), 'is_string');
        $valid = Permission::where('guard_name', 'web')->whereIn('name', $in)->pluck('name')->all();
        $kept = array_diff($existing, $grantable);

        return array_values(array_unique(array_merge(array_intersect($valid, $grantable), $kept)));
    }

    private function formData(Request $request, Role $role): array
    {
        $roles = Role::with('permissions')->where('name', '!=', config('access.super_role'))->get()
            ->mapWithKeys(fn ($r) => [$r->name => $r->permissions->pluck('name')->all()])->all();

        return ['role' => $role, 'matrix' => PermissionCatalog::matrix(), 'selected' => $role->exists ? $role->permissions->pluck('name')->all() : [],
            'grantable' => $this->access->grantable($request->user()), 'roleMap' => $roles];
    }
}
