<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\StaffPermissionOverride;
use App\Models\StaffRecordAssignment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** All staff / role / permission mutations live here so privilege-escalation rules are enforced in ONE place. */
class StaffService
{
    public function __construct(private AccessService $access) {}

    /* ------------------------------- guards ------------------------------- */

    /** May $actor manage $target at all? (never self, never a Super Admin account). */
    public function assertManageable(User $actor, User $target): void
    {
        if ($actor->is($target)) {
            $this->deny('You cannot change your own role, permissions, scope or status.');
        }
        if ($target->isSuperAdmin()) {
            $this->deny('Super Admin accounts are protected and cannot be managed here.');
        }
    }

    private function deny(string $msg): never
    {
        throw ValidationException::withMessages(['staff' => $msg]);
    }

    /** Names of permissions in $names that $actor is not allowed to hand out. */
    public function notGrantable(User $actor, array $names): array
    {
        return array_values(array_diff($names, $this->access->grantable($actor)));
    }

    /* ------------------------------- create / update ------------------------------- */

    public function create(User $actor, array $d, ?UploadedFile $photo = null): User
    {
        return DB::transaction(function () use ($actor, $d, $photo) {
            $user = new User;
            $user->forceFill([
                'name' => $d['full_name'], 'full_name' => $d['full_name'], 'email' => $d['email'],
                'password' => $d['password'], 'mobile_number' => $d['mobile_number'] ?? null, 'gender' => $d['gender'] ?? null,
                'address' => $d['address'] ?? null, 'designation' => $d['designation'] ?? null,
                'role' => 'staff', 'account_status' => $d['account_status'],
                'data_access_scope' => 'own', 'must_change_password' => true, 'created_by' => $actor->id,
            ])->save();
            $user->forceFill(['employee_id' => 'EMP-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT)])->save();

            if ($photo) {
                $user->forceFill(['profile_photo' => $photo->store('staff', 'public')])->save();
            }
            if (($d['data_access_scope'] ?? 'own') !== 'own') {
                $this->setScope($actor, $user, $d['data_access_scope'], false);
            }
            if (! empty($d['role'])) {
                $this->assignRole($actor, $user, $d['role'], false);
            }
            AuditLog::record('staff.created', $user, [], [], ['employee_id' => $user->employee_id, 'email' => $user->email, 'role' => $d['role'] ?? null, 'scope' => $user->data_access_scope]);

            return $user;
        });
    }

    public function update(User $actor, User $target, array $d, ?UploadedFile $photo = null): User
    {
        $this->assertManageable($actor, $target);
        $before = $target->only(['full_name', 'email', 'mobile_number', 'gender', 'address', 'designation']);
        $target->forceFill([
            'name' => $d['full_name'], 'full_name' => $d['full_name'], 'email' => $d['email'], 'mobile_number' => $d['mobile_number'] ?? null,
            'gender' => $d['gender'] ?? null, 'address' => $d['address'] ?? null, 'designation' => $d['designation'] ?? null,
        ]);
        if ($photo) {
            if ($target->profile_photo) {
                Storage::disk('public')->delete($target->profile_photo);
            }
            $target->profile_photo = $photo->store('staff', 'public');
        }
        $target->save();
        [$old, $new] = ActivityLogger::diff($target, $before);
        AuditLog::record('staff.updated', $target, [], $old, $new);

        return $target;
    }

    /* ------------------------------- role / scope ------------------------------- */

    public function assignRole(User $actor, User $target, ?string $roleName, bool $log = true): void
    {
        $this->assertManageable($actor, $target);
        if (! $roleName) {
            $target->syncRoles([]);
            $this->access->forget($target);

            return;
        }
        if ($roleName === config('access.super_role')) {
            $this->deny('The Super Admin role cannot be assigned from the web interface.');
        }
        $role = Role::where('name', $roleName)->where('guard_name', 'web')->first() ?? $this->deny('Unknown role.');
        $blocked = $this->notGrantable($actor, $role->permissions->pluck('name')->all());
        if ($blocked) {
            $this->deny('You cannot assign a role containing permissions you do not hold: '.implode(', ', array_slice($blocked, 0, 5)));
        }
        $old = $target->getRoleNames()->all();
        $target->syncRoles([$role->name]);
        $this->access->forget($target);
        if ($log) {
            AuditLog::record('permission.role_assigned', $target, [], ['roles' => $old], ['roles' => [$role->name]]);
        }
    }

    public function setScope(User $actor, User $target, string $scope, bool $log = true): void
    {
        if (! array_key_exists($scope, User::SCOPES)) {
            $this->deny('Invalid data access scope.');
        }
        if (! $actor->isSuperAdmin() && $actor->data_access_scope !== 'all') {
            $this->deny('Only users with "All Records" scope can set data access scopes.');
        }
        if ($log) {
            $this->assertManageable($actor, $target);
        }
        $old = $target->data_access_scope;
        $target->forceFill(['data_access_scope' => $scope])->save();
        if ($log && $old !== $scope) {
            AuditLog::record('permission.scope_changed', $target, [], ['scope' => $old], ['scope' => $scope]);
        }
    }

    /* ------------------------------- individual overrides ------------------------------- */

    /**
     * @param  array<string,string>  $requested  permission name => 'allow' | 'deny' | '' (inherit from role)
     */
    public function syncOverrides(User $actor, User $target, array $requested): void
    {
        $this->assertManageable($actor, $target);

        $valid = Permission::where('guard_name', 'web')->pluck('id', 'name');
        $existing = StaffPermissionOverride::where('user_id', $target->id)->with('permission')->get()->keyBy(fn ($o) => $o->permission->name);
        $grantable = array_flip($this->access->grantable($actor));
        $before = $existing->map->effect->all();

        DB::transaction(function () use ($requested, $valid, $existing, $grantable, $actor, $target) {
            foreach ($requested as $name => $effect) {
                if (! $valid->has($name)) {
                    continue;                                   // never trust submitted names
                }
                $effect = in_array($effect, ['allow', 'deny'], true) ? $effect : '';
                $cur = $existing->get($name)?->effect;
                if ($effect === ($cur ?? '')) {
                    continue;
                }
                if ($effect === 'allow' && ! isset($grantable[$name])) {
                    continue;                                   // cannot grant what you do not hold
                }
                if ($effect === '') {
                    StaffPermissionOverride::where('user_id', $target->id)->where('permission_id', $valid[$name])->delete();
                } else {
                    StaffPermissionOverride::updateOrCreate(
                        ['user_id' => $target->id, 'permission_id' => $valid[$name]],
                        ['effect' => $effect, 'assigned_by' => $actor->id]
                    );
                }
            }
        });

        $after = StaffPermissionOverride::where('user_id', $target->id)->with('permission')->get()->mapWithKeys(fn ($o) => [$o->permission->name => $o->effect])->all();
        if ($before != $after) {
            AuditLog::record('permission.overrides_changed', $target, [], $before, $after);
        }
        $this->access->forget($target);
    }

    /* ------------------------------- status / password / sessions ------------------------------- */

    public function setStatus(User $actor, User $target, string $status): void
    {
        $this->assertManageable($actor, $target);
        if (! array_key_exists($status, User::STATUSES)) {
            $this->deny('Invalid status.');
        }
        $old = $target->account_status;
        $target->forceFill(['account_status' => $status])->save();
        if ($status !== 'active') {
            $this->revokeSessions($target);
        }
        AuditLog::record('staff.status_changed', $target, [], ['status' => $old], ['status' => $status]);
    }

    /** Returns the temporary password (shown once). Staff must change it at next login. */
    public function resetPassword(User $actor, User $target, ?string $password = null, bool $mustChange = true): string
    {
        $this->assertManageable($actor, $target);
        $custom = $password !== null && $password !== '';
        $password = $custom ? $password : Str::password(12, symbols: false).'a1';
        $target->forceFill(['password' => $password, 'must_change_password' => $mustChange, 'remember_token' => Str::random(60)])->save();
        $this->revokeSessions($target);
        AuditLog::record('staff.password_reset', $target, ['custom' => $custom]);

        return $password;
    }

    public function revokeSessions(User $target): int
    {
        $target->forceFill(['remember_token' => Str::random(60)])->save();
        if (config('session.driver') !== 'database') {
            return 0;
        }

        return DB::table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
    }

    /* ------------------------------- record assignment ------------------------------- */

    public function assignBookings(User $actor, User $staff, array $bookingIds): int
    {
        $this->assertManageable($actor, $staff);
        // Only bookings the actor can themselves see may be (re)assigned: blocks IDOR through the assignment form.
        $ids = Booking::withTrashed()->visibleTo($actor)->whereIn('id', $bookingIds)->pluck('id');
        foreach ($ids as $id) {
            StaffRecordAssignment::firstOrCreate(
                ['staff_id' => $staff->id, 'assignable_type' => 'booking', 'assignable_id' => $id],
                ['assigned_by' => $actor->id, 'assigned_at' => now()]
            );
        }
        if ($ids->count()) {
            AuditLog::record('staff.records_assigned', $staff, [], [], ['bookings' => $ids->all()]);
        }

        return $ids->count();
    }

    public function unassignBookings(User $actor, User $staff, array $bookingIds): int
    {
        $this->assertManageable($actor, $staff);
        $n = StaffRecordAssignment::where('staff_id', $staff->id)->where('assignable_type', 'booking')->whereIn('assignable_id', $bookingIds)->delete();
        Booking::withTrashed()->where('assigned_to', $staff->id)->whereIn('id', $bookingIds)->update(['assigned_to' => null]);
        AuditLog::record('staff.records_unassigned', $staff, [], ['bookings' => $bookingIds]);

        return $n;
    }
}
