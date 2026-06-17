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
        if (!Schema::hasTable('dim_customer_category')) {
            Schema::create('dim_customer_category', function (Blueprint $table) {
                $table->id();

                $table->string('customer_category_code')->unique();
                $table->string('customer_category_name')->nullable();

                $table->integer('dwh_customer_category_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_customer_category_key')->nullable();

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
        Schema::dropIfExists('dim_customer_categories');
    }
};
