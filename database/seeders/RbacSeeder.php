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
            PermissionName::ACCOUNTING_FOUNDATION_VIEW->value,
            PermissionName::ACCOUNTING_FOUNDATION_MANAGE->value,
            PermissionName::ACCOUNTING_PERIOD_MANAGE->value,
                PermissionName::ACCOUNTING_COA_VIEW->value,
                PermissionName::ACCOUNTING_COA_MANAGE->value,
                PermissionName::ACCOUNTING_GL_VIEW->value,
                PermissionName::ACCOUNTING_GL_MANAGE->value,
                PermissionName::ACCOUNTING_GL_APPROVE->value,
                PermissionName::ACCOUNTING_GL_POST->value,
                PermissionName::ACCOUNTING_INVENTORY_VIEW->value,
                PermissionName::ACCOUNTING_INVENTORY_MANAGE->value,
                PermissionName::ACCOUNTING_INVENTORY_POST->value,
                PermissionName::ACCOUNTING_TAX_VIEW->value,
                PermissionName::ACCOUNTING_TAX_MANAGE->value,
                PermissionName::ACCOUNTING_TAX_ISSUE->value,
                PermissionName::STAGE2_6_VIEW->value,
                PermissionName::STAGE2_6_MANAGE->value,
                PermissionName::STAGE2_7_VIEW->value,
                PermissionName::STAGE2_7_MANAGE->value,
                PermissionName::STAGE2_8_VIEW->value,
                PermissionName::STAGE2_8_MANAGE->value,
                PermissionName::STAGE2_9_VIEW->value,
                PermissionName::STAGE2_9_MANAGE->value,
                PermissionName::STAGE2_10_VIEW->value,
                PermissionName::STAGE2_10_MANAGE->value,
                PermissionName::STAGE2_11_VIEW->value,
                PermissionName::STAGE2_11_MANAGE->value,
                PermissionName::STAGE2_12_VIEW->value,
                PermissionName::STAGE2_12_MANAGE->value,
                PermissionName::STAGE2_13_VIEW->value,
                PermissionName::STAGE2_13_MANAGE->value,
                PermissionName::STAGE2_14_VIEW->value,
                PermissionName::STAGE2_14_MANAGE->value,
                PermissionName::STAGE2_15_VIEW->value,
                PermissionName::STAGE2_15_MANAGE->value,
                PermissionName::STAGE2_16_VIEW->value,
                PermissionName::STAGE2_16_MANAGE->value,
                PermissionName::STAGE2_17_VIEW->value,
                PermissionName::STAGE2_17_MANAGE->value,
                PermissionName::STAGE2_18_VIEW->value,
                PermissionName::STAGE2_18_MANAGE->value,
                PermissionName::STAGE2_19_VIEW->value,
                PermissionName::STAGE2_19_MANAGE->value,
                PermissionName::STAGE2_20_VIEW->value,
                PermissionName::STAGE2_20_MANAGE->value,
                PermissionName::STAGE2_21_VIEW->value,
                PermissionName::STAGE2_21_MANAGE->value,
                PermissionName::STAGE2_22_VIEW->value,
                PermissionName::STAGE2_22_MANAGE->value,
                PermissionName::STAGE2_23_VIEW->value,
                PermissionName::STAGE2_23_MANAGE->value,
                PermissionName::STAGE2_24_VIEW->value,
                PermissionName::STAGE2_24_MANAGE->value,
                PermissionName::STAGE2_25_VIEW->value,
                PermissionName::STAGE2_25_MANAGE->value,
                PermissionName::STAGE2_26_VIEW->value,
                PermissionName::STAGE2_26_MANAGE->value,
                PermissionName::STAGE2_27_VIEW->value,
                PermissionName::STAGE2_27_MANAGE->value,
                PermissionName::STAGE2_28_VIEW->value,
                PermissionName::STAGE2_28_MANAGE->value,
                PermissionName::STAGE2_29_VIEW->value,
                PermissionName::STAGE2_29_MANAGE->value,
                PermissionName::STAGE2_30_VIEW->value,
                PermissionName::STAGE2_30_MANAGE->value,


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
                PermissionName::ACCOUNTING_FOUNDATION_VIEW->value,
                PermissionName::ACCOUNTING_FOUNDATION_MANAGE->value,
                PermissionName::ACCOUNTING_PERIOD_MANAGE->value,
                PermissionName::ACCOUNTING_COA_VIEW->value,
                PermissionName::ACCOUNTING_COA_MANAGE->value,
                PermissionName::ACCOUNTING_GL_VIEW->value,
                PermissionName::ACCOUNTING_GL_MANAGE->value,
                PermissionName::ACCOUNTING_GL_APPROVE->value,
                PermissionName::ACCOUNTING_GL_POST->value,
                PermissionName::ACCOUNTING_INVENTORY_VIEW->value,
                PermissionName::ACCOUNTING_INVENTORY_MANAGE->value,
                PermissionName::ACCOUNTING_INVENTORY_POST->value,
                PermissionName::ACCOUNTING_TAX_VIEW->value,
                PermissionName::ACCOUNTING_TAX_MANAGE->value,
                PermissionName::ACCOUNTING_TAX_ISSUE->value,
                PermissionName::STAGE2_6_VIEW->value,
                PermissionName::STAGE2_6_MANAGE->value,
                PermissionName::STAGE2_7_VIEW->value,
                PermissionName::STAGE2_7_MANAGE->value,
                PermissionName::STAGE2_8_VIEW->value,
                PermissionName::STAGE2_8_MANAGE->value,
                PermissionName::STAGE2_9_VIEW->value,
                PermissionName::STAGE2_9_MANAGE->value,
                PermissionName::STAGE2_10_VIEW->value,
                PermissionName::STAGE2_10_MANAGE->value,
                PermissionName::STAGE2_11_VIEW->value,
                PermissionName::STAGE2_11_MANAGE->value,
                PermissionName::STAGE2_12_VIEW->value,
                PermissionName::STAGE2_12_MANAGE->value,
                PermissionName::STAGE2_13_VIEW->value,
                PermissionName::STAGE2_13_MANAGE->value,
                PermissionName::STAGE2_14_VIEW->value,
                PermissionName::STAGE2_14_MANAGE->value,
                PermissionName::STAGE2_15_VIEW->value,
                PermissionName::STAGE2_15_MANAGE->value,
                PermissionName::STAGE2_16_VIEW->value,
                PermissionName::STAGE2_16_MANAGE->value,
                PermissionName::STAGE2_17_VIEW->value,
                PermissionName::STAGE2_17_MANAGE->value,
                PermissionName::STAGE2_18_VIEW->value,
                PermissionName::STAGE2_18_MANAGE->value,
                PermissionName::STAGE2_19_VIEW->value,
                PermissionName::STAGE2_19_MANAGE->value,
                PermissionName::STAGE2_20_VIEW->value,
                PermissionName::STAGE2_20_MANAGE->value,
                PermissionName::STAGE2_21_VIEW->value,
                PermissionName::STAGE2_21_MANAGE->value,
                PermissionName::STAGE2_22_VIEW->value,
                PermissionName::STAGE2_22_MANAGE->value,
                PermissionName::STAGE2_23_VIEW->value,
                PermissionName::STAGE2_23_MANAGE->value,
                PermissionName::STAGE2_24_VIEW->value,
                PermissionName::STAGE2_24_MANAGE->value,
                PermissionName::STAGE2_25_VIEW->value,
                PermissionName::STAGE2_25_MANAGE->value,
                PermissionName::STAGE2_26_VIEW->value,
                PermissionName::STAGE2_26_MANAGE->value,
                PermissionName::STAGE2_27_VIEW->value,
                PermissionName::STAGE2_27_MANAGE->value,
                PermissionName::STAGE2_28_VIEW->value,
                PermissionName::STAGE2_28_MANAGE->value,
                PermissionName::STAGE2_29_VIEW->value,
                PermissionName::STAGE2_29_MANAGE->value,
                PermissionName::STAGE2_30_VIEW->value,
                PermissionName::STAGE2_30_MANAGE->value,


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
