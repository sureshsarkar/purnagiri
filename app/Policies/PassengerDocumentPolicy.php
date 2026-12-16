<?php

namespace App\Policies;

use App\Models\PassengerDocument;
use App\Models\User;

class PassengerDocumentPolicy
{
    /** Aadhaar images are "sensitive": they additionally need documents.view_sensitive. */
    private function readable(User $u, PassengerDocument $d, string $perm): bool
    {
        if (! $u->hasAccess($perm)) {
            return false;
        }
        if ($d->document_type === 'aadhaar' && ! $u->hasAccess('documents.view_sensitive')) {
            return false;
        }

        return $d->isVisibleTo($u);
    }

    public function view(User $u, PassengerDocument $d): bool { return $this->readable($u, $d, 'documents.view'); }

    public function download(User $u, PassengerDocument $d): bool { return $this->readable($u, $d, 'documents.download'); }

    public function delete(User $u, PassengerDocument $d): bool { return $u->hasAccess('documents.delete') && $d->isVisibleTo($u); }

    /** Verification needs permission for the specific decision AND the ability to read the document. */
    public function verify(User $u, PassengerDocument $d, string $decision = 'verify'): bool
    {
        $perm = ['verify' => 'doc_verification.verify', 'approve' => 'doc_verification.approve', 'reject' => 'doc_verification.reject'][$decision] ?? null;

        return $perm && $u->hasAccess($perm) && $this->readable($u, $d, 'doc_verification.view');
    }
}
