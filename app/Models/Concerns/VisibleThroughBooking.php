<?php

namespace App\Models\Concerns;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Payments / refunds / documents / adjustments inherit the data scope of their booking. */
trait VisibleThroughBooking
{
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        if ($user && $user->isActive() && ($user->isSuperAdmin() || $user->data_access_scope === 'all')) {
            return $q;
        }

        return $q->whereIn($this->getTable().'.booking_id', Booking::withTrashed()->visibleTo($user)->select('bookings.id'));
    }

    public function isVisibleTo(?User $user): bool
    {
        return static::query()->visibleTo($user)->whereKey($this->getKey())->exists();
    }
}
