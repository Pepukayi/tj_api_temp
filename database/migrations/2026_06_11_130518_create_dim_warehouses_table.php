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
        if (!Schema::hasTable('dim_warehouse')) {
            Schema::create('dim_warehouse', function (Blueprint $table) { 
                $table->id();

                $table->string('warehouse_code')->unique();
                $table->string('warehouse_name')->nullable();

                $table->integer('dwh_warehouse_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_warehouse_key')->nullable();

                $table->boolean('is_active')->default(true);

                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dim_warehouses');
    }
};
