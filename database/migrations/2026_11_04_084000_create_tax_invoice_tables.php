<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up():void {
        Schema::create('tax_invoice_numbering',function(Blueprint $t){$t->id();$t->foreignId('company_financial_profile_id')->unique()->constrained('company_financial_profiles')->restrictOnDelete();$t->string('prefix',20)->default('INV-');$t->unsignedBigInteger('next_number')->default(1);$t->unsignedTinyInteger('pad_length')->default(6);$t->timestamps();});
        Schema::create('tax_invoices',function(Blueprint $t){$t->id();$t->foreignId('company_financial_profile_id')->constrained('company_financial_profiles')->restrictOnDelete();$t->unsignedBigInteger('sales_header_id')->nullable();$t->string('invoice_number',80)->nullable();$t->date('invoice_date');$t->string('customer_name',200);$t->string('customer_tax_number',100)->nullable();$t->text('customer_address')->nullable();$t->decimal('subtotal',18,2);$t->decimal('vat_amount',18,2);$t->decimal('total',18,2);$t->string('status',20)->default('draft');$t->timestampTz('issued_at')->nullable();$t->unsignedBigInteger('issued_by')->nullable();$t->timestamps();$t->unique(['company_financial_profile_id','invoice_number']);$t->unique(['company_financial_profile_id','sales_header_id']);});
        Schema::create('tax_invoice_lines',function(Blueprint $t){$t->id();$t->foreignId('tax_invoice_id')->constrained('tax_invoices')->cascadeOnDelete();$t->string('description',255);$t->decimal('quantity',18,4);$t->decimal('unit_price',18,2);$t->decimal('line_subtotal',18,2);$t->decimal('vat_amount',18,2);$t->decimal('line_total',18,2);$t->timestamps();});
        Schema::create('tax_adjustment_notes',function(Blueprint $t){$t->id();$t->foreignId('tax_invoice_id')->constrained('tax_invoices')->restrictOnDelete();$t->string('type',10);$t->string('reason',500);$t->decimal('amount',18,2);$t->string('status',20)->default('draft');$t->timestamps();});
    }
    public function down():void {foreach(['tax_adjustment_notes','tax_invoice_lines','tax_invoices','tax_invoice_numbering'] as $t) Schema::dropIfExists($t);}
};
