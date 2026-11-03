<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerCreditAccount extends Model
{
    protected $table =
        'tj_api.customer_credit_account';

    public const TYPE_COD = 'COD';
    public const TYPE_CREDIT = 'CREDIT';

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_SUSPENDED = 'SUSPENDED';
    public const STATUS_BLOCKED = 'BLOCKED';
    public const STATUS_CLOSED = 'CLOSED';


    protected $fillable = [
        'customer_id',
        'account_type',
        'credit_limit',
        'current_exposure',
        'payment_term_id',
        'status',
        'approved_application_id',
        'activated_at',
    ];


    protected $casts = [
        'credit_limit' => 'decimal:2',
        'current_exposure' => 'decimal:2',
        'activated_at' => 'datetime',
    ];


    protected $appends = [
        'available_credit',
    ];


    public function getAvailableCreditAttribute(): float
    {
        return max(
            (float) $this->credit_limit
                - (float) $this->current_exposure,
            0
        );
    }


    public function customer()
    {
        return $this->belongsTo(
            DimCustomer::class,
            'customer_id'
        );
    }


    public function paymentTerm()
    {
        return $this->belongsTo(
            PaymentTerm::class,
            'payment_term_id'
        );
    }


    public function approvedApplication()
    {
        return $this->belongsTo(
            CreditApplication::class,
            'approved_application_id'
        );
    }


    public function limitHistory()
    {
        return $this->hasMany(
            CreditLimitHistory::class,
            'credit_account_id'
        );
    }
}