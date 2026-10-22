<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE documents ALTER COLUMN owner_id TYPE BIGINT USING NULLIF(owner_id, \'\')::BIGINT');

            return;
        }

        Schema::table('documents', function (Blueprint $table) {
            $table->unsignedBigInteger('owner_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE documents ALTER COLUMN owner_id TYPE VARCHAR(255) USING owner_id::VARCHAR');

            return;
        }

        Schema::table('documents', function (Blueprint $table) {
            $table->string('owner_id', 255)->nullable()->change();
        });
    }
};
