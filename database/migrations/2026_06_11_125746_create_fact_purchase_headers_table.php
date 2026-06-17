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
        if (!Schema::hasTable('fact_purchase_header')) {
            Schema::create('fact_purchase_header', function (Blueprint $table) {
                $table->id();

                $table->string('purchase_code')->unique();
                $table->string('purchase_number')->nullable();

                $table->foreignId('supplier_id')->nullable();
                $table->foreignId('user_id')->nullable();
                $table->foreignId('warehouse_id')->nullable();

                $table->date('purchase_date')->nullable();

                $table->decimal('gross_amount', 18, 4)->nullable();
                $table->decimal('tax_amount', 18, 4)->nullable();
                $table->decimal('net_amount', 18, 4)->nullable();

                $table->string('purchase_status')->nullable();

                $table->integer('dwh_purchase_header_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_purchase_key')->nullable();

                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_purchase_headers');
    }
};
