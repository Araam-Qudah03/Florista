<?php

namespace App\Policies;

use App\Models\User;

/**
 * Team accounts are the owner's. Nobody deletes themselves or the last owner, so the shop is never locked out.
 */
class UserPolicy
{
    use OwnerOnly {
        delete as ownerDelete;
    }

    public function delete(User $user, mixed $account): bool
    {
        return $this->ownerDelete($user, $account)
            && ! $account->is($user)
            && ! $account->isLastOwner();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
