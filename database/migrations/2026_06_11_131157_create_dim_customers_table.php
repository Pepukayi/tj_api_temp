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
        if (!Schema::hasTable('dim_customer')) {
            Schema::create('dim_customer', function (Blueprint $table) {
                $table->id();

                $table->string('customer_code')->unique();
                $table->string('customer_name');

                $table->string('address_line_1')->nullable();
                $table->string('address_line_2')->nullable();
                $table->string('city')->nullable();
                $table->string('region')->nullable();
                $table->string('postal_code')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();

                $table->string('area_code')->nullable();
                $table->string('sales_rep_code')->nullable();
                $table->string('customer_category_code')->nullable();

                $table->integer('dwh_customer_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_customer_key')->nullable();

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
        Schema::dropIfExists('dim_customers');
    }
};
