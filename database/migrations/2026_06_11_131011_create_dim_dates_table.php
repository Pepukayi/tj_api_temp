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
        if (!Schema::hasTable('dim_date')) {
            Schema::create('dim_date', function (Blueprint $table) { 
                $table->id();
                $table->integer('date_key')->unique();
                $table->date('full_date');
                $table->integer('day_number')->nullable();
                $table->string('day_name', 20)->nullable();
                $table->integer('week_number')->nullable();
                $table->integer('month_number')->nullable();
                $table->string('month_name', 20)->nullable();
                $table->integer('quarter_number')->nullable();
                $table->integer('year_number')->nullable();
                $table->boolean('is_weekend')->default(false);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dim_dates');
    }
};
