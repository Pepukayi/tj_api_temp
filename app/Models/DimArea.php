<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimArea extends Model
{
    protected $table = 'tj_api.dim_area';

    protected $fillable = [
        'area_code',
        'area_name',
        'dwh_area_key',
        'source_system',
        'source_area_key',
        'is_active'
    ];
}

