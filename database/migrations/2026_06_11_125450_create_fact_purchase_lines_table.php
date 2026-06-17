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
        if (!Schema::hasTable('fact_purchase_line')) {
            Schema::create('fact_purchase_line', function (Blueprint $table) {        
                $table->id();
                $table->string('purchase_line_code')->unique();
                $table->string('purchase_code')->nullable();
                $table->foreignId('purchase_header_id')->nullable();
                $table->integer('purchase_line_number')->nullable();
                $table->foreignId('product_id')->nullable();
                $table->date('purchase_date')->nullable();
                $table->decimal('quantity', 18, 4)->nullable();
                $table->decimal('unit_cost', 18, 4)->nullable();
                $table->decimal('line_amount', 18, 4)->nullable();
                $table->integer('dwh_purchase_line_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_purchase_line_key')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_purchase_lines');
    }
};
