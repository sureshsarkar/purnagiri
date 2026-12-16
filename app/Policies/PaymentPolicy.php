<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    private function ok(User $u, Payment $p, string ...$any): bool
    {
        foreach ($any as $perm) {
            if ($u->hasAccess($perm)) {
                return $p->isVisibleTo($u);
            }
        }

        return false;
    }

    public function view(User $u, Payment $p): bool { return $this->ok($u, $p, 'payments.view', 'receipts.view'); }

    public function correct(User $u, Payment $p): bool { return $this->ok($u, $p, 'payments.edit'); }

    public function receiptPrint(User $u, Payment $p): bool { return $this->ok($u, $p, 'receipts.print'); }

    public function receiptDownload(User $u, Payment $p): bool { return $this->ok($u, $p, 'receipts.download'); }
}
