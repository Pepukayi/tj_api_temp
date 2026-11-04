<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('stage2_quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();
            $table->string('code', 100)->nullable();
            $table->string('name', 255)->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->date('document_date')->nullable();
            $table->date('due_date')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['company_financial_profile_id','status']);
        });
        Schema::create('stage2_customer_journeys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();
            $table->string('code', 100)->nullable();
            $table->string('name', 255)->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->date('event_date')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['company_financial_profile_id','status']);
        });
        Schema::create('stage2_customer_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();
            $table->string('code', 100)->nullable();
            $table->string('name', 255)->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->date('event_date')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['company_financial_profile_id','status']);
        });
        Schema::create('stage2_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();
            $table->string('code', 100)->nullable();
            $table->string('name', 255)->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->date('document_date')->nullable();
            $table->date('due_date')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['company_financial_profile_id','status']);
        });
        Schema::create('stage2_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();
            $table->string('code', 100)->nullable();
            $table->string('name', 255)->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->date('document_date')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['company_financial_profile_id','status']);
        });
        Schema::create('stage2_payment_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();
            $table->string('code', 100)->nullable();
            $table->string('name', 255)->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('payment_id')->nullable();
            $table->date('document_date')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['company_financial_profile_id','status']);
        });
        Schema::create('stage2_sales_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();
            $table->string('code', 100)->nullable();
            $table->string('name', 255)->nullable();
            $table->text('description')->nullable();
            $table->decimal('amount', 18, 2)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->date('document_date')->nullable();
            $table->date('due_date')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['company_financial_profile_id','status']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('stage2_sales_orders');
        Schema::dropIfExists('stage2_payment_reconciliations');
        Schema::dropIfExists('stage2_payment_allocations');
        Schema::dropIfExists('stage2_invoices');
        Schema::dropIfExists('stage2_customer_interactions');
        Schema::dropIfExists('stage2_customer_journeys');
        Schema::dropIfExists('stage2_quotations');
    }
};
