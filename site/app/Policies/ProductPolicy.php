<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/**
 * The web admin's product pages are the owner's; staff manage products in the app, one permission at a time
 * (App\Shop\ProductEditor). A product that is in an order is never deleted: hide it instead.
 */
class ProductPolicy
{
    use OwnerOnly {
        delete as ownerDelete;
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->ownerDelete($user, $product) && ! $product->wasOrdered();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
