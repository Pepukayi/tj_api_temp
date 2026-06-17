<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FactInventoryMovement extends Model
{
    protected $table = 'tj_api.fact_inventory_movement';

    protected $fillable = [
        'movement_code',
        'product_id',
        'supplier_id',
        'warehouse_id',
        'movement_date',
        'movement_type',
        'quantity_in',
        'quantity_out',
        'unit_cost',
        'reference_type',
        'reference_id',
        'dwh_inventory_movement_key',
        'source_system',
        'source_movement_key',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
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