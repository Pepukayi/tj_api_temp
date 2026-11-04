<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::create('inventory_gl_mappings',function(Blueprint $t){$t->id();$t->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();$t->string('movement_type',40);$t->foreignId('debit_account_id')->constrained('accounts')->restrictOnDelete();$t->foreignId('credit_account_id')->constrained('accounts')->restrictOnDelete();$t->timestamps();$t->unique(['company_financial_profile_id','movement_type']);});
        Schema::create('inventory_accounting_postings',function(Blueprint $t){$t->id();$t->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();$t->string('posting_type',40);$t->unsignedBigInteger('source_id');$t->foreignId('accounting_journal_id')->unique()->constrained('accounting_journals')->restrictOnDelete();$t->timestamps();$t->unique(['company_financial_profile_id','source_id'],'inventory_post_source_unique');});
        Schema::create('inventory_variances',function(Blueprint $t){$t->id();$t->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();$t->unsignedBigInteger('product_id');$t->unsignedBigInteger('warehouse_id');$t->decimal('expected_quantity',18,4);$t->decimal('actual_quantity',18,4);$t->string('status',20)->default('open');$t->string('resolution',500)->nullable();$t->unsignedBigInteger('resolved_by')->nullable();$t->timestampTz('resolved_at')->nullable();$t->timestamps();});
    }
    public function down():void {foreach(['inventory_variances','inventory_accounting_postings','inventory_gl_mappings'] as $t) Schema::dropIfExists($t);}
};
