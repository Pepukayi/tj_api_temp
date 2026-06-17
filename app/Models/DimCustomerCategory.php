<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimCustomerCategory extends Model
{
    protected $table = 'tj_api.dim_customer_category';

    protected $fillable = [
        'customer_category_code',
        'customer_category_name',
        'dwh_customer_category_key',
        'source_system',
        'source_customer_category_key',
        'is_active'
    ];
}  