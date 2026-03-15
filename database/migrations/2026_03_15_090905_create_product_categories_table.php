<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('category_code')->unique();
            $table->text('category_name');
            $table->unsignedBigInteger('parent_category_id')->nullable();
            $table->boolean('is_active');
            $table->timestamps();
            $table->text('source_system');
            $table->text('source_category_key');

            $table->foreign('parent_category_id')->references('id')->on('product_categories');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_categories');
    }
};
