<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->string('appliance');
            $table->string('serial_number')->nullable();
            $table->unsignedBigInteger('technician_id');
            $table->date('booked_date');
            $table->string('priority');
            $table->text('fault');
            $table->string('status')->default('Open');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('job_card_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id')->index();
            $table->unsignedBigInteger('product_id')->index();
            $table->string('description');
            $table->decimal('quantity', 18, 4);
            $table->decimal('unit_price', 18, 2);
            $table->timestamps();
        });

        Schema::create('job_card_labour', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id')->index();
            $table->string('description');
            $table->decimal('hours', 8, 2);
            $table->decimal('rate', 18, 2);
            $table->timestamps();
        });

        Schema::create('job_card_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('job_card_id')->index();
            $table->string('description');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_card_events');
        Schema::dropIfExists('job_card_labour');
        Schema::dropIfExists('job_card_lines');
        Schema::dropIfExists('job_cards');
    }
};
