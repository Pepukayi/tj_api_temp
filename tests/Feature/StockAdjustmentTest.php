<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\FactInventoryMovement;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $databases = collect(DB::select('PRAGMA database_list'))->pluck('name');
        if (! $databases->contains('tj_api')) {
            DB::statement("ATTACH DATABASE ':memory:' AS tj_api");
        }

        DB::statement('CREATE TABLE IF NOT EXISTS tj_api.dim_warehouse (
            id INTEGER PRIMARY KEY,
            warehouse_code TEXT,
            warehouse_name TEXT,
            is_active INTEGER
        )');
        DB::table('tj_api.dim_warehouse')->updateOrInsert(
            ['id' => 1],
            ['warehouse_code' => 'WH-1', 'warehouse_name' => 'Main', 'is_active' => 1]
        );
        DB::table('tj_api.dim_warehouse')->updateOrInsert(
            ['id' => 2],
            ['warehouse_code' => 'WH-2', 'warehouse_name' => 'Second', 'is_active' => 1]
        );

        DB::statement('CREATE TABLE IF NOT EXISTS tj_api.fact_inventory_movement (
            id INTEGER PRIMARY KEY,
            movement_code INTEGER UNIQUE,
            product_id INTEGER,
            supplier_id INTEGER,
            warehouse_id INTEGER,
            movement_date TEXT,
            movement_type TEXT,
            quantity_in NUMERIC,
            quantity_out NUMERIC,
            unit_cost NUMERIC,
            reference_type TEXT,
            reference_id TEXT,
            dwh_inventory_movement_key INTEGER,
            source_system TEXT,
            source_movement_key INTEGER,
            created_at TEXT,
            updated_at TEXT
        )');
    }

    public function test_stock_adjustment_sets_on_hand_quantity(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::factory()->create();
        $user->assignRole(RoleName::SYSTEM_ADMIN->value);

        $categoryId = DB::table('product_categories')->insertGetId([
            'category_code' => 'CAT-ST',
            'category_name' => 'Stock category',
            'parent_category_id' => null,
            'is_active' => true,
            'source_system' => 'test',
            'source_category_key' => 'cat-st',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productId = DB::table('products')->insertGetId([
            'product_code' => 'SKU-ST',
            'product_name' => 'Counted item',
            'barcode' => '400',
            'sku' => 'SKU-ST',
            'category_id' => $categoryId,
            'brand' => 'Test',
            'unit_of_measure' => 'each',
            'product_type' => 'stock',
            'is_serialized' => false,
            'is_weighted' => false,
            'tax_code' => 'VAT15',
            'tax_rate' => 15,
            'standard_cost' => 8,
            'list_price' => 12,
            'is_active' => true,
            'source_system' => 'test',
            'source_product_key' => 'sku-st',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        FactInventoryMovement::create([
            'movement_code' => 1,
            'product_id' => $productId,
            'warehouse_id' => 1,
            'movement_date' => now()->toDateString(),
            'movement_type' => 'PURCHASE_RECEIPT',
            'quantity_in' => 2,
            'quantity_out' => 0,
            'unit_cost' => 8,
        ]);

        $this->actingAs($user)
            ->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('data.0.stock', 2);

        $this->post("/api/products/{$productId}", ['stock' => 7, 'warehouse_id' => 1])
            ->assertOk()
            ->assertJsonPath('data.stock', 7);

        $this->getJson('/api/warehouses/1/on-hand')
            ->assertOk()
            ->assertJsonPath('data.0.product_id', $productId)
            ->assertJsonPath('data.0.on_hand', 7);
        $this->getJson('/api/warehouses/2/on-hand')
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->assertDatabaseHas('tj_api.fact_inventory_movement', [
            'product_id' => $productId,
            'warehouse_id' => 1,
            'movement_type' => 'STOCK_ADJUSTMENT',
            'quantity_in' => 5,
            'quantity_out' => 0,
        ]);

        $this->post("/api/products/{$productId}", ['stock' => 1, 'warehouse_id' => 1])
            ->assertOk()
            ->assertJsonPath('data.stock', 1);

        $this->assertSame(1.0, (float) FactInventoryMovement::where('product_id', $productId)
            ->selectRaw('COALESCE(SUM(COALESCE(quantity_in, 0) - COALESCE(quantity_out, 0)), 0) as on_hand')
            ->value('on_hand'));

        $this->post("/api/products/{$productId}", ['stock' => -1, 'warehouse_id' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['stock']);

        $this->post("/api/products/{$productId}", ['stock' => 4])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['warehouse_id']);
    }
}
