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
        if (!Schema::hasTable('dim_payment_method')) {
            Schema::create('dim_payment_method', function (Blueprint $table) { 
                $table->id();

                $table->string('payment_method_code')->unique();
                $table->string('payment_method_name')->nullable();
                $table->string('payment_method_type')->nullable();

                $table->integer('dwh_payment_method_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_payment_method_key')->nullable();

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
        Schema::dropIfExists('dim_payment_methods');
    }
};
