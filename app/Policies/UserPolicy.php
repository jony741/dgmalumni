<?php

namespace App\Policies;

use App\Models\User;

/**
 * Only super admins may see, add or change admin accounts.
 * Every admin can still edit their own name and password on the "My profile" page.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        return false; // deactivate instead, so the activity log keeps its names
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
