<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Single source of truth for "may this user do X?".
 *
 *  1. inactive / blocked / archived account  => no
 *  2. Super Admin                            => yes
 *  3. explicit DENY override                 => no   (beats everything below)
 *  4. explicit ALLOW override                => yes
 *  5. permission granted through a role      => yes
 *  6. otherwise                              => no   (deny by default)
 *
 * Spatie's own Gate integration is disabled (config/permission.php) so nothing can bypass step 3.
 * Results are memoised per HTTP request only, so changes apply to the very next request.
 */
class AccessService
{
    /** @var array<int, array{req: object, perms: array<string,bool>}> */
    private array $memo = [];

    public function can(?User $user, string $permission): bool
    {
        if (! $user || ! $user->isActive()) {
            return false;
        }
        if ($user->isSuperAdmin()) {
            return true;
        }

        return isset($this->effective($user)[$permission]);
    }

    public function canAny(?User $user, array $permissions): bool
    {
        foreach ($permissions as $p) {
            if ($this->can($user, $p)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string,bool> permission name => true */
    public function effective(User $user): array
    {
        $req = app()->bound('request') ? app('request') : new \stdClass;
        $hit = $this->memo[$user->id] ?? null;
        if ($hit && $hit['req'] === $req) {
            return $hit['perms'];
        }

        $viaRoles = DB::table('model_has_roles as mr')
            ->join('role_has_permissions as rp', 'rp.role_id', '=', 'mr.role_id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('mr.model_id', $user->id)->where('mr.model_type', $user->getMorphClass())
            ->pluck('p.name')->all();

        $perms = array_fill_keys($viaRoles, true);

        $overrides = DB::table('staff_permission_overrides as o')
            ->join('permissions as p', 'p.id', '=', 'o.permission_id')
            ->where('o.user_id', $user->id)->get(['p.name', 'o.effect']);

        foreach ($overrides as $o) {
            if ($o->effect === 'allow') {
                $perms[$o->name] = true;
            }
        }
        foreach ($overrides as $o) {       // deny is applied last: it always wins
            if ($o->effect === 'deny') {
                unset($perms[$o->name]);
            }
        }

        return ($this->memo[$user->id] = ['req' => $req, 'perms' => $perms])['perms'];
    }

    /** Names this user may hand out to others (privilege-escalation guard). */
    public function grantable(User $actor): array
    {
        if ($actor->isSuperAdmin()) {
            return \Spatie\Permission\Models\Permission::where('guard_name', 'web')->pluck('name')->all();
        }

        return array_keys($this->effective($actor));
    }

    public function forget(?User $user = null): void
    {
        if ($user) {
            unset($this->memo[$user->id]);
        } else {
            $this->memo = [];
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Does the user have access to at least one module (used for landing page)? */
    public function hasAnyAccess(User $user): bool
    {
        return $user->isActive() && ($user->isSuperAdmin() || $this->effective($user) !== []);
    }
}
