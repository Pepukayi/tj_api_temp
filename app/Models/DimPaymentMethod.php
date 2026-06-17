<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DimPaymentMethod extends Model
{
    protected $table = 'tj_api.dim_payment_method';

    protected $fillable = [
        'payment_method_code',
        'payment_method_name',
        'payment_method_type',
        'dwh_payment_method_key',
        'source_system',
        'source_payment_method_key',
        'is_active',
    ];
}