<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentAdjustment;
use App\Models\Refund;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private BookingService $bookings, private AccessService $access) {}

    /** Record a payment actually received offline. Attributed to the collecting staff member; never deletable. */
    public function record(Booking $booking, array $data): Payment
    {
        return DB::transaction(function () use ($booking, $data) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            if ($booking->booking_status === 'cancelled') {
                throw ValidationException::withMessages(['amount' => 'रद्द बुकिंग पर भुगतान दर्ज नहीं किया जा सकता।']);
            }
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0 || $amount > $booking->balance + 0.001) {
                throw ValidationException::withMessages(['amount' => 'राशि 0 से अधिक एवं शेष राशि ('.money($booking->balance).') से अधिक नहीं होनी चाहिए।']);
            }

            $payment = Payment::create([
                'booking_id' => $booking->id,
                'receipt_number' => 'TMP'.Str::random(20),
                'amount' => $amount,
                'payment_method' => $data['payment_method'],
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'payment_date' => $data['payment_date'],
                'remarks' => $data['remarks'] ?? null,
                'recorded_by' => auth()->id(),
                'collected_at' => now(),
            ]);
            $payment->update(['receipt_number' => config('yatra.receipt_prefix').str_pad((string) $payment->id, 2, '0', STR_PAD_LEFT)]);

            $this->bookings->recalculate($booking);
            AuditLog::record('payment.recorded', $payment, ['booking' => $booking->booking_token, 'amount' => $amount, 'receipt' => $payment->receipt_number]);
            AuditLog::record('receipt.generated', $payment, ['receipt' => $payment->receipt_number]);

            return $payment;
        });
    }

    /* --------------------------------- refunds --------------------------------- */

    /** Staff request a refund; it only reduces the net paid amount once someone with refunds.approve approves it. */
    public function refund(Booking $booking, array $data): Refund
    {
        return DB::transaction(function () use ($booking, $data) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            $amount = round((float) $data['amount'], 2);
            $pending = (float) $booking->refunds()->where('status', 'pending')->sum('amount');
            if ($amount <= 0 || $amount > $booking->net_paid - $pending + 0.001) {
                throw ValidationException::withMessages(['amount' => 'धनवापसी राशि उपलब्ध शुद्ध भुगतान ('.money($booking->net_paid - $pending).') से अधिक नहीं हो सकती।']);
            }
            $approve = $this->access->can(auth()->user(), 'refunds.approve');
            $refund = Refund::create([
                'booking_id' => $booking->id, 'amount' => $amount, 'refund_date' => $data['refund_date'],
                'method' => $data['method'] ?? null, 'reference' => $data['reference'] ?? null,
                'reason' => $data['reason'] ?? null, 'recorded_by' => auth()->id(),
                'status' => $approve ? 'approved' : 'pending',
                'approved_by' => $approve ? auth()->id() : null, 'approved_at' => $approve ? now() : null,
            ]);
            $this->bookings->recalculate($booking);
            AuditLog::record($approve ? 'refund.approved' : 'refund.requested', $refund, ['booking' => $booking->booking_token, 'amount' => $amount]);

            return $refund;
        });
    }

    public function decideRefund(Refund $refund, bool $approve, ?string $note = null): Refund
    {
        return DB::transaction(function () use ($refund, $approve, $note) {
            $refund = Refund::lockForUpdate()->findOrFail($refund->id);
            if ($refund->status !== 'pending') {
                throw ValidationException::withMessages(['refund' => 'यह धनवापसी पहले ही निपटाई जा चुकी है।']);
            }
            $booking = Booking::withTrashed()->findOrFail($refund->booking_id);
            if ($approve && (float) $refund->amount > $booking->net_paid + 0.001) {
                throw ValidationException::withMessages(['refund' => 'राशि शुद्ध भुगतान से अधिक है।']);
            }
            $refund->update(['status' => $approve ? 'approved' : 'rejected', 'approved_by' => auth()->id(), 'approved_at' => now(), 'decision_note' => $note]);
            $this->bookings->recalculate($booking);
            AuditLog::record($approve ? 'refund.approved' : 'refund.rejected', $refund, ['booking' => $booking->booking_token, 'amount' => (float) $refund->amount]);

            return $refund;
        });
    }

    /* ------------------------------ payment corrections ------------------------------ */

    /**
     * Correction of a recorded payment. Users who hold payments.approve apply it at once; everyone else files
     * a request that an approver must decide. The original row is changed only on approval and the
     * old/new values stay in payment_adjustments + the activity log.
     */
    public function correct(Payment $payment, array $data, string $reason): PaymentAdjustment
    {
        $newAmount = round((float) $data['amount'], 2);
        $booking = Booking::withTrashed()->findOrFail($payment->booking_id);
        $others = (float) $booking->payments()->where('id', '!=', $payment->id)->sum('amount');
        if ($newAmount <= 0 || $others + $newAmount > $booking->payable + 0.001) {
            throw ValidationException::withMessages(['amount' => 'सही राशि दर्ज करें (कुल भुगतान देय राशि से अधिक नहीं हो सकता)।']);
        }
        if (PaymentAdjustment::where('payment_id', $payment->id)->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['amount' => 'इस भुगतान का एक सुधार अनुरोध पहले से लंबित है।']);
        }

        $adj = PaymentAdjustment::create([
            'payment_id' => $payment->id, 'booking_id' => $booking->id,
            'old_amount' => $payment->amount, 'new_amount' => $newAmount,
            'old_method' => $payment->payment_method, 'new_method' => $data['payment_method'] ?? $payment->payment_method,
            'old_reference' => $payment->transaction_reference, 'new_reference' => $data['transaction_reference'] ?? $payment->transaction_reference,
            'reason' => $reason, 'status' => 'pending', 'requested_by' => auth()->id(),
        ]);
        AuditLog::record('payment.correction_requested', $payment, [], ['amount' => (float) $payment->amount], ['amount' => $newAmount, 'reason' => $reason]);

        if ($this->access->can(auth()->user(), 'payments.approve')) {
            $this->decideAdjustment($adj, true, 'Self-approved by approver');
        }

        return $adj->refresh();
    }

    public function decideAdjustment(PaymentAdjustment $adj, bool $approve, ?string $note = null): PaymentAdjustment
    {
        return DB::transaction(function () use ($adj, $approve, $note) {
            $adj = PaymentAdjustment::lockForUpdate()->findOrFail($adj->id);
            if ($adj->status !== 'pending') {
                throw ValidationException::withMessages(['adjustment' => 'यह अनुरोध पहले ही निपटाया जा चुका है।']);
            }
            if ($approve) {
                $payment = Payment::findOrFail($adj->payment_id);
                $old = ['amount' => (float) $payment->amount, 'method' => $payment->payment_method, 'reference' => $payment->transaction_reference];
                $payment->update(['amount' => $adj->new_amount, 'payment_method' => $adj->new_method, 'transaction_reference' => $adj->new_reference]);
                $this->bookings->recalculate(Booking::withTrashed()->findOrFail($adj->booking_id));
                AuditLog::record('payment.corrected', $payment, [], $old, ['amount' => (float) $adj->new_amount, 'method' => $adj->new_method, 'reference' => $adj->new_reference]);
            }
            $adj->update(['status' => $approve ? 'approved' : 'rejected', 'decided_by' => auth()->id(), 'decided_at' => now(), 'decision_note' => $note]);
            AuditLog::record($approve ? 'payment.correction_approved' : 'payment.correction_rejected', $adj);

            return $adj;
        });
    }

    /** Update fee / discount for a passenger and re-derive the payment status. */
    public function setFee(Booking $booking, float $ticketAmount, float $discount): Booking
    {
        if ($discount > $ticketAmount) {
            throw ValidationException::withMessages(['discount_amount' => 'छूट, यात्रा शुल्क से अधिक नहीं हो सकती।']);
        }
        $old = ['ticket_amount' => (float) $booking->ticket_amount, 'discount' => (float) $booking->discount_amount];
        $booking->update(['ticket_amount' => $ticketAmount, 'discount_amount' => $discount, 'updated_by' => auth()->id()]);
        AuditLog::record('payment.fee_updated', $booking, [], $old, ['ticket_amount' => $ticketAmount, 'discount' => $discount]);

        return $this->bookings->recalculate($booking);
    }
}
