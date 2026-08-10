<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function before(?User $user): ?bool
    {
        if ($user && $user->hasRole(RoleName::SYSTEM_ADMIN->value)) {
            return true;
        }

        return null;
    }

    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Product $product): bool
    {
        return true;
    }

    public function create(?User $user): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_CREATE->value);
    }

    public function update(?User $user, Product $product): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_UPDATE->value);
    }

    public function delete(?User $user, Product $product): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_DELETE->value);
    }

    public function restore(?User $user, Product $product): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_DELETE->value);
    }

    public function forceDelete(?User $user, Product $product): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_DELETE->value);
    }
}
