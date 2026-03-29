<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('product_code')->unique();
            $table->text('product_name');
            $table->text('barcode');
            $table->text('sku');
            $table->unsignedBigInteger('category_id');
            $table->text('brand');
            $table->text('unit_of_measure');
            $table->text('product_type');
            $table->boolean('is_serialized');
            $table->boolean('is_weighted');
            $table->text('tax_code');
            $table->decimal('tax_rate', 6, 3);
            $table->decimal('standard_cost', 18, 4);
            $table->decimal('list_price', 18, 2);
            $table->boolean('is_active');
            $table->timestamps();
            $table->text('source_system');
            $table->text('source_product_key');
            $table->json('images')->nullable(); // Stores an array of image filenames (e.g., S3 paths)
            $table->foreign('category_id')->references('id')->on('product_categories');
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
