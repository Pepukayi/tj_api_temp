<?php

namespace Tests\Feature;

use App\Enums\PermissionName;
use App\Enums\RoleName;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_role_can_create_but_not_delete_products(): void
    {
        $this->seed(RbacSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN->value);

        $this->assertTrue($admin->can(PermissionName::PRODUCTS_CREATE->value));
        $this->assertFalse($admin->can(PermissionName::PRODUCTS_DELETE->value));
        $this->assertFalse($admin->can(PermissionName::PRODUCTS_CATEGORY_DELETE->value));
    }

    public function test_guests_can_view_products_and_categories_without_login(): void
    {
        $this->seed(RbacSeeder::class);

        $this->assertTrue(Gate::forUser(null)->check('viewAny', Product::class));
        $this->assertTrue(Gate::forUser(null)->check('viewAny', ProductCategory::class));
    }

    public function test_system_admin_role_can_manage_all_product_permissions(): void
    {
        $this->seed(RbacSeeder::class);

        $systemAdmin = User::factory()->create();
        $systemAdmin->assignRole(RoleName::SYSTEM_ADMIN->value);

        $this->assertTrue($systemAdmin->can(PermissionName::PRODUCTS_CREATE->value));
        $this->assertTrue($systemAdmin->can(PermissionName::PRODUCTS_DELETE->value));
        $this->assertTrue($systemAdmin->can(PermissionName::PRODUCTS_CATEGORY_UPDATE->value));
    }

    public function test_a_sanctum_role_can_receive_an_existing_permission(): void
    {
        $this->seed(RbacSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole(RoleName::SYSTEM_ADMIN->value);
        $role = Role::create(['name' => 'Stock Manager', 'guard_name' => 'sanctum']);

        $this->actingAs($admin)
            ->putJson("/api/rbac/roles/{$role->id}", [
                'permissions' => [PermissionName::PRODUCTS_CREATE->value],
            ])
            ->assertOk()
            ->assertJsonPath('permissions.0', PermissionName::PRODUCTS_CREATE->value);

        $role->refresh();
        $this->assertSame('web', $role->guard_name);
        $this->assertTrue($role->hasPermissionTo(PermissionName::PRODUCTS_CREATE->value));
    }
}
