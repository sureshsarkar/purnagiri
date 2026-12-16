<?php

namespace App\Services;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Copies config/access.php into MySQL (idempotent). Existing roles are never overwritten. */
class PermissionCatalog
{
    public static function sync(bool $withTemplates = true): void
    {
        $guard = 'web';
        $all = [];
        foreach (config('access.modules') as $key => $m) {
            foreach ($m['actions'] as $a) {
                $all[] = $key.'.'.$a;
                Permission::findOrCreate($key.'.'.$a, $guard);
            }
        }

        Role::findOrCreate(config('access.super_role'), $guard);

        if ($withTemplates) {
            foreach (config('access.role_templates') as $name => $tpl) {
                if (Role::where('name', $name)->where('guard_name', $guard)->exists()) {
                    continue;
                }
                $role = Role::create(['name' => $name, 'guard_name' => $guard]);
                $role->syncPermissions(self::expand($tpl['grants']));
            }
        }

        // Legacy single-admin accounts become Super Admin.
        User::where('role', User::ROLE_SUPER_ADMIN)->get()->each(function (User $u) {
            if (! $u->hasRole(config('access.super_role'))) {
                $u->assignRole(config('access.super_role'));
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** ['bookings' => ['view'], 'reports' => '*'] => permission names */
    public static function expand(array $grants): array
    {
        $out = [];
        foreach ($grants as $module => $acts) {
            $list = $acts === '*' ? (config("access.modules.$module.actions") ?? []) : $acts;
            foreach ($list as $a) {
                $out[] = $module.'.'.$a;
            }
        }

        return $out;
    }

    /** Permissions grouped for the matrix UI, read from MySQL (not from config). */
    public static function matrix(): array
    {
        $perms = Permission::where('guard_name', 'web')->pluck('name')->flip();
        $rows = [];
        foreach (config('access.modules') as $key => $m) {
            $cells = [];
            foreach ($m['actions'] as $a) {
                if ($perms->has($key.'.'.$a)) {
                    $cells[$a] = $key.'.'.$a;
                }
            }
            if ($cells) {
                $rows[$key] = ['label' => $m['label'], 'cells' => $cells];
            }
        }

        return $rows;
    }
}
