<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * The owner, and accounts the owner gave "categories.manage". Only the owner deletes.
 */
class CategoryPolicy
{
    use OwnerOnly {
        delete as ownerDelete;
    }

    public function viewAny(User $user): bool
    {
        return $user->allows(Permission::CategoriesManage);
    }

    public function view(User $user, mixed $category): bool
    {
        return $user->allows(Permission::CategoriesManage);
    }

    public function create(User $user): bool
    {
        return $user->allows(Permission::CategoriesManage);
    }

    public function update(User $user, mixed $category): bool
    {
        return $user->allows(Permission::CategoriesManage);
    }

    /**
     * A category that still holds products is hidden instead of deleted (its products would lose their section).
     */
    public function delete(User $user, mixed $category): bool
    {
        return $this->ownerDelete($user, $category)
            && ! $category->sectionProducts()->exists()
            && ! $category->products()->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
