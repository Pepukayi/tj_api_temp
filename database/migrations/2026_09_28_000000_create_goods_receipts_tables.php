<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('grv_number')->nullable()->unique();
            $table->unsignedBigInteger('purchase_order_id')->index();
            $table->date('received_at');
            $table->unsignedBigInteger('received_by')->nullable();
            $table->unsignedBigInteger('warehouse_id');
            $table->string('delivery_method', 80);
            $table->decimal('courier_charge', 14, 2)->nullable();
            $table->unsignedBigInteger('supplier_invoice_document_id')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedBigInteger('confirmed_by')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('goods_receipt_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('goods_receipt_id')->index();
            $table->unsignedBigInteger('purchase_order_line_id')->index();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('product_code');
            $table->string('description')->nullable();
            $table->decimal('quantity_ordered', 18, 4)->default(0);
            $table->decimal('quantity_received', 18, 4)->default(0);
            $table->decimal('quantity_short', 18, 4)->default(0);
            $table->decimal('quantity_damaged', 18, 4)->default(0);
            $table->decimal('invoice_unit_price', 18, 4)->default(0);
            $table->decimal('new_selling_price', 18, 2)->nullable();
            $table->boolean('selling_price_reviewed')->default(false);
            $table->string('general_ledger_code')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_movement_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedBigInteger('last_value')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movement_sequences');
        Schema::dropIfExists('goods_receipt_lines');
        Schema::dropIfExists('goods_receipts');
    }
};