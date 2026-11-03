<?php

namespace Tests\Feature;

use App\Models\FactInventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StockTransferTest extends TestCase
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
        $columns = collect(DB::select('PRAGMA tj_api.table_info(dim_warehouse)'))->pluck('name');
        if (! $columns->contains('is_active')) {
            DB::statement('ALTER TABLE tj_api.dim_warehouse ADD COLUMN is_active INTEGER DEFAULT 1');
        }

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

        foreach ([901 => 'Source Warehouse', 902 => 'Destination Warehouse'] as $id => $name) {
            DB::table('tj_api.dim_warehouse')->updateOrInsert(
                ['id' => $id],
                [
                    'warehouse_code' => 'WH-'.$id,
                    'warehouse_name' => $name,
                    'is_active' => 1,
                ]
            );
        }
    }

    public function test_transfer_moves_stock_between_warehouses(): void
    {
        $user = User::factory()->create();
        $productId = $this->createProduct('SKU-TR');
        $this->receive($productId, 901, 5);

        $this->actingAs($user)
            ->getJson('/api/warehouses/901/on-hand')
            ->assertOk()
            ->assertJsonPath('data.0.product_id', $productId)
            ->assertJsonPath('data.0.on_hand', 5);

        $response = $this->postJson('/api/stock-transfers', [
            'from_warehouse_id' => 901,
            'to_warehouse_id' => 902,
            'document_date' => '2026-11-01',
            'reference' => 'VAN-1',
            'lines' => [
                ['product_id' => $productId, 'quantity' => 2],
            ],
        ])->assertCreated()
            ->assertJsonPath('transfer_number', 'TR-00001')
            ->assertJsonPath('status', 'completed')
            ->assertJsonPath('reference', 'VAN-1')
            ->assertJsonPath('from_warehouse.warehouse_name', 'Source Warehouse')
            ->assertJsonPath('to_warehouse.warehouse_name', 'Destination Warehouse')
            ->assertJsonPath('lines.0.quantity', '2.0000');

        $transferId = $response->json('id');

        $this->assertDatabaseHas('tj_api.fact_inventory_movement', [
            'product_id' => $productId,
            'warehouse_id' => 901,
            'movement_type' => 'TRANSFER_OUT',
            'quantity_out' => 2,
            'reference_type' => 'stock_transfer',
            'reference_id' => (string) $transferId,
        ]);
        $this->assertDatabaseHas('tj_api.fact_inventory_movement', [
            'product_id' => $productId,
            'warehouse_id' => 902,
            'movement_type' => 'TRANSFER_IN',
            'quantity_in' => 2,
            'reference_id' => (string) $transferId,
        ]);

        $this->assertSame(5.0, (float) Product::find($productId)->stock);
        $this->assertSame(3.0, app(\App\Services\StockLedger::class)->onHandAt($productId, 901));
        $this->assertSame(2.0, app(\App\Services\StockLedger::class)->onHandAt($productId, 902));

        $this->getJson('/api/stock-transfers')
            ->assertOk()
            ->assertJsonPath('data.0.transfer_number', 'TR-00001')
            ->assertJsonPath('data.0.from_warehouse.warehouse_name', 'Source Warehouse');
    }

    public function test_transfer_rejects_more_than_the_source_warehouse_has(): void
    {
        $user = User::factory()->create();
        $productId = $this->createProduct('SKU-SHORT');
        $this->receive($productId, 901, 5);
        $this->receive($productId, null, 20);

        $this->actingAs($user)
            ->postJson('/api/stock-transfers', [
                'from_warehouse_id' => 901,
                'to_warehouse_id' => 902,
                'document_date' => '2026-11-01',
                'lines' => [
                    ['product_id' => $productId, 'quantity' => 6],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['lines']);

        $this->assertSame(0, DB::table('stock_transfers')->count());
        $this->assertSame(5.0, app(\App\Services\StockLedger::class)->onHandAt($productId, 901));
        $this->assertSame(0.0, app(\App\Services\StockLedger::class)->onHandAt($productId, 902));
    }

    public function test_transfer_rejects_the_same_warehouse_and_guests(): void
    {
        $productId = $this->createProduct('SKU-SAME');

        $this->postJson('/api/stock-transfers', [
            'from_warehouse_id' => 901,
            'to_warehouse_id' => 902,
            'document_date' => '2026-11-01',
            'lines' => [
                ['product_id' => $productId, 'quantity' => 1],
            ],
        ])->assertUnauthorized();

        $this->actingAs(User::factory()->create())
            ->postJson('/api/stock-transfers', [
                'from_warehouse_id' => 901,
                'to_warehouse_id' => 901,
                'document_date' => '2026-11-01',
                'lines' => [
                    ['product_id' => $productId, 'quantity' => 1],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from_warehouse_id', 'to_warehouse_id']);
    }

    private function createProduct(string $code): int
    {
        $categoryId = DB::table('product_categories')->insertGetId([
            'category_code' => 'CAT-'.$code,
            'category_name' => 'Transfer category',
            'parent_category_id' => null,
            'is_active' => true,
            'source_system' => 'test',
            'source_category_key' => strtolower($code),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('products')->insertGetId([
            'product_code' => $code,
            'product_name' => 'Transferred item',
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

    private function receive(int $productId, ?int $warehouseId, float $quantity): void
    {
        FactInventoryMovement::create([
            'movement_code' => ((int) DB::table('tj_api.fact_inventory_movement')->max('movement_code')) + 1,
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'movement_date' => '2026-11-01',
            'movement_type' => 'PURCHASE_RECEIPT',
            'quantity_in' => $quantity,
            'quantity_out' => 0,
            'unit_cost' => 8,
        ]);
    }
}
