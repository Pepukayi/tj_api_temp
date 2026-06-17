<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimSupplier extends Model
{
    protected $table = 'tj_api.dim_supplier';

    protected $fillable = [
        'supplier_code',
        'supplier_name',
        'contact_name',
        'phone',
        'email',
        'address_line_1',
        'city',
        'dwh_supplier_key',
        'source_system',
        'source_supplier_key',
        'is_active'
    ];
}