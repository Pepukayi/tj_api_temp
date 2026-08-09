<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\ProductCategory;
use App\Models\User;

class ProductCategoryPolicy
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

    public function view(?User $user, ProductCategory $productCategory): bool
    {
        return true;
    }

    public function create(?User $user): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_CATEGORY_CREATE->value);
    }

    public function update(?User $user, ProductCategory $productCategory): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_CATEGORY_UPDATE->value);
    }

    public function delete(?User $user, ProductCategory $productCategory): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_CATEGORY_DELETE->value);
    }

    public function restore(?User $user, ProductCategory $productCategory): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_CATEGORY_DELETE->value);
    }

    public function forceDelete(?User $user, ProductCategory $productCategory): bool
    {
        return $user !== null && $user->can(PermissionName::PRODUCTS_CATEGORY_DELETE->value);
    }
}
