<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accounting_currencies', function (Blueprint $table) {
            $table->id();
            $table->char('code', 3)->unique();
            $table->string('name', 100);
            $table->string('symbol', 10)->nullable();
            $table->unsignedTinyInteger('decimal_places')->default(2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('company_financial_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('company_code', 30)->unique();
            $table->string('company_name', 200);
            $table->string('registration_number', 100)->nullable();
            $table->string('tax_number', 100)->nullable();
            $table->char('base_currency_code', 3);
            $table->unsignedTinyInteger('financial_year_start_month')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->foreign('base_currency_code')->references('code')->on('accounting_currencies')->restrictOnDelete();
        });
        Schema::create('financial_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();
            $table->string('code', 30);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->unique(['company_financial_profile_id', 'code']);
        });
        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('financial_year_id')->constrained('financial_years')->restrictOnDelete();
            $table->string('name', 100);
            $table->unsignedTinyInteger('period_number');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('closed');
            $table->timestampTz('opened_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->foreignId('opened_by')->nullable();
            $table->foreignId('closed_by')->nullable();
            $table->timestamps();
            $table->unique(['financial_year_id', 'period_number']);
        });
        Schema::create('accounting_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_financial_profile_id')->unique()->constrained('company_financial_profiles')->cascadeOnDelete();
            $table->boolean('allow_backdated_entries')->default(false);
            $table->boolean('require_journal_approval')->default(true);
            $table->boolean('auto_post_inventory')->default(false);
            $table->string('date_format', 30)->default('Y-m-d');
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('accounting_preferences');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('financial_years');
        Schema::dropIfExists('company_financial_profiles');
        Schema::dropIfExists('accounting_currencies');
    }
};
