<?php

namespace Database\Seeders;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            PermissionName::PRODUCTS_CREATE->value,
            PermissionName::PRODUCTS_UPDATE->value,
            PermissionName::PRODUCTS_DELETE->value,
            PermissionName::PRODUCTS_CATEGORY_CREATE->value,
            PermissionName::PRODUCTS_CATEGORY_UPDATE->value,
            PermissionName::PRODUCTS_CATEGORY_DELETE->value,
            PermissionName::CREDIT_VIEW->value,

            PermissionName::CREDIT_APPLICATION_CREATE->value,

            PermissionName::CREDIT_APPLICATION_UPDATE->value,

            PermissionName::CREDIT_APPLICATION_SUBMIT->value,

            PermissionName::CREDIT_APPLICATION_APPROVE->value,

            PermissionName::CREDIT_APPLICATION_REJECT->value,

            PermissionName::CREDIT_LIMIT_MANAGE->value,

            PermissionName::CREDIT_TERMS_MANAGE->value,

            PermissionName::TRADE_DISCOUNT_MANAGE->value,
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName]);
        }

        $roles = [
            RoleName::SALES_AGENT->value => [
                PermissionName::CREDIT_VIEW->value,
                PermissionName::CREDIT_APPLICATION_CREATE->value,
            ],
            RoleName::ADMIN->value => [
                PermissionName::PRODUCTS_CREATE->value,
                PermissionName::PRODUCTS_CATEGORY_CREATE->value,
                PermissionName::CREDIT_VIEW->value,

                PermissionName::CREDIT_APPLICATION_CREATE->value,

                PermissionName::CREDIT_APPLICATION_UPDATE->value,

                PermissionName::CREDIT_APPLICATION_SUBMIT->value,
            ],
            RoleName::WAREHOUSE_OP->value => [],
            RoleName::WAREHOUSE_SUPERVISOR->value => [],
            RoleName::SALES_MANAGER->value => [
                PermissionName::CREDIT_VIEW->value,

                PermissionName::CREDIT_APPLICATION_CREATE->value,

                PermissionName::CREDIT_APPLICATION_UPDATE->value,

                PermissionName::CREDIT_APPLICATION_SUBMIT->value,
            ],
            RoleName::OPS_MANAGER->value => [
                PermissionName::CREDIT_VIEW->value,

                PermissionName::CREDIT_APPLICATION_CREATE->value,

                PermissionName::CREDIT_APPLICATION_UPDATE->value,

                PermissionName::CREDIT_APPLICATION_SUBMIT->value,
            ],
            RoleName::FINANCE->value => [
                PermissionName::CREDIT_VIEW->value,

                PermissionName::CREDIT_APPLICATION_APPROVE->value,

                PermissionName::CREDIT_APPLICATION_REJECT->value,

                PermissionName::CREDIT_LIMIT_MANAGE->value,

                PermissionName::CREDIT_TERMS_MANAGE->value,

                PermissionName::TRADE_DISCOUNT_MANAGE->value,
            ],
            RoleName::SYSTEM_ADMIN->value => $permissions,
        ];

        foreach ($roles as $roleName => $rolePermissions) {
            $role = Role::firstOrCreate(['name' => $roleName]);

            if ($rolePermissions !== []) {
                $role->syncPermissions($rolePermissions);
            }
        }
    }
}
