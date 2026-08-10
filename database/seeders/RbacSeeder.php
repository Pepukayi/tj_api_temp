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
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName]);
        }

        $roles = [
            RoleName::SALES_AGENT->value => [],
            RoleName::ADMIN->value => [
                PermissionName::PRODUCTS_CREATE->value,
                PermissionName::PRODUCTS_CATEGORY_CREATE->value,
            ],
            RoleName::WAREHOUSE_OP->value => [],
            RoleName::WAREHOUSE_SUPERVISOR->value => [],
            RoleName::SALES_MANAGER->value => [],
            RoleName::OPS_MANAGER->value => [],
            RoleName::FINANCE->value => [],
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
