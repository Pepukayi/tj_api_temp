<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('picking_lists', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id')->nullable()->unique()->after('warehouse_id');
        });
    }

    public function down(): void
    {
        Schema::table('picking_lists', function (Blueprint $table) {
            $table->dropUnique(['order_id']);
            $table->dropColumn('order_id');
        });
    }
};
