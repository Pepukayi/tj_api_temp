<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('picking_lists', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id');
            $table->string('picker');
            $table->date('pick_date');
            $table->string('order_number')->nullable();
            $table->string('status')->default('open');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('picking_list_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('picking_list_id')->index();
            $table->unsignedBigInteger('product_id')->index();
            $table->decimal('quantity', 18, 4);
            $table->string('location')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('picking_list_lines');
        Schema::dropIfExists('picking_lists');
    }
};
