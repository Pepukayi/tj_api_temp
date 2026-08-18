<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactSalesLine extends Model
{
    protected $table = 'tj_api.fact_sales_line';

    protected $fillable = [
        'sales_line_code',
        'invoice_code',
        'sales_header_id',
        'invoice_line_number',
        'product_id',
        'invoice_date',
        'quantity',

        // Pricing snapshot
        'pricing_tier',
        'system_unit_price',
        'unit_price',

        // Price override audit
        'price_overridden',
        'price_override_reason',
        'price_override_approved_by',
        'price_override_approved_at',

        'discount_amount',
        'tax_amount',
        'line_amount',
        'cost_amount',
        'profit_amount',
        'dwh_sales_line_key',
        'source_system',
        'source_sales_line_key',
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'system_unit_price' => 'decimal:4',
        'unit_price' => 'decimal:4',
        'discount_amount' => 'decimal:4',
        'tax_amount' => 'decimal:4',
        'line_amount' => 'decimal:4',
        'cost_amount' => 'decimal:4',
        'profit_amount' => 'decimal:4',

        'price_overridden' => 'boolean',
        'price_override_approved_at' => 'datetime',
    ];

    public function header()
    {
        return $this->belongsTo(
            FactSalesHeader::class,
            'sales_header_id'
        );
    }

    public function product()
    {
        return $this->belongsTo(
            Product::class,
            'product_id'
        );
    }

    public function priceOverrideRequests()
    {
        return $this->hasMany(
            PriceOverrideRequest::class,
            'sales_line_id'
        );
    }
}