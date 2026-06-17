<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactPurchaseLine extends Model
{
    protected $table = 'tj_api.fact_purchase_line';

    protected $fillable = [
        'purchase_line_code',
        'purchase_code',
        'purchase_header_id',
        'purchase_line_number',
        'product_id',
        'purchase_date',
        'quantity',
        'unit_cost',
        'line_amount',
        'dwh_purchase_line_key',
        'source_system',
        'source_purchase_line_key',
    ];

    public function header()
    {
        return $this->belongsTo(FactPurchaseHeader::class, 'purchase_header_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}