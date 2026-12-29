<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

/**
 * Every admin may view and record payments. Undoing an offline payment deletes it,
 * so only super admins may do that.
 */
class PaymentPolicy
{
    public function delete(User $user, Payment $payment): bool
    {
        return $user->isSuperAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
