<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimDate extends Model
{
    protected $table = 'tj_api.dim_date';

    protected $fillable = [
        'date_key',
        'full_date',
        'day_number',
        'day_name',
        'week_number',
        'month_number',
        'month_name',
        'quarter_number',
        'year_number',
        'is_weekend'
    ];
}