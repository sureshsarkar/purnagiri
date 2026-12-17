<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected $hidden = ['aadhaar_number_encrypted', 'identity_hash', 'dedupe_hash'];

    protected static function booted(): void
    {
        // Seat numbers follow booking order and close up automatically (see SeatService).
        static::created(fn () => \App\Services\SeatService::renumber());
        static::updated(function (Booking $b) {
            if ($b->wasChanged('booking_status')) {
                \App\Services\SeatService::renumber();
            }
        });
        static::deleted(fn () => \App\Services\SeatService::renumber());
        static::restored(fn () => \App\Services\SeatService::renumber());
    }

    public function getSeatLabelAttribute(): ?string
    {
        return \App\Services\SeatService::label($this->seat_number);
    }

    protected function casts(): array
    {
        return [
            'ticket_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'consent_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('payment_date')->orderBy('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PassengerDocument::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->latest('id');
    }

    /* ---- computed amounts ---- */
    public function getPayableAttribute(): float
    {
        return max(0, (float) $this->ticket_amount - (float) $this->discount_amount);
    }

    public function getNetPaidAttribute(): float
    {
        return (float) $this->paid_amount - (float) $this->refunded_amount;
    }

    public function getBalanceAttribute(): float
    {
        return max(0, $this->payable - $this->net_paid);
    }

    public function getMaskedAadhaarAttribute(): ?string
    {
        return $this->aadhaar_last_four ? 'XXXX XXXX '.$this->aadhaar_last_four : null;
    }

    public function getGenderLabelAttribute(): string
    {
        return config('yatra.genders.'.$this->gender, ucfirst($this->gender));
    }

    public function getBookingStatusLabelAttribute(): string
    {
        return config('yatra.booking_statuses.'.$this->booking_status, $this->booking_status);
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return config('yatra.payment_statuses.'.$this->payment_status, $this->payment_status);
    }

    /* ---- record-level access (data scope) ---- */
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        if (! $user || ! $user->isActive()) {
            return $q->whereRaw('1 = 0');
        }
        if ($user->isSuperAdmin() || $user->data_access_scope === 'all') {
            return $q;
        }
        $t = $this->getTable();

        return match ($user->data_access_scope) {
            'own' => $q->where("$t.created_by", $user->id),
            'assigned' => $q->where(fn ($w) => $w->where("$t.assigned_to", $user->id)
                ->orWhereIn("$t.id", StaffRecordAssignment::where('staff_id', $user->id)->where('assignable_type', 'booking')->select('assignable_id'))),
            default => $q->whereRaw('1 = 0'),
        };
    }

    public function isVisibleTo(?User $user): bool
    {
        return self::withTrashed()->visibleTo($user)->whereKey($this->getKey())->exists();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    /* ---- scopes ---- */
    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('archived_at');
    }

    /** Bookings that hold a seat. */
    public function scopeCountsForSeats(Builder $q): Builder
    {
        return $q->where('booking_status', '!=', 'cancelled');
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(function (Builder $w) use ($term) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $w->where('full_name', 'like', $like)
                ->orWhere('mobile_number', 'like', $like)
                ->orWhere('booking_token', 'like', $like);
        });
    }
}
