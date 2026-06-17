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
        if (!Schema::hasTable('dim_area')) {
            Schema::create('dim_area', function (Blueprint $table) {
                $table->id();
                $table->integer('area_code')->unique();
                $table->string('area_name');
                $table->integer('dwh_area_key')->nullable();
                $table->string('source_system')->nullable();
                $table->integer('source_area_key')->nullable();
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
        Schema::dropIfExists('dim_areas');
    }
};
