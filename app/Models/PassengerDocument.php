<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassengerDocument extends Model
{
    use \App\Models\Concerns\VisibleThroughBooking;

    protected $guarded = ['id'];

    protected $hidden = ['private_file_path'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class)->withTrashed();
    }

    public function getTypeLabelAttribute(): string
    {
        return config('yatra.identity_types.'.$this->document_type, $this->document_type);
    }
}
