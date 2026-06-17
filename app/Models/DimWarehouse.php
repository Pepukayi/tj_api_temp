<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimWarehouse extends Model
{
    protected $table = 'tj_api.dim_warehouse';

    protected $fillable = [
        'warehouse_code',
        'warehouse_name',
        'dwh_warehouse_key',
        'source_system',
        'source_warehouse_key',
        'is_active',
    ];
}