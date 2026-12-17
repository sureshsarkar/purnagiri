<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Seat numbers follow booking order: the first seat-holding booking is 01, the next 02, and so on.
 * Cancelled and deleted bookings hold no seat, and everyone after them moves up by one automatically.
 * A booking that is restored or un-cancelled goes back to its original position (booking order).
 */
class SeatService
{
    public static function renumber(): void
    {
        Cache::lock('yatra-seat-renumber', 15)->block(10, function () {
            DB::transaction(function () {
                $n = 0;
                // The SoftDeletes scope already leaves deleted bookings out.
                foreach (Booking::query()->countsForSeats()->orderBy('id')->get(['id', 'seat_number']) as $b) {
                    $n++;
                    if ((int) $b->seat_number !== $n) {
                        DB::table('bookings')->where('id', $b->id)->update(['seat_number' => $n]);
                    }
                }
                DB::table('bookings')->whereNotNull('seat_number')
                    ->where(fn ($q) => $q->where('booking_status', 'cancelled')->orWhereNotNull('deleted_at'))
                    ->update(['seat_number' => null]);
            });
        });
    }

    public static function label(?int $seat): ?string
    {
        return $seat ? str_pad((string) $seat, 2, '0', STR_PAD_LEFT) : null;
    }
}
