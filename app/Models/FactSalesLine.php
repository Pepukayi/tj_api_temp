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
        'unit_price',
        'discount_amount',
        'tax_amount',
        'line_amount',
        'cost_amount',
        'profit_amount',
        'dwh_sales_line_key',
        'source_system',
        'source_sales_line_key',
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
}