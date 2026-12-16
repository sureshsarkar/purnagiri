<?php

namespace App\Models;

use App\Services\AccessService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super_admin'; // legacy marker column, mirrored by the Spatie "Super Admin" role

    public const STATUSES = ['active' => 'Active', 'inactive' => 'Inactive', 'blocked' => 'Blocked', 'archived' => 'Archived'];

    public const SCOPES = ['all' => 'All Records', 'own' => 'Own Created Records', 'assigned' => 'Assigned Records Only'];

    // Security-sensitive columns are deliberately NOT mass assignable (role, status, scope, ...): set explicitly in StaffService.
    protected $fillable = ['name', 'email', 'password'];

    /** Create/promote a Super Admin (CLI/seeders only — never reachable from a request). */
    public static function makeSuperAdmin(string $name, string $email, string $password): self
    {
        $u = self::firstOrNew(['email' => $email]);
        $u->forceFill(['name' => $name, 'full_name' => $name, 'password' => $password, 'role' => self::ROLE_SUPER_ADMIN,
            'account_status' => 'active', 'data_access_scope' => 'all', 'must_change_password' => false])->save();
        \App\Services\PermissionCatalog::sync(false);
        $u->assignRole(config('access.super_role'));

        return $u;
    }

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime', 'password' => 'hashed', 'last_login_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN || $this->hasRole(config('access.super_role'));
    }

    public function isActive(): bool
    {
        return $this->account_status === 'active';
    }

    /** Authorisation shortcut: effective permission incl. explicit deny overrides. */
    public function hasAccess(string $permission): bool
    {
        return app(AccessService::class)->can($this, $permission);
    }

    public function hasAnyAccess(array $permissions): bool
    {
        return app(AccessService::class)->canAny($this, $permissions);
    }

    public function overrides(): HasMany
    {
        return $this->hasMany(StaffPermissionOverride::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(StaffRecordAssignment::class, 'staff_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->full_name ?: $this->name;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->profile_photo ? asset('storage/'.$this->profile_photo) : null;
    }
}
