<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimSalesRep extends Model
{
    protected $table = 'tj_api.dim_sales_rep';

    protected $fillable = [
        'sales_rep_code',
        'sales_rep_name',
        'branch_code',
        'dwh_sales_rep_key',
        'source_system',
        'source_sales_rep_key',
        'is_active',
    ];
}
