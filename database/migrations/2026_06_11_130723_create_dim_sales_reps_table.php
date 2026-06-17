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
        if (!Schema::hasTable('dim_sales_rep')) {
            Schema::create('dim_sales_rep', function (Blueprint $table) {    
                $table->id();

                $table->string('sales_rep_code')->unique();
                $table->string('sales_rep_name')->nullable();
                $table->string('branch_code')->nullable();

                $table->integer('dwh_sales_rep_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_sales_rep_key')->nullable();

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
        Schema::dropIfExists('dim_sales_reps');
    }
};
