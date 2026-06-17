<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactPurchaseHeader extends Model
{
    protected $table = 'tj_api.fact_purchase_header';

    protected $fillable = [
        'purchase_code',
        'purchase_number',
        'supplier_id',
        'user_id',
        'warehouse_id',
        'purchase_date',
        'gross_amount',
        'tax_amount',
        'net_amount',
        'purchase_status',
        'dwh_purchase_header_key',
        'source_system',
        'source_purchase_key',
    ];

    public function lines()
    {
        return $this->hasMany(FactPurchaseLine::class, 'purchase_header_id');
    }

    public function supplier()
    {
        return $this->belongsTo(DimSupplier::class, 'supplier_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(DimWarehouse::class, 'warehouse_id');
    }
}