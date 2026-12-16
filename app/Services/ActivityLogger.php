<?php

namespace App\Services;

use App\Models\StaffActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Writes the append-only staff activity trail. Secrets / Aadhaar numbers are masked before storage. */
class ActivityLogger
{
    private const MODULES = [
        'booking' => 'bookings', 'passenger' => 'passengers', 'payment' => 'payments', 'receipt' => 'receipts', 'refund' => 'refunds',
        'document' => 'documents', 'verification' => 'doc_verification', 'ticket' => 'tickets', 'report' => 'reports', 'settings' => 'settings',
        'schedule' => 'schedule', 'destination' => 'destinations', 'gallery' => 'gallery', 'content' => 'content', 'staff' => 'staff',
        'role' => 'roles', 'permission' => 'permissions', 'admin' => 'auth', 'retention' => 'documents', 'access' => 'permissions',
    ];

    public static function log(string $action, ?Model $entity = null, array $old = [], array $new = [], string $status = 'success', ?User $actor = null, ?string $module = null): void
    {
        $actor ??= auth()->user();
        $prefix = explode('.', $action)[0];

        StaffActivityLog::create([
            'user_id' => $actor?->id,
            'staff_name' => $actor?->display_name,
            'module' => $module ?? (self::MODULES[$prefix] ?? $prefix),
            'action' => $action,
            'entity_type' => $entity ? class_basename($entity) : null,
            'entity_id' => $entity?->getKey(),
            'old_values' => $old ? self::mask($old) : null,
            'new_values' => $new ? self::mask($new) : null,
            'ip_address' => app()->bound('request') ? request()->ip() : null,
            'status' => $status,
        ]);
    }

    /** Recursively hide sensitive keys and 12-digit numbers (Aadhaar-like). */
    public static function mask(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match('/pass|aadhaar|token|otp|secret|identity_hash|private_file|remember|card/i', $k)) {
                $out[$k] = '[hidden]';
            } elseif (is_array($v)) {
                $out[$k] = self::mask($v);
            } elseif (is_string($v)) {
                $out[$k] = preg_replace('/\b\d{4}\s?\d{4}\s?\d{4}\b/', '[hidden]', $v);
            } else {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    /** Changed attributes only: [old, new]. */
    public static function diff(Model $model, array $before): array
    {
        $old = $new = [];
        foreach ($model->getChanges() as $k => $v) {
            if ($k === 'updated_at') {
                continue;
            }
            $old[$k] = $before[$k] ?? null;
            $new[$k] = $v;
        }

        return [$old, $new];
    }
}
