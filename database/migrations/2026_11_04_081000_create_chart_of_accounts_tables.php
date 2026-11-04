<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('account_types', function(Blueprint $t){ $t->id(); $t->string('code',20)->unique(); $t->string('name',100); $t->string('normal_balance',6); $t->timestamps(); });
        Schema::create('account_groups', function(Blueprint $t){ $t->id(); $t->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete(); $t->string('code',30); $t->string('name',120); $t->foreignId('parent_id')->nullable()->constrained('account_groups')->restrictOnDelete(); $t->timestamps(); $t->unique(['company_financial_profile_id','code']); });
        Schema::create('accounts',function(Blueprint $t){ $t->id(); $t->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete(); $t->foreignId('account_type_id')->constrained('account_types')->restrictOnDelete(); $t->foreignId('account_group_id')->nullable()->constrained('account_groups')->restrictOnDelete(); $t->foreignId('parent_id')->nullable()->constrained('accounts')->restrictOnDelete(); $t->string('number',40); $t->string('name',160); $t->boolean('is_active')->default(true); $t->boolean('allow_posting')->default(true); $t->timestamps(); $t->unique(['company_financial_profile_id','number']); });
        Schema::create('account_numbering',function(Blueprint $t){ $t->id(); $t->foreignId('company_financial_profile_id')->unique()->constrained('company_financial_profiles')->cascadeOnDelete(); $t->string('prefix',15)->default(''); $t->unsignedTinyInteger('number_length')->default(6); $t->unsignedBigInteger('next_number')->default(1); $t->timestamps(); });
        Schema::create('account_mappings',function(Blueprint $t){ $t->id(); $t->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete(); $t->string('mapping_key',80); $t->foreignId('account_id')->constrained('accounts')->restrictOnDelete(); $t->timestamps(); $t->unique(['company_financial_profile_id','mapping_key']); });
    }
    public function down():void { foreach(['account_mappings','account_numbering','accounts','account_groups','account_types'] as $t) Schema::dropIfExists($t); }
};
