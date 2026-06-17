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
        if (!Schema::hasTable('fact_sales_line')) {
            Schema::create('fact_sales_line', function (Blueprint $table) {
                $table->id();

                $table->string('sales_line_code')->unique();
                $table->string('invoice_code')->nullable();
                $table->foreignId('sales_header_id')->nullable();

                $table->integer('invoice_line_number')->nullable();

                $table->foreignId('product_id')->nullable();
                $table->date('invoice_date')->nullable();

                $table->decimal('quantity', 18, 4)->nullable();
                $table->decimal('unit_price', 18, 4)->nullable();
                $table->decimal('discount_amount', 18, 4)->nullable();
                $table->decimal('tax_amount', 18, 4)->nullable();
                $table->decimal('line_amount', 18, 4)->nullable();
                $table->decimal('cost_amount', 18, 4)->nullable();
                $table->decimal('profit_amount', 18, 4)->nullable();

                $table->integer('dwh_sales_line_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_sales_line_key')->nullable();

                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_sales_lines');
    }
};
