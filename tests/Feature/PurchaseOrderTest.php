<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $databases = collect(DB::select('PRAGMA database_list'))->pluck('name');
        if (! $databases->contains('tj_api')) {
            DB::statement("ATTACH DATABASE ':memory:' AS tj_api");
        }

        $tables = collect(DB::select("SELECT name FROM tj_api.sqlite_master WHERE type = 'table'"))
            ->pluck('name');
        if (! $tables->contains('dim_supplier')) {
            DB::statement('CREATE TABLE tj_api.dim_supplier (id INTEGER PRIMARY KEY, supplier_code TEXT, supplier_name TEXT, email TEXT)');
            DB::statement('CREATE TABLE tj_api.dim_warehouse (id INTEGER PRIMARY KEY, warehouse_code TEXT, warehouse_name TEXT)');
            DB::table('tj_api.dim_supplier')->insert([
                'id' => 1,
                'supplier_code' => 'SUP-1',
                'supplier_name' => 'Test Supplier',
                'email' => 'supplier@example.test',
            ]);
            DB::table('tj_api.dim_warehouse')->insert([
                'id' => 1,
                'warehouse_code' => 'WH-1',
                'warehouse_name' => 'Main Warehouse',
            ]);
        }
    }

    public function test_purchase_order_api_matches_the_admin_screen(): void
    {
        $categoryId = DB::table('product_categories')->insertGetId([
            'category_code' => 'CAT-PO',
            'category_name' => 'Purchase category',
            'parent_category_id' => null,
            'is_active' => true,
            'source_system' => 'test',
            'source_category_key' => 'cat-po',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $productId = DB::table('products')->insertGetId([
            'product_code' => 'SKU-PO',
            'product_name' => 'Ordered item',
            'barcode' => '300',
            'sku' => 'SKU-PO',
            'category_id' => $categoryId,
            'brand' => 'Test',
            'unit_of_measure' => 'each',
            'product_type' => 'stock',
            'is_serialized' => false,
            'is_weighted' => false,
            'tax_code' => 'VAT15',
            'tax_rate' => 15,
            'standard_cost' => 100,
            'list_price' => 140,
            'is_active' => true,
            'source_system' => 'test',
            'source_product_key' => 'sku-po',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create();
        $payload = [
            'supplier_id' => 1,
            'delivery_to' => 1,
            'comments' => ' PO-1 ',
            'lines' => [[
                'product_id' => $productId,
                'quantity' => 2,
                'unit_price' => 100,
                'discount_percentage' => 10,
                'vat_percentage' => 15,
            ]],
        ];

        $created = $this->actingAs($user)
            ->postJson('/api/purchase-orders', $payload)
            ->assertCreated()
            ->assertJsonPath('supplier.supplier_name', 'Test Supplier')
            ->assertJsonPath('warehouse.warehouse_name', 'Main Warehouse')
            ->assertJsonPath('status', 'draft')
            ->assertJsonPath('total_amount', '207.0000')
            ->assertJsonPath('lines.0.product.product_name', 'Ordered item');

        $this->assertEqualsWithDelta(207, (float) $created->json('lines.0.value_inc_vat'), 0.0001);

        $id = $created->json('id');
        $created->assertJsonPath('po_number', 'PO-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT));
        $created->assertJsonPath('purchase_order_number', 'PO-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT));

        $this->getJson('/api/purchase-orders?per_page=100')
            ->assertOk()
            ->assertJsonPath('per_page', 100)
            ->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('data.0.total_amount', '207.0000')
            ->assertJsonPath('data.0.supplier.supplier_name', 'Test Supplier');

        $this->putJson("/api/purchase-orders/{$id}", [
            'comments' => 'Updated',
            'lines' => [[
                'product_id' => $productId,
                'quantity' => 1,
                'unit_price' => 50,
                'discount_percentage' => 0,
                'vat_percentage' => 15,
            ]],
        ])->assertOk()
            ->assertJsonPath('comments', 'Updated')
            ->assertJsonPath('total_amount', '57.5000');

        $this->assertSame(1, PurchaseOrder::findOrFail($id)->lines()->count());

        $this->deleteJson("/api/purchase-orders/{$id}")
            ->assertOk();
        $this->assertNull(PurchaseOrder::find($id));
    }

    public function test_purchase_order_rejects_unknown_supplier_warehouse_and_product(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/purchase-orders', [
                'supplier_id' => 99,
                'delivery_to' => 99,
                'lines' => [[
                    'product_id' => 99,
                    'quantity' => 1,
                    'unit_price' => 10,
                ]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['supplier_id', 'delivery_to', 'lines.0.product_id']);
    }

    public function test_admin_client_can_read_the_current_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('email', $user->email);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }
}
