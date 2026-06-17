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
        if (!Schema::hasTable('product')) {
            Schema::create('product', function (Blueprint $table) {
                $table->integer('dwh_product_key')->nullable()->after('source_product_key');
                $table->text('product_description')->nullable()->after('product_name');
                $table->string('dwh_category_code')->nullable()->after('dwh_product_key');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('product')) {
            Schema::create('product', function (Blueprint $table) {
                $table->dropColumn([
                    'dwh_product_key',
                    'product_description',
                    'dwh_category_code',
                ]);
            });
        }
    }
};
