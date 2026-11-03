<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Payment Terms
        |--------------------------------------------------------------------------
        */

        Schema::create('payment_term', function (Blueprint $table) {
            $table->id();

            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->integer('days')->default(0);
            $table->text('description')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });


        /*
        |--------------------------------------------------------------------------
        | Credit Applications
        |--------------------------------------------------------------------------
        */

        Schema::create('credit_application', function (Blueprint $table) {
            $table->id();

            $table->string('application_code', 100)->unique();

            $table->foreignId('customer_id')
                ->constrained('dim_customer');

            $table->string('application_type', 30);
            /*
             * NEW_CREDIT
             * LIMIT_CHANGE
             * TERMS_CHANGE
             * REACTIVATION
             */

            $table->string('account_type', 20);
            /*
             * COD
             * CREDIT
             */

            $table->decimal(
                'requested_credit_limit',
                18,
                2
            )->nullable();

            $table->foreignId(
                'requested_payment_term_id'
            )->nullable()
             ->constrained('payment_term');

            /*
            |--------------------------------------------------------------------------
            | Credit Guarantee
            |--------------------------------------------------------------------------
            */

            $table->string(
                'credit_guarantee_reference',
                100
            )->nullable();

            $table->decimal(
                'credit_guarantee_amount',
                18,
                2
            )->nullable();

            $table->date(
                'credit_guarantee_expiry_date'
            )->nullable();

            $table->string(
                'credit_guarantee_status',
                30
            )->nullable();

            /*
             * NOT_REQUIRED
             * PENDING
             * RECEIVED
             * VERIFIED
             * EXPIRED
             */

            /*
            |--------------------------------------------------------------------------
            | Application Status
            |--------------------------------------------------------------------------
            */

            $table->string(
                'status',
                30
            )->default('DRAFT');

            /*
             * DRAFT
             * SUBMITTED
             * UNDER_REVIEW
             * APPROVED
             * REJECTED
             * CANCELLED
             */

            $table->text('notes')->nullable();

            $table->foreignId(
                'created_by'
            )->nullable()
             ->constrained('users')
             ->nullOnDelete();

            $table->foreignId(
                'submitted_by'
            )->nullable()
             ->constrained('users')
             ->nullOnDelete();

            $table->timestamp(
                'submitted_at'
            )->nullable();

            $table->timestamps();
        });


        /*
        |--------------------------------------------------------------------------
        | Credit Approvals
        |--------------------------------------------------------------------------
        */

        Schema::create('credit_approval', function (Blueprint $table) {
            $table->id();

            $table->foreignId(
                'credit_application_id'
            )->constrained(
                'credit_application'
            )->cascadeOnDelete();

            $table->integer(
                'approval_level'
            )->default(1);

            $table->foreignId(
                'approver_id'
            )->nullable()
             ->constrained('users')
             ->nullOnDelete();

            $table->string(
                'decision',
                20
            )->default('PENDING');

            /*
             * PENDING
             * APPROVED
             * REJECTED
             */

            $table->text(
                'comments'
            )->nullable();

            $table->timestamp(
                'decision_at'
            )->nullable();

            $table->timestamps();
        });


        /*
        |--------------------------------------------------------------------------
        | Current Customer Credit Account
        |--------------------------------------------------------------------------
        */

        Schema::create('customer_credit_account', function (Blueprint $table) {
            $table->id();

            $table->foreignId(
                'customer_id'
            )->unique()
             ->constrained('dim_customer');

            $table->string(
                'account_type',
                20
            );

            /*
             * COD
             * CREDIT
             */

            $table->decimal(
                'credit_limit',
                18,
                2
            )->default(1);

            $table->decimal(
                'current_exposure',
                18,
                2
            )->default(0);

            $table->foreignId(
                'payment_term_id'
            )->nullable()
             ->constrained('payment_term');

            $table->string(
                'status',
                30
            )->default('PENDING');

            /*
             * PENDING
             * ACTIVE
             * SUSPENDED
             * BLOCKED
             * CLOSED
             */

            $table->foreignId(
                'approved_application_id'
            )->nullable()
             ->constrained('credit_application')
             ->nullOnDelete();

            $table->timestamp(
                'activated_at'
            )->nullable();

            $table->timestamps();
        });


        /*
        |--------------------------------------------------------------------------
        | Credit Limit History
        |--------------------------------------------------------------------------
        */

        Schema::create('credit_limit_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId(
                'credit_account_id'
            )->constrained(
                'customer_credit_account'
            )->cascadeOnDelete();

            $table->decimal(
                'old_limit',
                18,
                2
            )->nullable();

            $table->decimal(
                'new_limit',
                18,
                2
            );

            $table->foreignId(
                'credit_application_id'
            )->nullable()
             ->constrained('credit_application')
             ->nullOnDelete();

            $table->foreignId(
                'changed_by'
            )->nullable()
             ->constrained('users')
             ->nullOnDelete();

            $table->text(
                'reason'
            )->nullable();

            $table->timestamp(
                'effective_from'
            )->useCurrent();

            $table->timestamps();
        });


        /*
        |--------------------------------------------------------------------------
        | Trade Discount
        |--------------------------------------------------------------------------
        */

        Schema::create('trade_discount', function (Blueprint $table) {
            $table->id();

            $table->foreignId(
                'customer_id'
            )->constrained('dim_customer');

            $table->string(
                'discount_type',
                20
            );

            /*
             * PERCENTAGE
             * FIXED
             */

            $table->decimal(
                'discount_value',
                18,
                4
            );

            $table->date(
                'effective_from'
            );

            $table->date(
                'effective_to'
            )->nullable();

            $table->boolean(
                'is_active'
            )->default(true);

            $table->foreignId(
                'approved_by'
            )->nullable()
             ->constrained('users')
             ->nullOnDelete();

            $table->timestamps();
        });
    }


    public function down(): void
    {
        Schema::dropIfExists(
            'trade_discount'
        );

        Schema::dropIfExists(
            'credit_limit_history'
        );

        Schema::dropIfExists(
            'customer_credit_account'
        );

        Schema::dropIfExists(
            'credit_approval'
        );

        Schema::dropIfExists(
            'credit_application'
        );

        Schema::dropIfExists(
            'payment_term'
        );
    }
};