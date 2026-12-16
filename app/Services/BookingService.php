<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\PassengerDocument;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function seatLimit(): int
    {
        return (int) setting('seat_limit', 0);
    }

    public function seatsTaken(): int
    {
        return Booking::query()->countsForSeats()->count();
    }

    public function seatsLeft(): ?int
    {
        $limit = $this->seatLimit();

        return $limit > 0 ? max(0, $limit - $this->seatsTaken()) : null;
    }

    public function bookingsOpen(): bool
    {
        return Setting::flag('bookings_enabled') && ($this->seatsLeft() === null || $this->seatsLeft() > 0);
    }

    public static function dedupeHash(string $name, string $mobile, int $age, string $gender): string
    {
        return hash('sha256', mb_strtolower(preg_replace('/\s+/', ' ', trim($name))).'|'.$mobile.'|'.$age.'|'.$gender);
    }

    public static function identityHash(string $number): string
    {
        return hash_hmac('sha256', $number, config('app.key'));
    }

    /**
     * Create a booking. $data keys: full_name, mobile_number, age, gender, address,
     * [aadhaar_number], [document_type]. Throws ValidationException on duplicate/closed/full.
     */
    public function create(array $data, ?UploadedFile $file = null, bool $byAdmin = false): Booking
    {
        return Cache::lock('yatra-booking-create', 10)->block(8, function () use ($data, $file, $byAdmin) {
            if (! $byAdmin && ! $this->bookingsOpen()) {
                throw ValidationException::withMessages(['full_name' => 'à¤•à¥à¤·à¤®à¤¾ à¤•à¤°à¥‡à¤‚, à¤µà¤°à¥à¤¤à¤®à¤¾à¤¨ à¤®à¥‡à¤‚ à¤¬à¥à¤•à¤¿à¤‚à¤— à¤¬à¤‚à¤¦ à¤¹à¥ˆ à¤…à¤¥à¤µà¤¾ à¤¸à¤­à¥€ à¤¸à¥€à¤Ÿà¥‡à¤‚ à¤­à¤° à¤šà¥à¤•à¥€ à¤¹à¥ˆà¤‚à¥¤']);
            }
            if ($byAdmin && $this->seatsLeft() === 0) {
                throw ValidationException::withMessages(['full_name' => 'à¤¸à¥€à¤Ÿ à¤¸à¥€à¤®à¤¾ à¤ªà¥‚à¤°à¥€ à¤¹à¥‹ à¤šà¥à¤•à¥€ à¤¹à¥ˆà¥¤']);
            }

            $name = trim($data['full_name']);
            $hash = self::dedupeHash($name, $data['mobile_number'], (int) $data['age'], $data['gender']);
            $aadhaar = isset($data['aadhaar_number']) && $data['aadhaar_number'] !== '' ? preg_replace('/\D/', '', $data['aadhaar_number']) : null;
            $idHash = $aadhaar ? self::identityHash($aadhaar) : null;

            $dup = Booking::where('booking_status', '!=', 'cancelled')
                ->where(fn ($q) => $q->where('dedupe_hash', $hash)->when($idHash, fn ($q) => $q->orWhere('identity_hash', $idHash)))
                ->exists();
            if ($dup) {
                throw ValidationException::withMessages(['full_name' => 'à¤‡à¤¸ à¤¯à¤¾à¤¤à¥à¤°à¥€ à¤•à¤¾ à¤ªà¤‚à¤œà¥€à¤•à¤°à¤£ à¤ªà¤¹à¤²à¥‡ à¤¸à¥‡ à¤¹à¥‹ à¤šà¥à¤•à¤¾ à¤¹à¥ˆà¥¤ à¤•à¥ƒà¤ªà¤¯à¤¾ "à¤¬à¥à¤•à¤¿à¤‚à¤— à¤•à¥€ à¤¸à¥à¤¥à¤¿à¤¤à¤¿ à¤¦à¥‡à¤–à¥‡à¤‚" à¤ªà¥‡à¤œ à¤•à¤¾ à¤‰à¤ªà¤¯à¥‹à¤— à¤•à¤°à¥‡à¤‚à¥¤']);
            }

            return DB::transaction(function () use ($data, $file, $name, $hash, $aadhaar, $idHash) {
                $booking = Booking::create([
                    'booking_token' => 'TMP'.Str::random(16),
                    'access_key' => Str::random(40),
                    'full_name' => $name,
                    'aadhaar_number_encrypted' => $aadhaar ? Crypt::encryptString($aadhaar) : null,
                    'aadhaar_last_four' => $aadhaar ? substr($aadhaar, -4) : null,
                    'identity_hash' => $idHash,
                    'mobile_number' => $data['mobile_number'],
                    'age' => (int) $data['age'],
                    'gender' => $data['gender'],
                    'address' => trim($data['address']),
                    'ticket_amount' => (float) setting('ticket_price', 0),
                    'booking_status' => 'registered',
                    'payment_status' => 'pending',
                    'dedupe_hash' => $hash,
                    'consent_at' => now(),
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ]);
                $booking->update(['booking_token' => config('yatra.token_prefix').str_pad((string) $booking->id, 2, '0', STR_PAD_LEFT)]);

                if ($file) {
                    $this->storeDocument($booking, $file, $data['document_type'] ?? 'aadhaar');
                }

                BookingStatusHistory::create([
                    'booking_id' => $booking->id, 'type' => 'booking', 'from_status' => null,
                    'to_status' => 'registered', 'note' => 'Registered', 'changed_by' => auth()->id(),
                ]);
                BookingStatusHistory::create([
                    'booking_id' => $booking->id, 'type' => 'payment', 'from_status' => null,
                    'to_status' => 'pending', 'note' => 'Payment pending', 'changed_by' => auth()->id(),
                ]);

                return $booking;
            });
        });
    }

    public function storeDocument(Booking $booking, UploadedFile $file, string $type): PassengerDocument
    {
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $path = $file->storeAs('documents/'.$booking->id, Str::random(40).'.'.$ext, 'local');

        return $booking->documents()->create([
            'document_type' => $type,
            'private_file_path' => $path,
            'original_name' => Str::limit(preg_replace('/[^\w.\- ]/u', '_', $file->getClientOriginalName()), 120, ''),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ]);
    }

    public function setBookingStatus(Booking $booking, string $status, ?string $note = null): void
    {
        if ($booking->booking_status === $status) {
            return;
        }
        $from = $booking->booking_status;
        $extra = match ($status) {
            'confirmed' => ['confirmed_by' => auth()->id()],
            'cancelled' => ['cancelled_by' => auth()->id()],
            default => [],
        };
        $booking->update(['booking_status' => $status, 'updated_by' => auth()->id()] + $extra);
        BookingStatusHistory::create([
            'booking_id' => $booking->id, 'type' => 'booking', 'from_status' => $from,
            'to_status' => $status, 'note' => $note, 'changed_by' => auth()->id(),
        ]);
    }

    /** Re-derive cached totals and payment status from payments/refunds. Independent of booking status. */
    public function recalculate(Booking $booking): Booking
    {
        $paid = (float) $booking->payments()->sum('amount');
        $refunded = (float) $booking->refunds()->where('status', 'approved')->sum('amount');
        $net = $paid - $refunded;
        $payable = max(0, (float) $booking->ticket_amount - (float) $booking->discount_amount);

        $status = match (true) {
            $refunded > 0 && $net <= 0 && $paid > 0 => 'refunded',
            $paid > 0 && $net >= $payable => 'paid',
            $net > 0 => 'partial',
            default => 'pending',
        };

        $from = $booking->payment_status;
        $booking->update(['paid_amount' => $paid, 'refunded_amount' => $refunded, 'payment_status' => $status]);
        if ($from !== $status) {
            BookingStatusHistory::create([
                'booking_id' => $booking->id, 'type' => 'payment', 'from_status' => $from,
                'to_status' => $status, 'changed_by' => auth()->id(),
            ]);
        }

        return $booking->refresh();
    }
}

