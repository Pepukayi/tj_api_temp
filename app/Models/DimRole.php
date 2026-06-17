<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimRole extends Model
{
    protected $table = 'tj_api.dim_role';

    protected $fillable = [
        'role_code',
        'role_name',
        'dwh_role_key',
        'source_system',
        'source_role_key',
        'is_active'
    ];
}
