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
        if (!Schema::hasTable('fact_inventory_movement')) {
            Schema::create('fact_inventory_movement', function (Blueprint $table) { 

                $table->id();

                $table->bigInteger('movement_code')->unique();

                $table->foreignId('product_id')->nullable();
                $table->foreignId('supplier_id')->nullable();
                $table->foreignId('warehouse_id')->nullable();

                $table->date('movement_date')->nullable();

                $table->string('movement_type')->nullable();

                $table->decimal('quantity_in',18,4)->nullable();
                $table->decimal('quantity_out',18,4)->nullable();

                $table->decimal('unit_cost',18,4)->nullable();

                $table->string('reference_type')->nullable();
                $table->string('reference_id')->nullable();

                $table->bigInteger('dwh_inventory_movement_key')->nullable();

                $table->string('source_system')->nullable();
                $table->bigInteger('source_movement_key')->nullable();

                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_inventory_movements');
    }
};
