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
        if (!Schema::hasTable('fact_payment')) {
            Schema::create('fact_payment', function (Blueprint $table) {        
                $table->id();

                $table->string('payment_code')->unique();
                $table->string('invoice_code')->nullable();

                $table->foreignId('customer_id')->nullable();
                $table->foreignId('user_id')->nullable();
                $table->foreignId('warehouse_id')->nullable();
                $table->foreignId('payment_method_id')->nullable();

                $table->date('payment_date')->nullable();

                $table->decimal('payment_amount', 18, 4)->nullable();
                $table->string('reference_number')->nullable();
                $table->string('payment_type')->nullable();

                $table->integer('dwh_payment_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_payment_key')->nullable();

                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_payments');
    }
};
