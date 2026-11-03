<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditApplication extends Model
{
    protected $table =
        'tj_api.credit_application';

    public const TYPE_NEW_CREDIT =
        'NEW_CREDIT';

    public const TYPE_LIMIT_CHANGE =
        'LIMIT_CHANGE';

    public const TYPE_TERMS_CHANGE =
        'TERMS_CHANGE';

    public const TYPE_REACTIVATION =
        'REACTIVATION';


    public const ACCOUNT_COD =
        'COD';

    public const ACCOUNT_CREDIT =
        'CREDIT';


    public const STATUS_DRAFT =
        'DRAFT';

    public const STATUS_SUBMITTED =
        'SUBMITTED';

    public const STATUS_UNDER_REVIEW =
        'UNDER_REVIEW';

    public const STATUS_APPROVED =
        'APPROVED';

    public const STATUS_REJECTED =
        'REJECTED';

    public const STATUS_CANCELLED =
        'CANCELLED';


    protected $fillable = [
        'application_code',
        'customer_id',
        'application_type',
        'account_type',

        'requested_credit_limit',
        'requested_payment_term_id',

        'credit_guarantee_reference',
        'credit_guarantee_amount',
        'credit_guarantee_expiry_date',
        'credit_guarantee_status',

        'status',
        'notes',

        'created_by',
        'submitted_by',
        'submitted_at',
    ];


    protected $casts = [
        'requested_credit_limit'
            => 'decimal:2',

        'credit_guarantee_amount'
            => 'decimal:2',

        'credit_guarantee_expiry_date'
            => 'date',

        'submitted_at'
            => 'datetime',
    ];


    public function customer(): BelongsTo
    {
        return $this->belongsTo(
            DimCustomer::class,
            'customer_id'
        );
    }


    public function paymentTerm(): BelongsTo
    {
        return $this->belongsTo(
            PaymentTerm::class,
            'requested_payment_term_id'
        );
    }


    public function approvals(): HasMany
    {
        return $this->hasMany(
            CreditApproval::class,
            'credit_application_id'
        );
    }


    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }


    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'submitted_by'
        );
    }
}