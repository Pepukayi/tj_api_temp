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
        Schema::create('documents', function (Blueprint $table) {
            $table->id('id');
            $table->string('owner_type', 255)->nullable()->comment('Type of the owner e.g. User, Product')->index('idx_owner_type');
            $table->string('owner_id', 255)->nullable()->comment('ID of the owner, e.g. users.id, products.id')->index('idx_owner_id');
            $table->string('name', 255)->nullable()->comment('Document name')->index('idx_name');
            $table->string('filename')->nullable()->comment('Filename')->index('idx_filename');
            $table->addColumn('integer', 'size', ['length' => 10])->unsigned()->nullable()->comment('Document size');
            $table->string('doc_type', 255)->comment('Document Types')->index('idx_doc_type');;
            $table->string('file_ext', 15)->nullable()->comment('File extension i.e. png');
            $table->timestamp('created_at')->index('idx_created_at');
            $table->timestamp('updated_at')->nullable();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
