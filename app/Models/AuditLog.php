<?php

namespace App\Models;

use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Record an action in the general audit log AND the staff activity trail.
     * Never pass personal data (Aadhaar, passwords) — values are additionally masked.
     */
    public static function record(string $action, ?Model $entity = null, array $meta = [], array $old = [], array $new = [], string $status = 'success'): void
    {
        self::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'entity_type' => $entity ? class_basename($entity) : null,
            'entity_id' => $entity?->getKey(),
            'ip_address' => request()?->ip(),
            'meta' => $meta ? ActivityLogger::mask($meta) : null,
        ]);
        ActivityLogger::log($action, $entity, $old, $new ?: $meta, $status);
    }
}
