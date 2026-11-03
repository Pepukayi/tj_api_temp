<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TradeDiscount extends Model
{
    protected $table =
        'tj_api.trade_discount';

    protected $fillable = [
        'customer_id',
        'discount_type',
        'discount_value',
        'effective_from',
        'effective_to',
        'is_active',
        'approved_by',
    ];

    protected $casts = [
        'discount_value' => 'decimal:4',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function customer()
    {
        return $this->belongsTo(
            DimCustomer::class,
            'customer_id'
        );
    }

    public function approver()
    {
        return $this->belongsTo(
            User::class,
            'approved_by'
        );
    }
}