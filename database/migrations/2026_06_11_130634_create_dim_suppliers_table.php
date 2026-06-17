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
        if (!Schema::hasTable('dim_supplier')) {
            Schema::create('dim_supplier', function (Blueprint $table) {         

                $table->id();

                $table->string('supplier_code')->unique();
                $table->string('supplier_name')->nullable();

                $table->string('contact_name')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->string('address_line_1')->nullable();
                $table->string('city')->nullable();

                $table->integer('dwh_supplier_key')->nullable();
                $table->string('source_system')->nullable();
                $table->string('source_supplier_key')->nullable();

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
        Schema::dropIfExists('dim_suppliers');
    }
};
