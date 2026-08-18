<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceOverrideRequest extends Model
{
    protected $table = 'tj_api.price_override_requests';

    protected $fillable = [
        'sales_line_id',
        'requested_price',
        'reason',
        'requested_by',
        'requested_at',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected $casts = [
        'requested_price' => 'decimal:4',
        'requested_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function salesLine()
    {
        return $this->belongsTo(
            FactSalesLine::class,
            'sales_line_id'
        );
    }
}