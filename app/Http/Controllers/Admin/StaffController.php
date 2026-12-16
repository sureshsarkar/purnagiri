<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffActivityLog;
use App\Models\User;
use App\Services\AccessService;
use App\Services\PermissionCatalog;
use App\Services\StaffService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function __construct(private StaffService $staff, private AccessService $access) {}

    public function index(Request $request)
    {
        $users = User::query()->with('roles')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('full_name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%')
                ->orWhere('employee_id', 'like', '%'.$request->q.'%')->orWhere('mobile_number', 'like', '%'.$request->q.'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('account_status', $request->status), fn ($q) => $q->where('account_status', '!=', 'archived'))
            ->when($request->filled('role'), fn ($q) => $q->role($request->role))
            ->orderBy('id')->paginate(25)->withQueryString();

        return view('admin.staff.index', ['users' => $users, 'roles' => Role::orderBy('name')->pluck('name')]);
    }

    public function create(Request $request)
    {
        return view('admin.staff.form', $this->formData($request, new User(['account_status' => 'active', 'data_access_scope' => 'own'])));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(null));
        $actor = $request->user();
        $user = $this->staff->create($actor, $data + ['account_status' => $data['account_status']], $request->file('profile_photo'));
        $this->staff->syncOverrides($actor, $user, $this->overridesInput($request));

        return redirect()->route('admin.staff.show', $user)->with('success', 'Staff account created. Employee ID: '.$user->employee_id.'. They must change the password at first login.');
    }

    public function show(User $user)
    {
        $logs = StaffActivityLog::where('user_id', $user->id)->latest('id')->limit(15)->get();
        $effective = $user->isSuperAdmin() ? ['*' => true] : $this->access->effective($user);

        return view('admin.staff.show', ['u' => $user->load('roles', 'creator'), 'logs' => $logs, 'effective' => $effective,
            'overrides' => $user->overrides()->with('permission')->get()]);
    }

    public function edit(Request $request, User $user)
    {
        return view('admin.staff.form', $this->formData($request, $user));
    }

    public function update(Request $request, User $user)
    {
        $actor = $request->user();
        $this->staff->assertManageable($actor, $user);
        $data = $request->validate($this->rules($user));
        $newPassword = null;
        if ($actor->isSuperAdmin() && $request->filled('new_password')) {
            $newPassword = $request->validate(['new_password' => ['required', 'confirmed', Password::min(6)]])['new_password'];
        }
        $this->staff->update($actor, $user, $data, $request->file('profile_photo'));
        if ($newPassword !== null) {
            $this->staff->resetPassword($actor, $user, $newPassword, $request->boolean('must_change'));
        }
        if (($data['role'] ?? null) !== ($user->getRoleNames()->first())) {
            $this->staff->assignRole($actor, $user, $data['role'] ?? null);
        }
        if ($data['data_access_scope'] !== $user->data_access_scope) {
            $this->staff->setScope($actor, $user, $data['data_access_scope']);
        }

        return redirect()->route('admin.staff.show', $user)->with('success', 'Staff details updated.'.($newPassword !== null ? ' Password changed and their active sessions were signed out.' : ''));
    }

    public function status(Request $request, User $user)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'inactive', 'blocked'])]]);
        $this->staff->setStatus($request->user(), $user, $data['status']);

        return back()->with('success', 'Account status updated'.($data['status'] !== 'active' ? ' and all active sessions were revoked.' : '.'));
    }

    public function archive(Request $request, User $user)
    {
        $this->staff->setStatus($request->user(), $user, 'archived');

        return redirect()->route('admin.staff.index')->with('success', 'Staff account archived.');
    }

    public function resetPassword(Request $request, User $user)
    {
        // Only the Super Admin may choose the new password; everyone else with the permission gets a generated one.
        if ($request->user()->isSuperAdmin() && $request->filled('password')) {
            $data = $request->validate(['password' => ['required', 'confirmed', Password::min(6)]]);
            $this->staff->resetPassword($request->user(), $user, $data['password'], $request->boolean('must_change'));

            return back()->with('success', 'Staff password changed. All their active sessions were signed out.'.($request->boolean('must_change') ? ' They must change it at next login.' : ''));
        }
        $temp = $this->staff->resetPassword($request->user(), $user);

        // Shown exactly once; never stored in plain text or logs.
        return back()->with('success', 'Password reset. Temporary password (shown once): '.$temp.' — the staff member must change it at next login.');
    }

    public function revoke(Request $request, User $user)
    {
        $this->staff->assertManageable($request->user(), $user);
        $n = $this->staff->revokeSessions($user);

        return back()->with('success', 'Sessions revoked ('.$n.').');
    }

    /** Matrix page: role grants + per-user allow/deny overrides. */
    public function permissions(Request $request, User $user)
    {
        $roleGrants = $user->roles->flatMap->permissions->pluck('name')->unique()->values()->all();
        $overrides = $user->overrides()->with('permission')->get()->mapWithKeys(fn ($o) => [$o->permission->name => $o->effect])->all();

        return view('admin.staff.permissions', [
            'u' => $user, 'matrix' => PermissionCatalog::matrix(), 'roleGrants' => $roleGrants, 'overrides' => $overrides,
            'grantable' => $this->access->grantable($request->user()), 'canEdit' => $request->user()->hasAccess('permissions.manage') && ! $user->isSuperAdmin() && ! $request->user()->is($user),
        ]);
    }

    public function updatePermissions(Request $request, User $user)
    {
        $this->staff->syncOverrides($request->user(), $user, $this->overridesInput($request));

        return redirect()->route('admin.staff.permissions', $user)->with('success', 'Individual permissions saved. They apply from the staff member\'s next request.');
    }

    public function individual(Request $request)
    {
        $users = User::with('roles')->withCount('overrides')->where('account_status', '!=', 'archived')->orderBy('id')->paginate(30);

        return view('admin.staff.individual', ['users' => $users]);
    }

    /* ----------------------------------------------------------------- */

    private function overridesInput(Request $request): array
    {
        $in = $request->input('overrides', []);

        return is_array($in) ? array_map(fn ($v) => is_string($v) ? $v : '', $in) : [];
    }

    private function formData(Request $request, User $user): array
    {
        $actor = $request->user();
        if ($user->exists) {
            $this->staff->assertManageable($actor, $user);
        }
        $roles = Role::where('name', '!=', config('access.super_role'))->with('permissions')->orderBy('name')->get()
            ->filter(fn ($r) => ! array_diff($r->permissions->pluck('name')->all(), $this->access->grantable($actor)));

        return ['u' => $user, 'roles' => $roles, 'canScope' => $actor->isSuperAdmin() || $actor->data_access_scope === 'all'];
    }

    private function rules(?User $user): array
    {
        return [
            'full_name' => ['required', 'string', 'min:3', 'max:120', "regex:/^[\p{L}\p{M}\s.'-]+$/u"],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'mobile_number' => ['required', 'digits:10'],
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'address' => ['nullable', 'string', 'max:500'],
            'designation' => ['nullable', 'string', 'max:100'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'role' => ['nullable', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web'), Rule::notIn([config('access.super_role')])],
            'data_access_scope' => ['required', Rule::in(array_keys(User::SCOPES))],
            'account_status' => [$user ? 'nullable' : 'required', Rule::in(['active', 'inactive'])],
        ] + ($user ? [] : ['password' => ['required', 'confirmed', Password::min(6)]]);
    }
}
