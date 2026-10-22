<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\Product;
use App\Models\User;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GoodsReceiptTest extends TestCase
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

    public function test_confirmed_grv_posts_good_stock_and_reviewed_prices(): void
    {
        Storage::fake('s3-private');

        $categoryId = DB::table('product_categories')->insertGetId([
            'category_code' => 'CAT-1',
            'category_name' => 'Test Category',
            'parent_category_id' => null,
            'is_active' => true,
            'source_system' => 'test',
            'source_category_key' => 'cat-1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $productId = DB::table('products')->insertGetId([
            'product_code' => 'SKU-100',
            'product_name' => 'Test Stock Item',
            'barcode' => '100',
            'sku' => 'SKU-100',
            'category_id' => $categoryId,
            'brand' => 'Test',
            'unit_of_measure' => 'each',
            'product_type' => 'stock',
            'is_serialized' => false,
            'is_weighted' => false,
            'tax_code' => 'VAT15',
            'tax_rate' => 15,
            'standard_cost' => 10,
            'list_price' => 18,
            'is_active' => true,
            'source_system' => 'test',
            'source_product_key' => 'sku-100',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $secondProductId = DB::table('products')->insertGetId([
            'product_code' => 'SKU-200',
            'product_name' => 'Second Stock Item',
            'barcode' => '200',
            'sku' => 'SKU-200',
            'category_id' => $categoryId,
            'brand' => 'Test',
            'unit_of_measure' => 'each',
            'product_type' => 'stock',
            'is_serialized' => false,
            'is_weighted' => false,
            'tax_code' => 'VAT15',
            'tax_rate' => 15,
            'standard_cost' => 8,
            'list_price' => 14,
            'is_active' => true,
            'source_system' => 'test',
            'source_product_key' => 'sku-200',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::factory()->create();
        $purchaseOrder = PurchaseOrder::create([
            'supplier_id' => 1,
            'delivery_to' => 1,
            'captured_by' => $user->id,
            'status' => 'approved',
        ]);
        $purchaseOrderLine = $purchaseOrder->lines()->create([
            'product_id' => $productId,
            'quantity' => 5,
            'unit_price' => 10,
            'value_ex_vat' => 50,
            'value_inc_vat' => 57.5,
        ]);
        $purchaseOrder->lines()->create([
            'product_id' => $secondProductId,
            'quantity' => 2,
            'unit_price' => 8,
            'value_ex_vat' => 16,
            'value_inc_vat' => 18.4,
        ]);

        $this->actingAs($user);

        $draftResponse = $this->post('/api/goods-receipts', [
            'purchase_order_id' => $purchaseOrder->id,
            'received_at' => '2026-09-28',
            'warehouse_id' => 1,
            'delivery_method' => 'courier',
            'courier_charge' => 25,
            'supplier_invoice' => UploadedFile::fake()->create('invoice.pdf', 20, 'application/pdf'),
            'lines' => [[
                'product_code' => 'SKU-100',
                'quantity_received' => 3,
                'quantity_short' => 1,
                'quantity_damaged' => 1,
                'invoice_unit_price' => 12,
                'new_selling_price' => 20,
                'good_photos' => [UploadedFile::fake()->image('good.png')],
                'damaged_photos' => [UploadedFile::fake()->image('damaged.png')],
            ], [
                'product_code' => 'SKU-200',
                'quantity_received' => 2,
                'quantity_short' => 0,
                'quantity_damaged' => 0,
                'invoice_unit_price' => 8,
                'selling_price_reviewed' => true,
            ]],
        ])->assertCreated()
            ->assertJsonPath('status', 'draft')
            ->assertJsonPath('lines.0.price_review.required', true);

        $receiptId = $draftResponse->json('id');
        $firstReceiptLineId = $draftResponse->json('lines.0.id');
        $secondReceiptLineId = $draftResponse->json('lines.1.id');
        $goodPhoto = Document::where('doc_type', 'goods-good')->firstOrFail();
        $damagedPhoto = Document::where('doc_type', 'goods-damaged')->firstOrFail();

        $this->assertDatabaseHas('documents', ['doc_type' => 'supplier-invoice']);
        $this->assertDatabaseHas('documents', ['doc_type' => 'goods-good']);
        $this->assertDatabaseHas('documents', ['doc_type' => 'goods-damaged']);

        $this->postJson("/api/goods-receipts/{$receiptId}/confirm")
            ->assertUnprocessable();

        $this->putJson("/api/goods-receipts/{$receiptId}", [
            'lines' => [[
                'general_ledger_code' => 'GL-ADJ-100',
            ]],
        ])->assertOk();

        $this->assertDatabaseHas('goods_receipt_lines', [
            'id' => $firstReceiptLineId,
            'quantity_received' => 3,
            'invoice_unit_price' => 12,
            'general_ledger_code' => 'GL-ADJ-100',
        ]);
        $this->assertDatabaseHas('goods_receipt_lines', [
            'id' => $secondReceiptLineId,
            'product_code' => 'SKU-200',
            'quantity_received' => 2,
        ]);
        $this->assertDatabaseHas('documents', ['id' => $goodPhoto->id]);
        $this->assertDatabaseHas('documents', ['id' => $damagedPhoto->id]);
        $this->assertTrue(Storage::disk('s3-private')->exists($goodPhoto->filename));
        $this->assertTrue(Storage::disk('s3-private')->exists($damagedPhoto->filename));

        $this->putJson("/api/goods-receipts/{$receiptId}", [
            'lines' => [[
                'id' => $firstReceiptLineId,
                'quantity_received' => 4,
                'selling_price_reviewed' => true,
            ]],
        ])->assertOk();

        $this->postJson("/api/goods-receipts/{$receiptId}/confirm")
            ->assertOk()
            ->assertJsonPath('status', 'confirmed');

        $product = Product::findOrFail($productId);
        $this->assertSame('12.0000', $product->standard_cost);
        $this->assertSame('20.00', $product->list_price);

        $movement = DB::table('fact_inventory_movement')->where('reference_id', (string) $receiptId)->first();
        $this->assertNotNull($movement);
        $this->assertSame(3.0, (float) $movement->quantity_in);
        $this->assertSame(12.0, (float) $movement->unit_cost);
        $this->assertSame('PURCHASE_RECEIPT', $movement->movement_type);
        $this->assertSame($purchaseOrderLine->id, (int) DB::table('goods_receipt_lines')->value('purchase_order_line_id'));
    }

    public function test_grv_validation_failure_returns_json_without_accept_header(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/api/goods-receipts', [])
            ->assertUnprocessable()
            ->assertJsonStructure([
                'message',
                'errors' => ['purchase_order_id', 'received_at', 'warehouse_id', 'delivery_method', 'lines'],
            ]);
    }

    public function test_other_api_controller_validation_failure_returns_json_without_accept_header(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/api/purchase-orders', [])
            ->assertUnprocessable()
            ->assertJsonStructure([
                'message',
                'errors' => ['supplier_id', 'lines'],
            ]);
    }
}
