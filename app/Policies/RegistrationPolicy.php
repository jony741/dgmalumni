<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

/**
 * Every admin may view, add and edit registrations. Only super admins may delete or restore them,
 * or download them as CSV. (Abilities not listed here are open to every admin of the panel.)
 */
class RegistrationPolicy
{
    public function delete(User $user, Registration $registration): bool
    {
        return $user->isSuperAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function restore(User $user, Registration $registration): bool
    {
        return $user->isSuperAdmin();
    }

    public function restoreAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDelete(User $user, Registration $registration): bool
    {
        return $user->isSuperAdmin();
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function export(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
