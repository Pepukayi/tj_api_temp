<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('delivery_to')->nullable(); // warehouse id
            $table->unsignedBigInteger('captured_by')->nullable(); // user id
            $table->text('comments')->nullable();
            $table->decimal('total_ex_vat', 18, 4)->default(0);
            $table->decimal('total_inc_vat', 18, 4)->default(0);
            $table->decimal('total_vat', 18, 4)->default(0);
            $table->unsignedBigInteger('approver_id')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id')->index();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->integer('quantity')->default(0);
            $table->decimal('unit_price', 14, 4)->default(0);
            $table->decimal('discount_percentage', 8, 4)->default(0);
            $table->decimal('vat_percentage', 8, 4)->default(0);
            $table->decimal('value_ex_vat', 18, 4)->default(0);
            $table->decimal('value_inc_vat', 18, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
    }
};
