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
        if (!Schema::hasTable('fact_sales_header')) {
            Schema::create('fact_sales_header', function (Blueprint $table) {
                $table->id();

                $table->string('invoice_code')->unique();
                $table->string('invoice_number')->nullable();

                $table->foreignId('customer_id')->nullable();
                $table->foreignId('user_id')->nullable();
                $table->foreignId('warehouse_id')->nullable();
                $table->foreignId('area_id')->nullable();
                $table->foreignId('sales_rep_id')->nullable();

                $table->date('invoice_date')->nullable();

                $table->decimal('gross_amount', 18, 4)->nullable();
                $table->decimal('discount_amount', 18, 4)->nullable();
                $table->decimal('tax_amount', 18, 4)->nullable();
                $table->decimal('net_amount', 18, 4)->nullable();

                $table->string('invoice_status')->nullable();
                $table->string('pay_status')->nullable();

                $table->integer('dwh_sales_header_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_invoice_key')->nullable();

                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_sales_headers');
    }
};
