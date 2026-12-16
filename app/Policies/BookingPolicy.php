<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/** Module permission AND record-level scope. Super Admin is handled by Gate::before. */
class BookingPolicy
{
    private function ok(User $u, Booking $b, string ...$any): bool
    {
        foreach ($any as $perm) {
            if ($u->hasAccess($perm)) {
                return $b->isVisibleTo($u);
            }
        }

        return false;
    }

    public function view(User $u, Booking $b): bool { return $this->ok($u, $b, 'bookings.view', 'passengers.view'); }

    public function update(User $u, Booking $b): bool { return $this->ok($u, $b, 'passengers.edit', 'bookings.edit'); }

    public function archive(User $u, Booking $b): bool { return $this->ok($u, $b, 'bookings.archive'); }

    public function delete(User $u, Booking $b): bool { return $this->ok($u, $b, 'bookings.delete'); }

    public function confirm(User $u, Booking $b): bool { return $this->ok($u, $b, 'bookings.confirm'); }

    public function cancel(User $u, Booking $b): bool { return $this->ok($u, $b, 'bookings.cancel'); }

    public function changeStatus(User $u, Booking $b): bool { return $this->ok($u, $b, 'booking_status.manage'); }

    public function ticket(User $u, Booking $b): bool { return $this->ok($u, $b, 'tickets.download', 'tickets.print'); }

    public function ticketDownload(User $u, Booking $b): bool { return $this->ok($u, $b, 'tickets.download'); }

    public function viewPayments(User $u, Booking $b): bool { return $this->ok($u, $b, 'payments.view'); }

    /** Recording a payment always issues a receipt, so both permissions are required. */
    public function recordPayment(User $u, Booking $b): bool { return $u->hasAccess('receipts.generate') && $this->ok($u, $b, 'payments.create'); }

    public function editFee(User $u, Booking $b): bool { return $this->ok($u, $b, 'payments.approve'); }

    public function requestRefund(User $u, Booking $b): bool { return $this->ok($u, $b, 'refunds.create'); }

    public function viewDocuments(User $u, Booking $b): bool { return $this->ok($u, $b, 'documents.view'); }

    /** Phone number / masked ID are hidden from staff without passengers.view_sensitive. */
    public function viewSensitive(User $u, Booking $b): bool { return $this->ok($u, $b, 'passengers.view_sensitive'); }
}
