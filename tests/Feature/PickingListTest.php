<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PickingListTest extends TestCase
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
            ['warehouse_code' => 'WH-1', 'warehouse_name' => 'Montague', 'is_active' => 1]
        );
    }

    public function test_picking_list_uses_a_configured_picker(): void
    {
        $user = User::factory()->create();
        $productId = $this->createProduct('SKU-PICK');
        $openOrderId = $this->createOrder();
        $pickedOrderId = $this->createOrder();

        $this->actingAs($user)
            ->getJson('/api/orders/unpicked')
            ->assertOk()
            ->assertJsonFragment(['id' => $openOrderId, 'order_number' => (string) $openOrderId])
            ->assertJsonFragment(['id' => $pickedOrderId, 'order_number' => (string) $pickedOrderId]);

        $this->actingAs($user)
            ->getJson('/api/pickers')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Asanda')
            ->assertJsonPath('data.1.name', 'Laptop')
            ->assertJsonPath('data.2.name', 'Shane');

        $response = $this->actingAs($user)
            ->postJson('/api/picking-lists', [
                'warehouse_id' => 1,
                'order_id' => $openOrderId,
                'picker' => 'Asanda',
                'pick_date' => '2026-11-04',
                'lines' => [
                    ['product_id' => $productId, 'quantity' => 2, 'location' => 'A1'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('picking_number', 'PL-00001')
            ->assertJsonPath('picker', 'Asanda')
            ->assertJsonPath('order_id', $openOrderId)
            ->assertJsonPath('order_number', (string) $openOrderId)
            ->assertJsonPath('status', 'open')
            ->assertJsonPath('warehouse_name', 'Montague')
            ->assertJsonPath('lines.0.quantity', '2.0000')
            ->assertJsonPath('lines.0.location', 'A1');

        $id = $response->json('id');

        $this->getJson('/api/picking-lists')
            ->assertOk()
            ->assertJsonPath('data.0.picking_number', 'PL-00001')
            ->assertJsonPath('data.0.picker', 'Asanda');

        $this->postJson("/api/picking-lists/{$id}/confirm")
            ->assertOk()
            ->assertJsonPath('status', 'picked');

        $this->postJson("/api/picking-lists/{$id}/confirm")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->getJson('/api/orders/unpicked')
            ->assertOk()
            ->assertJsonMissing(['id' => $openOrderId])
            ->assertJsonFragment(['id' => $pickedOrderId, 'order_number' => (string) $pickedOrderId]);

        $this->postJson('/api/picking-lists', [
            'warehouse_id' => 1,
            'order_id' => $openOrderId,
            'picker' => 'Shane',
            'pick_date' => '2026-11-04',
            'lines' => [
                ['product_id' => $productId, 'quantity' => 1],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['order_id']);
    }

    public function test_picking_list_rejects_unknown_pickers_and_guests(): void
    {
        $productId = $this->createProduct('SKU-PICK-2');
        $orderId = $this->createOrder();

        $this->postJson('/api/picking-lists', [
            'warehouse_id' => 1,
            'picker' => 'Asanda',
            'pick_date' => '2026-11-04',
            'lines' => [
                ['product_id' => $productId, 'quantity' => 1],
            ],
        ])->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->postJson('/api/picking-lists', [
                'warehouse_id' => 1,
                'order_id' => $orderId,
                'picker' => 'Someone else',
                'pick_date' => '2026-11-04',
                'lines' => [
                    ['product_id' => $productId, 'quantity' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['picker']);

        $this->assertSame(0, DB::table('picking_lists')->count());
    }

    private function createOrder(): int
    {
        return DB::table('purchase_orders')->insertGetId([
            'status' => 'approved',
            'total_ex_vat' => 0,
            'total_inc_vat' => 0,
            'total_vat' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createProduct(string $code): int
    {
        $categoryId = DB::table('product_categories')->insertGetId([
            'category_code' => 'CAT-'.$code,
            'category_name' => 'Picking category',
            'parent_category_id' => null,
            'is_active' => true,
            'source_system' => 'test',
            'source_category_key' => strtolower($code),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('products')->insertGetId([
            'product_code' => $code,
            'product_name' => 'Picked item',
            'barcode' => $code,
            'sku' => $code,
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
            'source_product_key' => strtolower($code),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
